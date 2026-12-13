<?php
/**
 * Page de visualisation des notifications - Administrateur
 */

session_start();
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/session.php';
require_once __DIR__ . '/../../includes/notifications.php';
require_once __DIR__ . '/../../includes/messagerie.php';

requireLogin();

$user_id = $_SESSION['user_id'];
$user_role = $_SESSION['role'] ?? $_SESSION['user_role'] ?? 'admin';

// Marquer toutes comme lues si demandé
if (isset($_GET['mark_all_read'])) {
    markAllNotificationsAsRead($user_id);
    header('Location: voir.php');
    exit;
}

// Marquer une notification comme lue
if (isset($_GET['mark_read'])) {
    markNotificationAsRead($_GET['mark_read'], $user_id);
    header('Location: voir.php');
    exit;
}

// Supprimer une notification
if (isset($_GET['delete'])) {
    deleteNotification($_GET['delete'], $user_id);
    header('Location: voir.php');
    exit;
}

// Récupérer toutes les notifications
$notifications = getAllNotifications($user_id, 50);
$unread_count = countUnreadNotifications($user_id);
$messages_non_lus = countMessagesNonLus($user_id);

// Séparer les notifications lues et non lues
$notifs_unread = [];
$notifs_read = [];
foreach ($notifications as $n) {
    if ($n['lu'] == 0) {
        $notifs_unread[] = $n;
    } else {
        $notifs_read[] = $n;
    }
}

// Configuration admin
$config = [
    'gradient' => 'linear-gradient(180deg, #e74c3c 0%, #c0392b 100%)',
    'icon' => 'bi-shield-check',
    'title' => 'Administrateur',
    'dashboard' => '../dashboard.php',
    'color' => '#e74c3c'
];

$userName = ($_SESSION['prenom'] ?? $_SESSION['user_prenom'] ?? '') . ' ' . ($_SESSION['nom'] ?? $_SESSION['user_nom'] ?? '');
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mes Notifications - Administration</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        .sidebar {
            min-height: 100vh;
            background: <?= $config['gradient'] ?>;
        }
        .nav-link.text-white:hover {
            background: rgba(255,255,255,0.2);
            border-radius: 5px;
        }
        .nav-link.active {
            background: rgba(255,255,255,0.3);
            border-radius: 5px;
        }
        .notification-item {
            border-left: 4px solid;
            transition: all 0.2s;
        }
        .notification-item:hover {
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            transform: translateX(5px);
        }
        .notification-item.unread {
            background-color: #f8f9fa;
        }
        .notification-item.read {
            background-color: #ffffff;
            opacity: 0.8;
        }
        .btn-role {
            background-color: <?= $config['color'] ?>;
            border-color: <?= $config['color'] ?>;
            color: white;
        }
        .btn-role:hover {
            background-color: <?= $config['color'] ?>;
            filter: brightness(0.9);
            color: white;
        }
        .btn-outline-role {
            color: <?= $config['color'] ?>;
            border-color: <?= $config['color'] ?>;
        }
        .btn-outline-role:hover {
            background-color: <?= $config['color'] ?>;
            color: white;
        }
        .section-title {
            color: #6c757d;
            font-size: 0.9rem;
            text-transform: uppercase;
            letter-spacing: 1px;
            font-weight: 600;
            margin-bottom: 1rem;
            margin-top: 1.5rem;
            border-bottom: 1px solid #dee2e6;
            padding-bottom: 0.5rem;
        }
    </style>
    <!-- Google Fonts for modern typography -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <!-- Premium UI Styling -->
    <link rel="stylesheet" href="../../assets/css/premium.css">
    <!-- Theme Toggle Script -->
    <script src="../../assets/js/theme-toggle.js"></script>
