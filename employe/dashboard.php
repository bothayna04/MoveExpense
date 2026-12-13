<?php
require_once '../config/config.php';
require_once '../config/database.php';
require_once '../config/constants.php';
require_once '../config/session.php';
require_once '../includes/messagerie.php';
require_once '../includes/notifications.php';

requireRole('employe');

$database = new Database();
$db = $database->getConnection();
$user_id = getUserId();

// Statistiques messagerie
$messages_non_lus = countMessagesNonLus($user_id);
$conversations = getConversations($user_id);
$derniers_messages = array_slice($conversations, 0, 3); // 3 dernières conversations

// Notifications
$notifications_non_lues = countUnreadNotifications($user_id);
$dernieres_notifications = getUnreadNotifications($user_id, 5);

// Statistiques
$stats_query = "SELECT 
    COUNT(*) as total_demandes,
    SUM(CASE WHEN statut = 'soumise' THEN 1 ELSE 0 END) as en_attente,
    SUM(CASE WHEN statut IN ('validee_manager', 'validee_admin') THEN 1 ELSE 0 END) as validees,
    SUM(CASE WHEN statut IN ('rejetee_manager', 'rejetee_admin') THEN 1 ELSE 0 END) as rejetees,
    SUM(CASE WHEN statut = 'remboursee' THEN montant_total ELSE 0 END) as total_rembourse
FROM demandes_frais 
WHERE user_id = :user_id";

$stmt = $db->prepare($stats_query);
$stmt->bindParam(':user_id', $user_id);
$stmt->execute();
$stats = $stmt->fetch();

// Dernières demandes
$demandes_query = "SELECT * FROM demandes_frais 
                   WHERE user_id = :user_id 
                   ORDER BY date_creation DESC 
                   LIMIT 10";

$stmt = $db->prepare($demandes_query);
$stmt->bindParam(':user_id', $user_id);
$stmt->execute();
$demandes = $stmt->fetchAll();

// Récupérer les informations du manager
$manager_query = "SELECT 
                    m.id,
                    m.nom,
                    m.prenom,
                    m.email,
                    m.role
                  FROM users u
                  JOIN users m ON u.manager_id = m.id
                  WHERE u.id = :user_id";
