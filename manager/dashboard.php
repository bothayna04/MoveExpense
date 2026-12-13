<?php
session_start();
require_once '../config/database.php';
require_once '../config/session.php';
require_once '../includes/messagerie.php';
require_once '../includes/notifications.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'manager') {
    header('Location: ../login.php');
    exit;
}

$database = new Database();
$db = $database->getConnection();
$user_id = $_SESSION['user_id'];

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
    SUM(CASE WHEN statut = 'validee_manager' THEN 1 ELSE 0 END) as validees,
    SUM(CASE WHEN statut = 'rejetee_manager' THEN 1 ELSE 0 END) as rejetees,
    SUM(CASE WHEN statut IN ('validee_manager', 'validee_admin', 'remboursee') THEN montant_total ELSE 0 END) as montant_valide
FROM demandes_frais 
WHERE manager_id = :manager_id";

$stmt = $db->prepare($stats_query);
$stmt->execute([':manager_id' => $user_id]);
$stats = $stmt->fetch();

// Demandes en attente
$demandes_query = "SELECT df.*, u.nom, u.prenom 
                   FROM demandes_frais df
                   JOIN users u ON df.user_id = u.id
                   WHERE df.manager_id = :manager_id AND df.statut = 'soumise'
                   ORDER BY df.date_soumission DESC
                   LIMIT 10";

$stmt = $db->prepare($demandes_query);
$stmt->execute([':manager_id' => $user_id]);
$demandes = $stmt->fetchAll();

// Liste des employés de l'équipe
$equipe_query = "SELECT COUNT(*) as nb_employes FROM users WHERE manager_id = :manager_id AND statut = 'actif'";
$stmt = $db->prepare($equipe_query);
$stmt->execute([':manager_id' => $user_id]);
$equipe = $stmt->fetch();

// Détails des employés de l'équipe
$employes_query = "SELECT 
                    u.id,
                    u.nom,
                    u.prenom,
                    u.email,
                    u.statut,
                    COUNT(df.id) as nb_demandes,
                    SUM(CASE WHEN df.statut = 'soumise' THEN 1 ELSE 0 END) as demandes_en_attente
                  FROM users u
                  LEFT JOIN demandes_frais df ON u.id = df.user_id
                  WHERE u.manager_id = :manager_id AND u.statut = 'actif'
                  GROUP BY u.id, u.nom, u.prenom, u.email, u.statut
                  ORDER BY u.nom, u.prenom";
$stmt = $db->prepare($employes_query);
$stmt->execute([':manager_id' => $user_id]);
$employes = $stmt->fetchAll();

function formatMontant($montant) {
    return number_format($montant, 2, ',', ' ') . ' €';
}

