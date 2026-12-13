<?php
session_start();
require_once '../config/database.php';
require_once '../includes/sidebar_counts.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'employe') {
    header('Location: ../login.php');
    exit;
}

$database = new Database();
$db = $database->getConnection();
$user_id = $_SESSION['user_id'];

// Filtres
$annee = $_GET['annee'] ?? date('Y');
$mois = $_GET['mois'] ?? '';

// Récupérer les années disponibles
$query_annees = "SELECT DISTINCT YEAR(date_creation) as annee FROM demandes_frais WHERE user_id = :user_id ORDER BY annee DESC";
$stmt = $db->prepare($query_annees);
$stmt->execute([':user_id' => $user_id]);
$annees = $stmt->fetchAll();

// Construction de la requête
$query = "SELECT * FROM demandes_frais WHERE user_id = :user_id";
$params = [':user_id' => $user_id];

if ($annee) {
    $query .= " AND YEAR(date_creation) = :annee";
    $params[':annee'] = $annee;
}

if ($mois) {
    $query .= " AND MONTH(date_creation) = :mois";
    $params[':mois'] = $mois;
}

$query .= " ORDER BY date_creation DESC";

$stmt = $db->prepare($query);
$stmt->execute($params);
$demandes = $stmt->fetchAll();
$remboursements = array_filter($demandes, function($demande) {
    return in_array($demande['statut'], ['validee_admin', 'remboursee']);
});

// Statistiques de la période
$total_demandes = count($demandes);
$total_montant = array_sum(array_column($demandes, 'montant_total'));
$total_rembourse = array_sum(array_map(function($d) {
    return $d['statut'] == 'remboursee' ? $d['montant_total'] : 0;
}, $demandes));

function getBadgeStatut($statut) {
    $badges = [
        'brouillon' => '<span class="badge bg-secondary">Brouillon</span>',
        'soumise' => '<span class="badge bg-info">En attente</span>',
        'validee_manager' => '<span class="badge bg-primary">Validée Manager</span>',
        'rejetee_manager' => '<span class="badge bg-danger">Rejetée Manager</span>',
        'validee_admin' => '<span class="badge bg-success">Validée Admin</span>',
        'rejetee_admin' => '<span class="badge bg-danger">Rejetée Admin</span>',
        'remboursee' => '<span class="badge bg-success">Remboursée</span>'
    ];
    return $badges[$statut] ?? '<span class="badge bg-secondary">' . $statut . '</span>';
}

