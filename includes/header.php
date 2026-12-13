<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/notifications.php';

$notifications_unread = 0;
if (isLoggedIn()) {
    $notifications_unread = countUnreadNotifications(getUserId());
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle ?? APP_NAME) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <!-- Google Fonts for modern typography -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary-color: #2563eb;
            --secondary-color: #64748b;
            --success-color: #16a34a;
            --danger-color: #dc2626;
        }
        body {
            background-color: #f8fafc;
            min-height: 100vh;
        }
        .navbar {
            background-color: #1e293b !important;
        }
        .sidebar {
            background-color: #1e293b;
            min-height: calc(100vh - 56px);
            width: 250px;
            position: fixed;
            top: 56px;
            left: 0;
            padding-top: 1rem;
        }
        .sidebar .nav-link {
            color: #94a3b8;
            padding: 0.75rem 1.5rem;
            border-radius: 0;
        }
        .sidebar .nav-link:hover,
        .sidebar .nav-link.active {
            color: #fff;
            background-color: #334155;
        }
        .sidebar .nav-link i {
            margin-right: 0.75rem;
        }
        .main-content {
            margin-left: 250px;
            padding: 2rem;
            margin-top: 56px;
        }
        .card {
            border: none;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
            border-radius: 0.5rem;
        }
        .card-header {
            background-color: #fff;
            border-bottom: 1px solid #e2e8f0;
            font-weight: 600;
        }
        .table th {
            font-weight: 600;
            color: #475569;
            border-top: none;
        }
        .btn-primary {
            background-color: var(--primary-color);
            border-color: var(--primary-color);
        }
        .btn-primary:hover {
            background-color: #1d4ed8;
            border-color: #1d4ed8;
        }
        .stat-card {
            border-left: 4px solid var(--primary-color);
        }
        .stat-card.success { border-left-color: var(--success-color); }
        .stat-card.warning { border-left-color: #f59e0b; }
        .stat-card.danger { border-left-color: var(--danger-color); }
        @media (max-width: 768px) {
            .sidebar {
                width: 100%;
                position: relative;
                top: 0;
                min-height: auto;
            }
            .main-content {
                margin-left: 0;
            }
        }
    </style>
    <!-- Lien vers le CSS d'accessibilité (inclut le mode sombre) -->
    <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/accessibility.css">
    <!-- Premium UI Styling -->
    <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/premium.css">
    <!-- Theme Toggle Script -->
    <script src="<?= APP_URL ?>/assets/js/theme-toggle.js"></script>
</head>
<body>
    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg navbar-dark fixed-top">
        <div class="container-fluid">
            <a class="navbar-brand" href="<?= APP_URL ?>/index.php">
                <i class="bi bi-car-front me-2"></i><?= APP_NAME ?>
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <?php if (isLoggedIn()): ?>
                        <li class="nav-item me-2">
                        <a class="nav-link position-relative" href="<?= APP_URL ?>/<?= getUserRole() ?? 'employe' ?>/notifications/voir.php" title="Notifications">
                                <i class="bi bi-bell"></i>
                                <?php if ($notifications_unread > 0): ?>
                                    <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger">
                                        <?= $notifications_unread ?>
                                    </span>
                                <?php endif; ?>
                            </a>
                        </li>
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle" href="#" id="userDropdown" role="button" data-bs-toggle="dropdown">
                                <i class="bi bi-person-circle me-1"></i>
                                <?= e(getUserName()) ?>
                            </a>
                            <ul class="dropdown-menu dropdown-menu-end">
                                <li><span class="dropdown-item-text text-muted small"><?= e(ucfirst(getUserRole() ?? '')) ?></span></li>
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item" href="<?= APP_URL ?>/auth/logout.php"><i class="bi bi-box-arrow-right me-2"></i>Déconnexion</a></li>
                            </ul>
                        </li>
                    <?php else: ?>
                        <li class="nav-item">
                            <a class="nav-link" href="<?= APP_URL ?>/auth/login.php">Connexion</a>
                        </li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </nav>

    <?php if (isLoggedIn()): ?>
    <!-- Sidebar -->
    <div class="sidebar d-none d-md-block">
        <nav class="nav flex-column">
            <?php 
            // Récupérer le nombre de messages non lus pour l'affichage
            $messages_non_lus_count = 0;
            if (isLoggedIn()) {
                try {
                    $messagerie_file = __DIR__ . '/messagerie.php';
                    if (file_exists($messagerie_file)) {
                        require_once $messagerie_file;
                        if (function_exists('countMessagesNonLus')) {
                            $messages_non_lus_count = countMessagesNonLus(getUserId());
                        }
                    }
                } catch (Exception $e) {
                    // En cas d'erreur, on continue sans le badge
                    error_log("Erreur chargement messagerie: " . $e->getMessage());
                }
            }
            ?>
            <?php if (hasRole('employe')): ?>
                <a class="nav-link" href="<?= APP_URL ?>/employe/dashboard.php"><i class="bi bi-speedometer2"></i>Tableau de bord</a>
                <a class="nav-link" href="<?= APP_URL ?>/employe/nouvelle-demande.php"><i class="bi bi-plus-circle"></i>Nouvelle demande</a>
                <a class="nav-link" href="<?= APP_URL ?>/employe/mes-demandes.php"><i class="bi bi-folder"></i>Mes demandes</a>
                <a class="nav-link" href="<?= APP_URL ?>/employe/historique.php"><i class="bi bi-clock-history"></i>Historique</a>
                <a class="nav-link" href="<?= APP_URL ?>/employe/messagerie.php">
                    <i class="bi bi-envelope"></i>Messagerie
                    <?php if ($messages_non_lus_count > 0): ?>
                        <span class="badge bg-danger ms-1"><?= $messages_non_lus_count ?></span>
                    <?php endif; ?>
                </a>
            <?php elseif (hasRole('manager')): ?>
                <a class="nav-link" href="<?= APP_URL ?>/manager/dashboard.php"><i class="bi bi-speedometer2"></i>Tableau de bord</a>
                <a class="nav-link" href="<?= APP_URL ?>/manager/demandes-equipe.php"><i class="bi bi-people"></i>Demandes équipe</a>
                <a class="nav-link" href="<?= APP_URL ?>/manager/historique.php"><i class="bi bi-clock-history"></i>Historique</a>
                <a class="nav-link" href="<?= APP_URL ?>/manager/messagerie.php">
                    <i class="bi bi-envelope"></i>Messagerie
                    <?php if ($messages_non_lus_count > 0): ?>
                        <span class="badge bg-danger ms-1"><?= $messages_non_lus_count ?></span>
                    <?php endif; ?>
                </a>
            <?php elseif (hasRole('admin')): ?>
                <a class="nav-link" href="<?= APP_URL ?>/admin/dashboard.php"><i class="bi bi-speedometer2"></i>Tableau de bord</a>
                <a class="nav-link" href="<?= APP_URL ?>/admin/demandes.php"><i class="bi bi-folder-check"></i>Toutes les demandes</a>
                <a class="nav-link" href="<?= APP_URL ?>/admin/utilisateurs.php"><i class="bi bi-people"></i>Utilisateurs</a>
                <a class="nav-link" href="<?= APP_URL ?>/admin/categories.php"><i class="bi bi-tags"></i>Catégories</a>
                <a class="nav-link" href="<?= APP_URL ?>/admin/messagerie.php">
                    <i class="bi bi-envelope"></i>Messagerie
                    <?php if ($messages_non_lus_count > 0): ?>
                        <span class="badge bg-danger ms-1"><?= $messages_non_lus_count ?></span>
                    <?php endif; ?>
                </a>
            <?php endif; ?>
        </nav>
    </div>
    <?php endif; ?>

    <!-- Main Content -->
    <main class="<?= isLoggedIn() ? 'main-content' : 'container mt-5 pt-5' ?>">
        <?php 
        // Affichage des messages flash
        if ($error = getFlash('error')): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <?= e($error) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
        <?php if ($success = getFlash('success')): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <?= e($success) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
