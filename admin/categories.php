<?php
session_start();
require_once '../config/database.php';
require_once '../includes/sidebar_counts.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header('Location: ../login.php');
    exit;
}

$database = new Database();
$db = $database->getConnection();

// Traitement des actions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $action = $_POST['action'];
    
    try {
        if ($action == 'ajouter') {
            $nom = htmlspecialchars(trim($_POST['nom']));
            $description = htmlspecialchars(trim($_POST['description']));
            $plafond = !empty($_POST['plafond_max']) ? floatval($_POST['plafond_max']) : null;
            
            $query = "INSERT INTO categories_frais (nom, description, plafond_max) VALUES (:nom, :desc, :plafond)";
            $stmt = $db->prepare($query);
            $stmt->execute([':nom' => $nom, ':desc' => $description, ':plafond' => $plafond]);
            
            $_SESSION['success'] = "Catégorie ajoutée avec succès";
            
        } elseif ($action == 'modifier') {
            $id = intval($_POST['id']);
            $nom = htmlspecialchars(trim($_POST['nom']));
            $description = htmlspecialchars(trim($_POST['description']));
            $plafond = !empty($_POST['plafond_max']) ? floatval($_POST['plafond_max']) : null;
            $actif = isset($_POST['actif']) ? 1 : 0;
            
            $query = "UPDATE categories_frais SET nom = :nom, description = :desc, plafond_max = :plafond, actif = :actif WHERE id = :id";
            $stmt = $db->prepare($query);
            $stmt->execute([':nom' => $nom, ':desc' => $description, ':plafond' => $plafond, ':actif' => $actif, ':id' => $id]);
            
            $_SESSION['success'] = "Catégorie modifiée avec succès";
            
        } elseif ($action == 'supprimer') {
            $id = intval($_POST['id']);
            
            // Vérifier qu'elle n'est pas utilisée
            $query = "SELECT COUNT(*) as nb FROM details_frais WHERE categorie_id = :id";
            $stmt = $db->prepare($query);
            $stmt->execute([':id' => $id]);
            $result = $stmt->fetch();
            
            if ($result['nb'] > 0) {
                $_SESSION['error'] = "Impossible de supprimer : cette catégorie est utilisée dans " . $result['nb'] . " ligne(s) de frais";
            } else {
                $query = "DELETE FROM categories_frais WHERE id = :id";
                $stmt = $db->prepare($query);
                $stmt->execute([':id' => $id]);
                $_SESSION['success'] = "Catégorie supprimée";
            }
        }
        
        header('Location: categories.php');
        exit;
        
    } catch (Exception $e) {
        $_SESSION['error'] = "Erreur : " . $e->getMessage();
    }
}

// Récupérer toutes les catégories
$query = "SELECT c.*, COUNT(df.id) as nb_utilisations 
          FROM categories_frais c 
          LEFT JOIN details_frais df ON c.id = df.categorie_id 
          GROUP BY c.id 
          ORDER BY c.nom";
$stmt = $db->prepare($query);
$stmt->execute();
$categories = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des catégories</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        .sidebar {
            min-height: 100vh;
            background: linear-gradient(180deg, #e74c3c 0%, #c0392b 100%);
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
                        <a class="nav-link text-white active" href="categories.php">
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
                    <h2><i class="bi bi-tags"></i> Gestion des catégories de frais</h2>
                    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addModal">
                        <i class="bi bi-plus-circle"></i> Nouvelle catégorie
                    </button>
                </div>
                
                <?php if (isset($_SESSION['success'])): ?>
                    <div class="alert alert-success alert-dismissible fade show">
                        <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>
                
                <?php if (isset($_SESSION['error'])): ?>
                    <div class="alert alert-danger alert-dismissible fade show">
                        <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>
                
                <div class="card">
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>ID</th>
                                        <th>Nom</th>
                                        <th>Description</th>
                                        <th>Plafond max</th>
                                        <th>Utilisations</th>
                                        <th>Statut</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($categories as $cat): ?>
                                        <tr>
                                            <td><?php echo $cat['id']; ?></td>
                                            <td><strong><?php echo htmlspecialchars($cat['nom']); ?></strong></td>
                                            <td><?php echo htmlspecialchars($cat['description']); ?></td>
                                            <td>
                                                <?php 
                                                if ($cat['plafond_max']) {
                                                    echo number_format($cat['plafond_max'], 2, ',', ' ') . ' €';
                                                } else {
                                                    echo '<span class="text-muted">Illimité</span>';
                                                }
                                                ?>
                                            </td>
                                            <td>
                                                <span class="badge bg-info"><?php echo $cat['nb_utilisations']; ?> fois</span>
                                            </td>
                                            <td>
                                                <?php if ($cat['actif']): ?>
                                                    <span class="badge bg-success">Active</span>
                                                <?php else: ?>
                                                    <span class="badge bg-secondary">Inactive</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <button class="btn btn-sm btn-warning" 
                                                        onclick="editCategory(<?php echo htmlspecialchars(json_encode($cat)); ?>)">
                                                    <i class="bi bi-pencil"></i>
                                                </button>
                                                <?php if ($cat['nb_utilisations'] == 0): ?>
                                                    <form method="POST" style="display:inline;" onsubmit="return confirm('Supprimer cette catégorie ?')">
                                                        <input type="hidden" name="action" value="supprimer">
                                                        <input type="hidden" name="id" value="<?php echo $cat['id']; ?>">
                                                        <button type="submit" class="btn btn-sm btn-danger">
                                                            <i class="bi bi-trash"></i>
                                                        </button>
                                                    </form>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>
    
    <!-- Modal Ajouter -->
    <div class="modal fade" id="addModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="POST">
                    <div class="modal-header">
                        <h5 class="modal-title"><i class="bi bi-plus-circle"></i> Nouvelle catégorie</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" name="action" value="ajouter">
                        <div class="mb-3">
                            <label class="form-label">Nom *</label>
                            <input type="text" class="form-control" name="nom" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Description</label>
                            <textarea class="form-control" name="description" rows="3"></textarea>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Plafond maximum (€)</label>
                            <input type="number" step="0.01" class="form-control" name="plafond_max" placeholder="Laisser vide pour illimité">
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                        <button type="submit" class="btn btn-primary">Ajouter</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Modal Modifier -->
    <div class="modal fade" id="editModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="POST">
                    <div class="modal-header">
                        <h5 class="modal-title"><i class="bi bi-pencil"></i> Modifier la catégorie</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" name="action" value="modifier">
                        <input type="hidden" name="id" id="edit_id">
                        <div class="mb-3">
                            <label class="form-label">Nom *</label>
                            <input type="text" class="form-control" name="nom" id="edit_nom" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Description</label>
                            <textarea class="form-control" name="description" id="edit_description" rows="3"></textarea>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Plafond maximum (€)</label>
                            <input type="number" step="0.01" class="form-control" name="plafond_max" id="edit_plafond">
                        </div>
                        <div class="mb-3 form-check">
                            <input type="checkbox" class="form-check-input" name="actif" id="edit_actif" value="1">
                            <label class="form-check-label" for="edit_actif">Catégorie active</label>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                        <button type="submit" class="btn btn-warning">Modifier</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function editCategory(cat) {
            document.getElementById('edit_id').value = cat.id;
            document.getElementById('edit_nom').value = cat.nom;
            document.getElementById('edit_description').value = cat.description || '';
            document.getElementById('edit_plafond').value = cat.plafond_max || '';
            document.getElementById('edit_actif').checked = cat.actif == 1;
            
            new bootstrap.Modal(document.getElementById('editModal')).show();
        }
    </script>
</body>
</html>