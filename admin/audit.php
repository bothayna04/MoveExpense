<?php
/**
 * Page d'audit trail détaillée
 * Permet aux administrateurs de consulter l'historique complet des actions
 */

session_start();
require_once '../config/config.php';
require_once '../config/session.php';
require_once '../config/database.php';
require_once '../includes/messagerie.php';
require_once '../includes/sidebar_counts.php';

// Vérifier les permissions
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header('Location: ../auth/login.php');
    exit;
}

$database = new Database();
$db = $database->getConnection();

// Paramètres de filtrage
$demande_id = $_GET['demande_id'] ?? null;
$user_id = $_GET['user_id'] ?? null;
$date_debut = $_GET['date_debut'] ?? date('Y-m-01'); // Début du mois par défaut
$date_fin = $_GET['date_fin'] ?? date('Y-m-d'); // Aujourd'hui par défaut
$statut = $_GET['statut'] ?? null;

// Construire la requête
// Note: La colonne peut s'appeler 'date_changement' ou 'created_at' selon la version de la base
$query = "SELECT 
            hs.id,
            hs.demande_id,
            hs.ancien_statut,
            hs.nouveau_statut,
            hs.commentaire,
            hs.user_id,
            COALESCE(hs.date_changement, hs.created_at) as date_changement,
            df.numero_demande,
            df.objet_mission,
            df.montant_total,
            u.nom as user_nom,
            u.prenom as user_prenom,
            u.email as user_email,
            u.role as user_role
          FROM historique_statuts hs
          LEFT JOIN demandes_frais df ON hs.demande_id = df.id
          LEFT JOIN users u ON hs.user_id = u.id
          WHERE 1=1";

$params = [];

if ($demande_id) {
    $query .= " AND hs.demande_id = :demande_id";
    $params[':demande_id'] = $demande_id;
}

if ($user_id) {
    $query .= " AND hs.user_id = :user_id";
    $params[':user_id'] = $user_id;
}

if ($date_debut) {
    // Utiliser date_changement (ou created_at si la colonne s'appelle ainsi dans votre base)
    $query .= " AND DATE(COALESCE(hs.date_changement, hs.created_at)) >= :date_debut";
    $params[':date_debut'] = $date_debut;
}

if ($date_fin) {
    // Utiliser date_changement (ou created_at si la colonne s'appelle ainsi dans votre base)
    $query .= " AND DATE(COALESCE(hs.date_changement, hs.created_at)) <= :date_fin";
    $params[':date_fin'] = $date_fin;
}

if ($statut) {
    $query .= " AND hs.nouveau_statut = :statut";
    $params[':statut'] = $statut;
}

// Utiliser date_changement (ou created_at si la colonne s'appelle ainsi dans votre base)
$query .= " ORDER BY COALESCE(hs.date_changement, hs.created_at) DESC LIMIT 500";

$stmt = $db->prepare($query);
$stmt->execute($params);
$historique = $stmt->fetchAll();

// Récupérer la liste des utilisateurs pour le filtre
$query_users = "SELECT id, nom, prenom, email FROM users ORDER BY nom, prenom";
$stmt_users = $db->prepare($query_users);
$stmt_users->execute();
$users = $stmt_users->fetchAll();

// Récupérer la liste des demandes pour le filtre
$query_demandes = "SELECT id, numero_demande, objet_mission FROM demandes_frais ORDER BY date_creation DESC LIMIT 100";
$stmt_demandes = $db->prepare($query_demandes);
$stmt_demandes->execute();
$demandes = $stmt_demandes->fetchAll();

// Fonction pour formater le statut
function formatStatut($statut) {
    $labels = [
        'brouillon' => 'Brouillon',
        'soumise' => 'Soumise',
        'validee_manager' => 'Validée Manager',
        'rejetee_manager' => 'Rejetée Manager',
        'validee_admin' => 'Validée Admin',
        'rejetee_admin' => 'Rejetée Admin',
        'remboursee' => 'Remboursée'
    ];
    return $labels[$statut] ?? $statut;
}

