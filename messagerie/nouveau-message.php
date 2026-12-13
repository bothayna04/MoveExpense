<?php
session_start();
require_once '../config/config.php';
require_once '../config/session.php';
require_once '../includes/messagerie.php';

requireRole(['employe', 'manager', 'admin']);

$user_id = getUserId();
$users_disponibles = getUtilisateursDisponibles($user_id);

// Traitement du formulaire
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $destinataire_id = intval($_POST['destinataire_id'] ?? 0);
    $sujet = trim($_POST['sujet'] ?? '');
    $message = trim($_POST['message'] ?? '');
    
    if (empty($destinataire_id) || empty($message)) {
        $_SESSION['error'] = "Veuillez remplir tous les champs obligatoires.";
        header('Location: nouveau-message.php');
        exit;
    }
    
    // Vérifier que l'utilisateur peut envoyer un message à ce destinataire
    if (!peutEnvoyerMessage($user_id, $destinataire_id)) {
        $_SESSION['error'] = "Vous n'êtes pas autorisé à envoyer un message à cet utilisateur.";
        header('Location: nouveau-message.php');
        exit;
    }
    
    $message_id = envoyerMessage($user_id, $destinataire_id, $message, $sujet);
    
    if ($message_id) {
        $_SESSION['success'] = "Message envoyé avec succès !";
        header('Location: conversation.php?id=' . $destinataire_id);
        exit;
    } else {
        $_SESSION['error'] = "Erreur lors de l'envoi du message.";
    }
}

$pageTitle = "Nouveau message";
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
</head>
<body>
    <?php include '../includes/header.php'; ?>
    
    <div class="container-fluid">
        <div class="row">
            <div class="col-md-8 offset-md-2">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h2><i class="bi bi-envelope-plus"></i> Nouveau message</h2>
                    <a href="conversations.php" class="btn btn-secondary">
                        <i class="bi bi-arrow-left"></i> Retour
                    </a>
                </div>
                
                <?php if (empty($users_disponibles)): ?>
                    <div class="alert alert-warning">
                        <i class="bi bi-exclamation-triangle"></i> Aucun destinataire disponible.
                    </div>
                <?php else: ?>
                    <div class="card">
                        <div class="card-body">
                            <form method="POST" action="">
                                <div class="mb-3">
                                    <label for="destinataire_id" class="form-label">Destinataire *</label>
                                    <select class="form-select" id="destinataire_id" name="destinataire_id" required>
                                        <option value="">Sélectionner un destinataire</option>
                                        <?php foreach ($users_disponibles as $user): ?>
                                            <option value="<?= $user['id'] ?>">
                                                <?= htmlspecialchars($user['prenom'] . ' ' . $user['nom']) ?> 
                                                (<?= ucfirst($user['role']) ?>)
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="sujet" class="form-label">Sujet (optionnel)</label>
                                    <input type="text" class="form-control" id="sujet" name="sujet" 
                                           placeholder="Sujet du message">
                                </div>
                                
                                <div class="mb-3">
                                    <label for="message" class="form-label">Message *</label>
                                    <textarea class="form-control" id="message" name="message" rows="8" 
                                              placeholder="Votre message..." required></textarea>
                                </div>
                                
                                <div class="d-flex justify-content-end gap-2">
                                    <a href="conversations.php" class="btn btn-secondary">Annuler</a>
                                    <button type="submit" class="btn btn-primary">
                                        <i class="bi bi-send"></i> Envoyer
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <?php include '../includes/footer.php'; ?>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

