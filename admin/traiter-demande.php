<?php
session_start();
require_once '../config/database.php';
require_once '../includes/notification_helpers.php';
require_once '../includes/sidebar_counts.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header('Location: ../login.php');
    exit;
}

$database = new Database();
$db = $database->getConnection();
$user_id = $_SESSION['user_id'];
$demande_id = $_GET['id'] ?? 0;

// Récupérer la demande
$query = "SELECT df.*, u.nom, u.prenom, u.email, m.nom as manager_nom, m.prenom as manager_prenom
          FROM demandes_frais df
          JOIN users u ON df.user_id = u.id
          LEFT JOIN users m ON df.manager_id = m.id
          WHERE df.id = :id AND df.statut = 'validee_manager'";
$stmt = $db->prepare($query);
$stmt->execute([':id' => $demande_id]);
$demande = $stmt->fetch();

if (!$demande) {
    $_SESSION['error'] = "Demande introuvable ou déjà traitée";
    header('Location: demandes.php');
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

// Traitement
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $action = $_POST['action'];
    $commentaire = htmlspecialchars(trim($_POST['commentaire'] ?? ''));
    
    try {
        $db->beginTransaction();
        
        if ($action == 'valider') {
            $query = "UPDATE demandes_frais 
                      SET statut = 'validee_admin', 
                          commentaire_admin = :commentaire,
                          date_validation_admin = NOW()
                      WHERE id = :id";
            $nouveau_statut = 'validee_admin';
            $message = "Demande validée avec succès";
        } elseif ($action == 'rembourser') {
            $query = "UPDATE demandes_frais 
                      SET statut = 'remboursee', 
                          commentaire_admin = :commentaire,
                          date_validation_admin = NOW(),
                          date_remboursement = NOW()
                      WHERE id = :id";
            $nouveau_statut = 'remboursee';
            $message = "Demande marquée comme remboursée";
        } else {
            $query = "UPDATE demandes_frais 
                      SET statut = 'rejetee_admin', 
                          commentaire_admin = :commentaire,
                          date_validation_admin = NOW()
                      WHERE id = :id";
            $nouveau_statut = 'rejetee_admin';
            $message = "Demande rejetée";
        }
        
        $stmt = $db->prepare($query);
        $stmt->execute([':commentaire' => $commentaire, ':id' => $demande_id]);
        
        // Historique
        $query = "INSERT INTO historique_statuts (demande_id, ancien_statut, nouveau_statut, user_id, commentaire) 
                  VALUES (:demande_id, 'validee_manager', :nouveau_statut, :user_id, :commentaire)";
        $stmt = $db->prepare($query);
        $stmt->execute([
            ':demande_id' => $demande_id,
            ':nouveau_statut' => $nouveau_statut,
            ':user_id' => $user_id,
            ':commentaire' => $commentaire
        ]);
        
        $db->commit();

        // Notifications finales pour l'employé
        if ($nouveau_statut === 'validee_admin') {
            notifyDemandeValideeAdmin($demande_id, $demande['user_id']);
        } elseif ($nouveau_statut === 'remboursee') {
            notifyDemandeRemboursee($demande_id, $demande['user_id']);
        } elseif ($nouveau_statut === 'rejetee_admin') {
            notifyDemandeRejeteeAdmin($demande_id, $demande['user_id'], $commentaire);
        }
        
        $_SESSION['success'] = $message;
        header('Location: demandes.php');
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
    <title>Traiter la demande</title>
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
        .decision-card {
            border: 2px solid #dee2e6;
            transition: all 0.3s;
        }
        .decision-card:hover {
            border-color: #e74c3c;
            box-shadow: 0 5px 15px rgba(231, 76, 60, 0.3);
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
            
            <main class="col-md-10 ms-sm-auto px-md-4 py-4">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h2><i class="bi bi-clipboard-check"></i> Validation finale de la demande</h2>
                    <a href="demandes.php" class="btn btn-secondary">
                        <i class="bi bi-arrow-left"></i> Retour
                    </a>
                </div>
                
                <!-- Info -->
                <div class="row mb-4">
                    <div class="col-md-6">
                        <div class="card bg-light">
                            <div class="card-body">
                                <h5 class="mb-2">
                                    <i class="bi bi-person-circle"></i>
                                    <?php echo htmlspecialchars($demande['prenom'] . ' ' . $demande['nom']); ?>
                                </h5>
                                <p class="mb-1 text-muted">
                                    <i class="bi bi-envelope"></i> <?php echo htmlspecialchars($demande['email']); ?>
                                </p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="card bg-light">
                            <div class="card-body">
                                <h5 class="mb-2">
                                    <i class="bi bi-person-check"></i> Manager validateur
                                </h5>
                                <p class="mb-0 text-muted">
                                    <?php echo htmlspecialchars($demande['manager_prenom'] . ' ' . $demande['manager_nom']); ?>
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Informations -->
                <div class="card mb-4">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0"><i class="bi bi-info-circle"></i> Informations de la demande</h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <strong>N° Demande :</strong><br>
                                <span class="fs-5"><?php echo htmlspecialchars($demande['numero_demande']); ?></span>
                            </div>
                            <div class="col-md-6 mb-3">
                                <strong>Date validation manager :</strong><br>
                                <?php echo date('d/m/Y à H:i', strtotime($demande['date_validation_manager'])); ?>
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
                                <strong>Montant total à rembourser :</strong><br>
                                <span class="text-danger fs-2"><?php echo formatMontant($demande['montant_total']); ?></span>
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
                                                    echo $ligne['km_parcourus'] . ' km × ' . number_format($ligne['taux_km'], 2) . '€';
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
                                        <th class="text-end text-danger fs-5">
                                            <?php echo formatMontant($demande['montant_total']); ?>
                                        </th>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>
                </div>
                
                <!-- Commentaires précédents -->
                <div class="card mb-4">
                    <div class="card-header bg-info text-white">
                        <h5 class="mb-0"><i class="bi bi-chat-left-text"></i> Commentaires</h5>
                    </div>
                    <div class="card-body">
                        <?php if ($demande['commentaire_employe']): ?>
                            <div class="mb-3">
                                <strong><i class="bi bi-person"></i> Commentaire de l'employé :</strong>
                                <p class="border rounded p-2 mt-2 bg-light"><?php echo nl2br(htmlspecialchars($demande['commentaire_employe'])); ?></p>
                            </div>
                        <?php endif; ?>
                        
                        <?php if ($demande['commentaire_manager']): ?>
                            <div>
                                <strong><i class="bi bi-person-check"></i> Commentaire du manager :</strong>
                                <p class="border rounded p-2 mt-2 bg-success bg-opacity-10"><?php echo nl2br(htmlspecialchars($demande['commentaire_manager'])); ?></p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <!-- Décision admin -->
                <form method="POST" action="">
                    <div class="card decision-card mb-4">
                        <div class="card-header bg-danger text-white">
                            <h5 class="mb-0"><i class="bi bi-pencil-square"></i> Votre décision finale</h5>
                        </div>
                        <div class="card-body">
                            <div class="mb-4">
                                <label class="form-label">Commentaire administrateur (facultatif)</label>
                                <textarea class="form-control" name="commentaire" rows="4" 
                                          placeholder="Ajoutez un commentaire sur votre décision..."></textarea>
                                <small class="text-muted">Ce commentaire sera visible par l'employé et le manager</small>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-4 mb-3">
                                    <button type="submit" name="action" value="valider" 
                                            class="btn btn-success btn-lg w-100"
                                            onclick="return confirm('Valider cette demande ?')">
                                        <i class="bi bi-check-circle"></i> Valider
                                    </button>
                                </div>
                                <div class="col-md-4 mb-3">
                                    <button type="submit" name="action" value="rembourser" 
                                            class="btn btn-primary btn-lg w-100"
                                            onclick="return confirm('Marquer comme REMBOURSÉE ?')">
                                        <i class="bi bi-cash-coin"></i> Rembourser
                                    </button>
                                </div>
                                <div class="col-md-4 mb-3">
                                    <button type="submit" name="action" value="rejeter" 
                                            class="btn btn-danger btn-lg w-100"
                                            onclick="return confirm('REJETER cette demande ?')">
                                        <i class="bi bi-x-circle"></i> Rejeter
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