function getBadgeClass($statut) {
    $classes = [
        'brouillon' => 'secondary',
        'soumise' => 'info',
        'validee_manager' => 'primary',
        'rejetee_manager' => 'danger',
        'validee_admin' => 'success',
        'rejetee_admin' => 'danger',
        'remboursee' => 'success'
    ];
    return $classes[$statut] ?? 'secondary';
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Audit Trail - Administration</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        .sidebar {
            min-height: 100vh;
            background: linear-gradient(180deg, #e74c3c 0%, #c0392b 100%);
        }
        .audit-card {
            border-left: 4px solid #e74c3c;
            margin-bottom: 1rem;
        }
        .audit-card:hover {
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }
        .statut-badge {
            font-size: 0.75rem;
            padding: 0.25rem 0.5rem;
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
                        <a class="nav-link text-white active" href="audit.php">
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
                        <i class="bi bi-person-circle"></i> <?php echo getUserName(); ?>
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
                        <h2><i class="bi bi-clock-history"></i> Audit Trail</h2>
                        <p class="text-muted mb-0">Historique détaillé de toutes les actions sur les demandes</p>
                    </div>
                    <?php
                    // Construire l'URL d'export avec les filtres actuels
                    $export_params = ['format' => 'csv', 'type' => 'audit'];
                    if ($date_debut) $export_params['date_debut'] = $date_debut;
                    if ($date_fin) $export_params['date_fin'] = $date_fin;
                    if ($user_id) $export_params['user_id'] = $user_id;
                    if ($statut) $export_params['statut'] = $statut;
                    if ($demande_id) $export_params['demande_id'] = $demande_id;
                    $export_url = 'export.php?' . http_build_query($export_params);
                    ?>
                    <a href="<?php echo htmlspecialchars($export_url); ?>" class="btn btn-primary">
                        <i class="bi bi-download"></i> Exporter (CSV)
                    </a>
                </div>
                
                <!-- Filtres -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="bi bi-funnel"></i> Filtres</h5>
                    </div>
                    <div class="card-body">
                        <form method="GET" action="audit.php" class="row g-3">
                            <div class="col-md-3">
                                <label class="form-label">Date début</label>
                                <input type="date" name="date_debut" class="form-control" value="<?php echo htmlspecialchars($date_debut); ?>">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Date fin</label>
                                <input type="date" name="date_fin" class="form-control" value="<?php echo htmlspecialchars($date_fin); ?>">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Utilisateur</label>
                                <select name="user_id" class="form-select">
                                    <option value="">Tous</option>
                                    <?php foreach ($users as $user): ?>
                                        <option value="<?php echo $user['id']; ?>" <?php echo ($user_id == $user['id']) ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($user['prenom'] . ' ' . $user['nom']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Statut</label>
                                <select name="statut" class="form-select">
                                    <option value="">Tous</option>
                                    <option value="brouillon" <?php echo ($statut == 'brouillon') ? 'selected' : ''; ?>>Brouillon</option>
                                    <option value="soumise" <?php echo ($statut == 'soumise') ? 'selected' : ''; ?>>Soumise</option>
                                    <option value="validee_manager" <?php echo ($statut == 'validee_manager') ? 'selected' : ''; ?>>Validée Manager</option>
                                    <option value="rejetee_manager" <?php echo ($statut == 'rejetee_manager') ? 'selected' : ''; ?>>Rejetée Manager</option>
                                    <option value="validee_admin" <?php echo ($statut == 'validee_admin') ? 'selected' : ''; ?>>Validée Admin</option>
                                    <option value="rejetee_admin" <?php echo ($statut == 'rejetee_admin') ? 'selected' : ''; ?>>Rejetée Admin</option>
                                    <option value="remboursee" <?php echo ($statut == 'remboursee') ? 'selected' : ''; ?>>Remboursée</option>
                                </select>
                            </div>
                            <div class="col-12">
                                <button type="submit" class="btn btn-primary">
                                    <i class="bi bi-search"></i> Filtrer
                                </button>
                                <a href="audit.php" class="btn btn-secondary">
                                    <i class="bi bi-x-circle"></i> Réinitialiser
                                </a>
                            </div>
                        </form>
                    </div>
                </div>
                
                <!-- Résultats -->
                <div class="card">
                    <div class="card-header bg-white d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">
                            <i class="bi bi-list-ul"></i> Historique (<?php echo count($historique); ?> entrées)
                        </h5>
                    </div>
                    <div class="card-body">
                        <?php if (count($historique) > 0): ?>
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead class="table-light">
                                        <tr>
                                            <th>Date/Heure</th>
                                            <th>Demande</th>
                                            <th>Utilisateur</th>
                                            <th>Ancien statut</th>
                                            <th>Nouveau statut</th>
                                            <th>Commentaire</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($historique as $entry): ?>
                                            <tr>
                                                <td>
                                                    <small><?php echo date('d/m/Y H:i:s', strtotime($entry['date_changement'])); ?></small>
                                                </td>
                                                <td>
                                                    <?php if ($entry['numero_demande']): ?>
                                                        <a href="traiter-demande.php?id=<?php echo $entry['demande_id']; ?>" class="text-decoration-none">
                                                            <strong><?php echo htmlspecialchars($entry['numero_demande']); ?></strong>
                                                        </a>
                                                        <br>
                                                        <small class="text-muted"><?php echo htmlspecialchars($entry['objet_mission']); ?></small>
                                                    <?php else: ?>
                                                        <span class="text-muted">N/A</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <?php if ($entry['user_nom']): ?>
                                                        <i class="bi bi-person"></i>
                                                        <?php echo htmlspecialchars($entry['user_prenom'] . ' ' . $entry['user_nom']); ?>
                                                        <br>
                                                        <small class="text-muted">
                                                            <?php echo htmlspecialchars($entry['user_email']); ?>
                                                            <span class="badge bg-secondary"><?php echo htmlspecialchars($entry['user_role']); ?></span>
                                                        </small>
                                                    <?php else: ?>
                                                        <span class="text-muted">Système</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <?php if ($entry['ancien_statut']): ?>
                                                        <span class="badge bg-<?php echo getBadgeClass($entry['ancien_statut']); ?> statut-badge">
                                                            <?php echo formatStatut($entry['ancien_statut']); ?>
                                                        </span>
                                                    <?php else: ?>
                                                        <span class="text-muted">-</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <span class="badge bg-<?php echo getBadgeClass($entry['nouveau_statut']); ?> statut-badge">
                                                        <?php echo formatStatut($entry['nouveau_statut']); ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <?php if ($entry['commentaire']): ?>
                                                        <small><?php echo htmlspecialchars(substr($entry['commentaire'], 0, 100)); ?><?php echo strlen($entry['commentaire']) > 100 ? '...' : ''; ?></small>
                                                    <?php else: ?>
                                                        <span class="text-muted">-</span>
                                                    <?php endif; ?>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <div class="text-center py-5">
                                <i class="bi bi-inbox" style="font-size: 3rem; color: #ccc;"></i>
                                <p class="text-muted mt-3">Aucun historique trouvé pour ces critères</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </main>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // S'assurer que la sidebar reste visible
        document.addEventListener('DOMContentLoaded', function() {
            const sidebar = document.querySelector('.sidebar');
            if (sidebar) {
                sidebar.style.display = 'block';
            }
        });
    </script>
</body>
</html>