$stmt = $db->prepare($manager_query);
$stmt->bindParam(':user_id', $user_id);
$stmt->execute();
$manager = $stmt->fetch();
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tableau de bord - Employé</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        .sidebar {
            min-height: 100vh;
            background: linear-gradient(180deg, #667eea 0%, #764ba2 100%);
        }
        .stat-card {
            border-left: 4px solid #667eea;
            transition: transform 0.2s;
        }
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
        }
        .nav-link.active {
            background: rgba(255,255,255,0.2);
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
<body class="employe-page">
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <nav class="col-md-2 d-md-block sidebar text-white p-3">
                <div class="text-center mb-4">
                    <i class="bi bi-receipt-cutoff" style="font-size: 3rem;"></i>
                    <h5 class="mt-2">Gestion Frais</h5>
                </div>
                
                <hr class="bg-white">
                
                <ul class="nav flex-column">
                    <li class="nav-item mb-2">
                        <a class="nav-link text-white active" href="dashboard.php">
                            <i class="bi bi-speedometer2"></i> Tableau de bord
                        </a>
                    </li>
                    <li class="nav-item mb-2">
                        <a class="nav-link text-white" href="nouvelle-demande.php">
                            <i class="bi bi-plus-circle"></i> Nouvelle demande
                        </a>
                    </li>
                    <li class="nav-item mb-2">
                        <a class="nav-link text-white" href="mes-demandes.php">
                            <i class="bi bi-list-ul"></i> Mes demandes
                        </a>
                    </li>
                    <li class="nav-item mb-2">
                        <a class="nav-link text-white" href="historique.php">
                            <i class="bi bi-clock-history"></i> Historique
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
                    <h2><i class="bi bi-speedometer2"></i> Tableau de bord</h2>
                    <a href="nouvelle-demande.php" class="btn btn-primary">
                        <i class="bi bi-plus-circle"></i> Nouvelle demande
                    </a>
                </div>
                
                <!-- Stats -->
                <div class="row mb-4">
                    <div class="col-md-3 mb-3">
                        <div class="card stat-card">
                            <div class="card-body">
                                <div class="d-flex justify-content-between">
                                    <div>
                                        <p class="text-muted mb-1">Total demandes</p>
                                        <h3 class="mb-0"><?php echo $stats['total_demandes']; ?></h3>
                                    </div>
                                    <div class="text-primary">
                                        <i class="bi bi-file-earmark-text" style="font-size: 2rem;"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-3 mb-3">
                        <div class="card stat-card">
                            <div class="card-body">
                                <div class="d-flex justify-content-between">
                                    <div>
                                        <p class="text-muted mb-1">En attente</p>
                                        <h3 class="mb-0 text-warning"><?php echo $stats['en_attente']; ?></h3>
                                    </div>
                                    <div class="text-warning">
                                        <i class="bi bi-hourglass-split" style="font-size: 2rem;"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-3 mb-3">
                        <div class="card stat-card">
                            <div class="card-body">
                                <div class="d-flex justify-content-between">
                                    <div>
                                        <p class="text-muted mb-1">Validées</p>
                                        <h3 class="mb-0 text-success"><?php echo $stats['validees']; ?></h3>
                                    </div>
                                    <div class="text-success">
                                        <i class="bi bi-check-circle" style="font-size: 2rem;"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-3 mb-3">
                        <div class="card stat-card">
                            <div class="card-body">
                                <div class="d-flex justify-content-between">
                                    <div>
                                        <p class="text-muted mb-1">Total remboursé</p>
                                        <h3 class="mb-0"><?php echo formatMontant($stats['total_rembourse']); ?></h3>
                                    </div>
                                    <div class="text-success">
                                        <i class="bi bi-cash-coin" style="font-size: 2rem;"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Notifications récentes -->
                <?php if ($notifications_non_lues > 0): ?>
                <div class="card mb-4">
                    <div class="card-header bg-white d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">
                            <i class="bi bi-bell"></i> Notifications
                            <span class="badge bg-danger ms-2"><?= $notifications_non_lues ?> nouveau<?= $notifications_non_lues > 1 ? 'x' : '' ?></span>
                        </h5>
                        <a href="notifications/voir.php" class="btn btn-sm btn-primary">
                            Voir tout <i class="bi bi-arrow-right"></i>
                        </a>
                    </div>
                    <div class="card-body">
                        <div class="list-group">
                            <?php foreach ($dernieres_notifications as $notif): ?>
                                <a href="notifications/voir.php" class="list-group-item list-group-item-action">
                                    <div class="d-flex w-100 justify-content-between align-items-center">
                                        <div class="flex-grow-1">
                                            <h6 class="mb-1">
                                                <i class="bi <?= getNotificationIcon($notif['type']) ?> me-2 text-<?= getNotificationClass($notif['type']) ?>"></i>
                                                <?= htmlspecialchars(mb_substr($notif['message'], 0, 60)) ?>
                                                <?= mb_strlen($notif['message']) > 60 ? '...' : '' ?>
                                            </h6>
                                            <small class="text-muted">
                                                <?= date('d/m/Y H:i', strtotime($notif['created_at'])) ?>
                                            </small>
                                        </div>
                                    </div>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
                
                <!-- Informations du manager -->
                <?php if ($manager): ?>
                <div class="card mb-4">
                    <div class="card-header bg-white">
                        <h5 class="mb-0">
                            <i class="bi bi-person-check"></i> Mon manager
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="row align-items-center">
                            <div class="col-md-8">
                                <div class="d-flex align-items-center">
                                    <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center me-3" 
                                         style="width: 60px; height: 60px; font-size: 1.5rem;">
                                        <i class="bi bi-person"></i>
                                    </div>
                                    <div>
                                        <h5 class="mb-1">
                                            <?php echo htmlspecialchars($manager['prenom'] . ' ' . $manager['nom']); ?>
                                            <span class="badge bg-success ms-2"><?php echo ucfirst($manager['role']); ?></span>
                                        </h5>
                                        <p class="text-muted mb-0">
                                            <i class="bi bi-envelope"></i>
                                            <?php echo htmlspecialchars($manager['email']); ?>
                                        </p>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4 text-end">
                                <a href="messagerie.php?user_id=<?php echo $manager['id']; ?>" 
                                   class="btn btn-primary">
                                    <i class="bi bi-envelope"></i> Envoyer un message
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
                <?php else: ?>
                <div class="card mb-4">
                    <div class="card-body text-center py-4">
                        <i class="bi bi-person-x" style="font-size: 3rem; color: #ccc;"></i>
                        <p class="text-muted mt-3 mb-0">Aucun manager assigné</p>
                    </div>
                </div>
                <?php endif; ?>
                
                <!-- Widget Messagerie -->
                <div class="row mb-4">
                    <div class="col-md-12">
                        <div class="card">
                            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                                <h5 class="mb-0">
                                    <i class="bi bi-envelope"></i> Messagerie
                                    <?php if ($messages_non_lus > 0): ?>
                                        <span class="badge bg-danger ms-2"><?= $messages_non_lus ?> nouveau<?= $messages_non_lus > 1 ? 'x' : '' ?></span>
                                    <?php endif; ?>
                                </h5>
                                <div>
                                    <a href="nouveau-message.php" class="btn btn-sm btn-outline-primary me-2">
                                        <i class="bi bi-plus-circle"></i> Nouveau message
                                    </a>
                                    <a href="messagerie.php" class="btn btn-sm btn-primary">
                                        Voir tout <i class="bi bi-arrow-right"></i>
                                    </a>
                                </div>
                            </div>
                            <div class="card-body">
                                <?php if (count($derniers_messages) > 0): ?>
                                    <div class="list-group">
                                        <?php foreach ($derniers_messages as $conv): ?>
                                            <a href="conversation.php?id=<?= $conv['id'] ?>" class="list-group-item list-group-item-action">
                                                <div class="d-flex w-100 justify-content-between align-items-center">
                                                    <div class="flex-grow-1">
                                                        <h6 class="mb-1">
                                                            <?= htmlspecialchars($conv['prenom'] . ' ' . $conv['nom']) ?>
                                                            <span class="badge bg-secondary ms-2"><?= ucfirst($conv['role']) ?></span>
                                                        </h6>
                                                        <p class="mb-1 text-muted small">
                                                            <?= htmlspecialchars(mb_substr($conv['dernier_message'] ?? 'Aucun message', 0, 50)) ?>
                                                            <?= mb_strlen($conv['dernier_message'] ?? '') > 50 ? '...' : '' ?>
                                                        </p>
                                                        <small class="text-muted">
                                                            <?= date('d/m/Y H:i', strtotime($conv['derniere_message_date'])) ?>
                                                        </small>
                                                    </div>
                                                    <?php if ($conv['messages_non_lus'] > 0): ?>
                                                        <span class="badge bg-primary rounded-pill"><?= $conv['messages_non_lus'] ?></span>
                                                    <?php endif; ?>
                                                </div>
                                            </a>
                                        <?php endforeach; ?>
                                    </div>
                                <?php else: ?>
                                    <div class="text-center py-4">
                                        <i class="bi bi-inbox" style="font-size: 3rem; color: #ccc;"></i>
                                        <p class="text-muted mt-3 mb-0">Aucune conversation</p>
                                        <a href="nouveau-message.php" class="btn btn-primary btn-sm mt-2">
                                            <i class="bi bi-plus-circle"></i> Envoyer un message
                                        </a>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Demandes récentes -->
                <div class="card">
                    <div class="card-header bg-white">
                        <h5 class="mb-0"><i class="bi bi-clock-history"></i> Demandes récentes</h5>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>N° Demande</th>
                                        <th>Objet</th>
                                        <th>Lieu</th>
                                        <th>Date</th>
                                        <th>Montant</th>
                                        <th>Statut</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (count($demandes) > 0): ?>
                                        <?php foreach ($demandes as $demande): ?>
                                            <tr>
                                                <td><strong><?php echo htmlspecialchars($demande['numero_demande']); ?></strong></td>
                                                <td><?php echo htmlspecialchars($demande['objet_mission']); ?></td>
                                                <td><?php echo htmlspecialchars($demande['lieu_deplacement']); ?></td>
                                                <td><?php echo date('d/m/Y', strtotime($demande['date_debut'])); ?></td>
                                                <td><?php echo formatMontant($demande['montant_total']); ?></td>
                                                <td><?php echo getBadgeStatut($demande['statut']); ?></td>
                                                <td>
                                                    <a href="voir-demande.php?id=<?php echo $demande['id']; ?>" class="btn btn-sm btn-outline-primary">
                                                        <i class="bi bi-eye"></i>
                                                    </a>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="7" class="text-center py-4">
                                                <i class="bi bi-inbox" style="font-size: 3rem; color: #ccc;"></i>
                                                <p class="text-muted mt-2">Aucune demande</p>
                                                <a href="nouvelle-demande.php" class="btn btn-primary">
                                                    <i class="bi bi-plus-circle"></i> Créer une demande
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>