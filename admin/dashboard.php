<?php
session_start();
require_once '../config/database.php';
require_once '../config/session.php';
require_once '../includes/charts_data.php';
require_once '../includes/messagerie.php';
require_once '../includes/notifications.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header('Location: ../auth/login.php');
    exit;
}

$database = new Database();
$db = $database->getConnection();
$user_id = $_SESSION['user_id'];

// Notifications
$notifications_non_lues = countUnreadNotifications($user_id);
$dernieres_notifications = getUnreadNotifications($user_id, 5);

// Statistiques messagerie
$messages_non_lus = countMessagesNonLus($user_id);
$conversations = getConversations($user_id);
$derniers_messages = array_slice($conversations, 0, 3); // 3 dernières conversations

// Statistiques globales
$stats_query = "SELECT 
    COUNT(*) as total_demandes,
    SUM(CASE WHEN statut = 'validee_manager' THEN 1 ELSE 0 END) as en_attente,
    SUM(CASE WHEN statut = 'validee_admin' THEN 1 ELSE 0 END) as validees,
    SUM(CASE WHEN statut = 'remboursee' THEN 1 ELSE 0 END) as remboursees,
    SUM(CASE WHEN statut = 'remboursee' THEN montant_total ELSE 0 END) as total_rembourse,
    SUM(CASE WHEN statut IN ('validee_manager', 'validee_admin') THEN montant_total ELSE 0 END) as total_en_attente
FROM demandes_frais";

$stmt = $db->prepare($stats_query);
$stmt->execute();
$stats = $stmt->fetch();

// Compter les utilisateurs
$query_users = "SELECT COUNT(*) as total FROM users WHERE statut = 'actif'";
$stmt = $db->prepare($query_users);
$stmt->execute();
$nb_users = $stmt->fetch()['total'];

// Demandes validées par manager en attente d'admin
$demandes_query = "SELECT df.*, u.nom, u.prenom, m.nom as manager_nom, m.prenom as manager_prenom
                   FROM demandes_frais df
                   JOIN users u ON df.user_id = u.id
                   LEFT JOIN users m ON df.manager_id = m.id
                   WHERE df.statut = 'validee_manager'
                   ORDER BY df.date_validation_manager DESC
                   LIMIT 10";

$stmt = $db->prepare($demandes_query);
$stmt->execute();
$demandes = $stmt->fetchAll();

// Données pour les graphiques
$statutsData = getStatutsChartData($db);
$depensesMois = getDepensesParMois($db, 6);
$depensesCategorie = getDepensesParCategorie($db);
$depensesEmploye = getDepensesParEmploye($db, 10);
$typesFraisFrequents = getTypesFraisFrequents($db, 10);
$depensesDepartement = getDepensesParDepartement($db);
$evolution6Mois = getEvolution6Mois($db);

