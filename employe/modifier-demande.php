<?php
require_once '../config/config.php';
require_once '../config/constants.php';
require_once '../config/database.php';
require_once '../config/session.php';
require_once '../includes/sidebar_counts.php';

requireRole(ROLE_EMPLOYE);

$database = new Database();
$db = $database->getConnection();
$user_id = getUserId();
$demande_id = $_GET['id'] ?? 0;

// Récupérer la demande
$query = "SELECT * FROM demandes_frais WHERE id = :id AND user_id = :user_id AND statut = 'brouillon'";
$stmt = $db->prepare($query);
$stmt->execute([':id' => $demande_id, ':user_id' => $user_id]);
$demande = $stmt->fetch();

if (!$demande) {
    $_SESSION['error'] = "Demande introuvable ou déjà soumise";
    header('Location: mes-demandes.php');
    exit;
}

// Récupérer les lignes existantes
$query = "SELECT * FROM details_frais WHERE demande_id = :demande_id";
$stmt = $db->prepare($query);
$stmt->execute([':demande_id' => $demande_id]);
$lignes_existantes = $stmt->fetchAll();

// Récupérer les catégories
$query = "SELECT * FROM categories_frais WHERE actif = 1 ORDER BY nom";
$stmt = $db->prepare($query);
$stmt->execute();
$categories = $stmt->fetchAll();

