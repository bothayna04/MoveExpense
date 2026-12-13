<?php
session_start();
require_once '../config/database.php';
require_once '../includes/sidebar_counts.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'manager') {
    header('Location: ../login.php');
    exit;
}

$database = new Database();
$db = $database->getConnection();
$user_id = $_SESSION['user_id'];

// Filtres
$filtre_statut = $_GET['statut'] ?? 'soumise';
$filtre_employe = $_GET['employe'] ?? '';
$filtre_date_debut = $_GET['date_debut'] ?? '';
$filtre_date_fin = $_GET['date_fin'] ?? '';

// Liste des employés de l'équipe
$query_employes = "SELECT id, nom, prenom FROM users WHERE manager_id = :manager_id AND statut = 'actif' ORDER BY nom, prenom";
$stmt = $db->prepare($query_employes);
$stmt->execute([':manager_id' => $user_id]);
$employes = $stmt->fetchAll();

// Construction de la requête
$query = "SELECT df.*, u.nom, u.prenom 
          FROM demandes_frais df
          JOIN users u ON df.user_id = u.id
          WHERE df.manager_id = :manager_id";
$params = [':manager_id' => $user_id];

if ($filtre_statut) {
    $query .= " AND df.statut = :statut";
    $params[':statut'] = $filtre_statut;
}

if ($filtre_employe) {
    $query .= " AND df.user_id = :employe";
    $params[':employe'] = $filtre_employe;
}

if ($filtre_date_debut) {
    $query .= " AND df.date_soumission >= :date_debut";
    $params[':date_debut'] = $filtre_date_debut;
}

if ($filtre_date_fin) {
    $query .= " AND df.date_soumission <= :date_fin";
    $params[':date_fin'] = $filtre_date_fin . ' 23:59:59';
}

$query .= " ORDER BY df.date_soumission DESC";

$stmt = $db->prepare($query);
$stmt->execute($params);
$demandes = $stmt->fetchAll();

function formatMontant($montant) {
    return number_format($montant, 2, ',', ' ') . ' €';
}

function getBadgeStatut($statut) {
    $badges = [
        'soumise' => '<span class="badge bg-info">En attente</span>',
        'validee_manager' => '<span class="badge bg-success">Validée</span>',
        'rejetee_manager' => '<span class="badge bg-danger">Rejetée</span>',
        'validee_admin' => '<span class="badge bg-primary">Validée Admin</span>',
        'remboursee' => '<span class="badge bg-success">Remboursée</span>'
    ];
    return $badges[$statut] ?? '<span class="badge bg-secondary">' . $statut . '</span>';
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Demandes de l'équipe</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        .sidebar {
            min-height: 100vh;
            background: linear-gradient(180deg, #2ecc71 0%, #27ae60 100%);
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
            <nav class="col-md-2 d-md-block sidebar text-white p-3">
                <div class="text-center mb-4">
                    <i class="bi bi-person-check" style="font-size: 3rem;"></i>
                    <h5 class="mt-2">Manager</h5>
                </div>
                <hr class="bg-white">
                <ul class="nav flex-column">
                    <li class="nav-item mb-2">
                        <a class="nav-link text-white" href="dashboard.php">
                            <i class="bi bi-speedometer2"></i> Tableau de bord
                        </a>
                    </li>
                    <li class="nav-item mb-2">
                        <a class="nav-link text-white active" href="demandes-equipe.php">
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
            
            <main class="col-md-10 ms-sm-auto px-md-4 py-4">
                <h2><i class="bi bi-list-check"></i> Demandes de l'équipe</h2>
                <p class="text-muted">Validez ou rejetez les demandes de frais</p>
                
                <?php if (isset($_SESSION['success'])): ?>
                    <div class="alert alert-success alert-dismissible fade show">
                        <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>
                
                <!-- Filtres -->
                <div class="card mb-4">
                    <div class="card-body">
                        <form method="GET" action="" class="row g-3">
                            <div class="col-md-3">
                                <label class="form-label">Statut</label>
                                <select class="form-select" name="statut">
                                    <option value="">Tous les statuts</option>
                                    <option value="soumise" <?php echo $filtre_statut == 'soumise' ? 'selected' : ''; ?>>En attente</option>
                                    <option value="validee_manager" <?php echo $filtre_statut == 'validee_manager' ? 'selected' : ''; ?>>Validées</option>
                                    <option value="rejetee_manager" <?php echo $filtre_statut == 'rejetee_manager' ? 'selected' : ''; ?>>Rejetées</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Employé</label>
                                <select class="form-select" name="employe">
                                    <option value="">Tous les employés</option>
                                    <?php foreach ($employes as $emp): ?>
                                        <option value="<?php echo $emp['id']; ?>" <?php echo $filtre_employe == $emp['id'] ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($emp['prenom'] . ' ' . $emp['nom']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-2">
                                <label class="form-label">Date début</label>
                                <input type="date" class="form-select" name="date_debut" value="<?php echo $filtre_date_debut; ?>">
                            </div>
                            <div class="col-md-2">
                                <label class="form-label">Date fin</label>
                                <input type="date" class="form-select" name="date_fin" value="<?php echo $filtre_date_fin; ?>">
                            </div>
                            <div class="col-md-2 d-flex align-items-end">
                                <button type="submit" class="btn btn-primary me-2">
                                    <i class="bi bi-search"></i> Filtrer
                                </button>
                                <a href="demandes-equipe.php" class="btn btn-secondary">
                                    <i class="bi bi-x"></i>
                                </a>
                            </div>
                        </form>
                    </div>
                </div>
                
                <!-- Liste des demandes -->
                <div class="card">
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>Date</th>
                                        <th>N° Demande</th>
                                        <th>Employé</th>
                                        <th>Objet</th>
                                        <th>Période</th>
                                        <th>Montant</th>
                                        <th>Statut</th>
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
                                                <td>
                                                    <small>
                                                        <?php echo date('d/m', strtotime($demande['date_debut'])); ?>
                                                        au
                                                        <?php echo date('d/m/Y', strtotime($demande['date_fin'])); ?>
                                                    </small>
                                                </td>
                                                <td><strong><?php echo formatMontant($demande['montant_total']); ?></strong></td>
                                                <td><?php echo getBadgeStatut($demande['statut']); ?></td>
                                                <td>
                                                    <?php if ($demande['statut'] == 'soumise'): ?>
                                                        <a href="valider-demande.php?id=<?php echo $demande['id']; ?>" 
                                                           class="btn btn-sm btn-primary">
                                                            <i class="bi bi-eye"></i> Traiter
                                                        </a>
                                                    <?php else: ?>
                                                        <a href="voir-demande.php?id=<?php echo $demande['id']; ?>" 
                                                           class="btn btn-sm btn-outline-primary">
                                                            <i class="bi bi-eye"></i> Voir
                                                        </a>
                                                    <?php endif; ?>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="8" class="text-center py-5">
                                                <i class="bi bi-inbox" style="font-size: 3rem; color: #ccc;"></i>
                                                <p class="text-muted mt-3 mb-0">Aucune demande trouvée</p>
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