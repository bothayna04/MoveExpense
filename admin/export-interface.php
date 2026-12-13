<?php
/**
 * Interface pour les exports de données
 * Permet aux administrateurs de choisir le type d'export et le format
 */

session_start();
require_once '../config/config.php';
require_once '../config/database.php';
require_once '../includes/sidebar_counts.php';

// Vérifier les permissions
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header('Location: ../auth/login.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Exports - Administration</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        .sidebar {
            min-height: 100vh;
            background: linear-gradient(180deg, #e74c3c 0%, #c0392b 100%);
        }
        .export-card {
            border-left: 4px solid #667eea;
            transition: transform 0.2s;
            cursor: pointer;
        }
        .export-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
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
                        <a class="nav-link text-white" href="audit.php">
                            <i class="bi bi-clock-history"></i> Audit Trail
                        </a>
                    </li>
                    <li class="nav-item mb-2">
                        <a class="nav-link text-white active" href="export-interface.php">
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
                <div class="mb-4">
                    <h2><i class="bi bi-download"></i> Exports de données</h2>
                    <p class="text-muted">Exportez les données du système dans différents formats</p>
                </div>
                
                <!-- Types d'export -->
                <div class="row mb-4">
                    <div class="col-md-4 mb-3">
                        <div class="card export-card h-100" onclick="showExportForm('demandes')">
                            <div class="card-body text-center">
                                <i class="bi bi-file-earmark-text" style="font-size: 3rem; color: #667eea;"></i>
                                <h5 class="mt-3">Demandes de frais</h5>
                                <p class="text-muted">Exportez toutes les demandes de frais avec leurs détails</p>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-4 mb-3">
                        <div class="card export-card h-100" onclick="showExportForm('utilisateurs')">
                            <div class="card-body text-center">
                                <i class="bi bi-people" style="font-size: 3rem; color: #667eea;"></i>
                                <h5 class="mt-3">Utilisateurs</h5>
                                <p class="text-muted">Exportez la liste de tous les utilisateurs</p>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-4 mb-3">
                        <div class="card export-card h-100" onclick="showExportForm('statistiques')">
                            <div class="card-body text-center">
                                <i class="bi bi-bar-chart" style="font-size: 3rem; color: #667eea;"></i>
                                <h5 class="mt-3">Statistiques</h5>
                                <p class="text-muted">Exportez les statistiques par statut</p>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Formulaire d'export -->
                <div class="card" id="exportForm" style="display: none;">
                    <div class="card-header bg-white">
                        <h5 class="mb-0"><i class="bi bi-gear"></i> Paramètres d'export</h5>
                    </div>
                    <div class="card-body">
                        <form id="exportFormContent" method="GET" action="export.php">
                            <input type="hidden" name="type" id="exportType">
                            
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label class="form-label">Format d'export</label>
                                    <select name="format" class="form-select" required>
                                        <option value="csv">CSV (Excel compatible)</option>
                                        <option value="excel">Excel (.xls)</option>
                                        <option value="pdf">PDF (HTML pour impression)</option>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Date début (optionnel)</label>
                                    <input type="date" name="date_debut" class="form-control">
                                </div>
                            </div>
                            
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label class="form-label">Date fin (optionnel)</label>
                                    <input type="date" name="date_fin" class="form-control">
                                </div>
                            </div>
                            
                            <div class="alert alert-info">
                                <i class="bi bi-info-circle"></i>
                                <strong>Note :</strong> Les dates sont optionnelles. Si non spécifiées, toutes les données seront exportées.
                            </div>
                            
                            <div class="d-flex justify-content-between">
                                <button type="button" class="btn btn-secondary" onclick="hideExportForm()">
                                    <i class="bi bi-x-circle"></i> Annuler
                                </button>
                                <button type="submit" class="btn btn-primary">
                                    <i class="bi bi-download"></i> Générer l'export
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
                
                <!-- Guide -->
                <div class="card mt-4">
                    <div class="card-header bg-white">
                        <h5 class="mb-0"><i class="bi bi-question-circle"></i> Guide d'utilisation</h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-4">
                                <h6><i class="bi bi-filetype-csv"></i> Format CSV</h6>
                                <p class="text-muted small">Compatible avec Excel, LibreOffice et autres tableurs. Format texte séparé par des points-virgules.</p>
                            </div>
                            <div class="col-md-4">
                                <h6><i class="bi bi-filetype-xls"></i> Format Excel</h6>
                                <p class="text-muted small">Format Excel natif (.xls). Peut être ouvert directement dans Microsoft Excel.</p>
                            </div>
                            <div class="col-md-4">
                                <h6><i class="bi bi-filetype-pdf"></i> Format PDF</h6>
                                <p class="text-muted small">Page HTML formatée pour impression. Utilisez la fonction d'impression de votre navigateur pour générer un PDF.</p>
                            </div>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function showExportForm(type) {
            document.getElementById('exportType').value = type;
            document.getElementById('exportForm').style.display = 'block';
            document.getElementById('exportForm').scrollIntoView({ behavior: 'smooth' });
        }
        
        function hideExportForm() {
            document.getElementById('exportForm').style.display = 'none';
        }
    </script>
</body>
</html>