// Traitement du formulaire
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $objet = securiser($_POST['objet']);
    $lieu = securiser($_POST['lieu']);
    $date_debut = $_POST['date_debut'];
    $date_fin = $_POST['date_fin'];
    $commentaire = securiser($_POST['commentaire'] ?? '');
    $action = $_POST['action'];

    // Validations minimales
    if (empty($objet) || empty($lieu) || empty($date_debut) || empty($date_fin)) {
        $_SESSION['error'] = "Merci de remplir les champs obligatoires.";
        header("Location: modifier-demande.php?id=" . $demande_id);
        exit;
    }
    if (strtotime($date_fin) < strtotime($date_debut)) {
        $_SESSION['error'] = "La date de fin doit être postérieure ou égale à la date de début.";
        header("Location: modifier-demande.php?id=" . $demande_id);
        exit;
    }
    
    try {
        $db->beginTransaction();
        
        // Mettre à jour la demande
        $query = "UPDATE demandes_frais 
                  SET objet_mission = :objet, lieu_deplacement = :lieu, 
                      date_debut = :debut, date_fin = :fin, 
                      commentaire_employe = :comm, 
                      statut = :statut, 
                      date_soumission = :date_soum
                  WHERE id = :id";
        
        $statut = ($action == 'soumettre') ? STATUT_SOUMISE : STATUT_BROUILLON;
        $date_soumission = ($action == 'soumettre') ? date('Y-m-d H:i:s') : null;
        
        $stmt = $db->prepare($query);
        $stmt->execute([
            ':objet' => $objet,
            ':lieu' => $lieu,
            ':debut' => $date_debut,
            ':fin' => $date_fin,
            ':comm' => $commentaire,
            ':statut' => $statut,
            ':date_soum' => $date_soumission,
            ':id' => $demande_id
        ]);
        
        // Supprimer les anciennes lignes
        $query = "DELETE FROM details_frais WHERE demande_id = :demande_id";
        $stmt = $db->prepare($query);
        $stmt->execute([':demande_id' => $demande_id]);
        
        // Insérer les nouvelles lignes
        $montant_total = 0;
        if (isset($_POST['ligne_categorie'])) {
            $query = "INSERT INTO details_frais 
                      (demande_id, categorie_id, date_depense, description, montant, km_parcourus, taux_km) 
                      VALUES 
                      (:demande_id, :categorie, :date, :desc, :montant, :km, :taux)";
            
            $stmt = $db->prepare($query);
            
            for ($i = 0; $i < count($_POST['ligne_categorie']); $i++) {
                $categorie = $_POST['ligne_categorie'][$i];
                $date = $_POST['ligne_date'][$i];
                $description = securiser($_POST['ligne_description'][$i]);
                $montant = isset($_POST['ligne_montant'][$i]) ? floatval($_POST['ligne_montant'][$i]) : 0;
                $km = isset($_POST['ligne_km'][$i]) && $_POST['ligne_km'][$i] !== '' ? intval($_POST['ligne_km'][$i]) : null;
                $taux = isset($_POST['ligne_taux'][$i]) && $_POST['ligne_taux'][$i] !== '' ? floatval($_POST['ligne_taux'][$i]) : null;

                if (empty($categorie) || empty($date)) {
                    continue;
                }

                if ($km && $taux) {
                    $montant = $km * $taux;
                }

                if ($montant <= 0) {
                    throw new Exception("Le montant doit être supérieur à zéro pour chaque ligne de frais.");
                }

                $stmt->execute([
                    ':demande_id' => $demande_id,
                    ':categorie' => $categorie,
                    ':date' => $date,
                    ':desc' => $description,
                    ':montant' => $montant,
                    ':km' => $km,
                    ':taux' => $taux
                ]);
                
                $montant_total += $montant;
            }
        }
        
        // Mettre à jour le montant total
        $query = "UPDATE demandes_frais SET montant_total = :montant WHERE id = :id";
        $stmt = $db->prepare($query);
        $stmt->execute([':montant' => $montant_total, ':id' => $demande_id]);

        // Upload des justificatifs ajoutés
        if (!empty($_FILES['justificatifs']) && isset($_FILES['justificatifs']['name']) && is_array($_FILES['justificatifs']['name'])) {
            $files = $_FILES['justificatifs'];
            for ($i = 0; $i < count($files['name']); $i++) {
                if ($files['error'][$i] !== UPLOAD_ERR_OK) {
                    continue;
                }
                $singleFile = [
                    'name' => $files['name'][$i],
                    'type' => $files['type'][$i],
                    'tmp_name' => $files['tmp_name'][$i],
                    'error' => $files['error'][$i],
                    'size' => $files['size'][$i],
                ];
                $upload = uploadFichier($singleFile, $demande_id);
                if ($upload['success']) {
                    $stmtHist = $db->prepare("INSERT INTO historique_statuts (demande_id, ancien_statut, nouveau_statut, user_id, commentaire) VALUES (:demande_id, :ancien, :nouveau, :user_id, :commentaire)");
                    $stmtHist->execute([
                        ':demande_id' => $demande_id,
                        ':ancien' => null,
                        ':nouveau' => $statut,
                        ':user_id' => $user_id,
                        ':commentaire' => 'Justificatif ajouté: ' . $upload['filename']
                    ]);
                }
            }
        }
        
        // Historique
        if ($action == 'soumettre') {
            $query = "INSERT INTO historique_statuts (demande_id, ancien_statut, nouveau_statut, user_id, commentaire) 
                      VALUES (:demande_id, :ancien, :nouveau, :user_id, :comm)";
            $stmt = $db->prepare($query);
            $stmt->execute([
                ':demande_id' => $demande_id,
                ':ancien' => STATUT_BROUILLON,
                ':nouveau' => STATUT_SOUMISE,
                ':user_id' => $user_id,
                ':comm' => 'Demande soumise après modification'
            ]);
        }
        
        $db->commit();
        
        $_SESSION['success'] = ($action == 'soumettre') 
            ? "Demande modifiée et soumise avec succès !" 
            : "Modifications enregistrées !";
        
        header('Location: mes-demandes.php');
        exit;
        
    } catch (Exception $e) {
        $db->rollBack();
        $_SESSION['error'] = "Erreur : " . $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Modifier la demande</title>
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
            background: linear-gradient(180deg, #667eea 0%, #764ba2 100%);
        }
    </style>
</head>
<body class="employe-page">
    <div class="container-fluid">
        <div class="row">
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
                        <a class="nav-link text-white" href="mes-demandes.php">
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
                        <i class="bi bi-person-circle"></i> <?php echo $_SESSION['prenom'] . ' ' . $_SESSION['nom']; ?>
                    </a>
                    <ul class="dropdown-menu">
                        <li><a class="dropdown-item" href="../auth/logout.php"><i class="bi bi-box-arrow-right"></i> Déconnexion</a></li>
                    </ul>
                </div>
            </nav>
            
            <main class="col-md-10 ms-sm-auto px-md-4 py-4">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h2><i class="bi bi-pencil"></i> Modifier la demande</h2>
                    <a href="mes-demandes.php" class="btn btn-secondary">
                        <i class="bi bi-arrow-left"></i> Retour
                    </a>
                </div>
                
                <?php if (isset($_SESSION['error'])): ?>
                    <div class="alert alert-danger alert-dismissible fade show">
                        <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>
                
                <form method="POST" action="" id="formDemande" enctype="multipart/form-data">
                    <div class="card mb-4">
                        <div class="card-header bg-primary text-white">
                            <h5 class="mb-0"><i class="bi bi-info-circle"></i> Informations générales</h5>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">N° Demande</label>
                                    <input type="text" class="form-control" value="<?php echo htmlspecialchars($demande['numero_demande']); ?>" readonly>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Statut</label>
                                    <input type="text" class="form-control" value="Brouillon" readonly>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Objet de la mission *</label>
                                    <input type="text" class="form-control" name="objet" value="<?php echo htmlspecialchars($demande['objet_mission']); ?>" required>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Lieu du déplacement *</label>
                                    <input type="text" class="form-control" name="lieu" value="<?php echo htmlspecialchars($demande['lieu_deplacement']); ?>" required>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Date début *</label>
                                    <input type="date" class="form-control" name="date_debut" value="<?php echo $demande['date_debut']; ?>" required>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Date fin *</label>
                                    <input type="date" class="form-control" name="date_fin" value="<?php echo $demande['date_fin']; ?>" required>
                                </div>
                                <div class="col-12 mb-3">
                                    <label class="form-label">Commentaire</label>
                                    <textarea class="form-control" name="commentaire" rows="3"><?php echo htmlspecialchars($demande['commentaire_employe']); ?></textarea>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="card mb-4">
                        <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
                            <h5 class="mb-0"><i class="bi bi-receipt"></i> Lignes de frais</h5>
                            <button type="button" class="btn btn-light btn-sm" onclick="ajouterLigne()">
                                <i class="bi bi-plus"></i> Ajouter
                            </button>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table" id="tableLignes">
                                    <thead>
                                        <tr>
                                            <th>Catégorie</th>
                                            <th>Date</th>
                                            <th>Description</th>
                                            <th>Montant</th>
                                            <th>KM</th>
                                            <th>Action</th>
                                        </tr>
                                    </thead>
                                    <tbody id="lignesFrais">
                                        <!-- Lignes existantes chargées par JavaScript -->
                                    </tbody>
                                    <tfoot>
                                        <tr>
                                            <th colspan="3" class="text-end">Total :</th>
                                            <th colspan="3" id="totalMontant">0,00 €</th>
                                        </tr>
                                    </tfoot>
                                </table>
                            </div>
                        </div>
                    </div>

                    <div class="card mb-4">
                        <div class="card-header bg-primary text-white">
                            <h5 class="mb-0"><i class="bi bi-paperclip"></i> Ajouter de nouveaux justificatifs</h5>
                        </div>
                        <div class="card-body">
                            <div class="mb-3">
                                <label class="form-label">Justificatifs (PDF, JPG, PNG, GIF) - 5 Mo max</label>
                                <input type="file" class="form-control" name="justificatifs[]" accept=".pdf,.jpg,.jpeg,.png,.gif" multiple>
                                <div class="form-text">Les justificatifs existants restent liés à la demande.</div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="text-end">
                        <button type="submit" name="action" value="brouillon" class="btn btn-secondary btn-lg">
                            <i class="bi bi-save"></i> Enregistrer
                        </button>
                        <button type="submit" name="action" value="soumettre" class="btn btn-primary btn-lg">
                            <i class="bi bi-send"></i> Soumettre
                        </button>
                    </div>
                </form>
            </main>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        const categories = <?php echo json_encode($categories); ?>;
        const lignesExistantes = <?php echo json_encode($lignes_existantes); ?>;
        let ligneCount = 0;
        
        // Charger les lignes existantes
        document.addEventListener('DOMContentLoaded', function() {
            lignesExistantes.forEach(ligne => {
                ajouterLigne(ligne);
            });
            if (lignesExistantes.length === 0) {
                ajouterLigne();
            }
        });
        
        function ajouterLigne(data = null) {
            ligneCount++;
            const tbody = document.getElementById('lignesFrais');
            const tr = document.createElement('tr');
            tr.id = 'ligne_' + ligneCount;
            
            let optionsCategories = '<option value="">Choisir...</option>';
            categories.forEach(cat => {
                const selected = data && data.categorie_id == cat.id ? 'selected' : '';
                optionsCategories += `<option value="${cat.id}" ${selected}>${cat.nom}</option>`;
            });
            
            tr.innerHTML = `
                <td>
                    <select class="form-select form-select-sm" name="ligne_categorie[]" required>
                        ${optionsCategories}
                    </select>
                </td>
                <td><input type="date" class="form-control form-control-sm" name="ligne_date[]" value="${data ? data.date_depense : ''}" required></td>
                <td><input type="text" class="form-control form-control-sm" name="ligne_description[]" value="${data ? data.description : ''}" required></td>
                <td>
                    <input type="number" step="0.01" class="form-control form-control-sm montant" 
                           name="ligne_montant[]" id="montant_${ligneCount}" value="${data ? data.montant : ''}" required onchange="calculerTotal()">
                </td>
                <td>
                    <input type="number" class="form-control form-control-sm" 
                           name="ligne_km[]" id="km_${ligneCount}" value="${data && data.km_parcourus ? data.km_parcourus : ''}" onchange="calculerKm(${ligneCount})">
                    <input type="hidden" name="ligne_taux[]" id="taux_${ligneCount}" value="${data && data.taux_km ? data.taux_km : 0.35}">
                </td>
                <td>
                    <button type="button" class="btn btn-sm btn-danger" onclick="supprimerLigne(${ligneCount})">
                        <i class="bi bi-trash"></i>
                    </button>
                </td>
            `;
            
            tbody.appendChild(tr);
            calculerTotal();
        }
        
        function calculerKm(id) {
            const km = parseFloat(document.getElementById('km_' + id).value) || 0;
            const taux = parseFloat(document.getElementById('taux_' + id).value) || 0.35;
            document.getElementById('montant_' + id).value = (km * taux).toFixed(2);
            calculerTotal();
        }
        
        function supprimerLigne(id) {
            document.getElementById('ligne_' + id).remove();
            calculerTotal();
        }
        
        function calculerTotal() {
            let total = 0;
            document.querySelectorAll('.montant').forEach(input => {
                total += parseFloat(input.value) || 0;
            });
            document.getElementById('totalMontant').textContent = total.toFixed(2).replace('.', ',') + ' €';
        }
    </script>
</body>
</html>