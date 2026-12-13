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
$demande_id = $_GET['id'] ?? 0;

// Récupérer la demande (TOUS les statuts)
$query = "SELECT df.*, u.nom, u.prenom, u.email, 
                 m.nom as manager_nom, m.prenom as manager_prenom
          FROM demandes_frais df
          JOIN users u ON df.user_id = u.id
          LEFT JOIN users m ON df.manager_id = m.id
          WHERE df.id = :id";
$stmt = $db->prepare($query);
$stmt->execute([':id' => $demande_id]);
$demande = $stmt->fetch();

if (!$demande) {
    $_SESSION['error'] = "Demande introuvable";
    header('Location: demandes.php');
    exit;
}

// Récupérer les lignes de frais
$query = "SELECT df.*, cf.nom as categorie_nom 
          FROM details_frais df 
          LEFT JOIN categories_frais cf ON df.categorie_id = cf.id 
          WHERE df.demande_id = :demande_id
          ORDER BY df.date_depense DESC";
$stmt = $db->prepare($query);
$stmt->execute([':demande_id' => $demande_id]);
$lignes = $stmt->fetchAll();

// Historique
$query = "SELECT hs.*, u.nom, u.prenom 
          FROM historique_statuts hs 
          LEFT JOIN users u ON hs.user_id = u.id 
          WHERE hs.demande_id = :demande_id 
          ORDER BY COALESCE(hs.date_changement, hs.created_at) DESC";
