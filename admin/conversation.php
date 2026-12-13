<?php
session_start();
require_once '../config/config.php';
require_once '../config/constants.php';
require_once '../config/session.php';
require_once '../config/database.php';
require_once '../includes/messagerie.php';
require_once '../includes/notifications.php';

requireRole('admin');

$user_id = getUserId();
$autre_user_id = intval($_GET['id'] ?? 0);
$messages_non_lus = countMessagesNonLus($user_id);
$notifications_non_lues = countUnreadNotifications($user_id);

if (!$autre_user_id) {
    $_SESSION['error'] = "Utilisateur invalide.";
    header('Location: messagerie.php');
    exit;
}

// Vérifier que l'utilisateur peut communiquer avec cet utilisateur
if (!peutEnvoyerMessage($user_id, $autre_user_id) && !peutEnvoyerMessage($autre_user_id, $user_id)) {
    $_SESSION['error'] = "Vous n'êtes pas autorisé à voir cette conversation.";
    header('Location: messagerie.php');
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
    header('Location: messagerie.php');
    exit;
}

// Traitement de l'envoi de message
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['envoyer_message'])) {
    $message = trim($_POST['message'] ?? '');
    $sujet = trim($_POST['sujet'] ?? '');
    
    if (empty($message)) {
        $_SESSION['error'] = "Le message ne peut pas être vide.";
    } else {
        $message_id = envoyerMessage($user_id, $autre_user_id, $message, $sujet);
        
        if ($message_id) {
            $_SESSION['success'] = "Message envoyé !";
            header('Location: conversation.php?id=' . $autre_user_id);
            exit;
        } else {
            $_SESSION['error'] = "Erreur lors de l'envoi du message.";
        }
    }
}

// Marquer les messages comme lus
marquerMessagesLus($user_id, $autre_user_id);

// Récupérer les messages de la conversation
$messages = getMessagesConversation($user_id, $autre_user_id);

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
    <!-- Google Fonts for modern typography -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <!-- Premium UI Styling -->
    <link rel="stylesheet" href="../assets/css/premium.css">
    <!-- Theme Toggle Script -->
    <script src="../assets/js/theme-toggle.js"></script>
    <style>
        .sidebar {
            min-height: 100vh;
            background: linear-gradient(180deg, #e74c3c 0%, #c0392b 100%);
        }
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
            background-color: #e74c3c;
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
        .nav-link.active {
            background: rgba(255,255,255,0.3);
            border-radius: 5px;
        }
    </style>
</head>
<body class="admin-page">
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <nav class="col-md-2 d-md-block sidebar text-white p-3">
                <div class="text-center mb-4">
                    <i class="bi bi-shield-check" style="font-size: 3rem;"></i>
                    <h5 class="mt-2">Administrateur</h5>
                </div>
                <hr class="bg-white">
                <ul class="nav flex-column">
                    <li class="nav-item mb-2">
                        <a class="nav-link text-white" href="dashboard.php">
                            <i class="bi bi-speedometer2"></i> Tableau de bord
                        </a>
                    </li>
                    <li class="nav-item mb-2">
                        <a class="nav-link text-white" href="demandes.php">
                            <i class="bi bi-file-earmark-check"></i> Demandes
                        </a>
                    </li>
                    <li class="nav-item mb-2">
                        <a class="nav-link text-white" href="utilisateurs.php">
                            <i class="bi bi-people"></i> Utilisateurs
                        </a>
                    </li>
                    <li class="nav-item mb-2">
                        <a class="nav-link text-white" href="categories.php">
                            <i class="bi bi-tags"></i> Catégories
                        </a>
                    </li>
                    <li class="nav-item mb-2">
                        <a class="nav-link text-white" href="audit.php">
                            <i class="bi bi-clock-history"></i> Audit Trail
                        </a>
                    </li>
                    <li class="nav-item mb-2">
                        <a class="nav-link text-white" href="export-interface.php">
                            <i class="bi bi-download"></i> Exports
                        </a>
                    </li>
                    <li class="nav-item mb-2">
                        <a class="nav-link text-white" href="notifications/voir.php">
                            <i class="bi bi-bell"></i> Notifications
                            <?php if ($notifications_non_lues > 0): ?>
                                <span class="badge bg-danger ms-1"><?= $notifications_non_lues ?></span>
                            <?php endif; ?>
                        </a>
                    </li>
                    <li class="nav-item mb-2">
                        <a class="nav-link text-white" href="messagerie.php">
                            <i class="bi bi-envelope"></i> Messagerie
                            <?php if ($messages_non_lus > 0): ?>
                                <span class="badge bg-danger ms-1"><?= $messages_non_lus ?></span>
                            <?php endif; ?>
                        </a>
                    </li>
                </ul>
                <hr class="bg-white mt-4">
                <div class="dropdown">
                    <a class="nav-link text-white dropdown-toggle" href="#" data-bs-toggle="dropdown">
                        <i class="bi bi-person-circle"></i> <?php echo getUserName(); ?>
                    </a>
                    <ul class="dropdown-menu">
                        <li><a class="dropdown-item" href="../auth/logout.php"><i class="bi bi-box-arrow-right"></i> Déconnexion</a></li>
                    </ul>
                </div>
            </nav>
            
            <!-- Main -->
            <main class="col-md-10 ms-sm-auto px-md-4 py-4">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div>
                        <h2>
                            <i class="bi bi-chat-dots"></i> 
                            Conversation avec <?= htmlspecialchars($autre_user['prenom'] . ' ' . $autre_user['nom']) ?>
                            <span class="badge bg-secondary"><?= ucfirst($autre_user['role']) ?></span>
                        </h2>
                    </div>
                    <a href="messagerie.php" class="btn btn-secondary">
                        <i class="bi bi-arrow-left"></i> Retour aux conversations
                    </a>
                </div>
                
                <?php if (isset($_SESSION['error'])): ?>
                    <div class="alert alert-danger alert-dismissible fade show">
                        <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>
                
                <?php if (isset($_SESSION['success'])): ?>
                    <div class="alert alert-success alert-dismissible fade show">
                        <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>
                
                <div class="card">
                    <div class="card-body p-0">
                        <!-- Zone des messages -->
                        <div class="message-container bg-light" id="messagesContainer">
                            <?php if (count($messages) > 0): ?>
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
                                    <button type="submit" name="envoyer_message" class="btn btn-danger">
                                        <i class="bi bi-send"></i> Envoyer
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>
    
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

