<?php
session_start();
require_once '../config/database.php';
require_once '../includes/notification_helpers.php';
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
          WHERE df.id = :id AND df.manager_id = :manager_id AND df.statut = 'soumise'";
$stmt = $db->prepare($query);
$stmt->execute([':id' => $demande_id, ':manager_id' => $user_id]);
$demande = $stmt->fetch();

if (!$demande) {
    $_SESSION['error'] = "Demande introuvable ou déjà traitée";
    header('Location: demandes-equipe.php');
    exit;
}

// Récupérer les lignes de frais
$query = "SELECT df.*, cf.nom as categorie_nom 
          FROM details_frais df 
          JOIN categories_frais cf ON df.categorie_id = cf.id 
          WHERE df.demande_id = :demande_id
          ORDER BY df.date_depense DESC";
$stmt = $db->prepare($query);
$stmt->execute([':demande_id' => $demande_id]);
$lignes = $stmt->fetchAll();

// Traitement de la validation/rejet
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $action = $_POST['action'];
    $commentaire = htmlspecialchars(trim($_POST['commentaire'] ?? ''));
    
    try {
        $db->beginTransaction();
        
        if ($action == 'valider') {
            // Valider la demande
            $query = "UPDATE demandes_frais 
                      SET statut = 'validee_manager', 
                          commentaire_manager = :commentaire,
                          date_validation_manager = NOW()
                      WHERE id = :id";
            $nouveau_statut = 'validee_manager';
            $message = "Demande validée avec succès";
        } else {
            // Rejeter la demande
            $query = "UPDATE demandes_frais 
                      SET statut = 'rejetee_manager', 
                          commentaire_manager = :commentaire,
                          date_validation_manager = NOW()
                      WHERE id = :id";
            $nouveau_statut = 'rejetee_manager';
            $message = "Demande rejetée";
        }
        
        $stmt = $db->prepare($query);
        $stmt->execute([':commentaire' => $commentaire, ':id' => $demande_id]);
        
        // Ajouter à l'historique
        $query = "INSERT INTO historique_statuts (demande_id, ancien_statut, nouveau_statut, user_id, commentaire) 
                  VALUES (:demande_id, 'soumise', :nouveau_statut, :user_id, :commentaire)";
        $stmt = $db->prepare($query);
        $stmt->execute([
            ':demande_id' => $demande_id,
            ':nouveau_statut' => $nouveau_statut,
            ':user_id' => $user_id,
            ':commentaire' => $commentaire
        ]);
        
        $db->commit();

        // Notifications
        if ($nouveau_statut === 'validee_manager') {
            notifyDemandeValideeManager($demande_id, $demande['user_id']);

            // notifier les admins
            $adminsStmt = $db->prepare("SELECT id FROM users WHERE role = 'admin' AND statut = 'actif'");
            $adminsStmt->execute();
            $admin_ids = array_column($adminsStmt->fetchAll(), 'id');
            notifyDemandeValideePourAdmin($demande_id, $admin_ids);
        } else {
            notifyDemandeRejeteeManager($demande_id, $demande['user_id'], $commentaire);
        }
        
        $_SESSION['success'] = $message;
        header('Location: demandes-equipe.php');
        exit;
        
    } catch (Exception $e) {
        $db->rollBack();
        $_SESSION['error'] = "Erreur : " . $e->getMessage();
    }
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
    <title>Valider la demande</title>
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
        .decision-card {
            border: 2px solid #dee2e6;
            transition: all 0.3s;
        }
        .decision-card:hover {
            border-color: #2ecc71;
            box-shadow: 0 5px 15px rgba(46, 204, 113, 0.3);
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
                    <h2><i class="bi bi-clipboard-check"></i> Validation de la demande</h2>
                    <a href="demandes-equipe.php" class="btn btn-secondary">
                        <i class="bi bi-arrow-left"></i> Retour
                    </a>
                </div>
                
                <?php if (isset($_SESSION['error'])): ?>
                    <div class="alert alert-danger alert-dismissible fade show">
                        <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>
                
                <!-- Info employé -->
                <div class="card mb-4 bg-light">
                    <div class="card-body">
                        <div class="row align-items-center">
                            <div class="col-md-8">
                                <h5 class="mb-2">
                                    <i class="bi bi-person-circle"></i>
                                    <?php echo htmlspecialchars($demande['prenom'] . ' ' . $demande['nom']); ?>
                                </h5>
                                <p class="mb-0 text-muted">
                                    <i class="bi bi-envelope"></i> <?php echo htmlspecialchars($demande['email']); ?>
                                </p>
                            </div>
                            <div class="col-md-4 text-md-end">
                                <span class="badge bg-info fs-6">En attente de validation</span>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Informations de la demande -->
                <div class="card mb-4">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0"><i class="bi bi-info-circle"></i> Informations générales</h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <strong>N° Demande :</strong><br>
                                <span class="fs-5"><?php echo htmlspecialchars($demande['numero_demande']); ?></span>
                            </div>
                            <div class="col-md-6 mb-3">
                                <strong>Date de soumission :</strong><br>
                                <?php echo date('d/m/Y à H:i', strtotime($demande['date_soumission'])); ?>
                            </div>
                            <div class="col-md-12 mb-3">
                                <strong>Objet de la mission :</strong><br>
                                <?php echo htmlspecialchars($demande['objet_mission']); ?>
                            </div>
                            <div class="col-md-6 mb-3">
                                <strong>Lieu :</strong><br>
                                <?php echo htmlspecialchars($demande['lieu_deplacement']); ?>
                            </div>
                            <div class="col-md-6 mb-3">
                                <strong>Période :</strong><br>
                                Du <?php echo date('d/m/Y', strtotime($demande['date_debut'])); ?>
                                au <?php echo date('d/m/Y', strtotime($demande['date_fin'])); ?>
                            </div>
                            <div class="col-md-12 mb-3">
                                <strong>Montant total :</strong><br>
                                <span class="text-success fs-3"><?php echo formatMontant($demande['montant_total']); ?></span>
                            </div>
                            <?php if ($demande['commentaire_employe']): ?>
                                <div class="col-12">
                                    <strong>Commentaire de l'employé :</strong>
                                    <div class="border rounded p-3 bg-light mt-2">
                                        <?php echo nl2br(htmlspecialchars($demande['commentaire_employe'])); ?>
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
                                    <?php foreach ($lignes as $ligne): ?>
                                        <tr>
                                            <td><?php echo date('d/m/Y', strtotime($ligne['date_depense'])); ?></td>
                                            <td>
                                                <span class="badge bg-info">
                                                    <?php echo htmlspecialchars($ligne['categorie_nom']); ?>
                                                </span>
                                            </td>
                                            <td><?php echo htmlspecialchars($ligne['description']); ?></td>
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
                
                <!-- Décision -->
                <form method="POST" action="">
                    <div class="card decision-card mb-4">
                        <div class="card-header bg-warning text-dark">
                            <h5 class="mb-0"><i class="bi bi-pencil-square"></i> Votre décision</h5>
                        </div>
                        <div class="card-body">
                            <div class="mb-3">
                                <label class="form-label">Commentaire (facultatif)</label>
                                <textarea class="form-control" name="commentaire" rows="4" 
                                          placeholder="Ajoutez un commentaire sur votre décision..."></textarea>
                                <small class="text-muted">Ce commentaire sera visible par l'employé et l'administrateur</small>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <button type="submit" name="action" value="valider" 
                                            class="btn btn-success btn-lg w-100"
                                            onclick="return confirm('Êtes-vous sûr de vouloir VALIDER cette demande ?')">
                                        <i class="bi bi-check-circle"></i> Valider la demande
                                    </button>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <button type="submit" name="action" value="rejeter" 
                                            class="btn btn-danger btn-lg w-100"
                                            onclick="return confirm('Êtes-vous sûr de vouloir REJETER cette demande ?')">
                                        <i class="bi bi-x-circle"></i> Rejeter la demande
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </form>
            </main>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>