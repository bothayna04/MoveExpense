<?php
session_start();
require_once '../config/config.php';
require_once '../config/session.php';
require_once '../config/database.php';
require_once '../includes/messagerie.php';

requireRole(['employe', 'manager', 'admin']);

$user_id = getUserId();
$autre_user_id = intval($_GET['id'] ?? 0);

if (!$autre_user_id) {
    $_SESSION['error'] = "Utilisateur invalide.";
    header('Location: conversations.php');
    exit;
}

// Vérifier que l'utilisateur peut communiquer avec cet utilisateur
if (!peutEnvoyerMessage($user_id, $autre_user_id) && !peutEnvoyerMessage($autre_user_id, $user_id)) {
    $_SESSION['error'] = "Vous n'êtes pas autorisé à voir cette conversation.";
    header('Location: conversations.php');
    exit;
}

// Récupérer les informations de l'autre utilisateur
$database = new Database();
$db = $database->getConnection();
$query = "SELECT id, nom, prenom, role FROM users WHERE id = :id";
$stmt = $db->prepare($query);
$stmt->execute([':id' => $autre_user_id]);
$autre_user = $stmt->fetch();

if (!$autre_user) {
    $_SESSION['error'] = "Utilisateur introuvable.";
    header('Location: conversations.php');
    exit;
}

// Traitement de l'envoi de message
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['envoyer_message'])) {
    $message = trim($_POST['message'] ?? '');
    $sujet = trim($_POST['sujet'] ?? '');
    
    if (empty($message)) {
        $_SESSION['error'] = "Le message ne peut pas être vide.";
    } else {
        // Vérifier les permissions avant d'envoyer
        $peut_envoyer = peutEnvoyerMessage($user_id, $autre_user_id);
        if (!$peut_envoyer) {
            $_SESSION['error'] = "Vous n'êtes pas autorisé à envoyer un message à cet utilisateur.";
        } else {
            $message_id = envoyerMessage($user_id, $autre_user_id, $message, $sujet);
            
            if ($message_id) {
                $_SESSION['success'] = "Message envoyé !";
                // Redirection avec rafraîchissement pour afficher le nouveau message
                header('Location: conversation.php?id=' . $autre_user_id);
                exit;
            } else {
                $_SESSION['error'] = "Erreur lors de l'envoi du message. Vérifiez les logs pour plus de détails.";
            }
        }
    }
}

// Marquer les messages comme lus
marquerMessagesLus($user_id, $autre_user_id);

// Récupérer les messages de la conversation
$messages = getMessagesConversation($user_id, $autre_user_id);

// Debug temporaire (à retirer en production)
if (isset($_GET['debug'])) {
    error_log("DEBUG - User ID: $user_id, Autre User ID: $autre_user_id");
    error_log("DEBUG - Nombre de messages: " . count($messages));
    error_log("DEBUG - Messages: " . print_r($messages, true));
}

$pageTitle = "Conversation avec " . $autre_user['prenom'] . ' ' . $autre_user['nom'];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        .message-container {
            max-height: 500px;
            overflow-y: auto;
            padding: 1rem;
        }
        .message {
            margin-bottom: 1rem;
            padding: 0.75rem 1rem;
            border-radius: 0.5rem;
            max-width: 70%;
        }
        .message.sent {
            background-color: #0d6efd;
            color: white;
            margin-left: auto;
            border-bottom-right-radius: 0.25rem;
        }
        .message.received {
            background-color: #e9ecef;
            color: #212529;
            margin-right: auto;
            border-bottom-left-radius: 0.25rem;
        }
        .message-header {
            font-size: 0.85em;
            opacity: 0.8;
            margin-bottom: 0.5rem;
        }
        .message-content {
            word-wrap: break-word;
        }
    </style>
</head>
<body>
    <?php include '../includes/header.php'; ?>
    
    <div class="container-fluid">
        <div class="row">
            <div class="col-md-10 offset-md-1">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div>
                        <h2>
                            <i class="bi bi-chat-dots"></i> 
                            Conversation avec <?= htmlspecialchars($autre_user['prenom'] . ' ' . $autre_user['nom']) ?>
                            <span class="badge bg-secondary"><?= ucfirst($autre_user['role']) ?></span>
                        </h2>
                    </div>
                    <a href="conversations.php" class="btn btn-secondary">
                        <i class="bi bi-arrow-left"></i> Retour aux conversations
                    </a>
                </div>
                
                <div class="card">
                    <div class="card-body p-0">
                        <!-- Zone des messages -->
                        <div class="message-container bg-light" id="messagesContainer">
                            <?php 
                            // Debug temporaire
                            if (isset($_GET['debug'])) {
                                echo "<!-- DEBUG: User ID = $user_id, Autre User ID = $autre_user_id -->";
                                echo "<!-- DEBUG: Nombre de messages = " . count($messages) . " -->";
                                if (!empty($messages)) {
                                    echo "<!-- DEBUG: Premier message = " . print_r($messages[0], true) . " -->";
                                }
                            }
                            ?>
                            <?php if (!empty($messages) && count($messages) > 0): ?>
                                <?php foreach ($messages as $msg): ?>
                                    <?php if (isset($msg['message']) && !empty($msg['message'])): ?>
                                        <div class="message <?= $msg['expediteur_id'] == $user_id ? 'sent' : 'received' ?>">
                                            <div class="message-header">
                                                <strong><?= htmlspecialchars(($msg['expediteur_prenom'] ?? '') . ' ' . ($msg['expediteur_nom'] ?? '')) ?></strong>
                                                <span class="ms-2">
                                                    <?php 
                                                    if (isset($msg['date_envoi']) && !empty($msg['date_envoi'])) {
                                                        echo date('d/m/Y H:i', strtotime($msg['date_envoi']));
                                                    }
                                                    ?>
                                                </span>
                                                <?php if (!empty($msg['sujet'])): ?>
                                                    <div class="mt-1"><em><?= htmlspecialchars($msg['sujet']) ?></em></div>
                                                <?php endif; ?>
                                            </div>
                                            <div class="message-content">
                                                <?= nl2br(htmlspecialchars($msg['message'])) ?>
                                            </div>
                                        </div>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <div class="text-center text-muted py-5">
                                    <i class="bi bi-chat" style="font-size: 3rem;"></i>
                                    <p class="mt-3">Aucun message dans cette conversation</p>
                                    <p class="text-muted small">Commencez la conversation en envoyant un message ci-dessous</p>
                                </div>
                            <?php endif; ?>
                        </div>
                        
                        <!-- Formulaire d'envoi -->
                        <div class="border-top p-3">
                            <form method="POST" action="" id="messageForm">
                                <div class="mb-2">
                                    <input type="text" class="form-control form-control-sm" name="sujet" 
                                           placeholder="Sujet (optionnel)">
                                </div>
                                <div class="input-group">
                                    <textarea class="form-control" name="message" rows="2" 
                                              placeholder="Tapez votre message..." required></textarea>
                                    <button type="submit" name="envoyer_message" class="btn btn-primary">
                                        <i class="bi bi-send"></i> Envoyer
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <?php include '../includes/footer.php'; ?>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Scroll automatique vers le bas
        const container = document.getElementById('messagesContainer');
        if (container) {
            container.scrollTop = container.scrollHeight;
        }
        
        // Auto-refresh toutes les 30 secondes
        setInterval(function() {
            location.reload();
        }, 30000);
    </script>
</body>
</html>

