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
$demande_id = $_GET['id'] ?? 0;

// Récupérer la demande
$query = "SELECT df.*, u.nom, u.prenom, u.email 
          FROM demandes_frais df
          JOIN users u ON df.user_id = u.id
          WHERE df.id = :id AND df.manager_id = :manager_id";
$stmt = $db->prepare($query);
$stmt->execute([':id' => $demande_id, ':manager_id' => $user_id]);
$demande = $stmt->fetch();

if (!$demande) {
    $_SESSION['error'] = "Demande introuvable";
    header('Location: demandes-equipe.php');
    exit;
}

// Récupérer les lignes de frais
$query = "SELECT df.*, cf.nom as categorie_nom 
          FROM details_frais df 
          JOIN categories_frais cf ON df.categorie_id = cf.id 
          WHERE df.demande_id = :demande_id";
$stmt = $db->prepare($query);
$stmt->execute([':demande_id' => $demande_id]);
$lignes = $stmt->fetchAll();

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
    <title>Détails demande</title>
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
            background: linear-gradient(180deg, #2ecc71 0%, #27ae60 100%);
        }
    </style>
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
            
            <main class="col-md-10 ms-sm-auto px-md-4 py-4">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h2><i class="bi bi-file-earmark-text"></i> Détails de la demande</h2>
                    <a href="demandes-equipe.php" class="btn btn-secondary">
                        <i class="bi bi-arrow-left"></i> Retour
                    </a>
                </div>
                
                <!-- Info employé -->
                <div class="card mb-4">
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-8">
                                <h5><i class="bi bi-person-circle"></i> <?php echo htmlspecialchars($demande['prenom'] . ' ' . $demande['nom']); ?></h5>
                                <p class="text-muted mb-0"><?php echo htmlspecialchars($demande['email']); ?></p>
                            </div>
                            <div class="col-md-4 text-end">
                                <?php echo getBadgeStatut($demande['statut']); ?>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Informations -->
                <div class="card mb-4">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0"><i class="bi bi-info-circle"></i> Informations</h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <strong>N° Demande :</strong> <?php echo htmlspecialchars($demande['numero_demande']); ?>
                            </div>
                            <div class="col-md-6 mb-3">
                                <strong>Date soumission :</strong> <?php echo date('d/m/Y H:i', strtotime($demande['date_soumission'])); ?>
                            </div>
                            <div class="col-12 mb-3">
                                <strong>Objet :</strong> <?php echo htmlspecialchars($demande['objet_mission']); ?>
                            </div>
                            <div class="col-md-6 mb-3">
                                <strong>Lieu :</strong> <?php echo htmlspecialchars($demande['lieu_deplacement']); ?>
                            </div>
                            <div class="col-md-6 mb-3">
                                <strong>Période :</strong> 
                                Du <?php echo date('d/m/Y', strtotime($demande['date_debut'])); ?>
                                au <?php echo date('d/m/Y', strtotime($demande['date_fin'])); ?>
                            </div>
                            <div class="col-12 mb-3">
                                <strong>Montant total :</strong> 
                                <span class="text-success fs-4"><?php echo formatMontant($demande['montant_total']); ?></span>
                            </div>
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
                                        <th>KM</th>
                                        <th class="text-end">Montant</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($lignes as $ligne): ?>
                                        <tr>
                                            <td><?php echo date('d/m/Y', strtotime($ligne['date_depense'])); ?></td>
                                            <td><span class="badge bg-info"><?php echo htmlspecialchars($ligne['categorie_nom']); ?></span></td>
                                            <td><?php echo htmlspecialchars($ligne['description']); ?></td>
                                            <td>
                                                <?php 
                                                if ($ligne['km_parcourus']) {
                                                    echo $ligne['km_parcourus'] . ' km × ' . number_format($ligne['taux_km'], 2) . '€';
                                                } else {
                                                    echo '-';
                                                }
                                                ?>
                                            </td>
                                            <td class="text-end"><strong><?php echo formatMontant($ligne['montant']); ?></strong></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                                <tfoot class="table-light">
                                    <tr>
                                        <th colspan="4" class="text-end">TOTAL :</th>
                                        <th class="text-end text-success"><?php echo formatMontant($demande['montant_total']); ?></th>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>
                </div>
                
                <!-- Commentaires -->
                <?php if ($demande['commentaire_employe'] || $demande['commentaire_manager']): ?>
                <div class="card">
                    <div class="card-header bg-info text-white">
                        <h5 class="mb-0"><i class="bi bi-chat-left-text"></i> Commentaires</h5>
                    </div>
                    <div class="card-body">
                        <?php if ($demande['commentaire_employe']): ?>
                            <div class="mb-3">
                                <strong>Commentaire de l'employé :</strong>
                                <p class="border rounded p-2 mt-2 bg-light"><?php echo nl2br(htmlspecialchars($demande['commentaire_employe'])); ?></p>
                            </div>
                        <?php endif; ?>
                        
                        <?php if ($demande['commentaire_manager']): ?>
                            <div>
                                <strong>Votre commentaire :</strong>
                                <p class="border rounded p-2 mt-2 bg-warning bg-opacity-10"><?php echo nl2br(htmlspecialchars($demande['commentaire_manager'])); ?></p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endif; ?>
            </main>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>