function formatMontant($montant) {
    return number_format($montant, 2, ',', ' ') . ' €';
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Admin - Analytique</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
    <style>
        .sidebar {
            min-height: 100vh;
            background: linear-gradient(180deg, #e74c3c 0%, #c0392b 100%);
        }
        .stat-card {
            border-left: 4px solid #e74c3c;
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
        .chart-container {
            position: relative;
            height: 300px;
            margin-bottom: 20px;
        }
        .chart-container-large {
            position: relative;
            height: 400px;
            margin-bottom: 20px;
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
                        <a class="nav-link text-white active" href="dashboard.php">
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
                        <h2><i class="bi bi-speedometer2"></i> Tableau de bord Administrateur</h2>
                        <p class="text-muted mb-0">Vue d'ensemble analytique du système</p>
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
                                        <p class="text-muted mb-1">À valider</p>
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
                                        <p class="text-muted mb-1">Remboursées</p>
                                        <h3 class="mb-0 text-info"><?php echo $stats['remboursees']; ?></h3>
                                    </div>
                                    <div class="text-info">
                                        <i class="bi bi-cash-coin" style="font-size: 2rem;"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="row mb-4">
                    <div class="col-md-4">
                        <div class="card">
                            <div class="card-body">
                                <h6 class="text-muted">Montant remboursé</h6>
                                <h3 class="text-success"><?php echo formatMontant($stats['total_rembourse']); ?></h3>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card">
                            <div class="card-body">
                                <h6 class="text-muted">Montant en attente</h6>
                                <h3 class="text-warning"><?php echo formatMontant($stats['total_en_attente']); ?></h3>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card">
                            <div class="card-body">
                                <h6 class="text-muted">Utilisateurs actifs</h6>
                                <h3 class="text-primary"><?php echo $nb_users; ?></h3>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Graphiques -->
                <div class="row mb-4">
                    <!-- Graphique 1: Répartition par statut (Camembert) -->
                    <div class="col-md-6 mb-4">
                        <div class="card">
                            <div class="card-header bg-primary text-white">
                                <h5 class="mb-0"><i class="bi bi-pie-chart"></i> Répartition des demandes par statut</h5>
                            </div>
                            <div class="card-body">
                                <div class="chart-container">
                                    <canvas id="chartStatuts"></canvas>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Graphique 2: Dépenses par mois (Ligne) -->
                    <div class="col-md-6 mb-4">
                        <div class="card">
                            <div class="card-header bg-success text-white">
                                <h5 class="mb-0"><i class="bi bi-graph-up"></i> Évolution des dépenses (6 derniers mois)</h5>
                            </div>
                            <div class="card-body">
                                <div class="chart-container">
                                    <canvas id="chartDepensesMois"></canvas>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row mb-4">
                    <!-- Graphique 3: Dépenses par catégorie (Barres horizontales) -->
                    <div class="col-md-6 mb-4">
                        <div class="card">
                            <div class="card-header bg-info text-white">
                                <h5 class="mb-0"><i class="bi bi-bar-chart"></i> Dépenses par catégorie</h5>
                            </div>
                            <div class="card-body">
                                <div class="chart-container-large">
                                    <canvas id="chartDepensesCategorie"></canvas>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Graphique 4: Dépenses par employé (Barres) -->
                    <div class="col-md-6 mb-4">
                        <div class="card">
                            <div class="card-header bg-warning text-white">
                                <h5 class="mb-0"><i class="bi bi-people"></i> Top 10 des dépenses par employé</h5>
                            </div>
                            <div class="card-body">
                                <div class="chart-container-large">
                                    <canvas id="chartDepensesEmploye"></canvas>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row mb-4">
                    <!-- Graphique 5: Types de frais les plus fréquents -->
                    <div class="col-md-6 mb-4">
                        <div class="card">
                            <div class="card-header bg-danger text-white">
                                <h5 class="mb-0"><i class="bi bi-list-check"></i> Types de frais les plus fréquents</h5>
                            </div>
                            <div class="card-body">
                                <div class="chart-container-large">
                                    <canvas id="chartTypesFrais"></canvas>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Graphique 6: Dépenses par département/manager -->
                    <div class="col-md-6 mb-4">
                        <div class="card">
                            <div class="card-header bg-secondary text-white">
                                <h5 class="mb-0"><i class="bi bi-building"></i> Dépenses par département (Manager)</h5>
                            </div>
                            <div class="card-body">
                                <div class="chart-container-large">
                                    <canvas id="chartDepartement"></canvas>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Demandes en attente -->
                <div class="card">
                    <div class="card-header bg-white d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">
                            <i class="bi bi-clock-history"></i> Demandes validées par les managers (en attente de validation finale)
                        </h5>
                        <a href="demandes.php" class="btn btn-sm btn-primary">
                            Voir toutes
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
                                        <th>Manager</th>
                                        <th>Objet</th>
                                        <th>Montant</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (count($demandes) > 0): ?>
                                        <?php foreach ($demandes as $demande): ?>
                                            <tr>
                                                <td><?php echo date('d/m/Y', strtotime($demande['date_validation_manager'])); ?></td>
                                                <td><strong><?php echo htmlspecialchars($demande['numero_demande']); ?></strong></td>
                                                <td>
                                                    <i class="bi bi-person"></i>
                                                    <?php echo htmlspecialchars($demande['prenom'] . ' ' . $demande['nom']); ?>
                                                </td>
                                                <td>
                                                    <i class="bi bi-person-check"></i>
                                                    <?php echo htmlspecialchars($demande['manager_prenom'] . ' ' . $demande['manager_nom']); ?>
                                                </td>
                                                <td><?php echo htmlspecialchars($demande['objet_mission']); ?></td>
                                                <td><strong><?php echo formatMontant($demande['montant_total']); ?></strong></td>
                                                <td>
                                                    <a href="traiter-demande.php?id=<?php echo $demande['id']; ?>" 
                                                       class="btn btn-sm btn-primary">
                                                        <i class="bi bi-eye"></i> Traiter
                                                    </a>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="7" class="text-center py-5">
                                                <i class="bi bi-inbox" style="font-size: 3rem; color: #ccc;"></i>
                                                <p class="text-muted mt-3 mb-0">Aucune demande en attente</p>
                                            </td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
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
                                    <a href="nouveau-message.php" class="btn btn-sm btn-outline-danger me-2">
                                        <i class="bi bi-plus-circle"></i> Nouveau message
                                    </a>
                                    <a href="messagerie.php" class="btn btn-sm btn-danger">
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
                                                        <span class="badge bg-danger rounded-pill"><?= $conv['messages_non_lus'] ?></span>
                                                    <?php endif; ?>
                                                </div>
                                            </a>
                                        <?php endforeach; ?>
                                    </div>
                                <?php else: ?>
                                    <div class="text-center py-4">
                                        <i class="bi bi-inbox" style="font-size: 3rem; color: #ccc;"></i>
                                        <p class="text-muted mt-3 mb-0">Aucune conversation</p>
                                        <a href="nouveau-message.php" class="btn btn-danger btn-sm mt-2">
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
    <script>
        // Données PHP vers JavaScript
        const statutsData = <?php echo json_encode($statutsData); ?>;
        const depensesMois = <?php echo json_encode($depensesMois); ?>;
        const depensesCategorie = <?php echo json_encode($depensesCategorie); ?>;
        const depensesEmploye = <?php echo json_encode($depensesEmploye); ?>;
        const typesFraisFrequents = <?php echo json_encode($typesFraisFrequents); ?>;
        const depensesDepartement = <?php echo json_encode($depensesDepartement); ?>;

        // Fonction pour obtenir les couleurs
        function getColor(index) {
            const colors = [
                '#667eea', '#764ba2', '#f093fb', '#4facfe', '#00f2fe',
                '#43e97b', '#fa709a', '#fee140', '#30cfd0', '#330867'
            ];
            return colors[index % colors.length];
        }

        // Graphique 1: Répartition par statut (Camembert)
        const ctxStatuts = document.getElementById('chartStatuts');
        if (ctxStatuts) {
            const labels = statutsData.map(item => {
                const labelsMap = {
                    'brouillon': 'Brouillon',
                    'soumise': 'Soumise',
                    'validee_manager': 'Validée Manager',
                    'rejetee_manager': 'Rejetée Manager',
                    'validee_admin': 'Validée Admin',
                    'rejetee_admin': 'Rejetée Admin',
                    'remboursee': 'Remboursée'
                };
                return labelsMap[item.statut] || item.statut;
            });
            const data = statutsData.map(item => item.count);
            const colors = statutsData.map((_, i) => getColor(i));

            new Chart(ctxStatuts, {
                type: 'doughnut',
                data: {
                    labels: labels,
                    datasets: [{
                        data: data,
                        backgroundColor: colors,
                        borderWidth: 2,
                        borderColor: '#fff'
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'bottom'
                        },
                        tooltip: {
                            callbacks: {
                                label: function(context) {
                                    const label = context.label || '';
                                    const value = context.parsed || 0;
                                    const total = context.dataset.data.reduce((a, b) => a + b, 0);
                                    const percentage = ((value / total) * 100).toFixed(1);
                                    return label + ': ' + value + ' (' + percentage + '%)';
                                }
                            }
                        }
                    }
                }
            });
        }

        // Graphique 2: Dépenses par mois (Ligne)
        const ctxDepensesMois = document.getElementById('chartDepensesMois');
        if (ctxDepensesMois) {
            const labels = depensesMois.map(item => item.mois_format || item.mois).reverse();
            const montants = depensesMois.map(item => parseFloat(item.montant_total || 0)).reverse();
            const nbDemandes = depensesMois.map(item => parseInt(item.nb_demandes || 0)).reverse();

            new Chart(ctxDepensesMois, {
                type: 'line',
                data: {
                    labels: labels,
                    datasets: [
                        {
                            label: 'Montant total (€)',
                            data: montants,
                            borderColor: '#667eea',
                            backgroundColor: 'rgba(102, 126, 234, 0.1)',
                            tension: 0.4,
                            yAxisID: 'y'
                        },
                        {
                            label: 'Nombre de demandes',
                            data: nbDemandes,
                            borderColor: '#f093fb',
                            backgroundColor: 'rgba(240, 147, 251, 0.1)',
                            tension: 0.4,
                            yAxisID: 'y1'
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    interaction: {
                        mode: 'index',
                        intersect: false
                    },
                    scales: {
                        y: {
                            type: 'linear',
                            display: true,
                            position: 'left',
                            title: {
                                display: true,
                                text: 'Montant (€)'
                            }
                        },
                        y1: {
                            type: 'linear',
                            display: true,
                            position: 'right',
                            title: {
                                display: true,
                                text: 'Nombre de demandes'
                            },
                            grid: {
                                drawOnChartArea: false
                            }
                        }
                    },
                    plugins: {
                        legend: {
                            position: 'top'
                        },
                        tooltip: {
                            callbacks: {
                                label: function(context) {
                                    if (context.datasetIndex === 0) {
                                        return 'Montant: ' + parseFloat(context.parsed.y).toLocaleString('fr-FR', {
                                            minimumFractionDigits: 2,
                                            maximumFractionDigits: 2
                                        }) + ' €';
                                    } else {
                                        return 'Demandes: ' + context.parsed.y;
                                    }
                                }
                            }
                        }
                    }
                }
            });
        }

        // Graphique 3: Dépenses par catégorie (Barres horizontales)
        const ctxDepensesCategorie = document.getElementById('chartDepensesCategorie');
        if (ctxDepensesCategorie) {
            const labels = depensesCategorie.map(item => item.categorie || 'Non catégorisé');
            const montants = depensesCategorie.map(item => parseFloat(item.montant_total || 0));
            const colors = depensesCategorie.map((_, i) => getColor(i));

            new Chart(ctxDepensesCategorie, {
                type: 'bar',
                data: {
                    labels: labels,
                    datasets: [{
                        label: 'Montant total (€)',
                        data: montants,
                        backgroundColor: colors,
                        borderColor: colors.map(c => c.replace('0.8', '1')),
                        borderWidth: 1
                    }]
                },
                options: {
                    indexAxis: 'y',
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            display: false
                        },
                        tooltip: {
                            callbacks: {
                                label: function(context) {
                                    return 'Montant: ' + parseFloat(context.parsed.x).toLocaleString('fr-FR', {
                                        minimumFractionDigits: 2,
                                        maximumFractionDigits: 2
                                    }) + ' €';
                                }
                            }
                        }
                    },
                    scales: {
                        x: {
                            beginAtZero: true,
                            title: {
                                display: true,
                                text: 'Montant (€)'
                            }
                        }
                    }
                }
            });
        }

        // Graphique 4: Dépenses par employé (Barres)
        const ctxDepensesEmploye = document.getElementById('chartDepensesEmploye');
        if (ctxDepensesEmploye) {
            const labels = depensesEmploye.map(item => (item.prenom || '') + ' ' + (item.nom || ''));
            const montants = depensesEmploye.map(item => parseFloat(item.montant_total || 0));
            const nbDemandes = depensesEmploye.map(item => parseInt(item.nb_demandes || 0));
            const colors = depensesEmploye.map((_, i) => getColor(i));

            new Chart(ctxDepensesEmploye, {
                type: 'bar',
                data: {
                    labels: labels,
                    datasets: [{
                        label: 'Montant total (€)',
                        data: montants,
                        backgroundColor: colors.map(c => c + '80'),
                        borderColor: colors,
                        borderWidth: 2
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            display: false
                        },
                        tooltip: {
                            callbacks: {
                                afterLabel: function(context) {
                                    const index = context.dataIndex;
                                    return 'Nombre de demandes: ' + nbDemandes[index];
                                },
                                label: function(context) {
                                    return 'Montant: ' + parseFloat(context.parsed.y).toLocaleString('fr-FR', {
                                        minimumFractionDigits: 2,
                                        maximumFractionDigits: 2
                                    }) + ' €';
                                }
                            }
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            title: {
                                display: true,
                                text: 'Montant (€)'
                            }
                        },
                        x: {
                            ticks: {
                                maxRotation: 45,
                                minRotation: 45
                            }
                        }
                    }
                }
            });
        }

        // Graphique 5: Types de frais les plus fréquents
        const ctxTypesFrais = document.getElementById('chartTypesFrais');
        if (ctxTypesFrais) {
            const labels = typesFraisFrequents.map(item => {
                const desc = item.description || 'Non spécifié';
                return desc.length > 30 ? desc.substring(0, 30) + '...' : desc;
            });
            const frequences = typesFraisFrequents.map(item => parseInt(item.frequence || 0));
            const montants = typesFraisFrequents.map(item => parseFloat(item.montant_total || 0));
            const colors = typesFraisFrequents.map((_, i) => getColor(i));

            new Chart(ctxTypesFrais, {
                type: 'bar',
                data: {
                    labels: labels,
                    datasets: [
                        {
                            label: 'Fréquence',
                            data: frequences,
                            backgroundColor: colors.map(c => c + '60'),
                            borderColor: colors,
                            borderWidth: 2,
                            yAxisID: 'y'
                        },
                        {
                            label: 'Montant total (€)',
                            data: montants,
                            backgroundColor: colors.map(c => c + '40'),
                            borderColor: colors,
                            borderWidth: 2,
                            yAxisID: 'y1'
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    interaction: {
                        mode: 'index',
                        intersect: false
                    },
                    scales: {
                        y: {
                            type: 'linear',
                            display: true,
                            position: 'left',
                            beginAtZero: true,
                            title: {
                                display: true,
                                text: 'Fréquence'
                            }
                        },
                        y1: {
                            type: 'linear',
                            display: true,
                            position: 'right',
                            beginAtZero: true,
                            title: {
                                display: true,
                                text: 'Montant (€)'
                            },
                            grid: {
                                drawOnChartArea: false
                            }
                        },
                        x: {
                            ticks: {
                                maxRotation: 45,
                                minRotation: 45
                            }
                        }
                    },
                    plugins: {
                        legend: {
                            position: 'top'
                        },
                        tooltip: {
                            callbacks: {
                                label: function(context) {
                                    if (context.datasetIndex === 0) {
                                        return 'Fréquence: ' + context.parsed.y + ' fois';
                                    } else {
                                        return 'Montant: ' + parseFloat(context.parsed.y).toLocaleString('fr-FR', {
                                            minimumFractionDigits: 2,
                                            maximumFractionDigits: 2
                                        }) + ' €';
                                    }
                                }
                            }
                        }
                    }
                }
            });
        }

        // Graphique 6: Dépenses par département
        const ctxDepartement = document.getElementById('chartDepartement');
        if (ctxDepartement) {
            const labels = depensesDepartement.map(item => {
                const nom = (item.manager_prenom || '') + ' ' + (item.manager_nom || 'Non assigné');
                return nom.trim() || 'Non assigné';
            });
            const montants = depensesDepartement.map(item => parseFloat(item.montant_total || 0));
            const nbDemandes = depensesDepartement.map(item => parseInt(item.nb_demandes || 0));
            const colors = depensesDepartement.map((_, i) => getColor(i));

            new Chart(ctxDepartement, {
                type: 'bar',
                data: {
                    labels: labels,
                    datasets: [{
                        label: 'Montant total (€)',
                        data: montants,
                        backgroundColor: colors.map(c => c + '80'),
                        borderColor: colors,
                        borderWidth: 2
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            display: false
                        },
                        tooltip: {
                            callbacks: {
                                afterLabel: function(context) {
                                    const index = context.dataIndex;
                                    return 'Nombre de demandes: ' + nbDemandes[index];
                                },
                                label: function(context) {
                                    return 'Montant: ' + parseFloat(context.parsed.y).toLocaleString('fr-FR', {
                                        minimumFractionDigits: 2,
                                        maximumFractionDigits: 2
                                    }) + ' €';
                                }
                            }
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            title: {
                                display: true,
                                text: 'Montant (€)'
                            }
                        },
                        x: {
                            ticks: {
                                maxRotation: 45,
                                minRotation: 45
                            }
                        }
                    }
                }
            });
        }
    </script>
</body>
</html>