function getBadgeStatut($statut) {
    $badges = [
        'soumise' => '<span class="badge bg-info">En attente</span>',
        'validee_manager' => '<span class="badge bg-primary">Validée</span>',
        'rejetee_manager' => '<span class="badge bg-danger">Rejetée</span>'
    ];
    return $badges[$statut] ?? '<span class="badge bg-secondary">' . $statut . '</span>';
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Manager</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        .sidebar {
            min-height: 100vh;
            background: linear-gradient(180deg, #2ecc71 0%, #27ae60 100%);
        }
        .stat-card {
            border-left: 4px solid #2ecc71;
            transition: transform 0.2s;
        }
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
        }
        .nav-link.text-white:hover {
            background: rgba(255,255,255,0.2);
            border-radius: 5px;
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
<body class="manager-page">
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <nav class="col-md-2 d-md-block sidebar text-white p-3">
                <div class="text-center mb-4">
                    <i class="bi bi-person-check" style="font-size: 3rem;"></i>
                    <h5 class="mt-2">Manager</h5>
                </div>
                <hr class="bg-white">
                <ul class="nav flex-column">
                    <li class="nav-item mb-2">
                        <a class="nav-link text-white active" href="dashboard.php">
                            <i class="bi bi-speedometer2"></i> Tableau de bord
                        </a>
                    </li>
                    <li class="nav-item mb-2">
                        <a class="nav-link text-white" href="demandes-equipe.php">
                            <i class="bi bi-list-check"></i> Demandes à valider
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
                        <i class="bi bi-person-circle"></i> <?php echo $_SESSION['prenom'] . ' ' . $_SESSION['nom']; ?>
                    </a>
                    <ul class="dropdown-menu">
                        <li><a class="dropdown-item" href="../auth/logout.php"><i class="bi bi-box-arrow-right"></i> Déconnexion</a></li>
                    </ul>
                </div>
            </nav>
            
            <!-- Main Content -->
            <main class="col-md-10 ms-sm-auto px-md-4 py-4">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div>
                        <h2><i class="bi bi-speedometer2"></i> Tableau de bord Manager</h2>
                        <p class="text-muted mb-0">Bienvenue, gérez les demandes de votre équipe</p>
                    </div>
                </div>
                
                <?php if (isset($_SESSION['success'])): ?>
                    <div class="alert alert-success alert-dismissible fade show">
                        <i class="bi bi-check-circle"></i> <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>
                
                <!-- Statistiques -->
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
                                        <p class="text-muted mb-1">Rejetées</p>
                                        <h3 class="mb-0 text-danger"><?php echo $stats['rejetees']; ?></h3>
                                    </div>
                                    <div class="text-danger">
                                        <i class="bi bi-x-circle" style="font-size: 2rem;"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="row mb-4">
                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-body">
                                <h6 class="text-muted">Montant total validé</h6>
                                <h3 class="text-success"><?php echo formatMontant($stats['montant_valide']); ?></h3>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-body">
                                <h6 class="text-muted">Employés dans l'équipe</h6>
                                <h3 class="text-primary"><?php echo $equipe['nb_employes']; ?></h3>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Demandes en attente -->
                <div class="card">
                    <div class="card-header bg-white d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">
                            <i class="bi bi-clock-history"></i> Demandes en attente de validation
                        </h5>
                        <a href="demandes-equipe.php" class="btn btn-sm btn-primary">
                            Voir toutes les demandes
                        </a>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>Date</th>
                                        <th>N° Demande</th>
                                        <th>Employé</th>
                                        <th>Objet</th>
                                        <th>Montant</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (count($demandes) > 0): ?>
                                        <?php foreach ($demandes as $demande): ?>
                                            <tr>
                                                <td><?php echo date('d/m/Y', strtotime($demande['date_soumission'])); ?></td>
                                                <td><strong><?php echo htmlspecialchars($demande['numero_demande']); ?></strong></td>
                                                <td>
                                                    <i class="bi bi-person"></i>
                                                    <?php echo htmlspecialchars($demande['prenom'] . ' ' . $demande['nom']); ?>
                                                </td>
                                                <td><?php echo htmlspecialchars($demande['objet_mission']); ?></td>
                                                <td><strong><?php echo formatMontant($demande['montant_total']); ?></strong></td>
                                                <td>
                                                    <a href="valider-demande.php?id=<?php echo $demande['id']; ?>" 
                                                       class="btn btn-sm btn-primary">
                                                        <i class="bi bi-eye"></i> Traiter
                                                    </a>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="6" class="text-center py-5">
                                                <i class="bi bi-inbox" style="font-size: 3rem; color: #ccc;"></i>
                                                <p class="text-muted mt-3 mb-0">Aucune demande en attente de validation</p>
                                            </td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                    <?php if (count($demandes) > 0): ?>
                    <div class="card-footer bg-light text-center">
                        <a href="demandes-equipe.php" class="text-decoration-none">
                            Voir toutes les demandes <i class="bi bi-arrow-right"></i>
                        </a>
                    </div>
                    <?php endif; ?>
                </div>
                
                <!-- Liste des employés -->
                <div class="card mb-4">
                    <div class="card-header bg-white d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">
                            <i class="bi bi-people"></i> Mes employés (<?php echo count($employes); ?>)
                        </h5>
                    </div>
                    <div class="card-body p-0">
                        <?php if (count($employes) > 0): ?>
                            <div class="table-responsive">
                                <table class="table table-hover mb-0">
                                    <thead class="table-light">
                                        <tr>
                                            <th>Nom</th>
                                            <th>Prénom</th>
                                            <th>Email</th>
                                            <th>Total demandes</th>
                                            <th>En attente</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($employes as $employe): ?>
                                            <tr>
                                                <td><strong><?php echo htmlspecialchars($employe['nom']); ?></strong></td>
                                                <td><?php echo htmlspecialchars($employe['prenom']); ?></td>
                                                <td>
                                                    <i class="bi bi-envelope"></i>
                                                    <?php echo htmlspecialchars($employe['email']); ?>
                                                </td>
                                                <td>
                                                    <span class="badge bg-info"><?php echo $employe['nb_demandes']; ?></span>
                                                </td>
                                                <td>
                                                    <?php if ($employe['demandes_en_attente'] > 0): ?>
                                                        <span class="badge bg-warning"><?php echo $employe['demandes_en_attente']; ?></span>
                                                    <?php else: ?>
                                                        <span class="text-muted">0</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <a href="messagerie.php?user_id=<?php echo $employe['id']; ?>" 
                                                       class="btn btn-sm btn-outline-success" 
                                                       title="Envoyer un message">
                                                        <i class="bi bi-envelope"></i>
                                                    </a>
                                                    <a href="demandes-equipe.php?user_id=<?php echo $employe['id']; ?>" 
                                                       class="btn btn-sm btn-outline-primary" 
                                                       title="Voir les demandes">
                                                        <i class="bi bi-list-ul"></i>
                                                    </a>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <div class="text-center py-5">
                                <i class="bi bi-people" style="font-size: 3rem; color: #ccc;"></i>
                                <p class="text-muted mt-3 mb-0">Aucun employé assigné à votre équipe</p>
                            </div>
                        <?php endif; ?>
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
                        <a href="notifications/voir.php" class="btn btn-sm btn-success">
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
                
                <!-- Widget Messagerie -->
                <div class="row mb-4 mt-4">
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
                                    <a href="nouveau-message.php" class="btn btn-sm btn-outline-success me-2">
                                        <i class="bi bi-plus-circle"></i> Nouveau message
                                    </a>
                                    <a href="messagerie.php" class="btn btn-sm btn-success">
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
                                                        <span class="badge bg-success rounded-pill"><?= $conv['messages_non_lus'] ?></span>
                                                    <?php endif; ?>
                                                </div>
                                            </a>
                                        <?php endforeach; ?>
                                    </div>
                                <?php else: ?>
                                    <div class="text-center py-4">
                                        <i class="bi bi-inbox" style="font-size: 3rem; color: #ccc;"></i>
                                        <p class="text-muted mt-3 mb-0">Aucune conversation</p>
                                        <a href="nouveau-message.php" class="btn btn-success btn-sm mt-2">
                                            <i class="bi bi-plus-circle"></i> Envoyer un message
                                        </a>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>