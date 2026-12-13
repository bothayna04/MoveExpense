<?php
session_start();
require_once '../config/config.php';
require_once '../config/session.php';
require_once '../includes/messagerie.php';

requireRole(['employe', 'manager', 'admin']);

$user_id = getUserId();
$conversations = getConversations($user_id);
$messages_non_lus = countMessagesNonLus($user_id);

$pageTitle = "Messagerie";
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
        .conversation-item {
            cursor: pointer;
            transition: background-color 0.2s;
            border-left: 3px solid transparent;
        }
        .conversation-item:hover {
            background-color: #f8f9fa;
        }
        .conversation-item.unread {
            border-left-color: #0d6efd;
            background-color: #e7f1ff;
        }
        .badge-message {
            position: absolute;
            top: 10px;
            right: 15px;
        }
        .last-message {
            color: #6c757d;
            font-size: 0.9em;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }
    </style>
</head>
<body>
    <?php include '../includes/header.php'; ?>
    
    <div class="container-fluid">
        <div class="row">
            <div class="col-md-12">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h2><i class="bi bi-envelope"></i> Messagerie 
                        <?php if ($messages_non_lus > 0): ?>
                            <span class="badge bg-primary"><?= $messages_non_lus ?></span>
                        <?php endif; ?>
                    </h2>
                    <a href="nouveau-message.php" class="btn btn-primary">
                        <i class="bi bi-plus-circle"></i> Nouveau message
                    </a>
                </div>
                
                <?php if (count($conversations) > 0): ?>
                    <div class="card">
                        <div class="card-body p-0">
                            <?php foreach ($conversations as $conv): ?>
                                <a href="conversation.php?id=<?= $conv['id'] ?>" class="text-decoration-none text-dark">
                                    <div class="conversation-item p-3 border-bottom position-relative <?= $conv['messages_non_lus'] > 0 ? 'unread' : '' ?>">
                                        <div class="d-flex align-items-center">
                                            <div class="flex-shrink-0">
                                                <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center" style="width: 50px; height: 50px;">
                                                    <i class="bi bi-person"></i>
                                                </div>
                                            </div>
                                            <div class="flex-grow-1 ms-3">
                                                <div class="d-flex justify-content-between align-items-start">
                                                    <div>
                                                        <h6 class="mb-1">
                                                            <?= htmlspecialchars($conv['prenom'] . ' ' . $conv['nom']) ?>
                                                            <span class="badge bg-secondary ms-2"><?= ucfirst($conv['role']) ?></span>
                                                        </h6>
                                                        <p class="last-message mb-0">
                                                            <?= htmlspecialchars(mb_substr($conv['dernier_message'] ?? 'Aucun message', 0, 60)) ?>
                                                            <?= mb_strlen($conv['dernier_message'] ?? '') > 60 ? '...' : '' ?>
                                                        </p>
                                                        <small class="text-muted">
                                                            <?= date('d/m/Y H:i', strtotime($conv['derniere_message_date'])) ?>
                                                        </small>
                                                    </div>
                                                    <?php if ($conv['messages_non_lus'] > 0): ?>
                                                        <span class="badge bg-primary badge-message"><?= $conv['messages_non_lus'] ?></span>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="card">
                        <div class="card-body text-center py-5">
                            <i class="bi bi-inbox" style="font-size: 3rem; color: #ccc;"></i>
                            <p class="text-muted mt-3">Aucune conversation</p>
                            <a href="nouveau-message.php" class="btn btn-primary">
                                <i class="bi bi-plus-circle"></i> Envoyer un message
                            </a>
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