$stmt = $db->prepare($query);
$stmt->execute([':demande_id' => $demande_id]);
$historique = $stmt->fetchAll();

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
    <title>Détails de la demande - Administration</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <!-- Google Fonts for modern typography -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <!-- Premium UI Styling -->
    <link rel="stylesheet" href="../assets/css/premium.css">
    <!-- Theme Toggle Script -->
    <script src="../assets/js/theme-toggle.js"></script>
    <style>
        .sidebar {
            min-height: 100vh;
            background: linear-gradient(180deg, #e74c3c 0%, #c0392b 100%);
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
</head>
<body class="admin-page">
    <div class="container-fluid">
        <div class="row">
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
            
            <main class="col-md-10 ms-sm-auto px-md-4 py-4">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h2><i class="bi bi-file-earmark-text"></i> Détails de la demande</h2>
                    <div>
                        <?php if ($demande['statut'] == 'validee_manager'): ?>
                            <a href="traiter-demande.php?id=<?php echo $demande['id']; ?>" class="btn btn-primary me-2">
                                <i class="bi bi-clipboard-check"></i> Traiter
                            </a>
                        <?php endif; ?>
                        <a href="demandes.php" class="btn btn-secondary">
                            <i class="bi bi-arrow-left"></i> Retour
                        </a>
                    </div>
                </div>
                
                <!-- Informations générales -->
                <div class="card mb-4">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0"><i class="bi bi-info-circle"></i> Informations générales</h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <strong>N° Demande :</strong><br>
                                <span class="fs-5"><?php echo htmlspecialchars($demande['numero_demande'] ?? 'DF#' . $demande['id']); ?></span>
                            </div>
                            <div class="col-md-6 mb-3">
                                <strong>Statut :</strong><br>
                                <?php echo getBadgeStatut($demande['statut']); ?>
                            </div>
                            <div class="col-md-6 mb-3">
                                <strong>Employé :</strong><br>
                                <i class="bi bi-person"></i>
                                <?php echo htmlspecialchars($demande['prenom'] . ' ' . $demande['nom']); ?><br>
                                <small class="text-muted"><?php echo htmlspecialchars($demande['email']); ?></small>
                            </div>
                            <div class="col-md-6 mb-3">
                                <strong>Manager :</strong><br>
                                <?php if ($demande['manager_nom']): ?>
                                    <i class="bi bi-person-check"></i>
                                    <?php echo htmlspecialchars($demande['manager_prenom'] . ' ' . $demande['manager_nom']); ?>
                                <?php else: ?>
                                    <span class="text-muted">Non assigné</span>
                                <?php endif; ?>
                            </div>
                            <div class="col-md-12 mb-3">
                                <strong>Objet de la mission :</strong><br>
                                <?php echo htmlspecialchars($demande['objet_mission']); ?>
                            </div>
                            <div class="col-md-6 mb-3">
                                <strong>Lieu de déplacement :</strong><br>
                                <?php echo htmlspecialchars($demande['lieu_deplacement']); ?>
                            </div>
                            <div class="col-md-6 mb-3">
                                <strong>Période :</strong><br>
                                Du <?php echo date('d/m/Y', strtotime($demande['date_debut'])); ?>
                                au <?php echo date('d/m/Y', strtotime($demande['date_fin'])); ?>
                            </div>
                            <div class="col-md-6 mb-3">
                                <strong>Montant total :</strong><br>
                                <span class="text-success fs-4"><?php echo formatMontant($demande['montant_total']); ?></span>
                            </div>
                            <div class="col-md-6 mb-3">
                                <strong>Date de création :</strong><br>
                                <?php echo date('d/m/Y à H:i', strtotime($demande['date_creation'])); ?>
                            </div>
                            <?php if ($demande['date_soumission']): ?>
                                <div class="col-md-6 mb-3">
                                    <strong>Date de soumission :</strong><br>
                                    <?php echo date('d/m/Y à H:i', strtotime($demande['date_soumission'])); ?>
                                </div>
                            <?php endif; ?>
                            <?php if ($demande['date_validation_manager']): ?>
                                <div class="col-md-6 mb-3">
                                    <strong>Date validation manager :</strong><br>
                                    <?php echo date('d/m/Y à H:i', strtotime($demande['date_validation_manager'])); ?>
                                </div>
                            <?php endif; ?>
                            <?php if ($demande['date_validation_admin']): ?>
                                <div class="col-md-6 mb-3">
                                    <strong>Date validation admin :</strong><br>
                                    <?php echo date('d/m/Y à H:i', strtotime($demande['date_validation_admin'])); ?>
                                </div>
                            <?php endif; ?>
                            <?php if ($demande['commentaire_employe']): ?>
                                <div class="col-12 mb-3">
                                    <strong>Commentaire de l'employé :</strong>
                                    <div class="border rounded p-3 bg-light mt-2">
                                        <?php echo nl2br(htmlspecialchars($demande['commentaire_employe'])); ?>
                                    </div>
                                </div>
                            <?php endif; ?>
                            <?php if ($demande['commentaire_manager']): ?>
                                <div class="col-12 mb-3">
                                    <strong>Commentaire du manager :</strong>
                                    <div class="border rounded p-3 bg-warning bg-opacity-10 mt-2">
                                        <i class="bi bi-chat-left-text"></i>
                                        <?php echo nl2br(htmlspecialchars($demande['commentaire_manager'])); ?>
                                    </div>
                                </div>
                            <?php endif; ?>
                            <?php if ($demande['commentaire_admin']): ?>
                                <div class="col-12 mb-3">
                                    <strong>Commentaire de l'administrateur :</strong>
                                    <div class="border rounded p-3 bg-info bg-opacity-10 mt-2">
                                        <i class="bi bi-chat-left-text"></i>
                                        <?php echo nl2br(htmlspecialchars($demande['commentaire_admin'])); ?>
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                
                <!-- Détails des frais -->
                <div class="card mb-4">
                    <div class="card-header bg-success text-white">
                        <h5 class="mb-0"><i class="bi bi-receipt"></i> Détail des dépenses</h5>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>Date</th>
                                        <th>Catégorie</th>
                                        <th>Description</th>
                                        <th>Kilomètres</th>
                                        <th class="text-end">Montant</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (count($lignes) > 0): ?>
                                        <?php foreach ($lignes as $ligne): ?>
                                            <tr>
                                                <td><?php echo date('d/m/Y', strtotime($ligne['date_depense'])); ?></td>
                                                <td>
                                                    <span class="badge bg-info">
                                                        <?php echo htmlspecialchars($ligne['categorie_nom'] ?? 'Non catégorisé'); ?>
                                                    </span>
                                                </td>
                                                <td><?php echo htmlspecialchars($ligne['description'] ?? '-'); ?></td>
                                                <td>
                                                    <?php 
                                                    if ($ligne['km_parcourus']) {
                                                        echo $ligne['km_parcourus'] . ' km';
                                                        if ($ligne['taux_km']) {
                                                            echo ' × ' . number_format($ligne['taux_km'], 2) . '€';
                                                        }
                                                    } else {
                                                        echo '-';
                                                    }
                                                    ?>
                                                </td>
                                                <td class="text-end">
                                                    <strong><?php echo formatMontant($ligne['montant']); ?></strong>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="5" class="text-center py-4 text-muted">
                                                Aucune ligne de frais
                                            </td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                                <tfoot class="table-light">
                                    <tr>
                                        <th colspan="4" class="text-end">TOTAL :</th>
                                        <th class="text-end text-success fs-5">
                                            <?php echo formatMontant($demande['montant_total']); ?>
                                        </th>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>
                </div>
                
                <!-- Historique -->
                <div class="card mb-4">
                    <div class="card-header bg-info text-white">
                        <h5 class="mb-0"><i class="bi bi-clock-history"></i> Historique et suivi</h5>
                    </div>
                    <div class="card-body">
                        <?php if (count($historique) > 0): ?>
                            <div class="timeline">
                                <?php foreach ($historique as $index => $hist): ?>
                                    <div class="mb-3 pb-3 <?php echo $index < count($historique)-1 ? 'border-bottom' : ''; ?>">
                                        <div class="d-flex justify-content-between align-items-start">
                                            <div>
                                                <div class="mb-2">
                                                    <?php if ($hist['ancien_statut']): ?>
                                                        <?php echo getBadgeStatut($hist['ancien_statut']); ?>
                                                        <i class="bi bi-arrow-right"></i>
                                                    <?php endif; ?>
                                                    <?php echo getBadgeStatut($hist['nouveau_statut']); ?>
                                                </div>
                                                <?php if ($hist['nom']): ?>
                                                    <p class="mb-1">
                                                        <i class="bi bi-person"></i>
                                                        <strong><?php echo htmlspecialchars($hist['prenom'] . ' ' . $hist['nom']); ?></strong>
                                                    </p>
                                                <?php else: ?>
                                                    <p class="mb-1 text-muted">
                                                        <i class="bi bi-gear"></i> Système
                                                    </p>
                                                <?php endif; ?>
                                                <?php if ($hist['commentaire']): ?>
                                                    <p class="text-muted mb-0">
                                                        <i class="bi bi-chat-left-text"></i>
                                                        <?php echo nl2br(htmlspecialchars($hist['commentaire'])); ?>
                                                    </p>
                                                <?php endif; ?>
                                            </div>
                                            <small class="text-muted text-end">
                                                <i class="bi bi-calendar"></i>
                                                <?php 
                                                $date = $hist['date_changement'] ?? $hist['created_at'];
                                                echo date('d/m/Y', strtotime($date)); 
                                                ?><br>
                                                <i class="bi bi-clock"></i>
                                                <?php echo date('H:i', strtotime($date)); ?>
                                            </small>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <p class="text-muted mb-0">
                                <i class="bi bi-info-circle"></i> Aucun historique disponible pour cette demande.
                            </p>
                        <?php endif; ?>
                    </div>
                </div>
            </main>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
