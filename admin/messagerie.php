<?php
session_start();
require_once '../config/config.php';
require_once '../config/constants.php';
require_once '../config/session.php';
require_once '../includes/messagerie.php';
require_once '../includes/notifications.php';

requireRole('admin');

$user_id = getUserId();
$conversations = getConversations($user_id);
$messages_non_lus = countMessagesNonLus($user_id);
$notifications_non_lues = countUnreadNotifications($user_id);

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
        .sidebar {
            min-height: 100vh;
            background: linear-gradient(180deg, #e74c3c 0%, #c0392b 100%);
        }
        .conversation-item {
            cursor: pointer;
            transition: background-color 0.2s;
            border-left: 3px solid transparent;
        }
        .conversation-item:hover {
            background-color: #f8f9fa;
        }
        .conversation-item.unread {
            border-left-color: #e74c3c;
            background-color: #f8d7da;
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
        .nav-link.active {
            background: rgba(255,255,255,0.3);
            border-radius: 5px;
        }
    </style>
    <!-- Google Fonts for modern typography -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <!-- Premium UI Styling -->
    <link rel="stylesheet" href="../assets/css/premium.css">
    <!-- Theme Toggle Script -->
    <script src="../assets/js/theme-toggle.js"></script>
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
                        <a class="nav-link text-white active" href="messagerie.php">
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
                    <h2><i class="bi bi-envelope"></i> Messagerie 
                        <?php if ($messages_non_lus > 0): ?>
                            <span class="badge bg-danger"><?= $messages_non_lus ?></span>
                        <?php endif; ?>
                    </h2>
                    <a href="nouveau-message.php" class="btn btn-danger">
                        <i class="bi bi-plus-circle"></i> Nouveau message
                    </a>
                </div>
                
                <?php if (count($conversations) > 0): ?>
                    <div class="card">
                        <div class="card-body p-0">
                            <?php foreach ($conversations as $conv): ?>
                                <a href="conversation.php?id=<?= $conv['id'] ?>" class="text-decoration-none text-dark">
                                    <div class="conversation-item p-3 border-bottom position-relative <?= isset($conv['messages_non_lus']) && $conv['messages_non_lus'] > 0 ? 'unread' : '' ?>">
                                        <div class="d-flex align-items-center">
                                            <div class="flex-shrink-0">
                                                <div class="bg-danger text-white rounded-circle d-flex align-items-center justify-content-center" style="width: 50px; height: 50px;">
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
                                                            <?php 
                                                            $dernier_msg = $conv['dernier_message'] ?? 'Aucun message';
                                                            echo htmlspecialchars(mb_substr($dernier_msg, 0, 60));
                                                            echo mb_strlen($dernier_msg) > 60 ? '...' : '';
                                                            ?>
                                                        </p>
                                                        <small class="text-muted">
                                                            <?php 
                                                            if (isset($conv['derniere_message_date']) && !empty($conv['derniere_message_date'])) {
                                                                echo date('d/m/Y H:i', strtotime($conv['derniere_message_date']));
                                                            } else {
                                                                echo 'Jamais';
                                                            }
                                                            ?>
                                                        </small>
                                                    </div>
                                                    <?php if (isset($conv['messages_non_lus']) && $conv['messages_non_lus'] > 0): ?>
                                                        <span class="badge bg-danger badge-message"><?= $conv['messages_non_lus'] ?></span>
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
                            <a href="nouveau-message.php" class="btn btn-danger">
                                <i class="bi bi-plus-circle"></i> Envoyer un message
                            </a>
                        </div>
                    </div>
                <?php endif; ?>
            </main>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

