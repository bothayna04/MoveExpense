<?php
require_once '../config/config.php';
require_once '../config/database.php';
require_once '../config/constants.php';
require_once '../config/session.php';
require_once '../includes/sidebar_counts.php';

requireRole(ROLE_EMPLOYE);

$database = new Database();
$db = $database->getConnection();
$user_id = getUserId();

// Filtres
$filtre_statut = $_GET['statut'] ?? '';
$filtre_recherche = $_GET['recherche'] ?? '';

// Construction de la requête
$query = "SELECT * FROM demandes_frais WHERE user_id = :user_id";
$params = [':user_id' => $user_id];

if (!empty($filtre_statut)) {
    $query .= " AND statut = :statut";
    $params[':statut'] = $filtre_statut;
}

if (!empty($filtre_recherche)) {
    $query .= " AND (numero_demande LIKE :recherche OR objet_mission LIKE :recherche OR lieu_deplacement LIKE :recherche)";
    $params[':recherche'] = "%$filtre_recherche%";
}

$query .= " ORDER BY date_creation DESC";

$stmt = $db->prepare($query);
$stmt->execute($params);
$demandes = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mes demandes</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        .sidebar {
            min-height: 100vh;
            background: linear-gradient(180deg, #667eea 0%, #764ba2 100%);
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
                        <a class="nav-link text-white active" href="mes-demandes.php">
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
                    <h2><i class="bi bi-list-ul"></i> Mes demandes de frais</h2>
                    <a href="nouvelle-demande.php" class="btn btn-primary">
                        <i class="bi bi-plus-circle"></i> Nouvelle demande
                    </a>
                </div>
                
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
                            <div class="col-md-4">
                                <label class="form-label">Rechercher</label>
                                <input type="text" class="form-control" name="recherche" 
                                       value="<?php echo htmlspecialchars($filtre_recherche); ?>" 
                                       placeholder="N°, objet ou lieu...">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Statut</label>
                                <select class="form-select" name="statut">
                                    <option value="">Tous les statuts</option>
                                    <option value="brouillon" <?php echo $filtre_statut == 'brouillon' ? 'selected' : ''; ?>>Brouillon</option>
                                    <option value="soumise" <?php echo $filtre_statut == 'soumise' ? 'selected' : ''; ?>>En attente</option>
                                    <option value="validee_manager" <?php echo $filtre_statut == 'validee_manager' ? 'selected' : ''; ?>>Validée Manager</option>
                                    <option value="validee_admin" <?php echo $filtre_statut == 'validee_admin' ? 'selected' : ''; ?>>Validée Admin</option>
                                    <option value="rejetee_manager" <?php echo $filtre_statut == 'rejetee_manager' ? 'selected' : ''; ?>>Rejetée Manager</option>
                                    <option value="rejetee_admin" <?php echo $filtre_statut == 'rejetee_admin' ? 'selected' : ''; ?>>Rejetée Admin</option>
                                    <option value="remboursee" <?php echo $filtre_statut == 'remboursee' ? 'selected' : ''; ?>>Remboursée</option>
                                </select>
                            </div>
                            <div class="col-md-4 d-flex align-items-end">
                                <button type="submit" class="btn btn-primary me-2">
                                    <i class="bi bi-search"></i> Filtrer
                                </button>
                                <a href="mes-demandes.php" class="btn btn-secondary">
                                    <i class="bi bi-x-circle"></i> Réinitialiser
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
                                        <th>N° Demande</th>
                                        <th>Objet</th>
                                        <th>Lieu</th>
                                        <th>Période</th>
                                        <th>Montant</th>
                                        <th>Statut</th>
                                        <th>Date création</th>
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
                                                <td>
                                                    <?php 
                                                    echo date('d/m/Y', strtotime($demande['date_debut']));
                                                    echo ' - ';
                                                    echo date('d/m/Y', strtotime($demande['date_fin']));
                                                    ?>
                                                </td>
                                                <td><strong><?php echo formatMontant($demande['montant_total']); ?></strong></td>
                                                <td><?php echo getBadgeStatut($demande['statut']); ?></td>
                                                <td><?php echo date('d/m/Y H:i', strtotime($demande['date_creation'])); ?></td>
                                                <td>
                                                    <a href="voir-demande.php?id=<?php echo $demande['id']; ?>" 
                                                       class="btn btn-sm btn-outline-primary" title="Voir les détails">
                                                        <i class="bi bi-eye"></i>
                                                    </a>
                                                    <?php if ($demande['statut'] == 'brouillon'): ?>
                                                        <a href="modifier-demande.php?id=<?php echo $demande['id']; ?>" 
                                                           class="btn btn-sm btn-outline-warning" title="Modifier">
                                                            <i class="bi bi-pencil"></i>
                                                        </a>
                                                        <button class="btn btn-sm btn-outline-danger" 
                                                                onclick="confirmerSuppression(<?php echo $demande['id']; ?>)" title="Supprimer">
                                                            <i class="bi bi-trash"></i>
                                                        </button>
                                                    <?php endif; ?>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="8" class="text-center py-5">
                                                <i class="bi bi-inbox" style="font-size: 3rem; color: #ccc;"></i>
                                                <p class="text-muted mt-3">Aucune demande trouvée</p>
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
    <script>
        function confirmerSuppression(id) {
            if (confirm('Êtes-vous sûr de vouloir supprimer cette demande ?')) {
                window.location.href = 'supprimer-demande.php?id=' + id;
            }
        }
    </script>
</body>
</html>