function formatMontant($montant) {
    return number_format($montant, 2, ',', ' ') . ' €';
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Historique</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        .sidebar {
            min-height: 100vh;
            background: linear-gradient(180deg, #667eea 0%, #764ba2 100%);
        }
        .stat-card {
            border-left: 4px solid #667eea;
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
            <nav class="col-md-2 d-md-block sidebar text-white p-3">
                <div class="text-center mb-4">
                    <i class="bi bi-receipt-cutoff" style="font-size: 3rem;"></i>
                    <h5 class="mt-2">Gestion Frais</h5>
                </div>
                <hr class="bg-white">
                <ul class="nav flex-column">
                    <li class="nav-item mb-2">
                        <a class="nav-link text-white" href="dashboard.php">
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
                        <a class="nav-link text-white active bg-white bg-opacity-25 rounded" href="historique.php">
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
            
            <main class="col-md-10 ms-sm-auto px-md-4 py-4">
                <h2><i class="bi bi-clock-history"></i> Historique des demandes</h2>
                <p class="text-muted">Consultez toutes vos demandes de frais passées</p>
                
                <!-- Filtres -->
                <div class="card mb-4">
                    <div class="card-body">
                        <form method="GET" action="" class="row g-3">
                            <div class="col-md-3">
                                <label class="form-label">Année</label>
                                <select class="form-select" name="annee">
                                    <option value="">Toutes les années</option>
                                    <?php foreach ($annees as $a): ?>
                                        <option value="<?php echo $a['annee']; ?>" <?php echo $annee == $a['annee'] ? 'selected' : ''; ?>>
                                            <?php echo $a['annee']; ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Mois</label>
                                <select class="form-select" name="mois">
                                    <option value="">Tous les mois</option>
                                    <?php 
                                    $mois_fr = ['Janvier', 'Février', 'Mars', 'Avril', 'Mai', 'Juin', 
                                                'Juillet', 'Août', 'Septembre', 'Octobre', 'Novembre', 'Décembre'];
                                    for ($i = 1; $i <= 12; $i++): 
                                    ?>
                                        <option value="<?php echo $i; ?>" <?php echo $mois == $i ? 'selected' : ''; ?>>
                                            <?php echo $mois_fr[$i-1]; ?>
                                        </option>
                                    <?php endfor; ?>
                                </select>
                            </div>
                            <div class="col-md-3 d-flex align-items-end">
                                <button type="submit" class="btn btn-primary me-2">
                                    <i class="bi bi-search"></i> Filtrer
                                </button>
                                <a href="historique.php" class="btn btn-secondary">
                                    <i class="bi bi-x"></i>
                                </a>
                            </div>
                        </form>
                    </div>
                </div>
                
                <!-- Statistiques période -->
                <div class="row mb-4">
                    <div class="col-md-4">
                        <div class="card stat-card">
                            <div class="card-body">
                                <h6 class="text-muted">Nombre de demandes</h6>
                                <h3><?php echo $total_demandes; ?></h3>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card stat-card">
                            <div class="card-body">
                                <h6 class="text-muted">Montant total</h6>
                                <h3 class="text-primary"><?php echo formatMontant($total_montant); ?></h3>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card stat-card">
                            <div class="card-body">
                                <h6 class="text-muted">Montant remboursé</h6>
                                <h3 class="text-success"><?php echo formatMontant($total_rembourse); ?></h3>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Historique des remboursements -->
                <div class="card mb-4">
                    <div class="card-header bg-success text-white d-flex justify-content-between align-items-center">
                        <h5 class="mb-0"><i class="bi bi-cash-coin"></i> Historique des remboursements</h5>
                        <span class="badge bg-light text-success">
                            <?php echo count($remboursements); ?> demande(s)
                        </span>
                    </div>
                    <div class="card-body p-0">
                        <?php if (count($remboursements) > 0): ?>
                            <div class="table-responsive">
                                <table class="table table-striped mb-0">
                                    <thead class="table-light">
                                        <tr>
                                            <th>Date</th>
                                            <th>N° Demande</th>
                                            <th>Objet</th>
                                            <th>Montant</th>
                                            <th>Statut</th>
                                            <th>Détails</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($remboursements as $remboursement): ?>
                                            <?php
                                                $dateRef = $remboursement['date_remboursement'] ?: $remboursement['date_validation_admin'];
                                                $libelleDate = $remboursement['date_remboursement'] ? 'Remboursé le ' : 'Validé le ';
                                            ?>
                                            <tr>
                                                <td>
                                                    <?php echo $dateRef ? $libelleDate . date('d/m/Y', strtotime($dateRef)) : '-'; ?>
                                                </td>
                                                <td><strong><?php echo htmlspecialchars($remboursement['numero_demande']); ?></strong></td>
                                                <td><?php echo htmlspecialchars($remboursement['objet_mission']); ?></td>
                                                <td><strong><?php echo formatMontant($remboursement['montant_total']); ?></strong></td>
                                                <td><?php echo getBadgeStatut($remboursement['statut']); ?></td>
                                                <td class="text-muted">
                                                    <?php if ($remboursement['commentaire_admin']): ?>
                                                        <small><i class="bi bi-chat-left-text"></i> <?php echo htmlspecialchars($remboursement['commentaire_admin']); ?></small>
                                                    <?php else: ?>
                                                        <small>-</small>
                                                    <?php endif; ?>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <div class="p-4 text-center text-muted">
                                <i class="bi bi-inbox" style="font-size: 2rem;"></i>
                                <p class="mb-0 mt-2">Aucun remboursement enregistré sur la période sélectionnée.</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Liste -->
                <div class="card">
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>Date</th>
                                        <th>N° Demande</th>
                                        <th>Objet</th>
                                        <th>Lieu</th>
                                        <th>Montant</th>
                                        <th>Statut</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (count($demandes) > 0): ?>
                                        <?php foreach ($demandes as $demande): ?>
                                            <tr>
                                                <td><?php echo date('d/m/Y', strtotime($demande['date_creation'])); ?></td>
                                                <td><strong><?php echo htmlspecialchars($demande['numero_demande']); ?></strong></td>
                                                <td><?php echo htmlspecialchars($demande['objet_mission']); ?></td>
                                                <td><?php echo htmlspecialchars($demande['lieu_deplacement']); ?></td>
                                                <td><strong><?php echo formatMontant($demande['montant_total']); ?></strong></td>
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
                                            <td colspan="7" class="text-center py-5">
                                                <i class="bi bi-inbox" style="font-size: 3rem; color: #ccc;"></i>
                                                <p class="text-muted mt-3">Aucune demande trouvée pour cette période</p>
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