</head>
<body class="admin-page">
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <nav class="col-md-2 d-md-block sidebar text-white p-3">
                <div class="text-center mb-4">
                    <i class="bi <?= $config['icon'] ?>" style="font-size: 3rem;"></i>
                    <h5 class="mt-2"><?= $config['title'] ?></h5>
                </div>
                <hr class="bg-white">
                <ul class="nav flex-column">
                    <li class="nav-item mb-2">
                        <a class="nav-link text-white" href="<?= $config['dashboard'] ?>">
                            <i class="bi bi-speedometer2"></i> Tableau de bord
                        </a>
                    </li>
                    <li class="nav-item mb-2">
                        <a class="nav-link text-white" href="../demandes.php">
                            <i class="bi bi-file-earmark-check"></i> Demandes
                        </a>
                    </li>
                    <li class="nav-item mb-2">
                        <a class="nav-link text-white" href="../utilisateurs.php">
                            <i class="bi bi-people"></i> Utilisateurs
                        </a>
                    </li>
                    <li class="nav-item mb-2">
                        <a class="nav-link text-white" href="../categories.php">
                            <i class="bi bi-tags"></i> Catégories
                        </a>
                    </li>
                    <li class="nav-item mb-2">
                        <a class="nav-link text-white" href="../audit.php">
                            <i class="bi bi-clock-history"></i> Audit Trail
                        </a>
                    </li>
                    <li class="nav-item mb-2">
                        <a class="nav-link text-white" href="../export-interface.php">
                            <i class="bi bi-download"></i> Exports
                        </a>
                    </li>
                    <li class="nav-item mb-2">
                        <a class="nav-link text-white active" href="voir.php">
                            <i class="bi bi-bell"></i> Notifications
                            <?php if ($unread_count > 0): ?>
                                <span class="badge bg-danger ms-1"><?= $unread_count ?></span>
                            <?php endif; ?>
                        </a>
                    </li>
                    <li class="nav-item mb-2">
                        <a class="nav-link text-white" href="../messagerie.php">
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
                        <i class="bi bi-person-circle"></i> <?= htmlspecialchars($userName) ?>
                    </a>
                    <ul class="dropdown-menu">
                        <li><a class="dropdown-item" href="../../auth/logout.php"><i class="bi bi-box-arrow-right"></i> Déconnexion</a></li>
                    </ul>
                </div>
            </nav>
            
            <!-- Main Content -->
            <main class="col-md-10 ms-sm-auto px-md-4 py-4">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div>
                        <h2><i class="bi bi-bell"></i> Mes Notifications</h2>
                        <p class="text-muted mb-0">
                            <?php if ($unread_count > 0): ?>
                                <span class="badge bg-danger"><?= $unread_count ?> non lue(s)</span>
                            <?php else: ?>
                                <span class="text-success"><i class="bi bi-check-circle"></i> Toutes les notifications sont lues</span>
                            <?php endif; ?>
                        </p>
                    </div>
                    <?php if ($unread_count > 0): ?>
                        <a href="voir.php?mark_all_read=1" class="btn btn-role">
                            <i class="bi bi-check-all"></i> Tout marquer comme lu
                        </a>
                    <?php endif; ?>
                </div>

                <?php if (empty($notifs_unread) && empty($notifs_read)): ?>
                    <div class="card">
                        <div class="card-body text-center py-5">
                            <i class="bi bi-inbox" style="font-size: 4rem; color: #ccc;"></i>
                            <p class="text-muted mt-3 mb-0">Aucune notification</p>
                            <a href="<?= $config['dashboard'] ?>" class="btn btn-role mt-3">
                                <i class="bi bi-arrow-left"></i> Retour au tableau de bord
                            </a>
                        </div>
                    </div>
                <?php else: ?>
                    
                    <!-- Notifications Non Lues -->
                    <?php if (!empty($notifs_unread)): ?>
                    <h6 class="section-title"><i class="bi bi-envelope-exclamation"></i> Non lues</h6>
                    <div class="card mb-4 shadow-sm">
                        <div class="card-body p-0">
                            <div class="list-group list-group-flush">
                                <?php foreach ($notifs_unread as $notification): ?>
                                    <div class="list-group-item notification-item unread" 
                                         style="border-left-color: var(--bs-<?= getNotificationClass($notification['type']) ?>);">
                                        <div class="d-flex justify-content-between align-items-start">
                                            <div class="flex-grow-1">
                                                <div class="d-flex align-items-center mb-2">
                                                    <i class="bi <?= getNotificationIcon($notification['type']) ?> me-2 text-<?= getNotificationClass($notification['type']) ?>" style="font-size: 1.2rem;"></i>
                                                    <div>
                                                        <span class="badge bg-danger me-2">Nouveau</span>
                                                        <span class="fw-bold">
                                                            <?= htmlspecialchars($notification['message']) ?>
                                                        </span>
                                                    </div>
                                                </div>
                                                <small class="text-muted">
                                                    <i class="bi bi-clock"></i> <?= date('d/m/Y à H:i', strtotime($notification['created_at'])) ?>
                                                </small>
                                            </div>
                                            <div class="btn-group btn-group-sm">
                                                <a href="voir.php?mark_read=<?= $notification['id'] ?>" 
                                                   class="btn btn-outline-role btn-sm" 
                                                   title="Marquer comme lu">
                                                    <i class="bi bi-check"></i>
                                                </a>
                                                <a href="voir.php?delete=<?= $notification['id'] ?>" 
                                                   class="btn btn-outline-danger btn-sm" 
                                                   title="Supprimer"
                                                   onclick="return confirm('Êtes-vous sûr de vouloir supprimer cette notification ?')">
                                                    <i class="bi bi-trash"></i>
                                                </a>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>

                    <!-- Historique (Notifications Lues) -->
                    <?php if (!empty($notifs_read)): ?>
                    <h6 class="section-title"><i class="bi bi-clock-history"></i> Historique récent</h6>
                    <div class="card mb-4">
                        <div class="card-body p-0">
                            <div class="list-group list-group-flush">
                                <?php foreach ($notifs_read as $notification): ?>
                                    <div class="list-group-item notification-item read" 
                                         style="border-left-color: #dee2e6;">
                                        <div class="d-flex justify-content-between align-items-start">
                                            <div class="flex-grow-1">
                                                <div class="d-flex align-items-center mb-1">
                                                    <i class="bi <?= getNotificationIcon($notification['type']) ?> me-2 text-muted" style="font-size: 1.1rem;"></i>
                                                    <span class="text-secondary">
                                                        <?= htmlspecialchars($notification['message']) ?>
                                                    </span>
                                                </div>
                                                <small class="text-muted" style="font-size: 0.8rem;">
                                                    <i class="bi bi-clock"></i> <?= date('d/m/Y à H:i', strtotime($notification['created_at'])) ?>
                                                </small>
                                            </div>
                                            <div class="btn-group btn-group-sm">
                                                <a href="voir.php?delete=<?= $notification['id'] ?>" 
                                                   class="btn btn-outline-secondary btn-sm" 
                                                   title="Supprimer"
                                                   onclick="return confirm('Êtes-vous sûr de vouloir supprimer cette notification ?')">
                                                    <i class="bi bi-trash"></i>
                                                </a>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>

                <?php endif; ?>
            </main>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
