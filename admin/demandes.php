<?php
session_start();
require_once '../config/database.php';
require_once '../includes/sidebar_counts.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header('Location: ../auth/login.php');
    exit;
}

$database = new Database();
$db = $database->getConnection();

// Filtres
$statutFiltre = $_GET['statut'] ?? '';

$where = "WHERE 1=1";
$params = [];

if ($statutFiltre) {
    $where .= " AND df.statut = :statut";
    $params[':statut'] = $statutFiltre;
}

// Récupérer les demandes
$query = "SELECT df.*, u.nom, u.prenom, u.email,
                 m.nom as manager_nom, m.prenom as manager_prenom
          FROM demandes_frais df 
          JOIN users u ON df.user_id = u.id 
          LEFT JOIN users m ON df.manager_id = m.id
          $where 
          ORDER BY df.date_creation DESC";
          
$stmt = $db->prepare($query);
$stmt->execute($params);
$demandes = $stmt->fetchAll();

function formatMontant($montant) {
    return number_format($montant, 2, ',', ' ') . ' €';
}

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
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Toutes les demandes - Administration</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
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
                        <a class="nav-link text-white active" href="demandes.php">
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
                        <h2><i class="bi bi-file-earmark-check"></i> Toutes les demandes</h2>
                        <p class="text-muted mb-0">Gestion de toutes les demandes de frais</p>
                    </div>
                </div>
                
                <?php if (isset($_SESSION['success'])): ?>
                    <div class="alert alert-success alert-dismissible fade show">
                        <i class="bi bi-check-circle"></i> <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>
                
                <?php if (isset($_SESSION['error'])): ?>
                    <div class="alert alert-danger alert-dismissible fade show">
                        <i class="bi bi-exclamation-triangle"></i> <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <!-- Filtres -->
                <div class="card mb-4">
                    <div class="card-header bg-white">
                        <h5 class="mb-0"><i class="bi bi-funnel"></i> Filtres</h5>
                    </div>
                    <div class="card-body">
                        <form method="GET" class="row g-3 align-items-end">
                            <div class="col-md-4">
                                <label class="form-label">Filtrer par statut</label>
                                <select name="statut" class="form-select">
                                    <option value="">Tous les statuts</option>
                                    <option value="brouillon" <?= $statutFiltre === 'brouillon' ? 'selected' : '' ?>>Brouillon</option>
                                    <option value="soumise" <?= $statutFiltre === 'soumise' ? 'selected' : '' ?>>Soumise</option>
                                    <option value="validee_manager" <?= $statutFiltre === 'validee_manager' ? 'selected' : '' ?>>Validée Manager</option>
                                    <option value="rejetee_manager" <?= $statutFiltre === 'rejetee_manager' ? 'selected' : '' ?>>Rejetée Manager</option>
                                    <option value="validee_admin" <?= $statutFiltre === 'validee_admin' ? 'selected' : '' ?>>Validée Admin</option>
                                    <option value="rejetee_admin" <?= $statutFiltre === 'rejetee_admin' ? 'selected' : '' ?>>Rejetée Admin</option>
                                    <option value="remboursee" <?= $statutFiltre === 'remboursee' ? 'selected' : '' ?>>Remboursée</option>
                                </select>
                            </div>
                            <div class="col-md-2">
                                <button type="submit" class="btn btn-primary w-100">
                                    <i class="bi bi-search"></i> Filtrer
                                </button>
                            </div>
                            <div class="col-md-2">
                                <a href="demandes.php" class="btn btn-outline-secondary w-100">
                                    <i class="bi bi-x-circle"></i> Reset
                                </a>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Liste des demandes -->
                <div class="card">
                    <div class="card-header bg-white d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">
                            <i class="bi bi-list-ul"></i> Liste des demandes (<?php echo count($demandes); ?>)
                        </h5>
                    </div>
                    <div class="card-body p-0">
                        <?php if (empty($demandes)): ?>
                            <div class="p-5 text-center text-muted">
                                <i class="bi bi-folder-x" style="font-size: 4rem; color: #ccc;"></i>
                                <p class="mt-3 mb-0">Aucune demande trouvée</p>
                            </div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-hover mb-0">
                                    <thead class="table-light">
                                        <tr>
                                            <th>N° Demande</th>
                                            <th>Employé</th>
                                            <th>Manager</th>
                                            <th>Objet</th>
                                            <th>Lieu</th>
                                            <th>Montant</th>
                                            <th>Statut</th>
                                            <th>Date création</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($demandes as $demande): ?>
                                            <tr>
                                                <td><strong><?php echo htmlspecialchars($demande['numero_demande'] ?? 'DF#' . $demande['id']); ?></strong></td>
                                                <td>
                                                    <i class="bi bi-person"></i>
                                                    <?php echo htmlspecialchars($demande['prenom'] . ' ' . $demande['nom']); ?>
                                                </td>
                                                <td>
                                                    <?php if ($demande['manager_nom']): ?>
                                                        <i class="bi bi-person-check"></i>
                                                        <?php echo htmlspecialchars($demande['manager_prenom'] . ' ' . $demande['manager_nom']); ?>
                                                    <?php else: ?>
                                                        <span class="text-muted">-</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td><?php echo htmlspecialchars($demande['objet_mission']); ?></td>
                                                <td><?php echo htmlspecialchars($demande['lieu_deplacement']); ?></td>
                                                <td><strong><?php echo formatMontant($demande['montant_total']); ?></strong></td>
                                                <td><?php echo getBadgeStatut($demande['statut']); ?></td>
                                                <td><?php echo date('d/m/Y', strtotime($demande['date_creation'])); ?></td>
                                                <td>
                                                    <?php if ($demande['statut'] == 'validee_manager'): ?>
                                                        <a href="traiter-demande.php?id=<?php echo $demande['id']; ?>" 
                                                           class="btn btn-sm btn-primary">
                                                            <i class="bi bi-clipboard-check"></i> Traiter
                                                        </a>
                                                    <?php else: ?>
                                                        <a href="voir-demande.php?id=<?php echo $demande['id']; ?>" 
                                                           class="btn btn-sm btn-info">
                                                            <i class="bi bi-eye"></i> Voir
                                                        </a>
                                                    <?php endif; ?>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </main>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>