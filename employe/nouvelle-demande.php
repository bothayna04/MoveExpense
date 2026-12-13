<?php
require_once '../config/config.php';     // helpers + APP_URL
require_once '../config/constants.php';  // statuts/format/numéro demande
require_once '../config/database.php';   // classe Database (PDO)
require_once '../config/session.php';    // guards de rôle
require_once '../includes/notification_helpers.php';
require_once '../includes/sidebar_counts.php';

requireRole(ROLE_EMPLOYE);

$database = new Database();
$db = $database->getConnection();

// Récupérer les catégories avec leur description
$query = "SELECT id, nom, description, plafond_max FROM categories_frais WHERE actif = 1 ORDER BY nom";
$stmt = $db->prepare($query);
$stmt->execute();
$categories = $stmt->fetchAll();

// Traitement du formulaire
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $user_id = getUserId();
    $manager_id = getManagerId();
    $numero_demande = genererNumeroDemande();
    $objet = securiser($_POST['objet']);
    $lieu = securiser($_POST['lieu']);
    $date_debut = $_POST['date_debut'];
    $date_fin = $_POST['date_fin'];
    $commentaire = securiser($_POST['commentaire'] ?? '');
    $action = $_POST['action']; // 'brouillon' ou 'soumettre'

    // Validations minimales côté serveur
    if (empty($objet) || empty($lieu) || empty($date_debut) || empty($date_fin)) {
        $_SESSION['error'] = "Merci de remplir les champs obligatoires.";
        header('Location: nouvelle-demande.php');
        exit;
    }

    if (strtotime($date_fin) < strtotime($date_debut)) {
        $_SESSION['error'] = "La date de fin doit être postérieure ou égale à la date de début.";
        header('Location: nouvelle-demande.php');
        exit;
    }

    try {
        $db->beginTransaction();
        
        // Insérer la demande
        $query = "INSERT INTO demandes_frais 
                  (user_id, manager_id, numero_demande, objet_mission, lieu_deplacement, 
                   date_debut, date_fin, commentaire_employe, statut, date_soumission) 
                  VALUES 
                  (:user_id, :manager_id, :numero, :objet, :lieu, :debut, :fin, :comm, :statut, :date_soum)";
        
        $statut = ($action == 'soumettre') ? STATUT_SOUMISE : STATUT_BROUILLON;
        $date_soumission = ($action == 'soumettre') ? date('Y-m-d H:i:s') : null;
        
        $stmt = $db->prepare($query);
        $stmt->execute([
            ':user_id' => $user_id,
            ':manager_id' => $manager_id,
            ':numero' => $numero_demande,
            ':objet' => $objet,
            ':lieu' => $lieu,
            ':debut' => $date_debut,
            ':fin' => $date_fin,
            ':comm' => $commentaire,
            ':statut' => $statut,
            ':date_soum' => $date_soumission
        ]);
        
        $demande_id = $db->lastInsertId();
        
        // Insérer les lignes de frais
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

                // Skip lignes incomplètes
                if (empty($categorie) || empty($date)) {
                    continue;
                }

                // Si indemnités km, calculer le montant
                if ($km && $taux) {
                    $montant = $km * $taux;
                }

                // Validation montant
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

        // Upload des justificatifs (multi)
        if (!empty($_FILES['justificatifs']) && isset($_FILES['justificatifs']['name']) && is_array($_FILES['justificatifs']['name'])) {
            $files = $_FILES['justificatifs'];
            for ($i = 0; $i < count($files['name']); $i++) {
                if ($files['error'][$i] !== UPLOAD_ERR_OK) {
                    continue; // ignore erreurs individuelles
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
                    // Attacher le justificatif à la demande (historique simple, pas de lien ligne à ligne ici)
                    // On insère une ligne "technique" dans details_frais si besoin d'archiver ? Non, on stocke juste un mapping table dédiée serait mieux.
                    // Pour rester simple : on stocke le chemin en commentaire historique.
                    // Option légère : créer une table fichiers_justificatifs (à ajouter plus tard). Ici on conserve la trace dans historique.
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
        
        // Historique (ancien_statut null car création)
        $query = "INSERT INTO historique_statuts (demande_id, ancien_statut, nouveau_statut, user_id, commentaire) 
                  VALUES (:demande_id, NULL, :statut, :user_id, :commentaire)";
        $stmt = $db->prepare($query);
        $stmt->execute([
            ':demande_id' => $demande_id,
            ':statut' => $statut,
            ':user_id' => $user_id,
            ':commentaire' => $commentaire
        ]);
        
        $db->commit();
        
        // Notification au manager si soumission (APRÈS le commit pour que les données soient visibles)
        if ($action == 'soumettre' && $manager_id) {
            notifyNouvelleDemande($demande_id, $manager_id);
        }
        
        $_SESSION['success'] = ($action == 'soumettre') 
            ? "Demande soumise avec succès !" 
            : "Brouillon enregistré !";
        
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
    <title>Nouvelle demande</title>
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
        .alert-sm {
            font-size: 0.875rem;
            padding: 0.25rem 0.5rem;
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
                        <a class="nav-link text-white active" href="nouvelle-demande.php">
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
                    <h2><i class="bi bi-plus-circle"></i> Nouvelle demande de frais</h2>
                    <a href="dashboard.php" class="btn btn-secondary">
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
                                    <label class="form-label">Objet de la mission *</label>
                                    <input type="text" class="form-control" name="objet" required>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Lieu du déplacement *</label>
                                    <input type="text" class="form-control" name="lieu" required>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Date début *</label>
                                    <input type="date" class="form-control" name="date_debut" required>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Date fin *</label>
                                    <input type="date" class="form-control" name="date_fin" required>
                                </div>
                                <div class="col-12 mb-3">
                                    <label class="form-label">Commentaire</label>
                                    <textarea class="form-control" name="commentaire" rows="3"></textarea>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="card mb-4">
                        <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
                            <h5 class="mb-0"><i class="bi bi-receipt"></i> Lignes de frais</h5>
                            <button type="button" class="btn btn-light btn-sm" onclick="ajouterLigne()">
                                <i class="bi bi-plus"></i> Ajouter une ligne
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
                                        <!-- Lignes dynamiques -->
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
                            <h5 class="mb-0"><i class="bi bi-paperclip"></i> Justificatifs</h5>
                        </div>
                        <div class="card-body">
                            <div class="mb-3">
                                <label class="form-label">Ajouter des justificatifs (PDF, JPG, PNG, GIF) - 5 Mo max</label>
                                <input type="file" class="form-control" name="justificatifs[]" accept=".pdf,.jpg,.jpeg,.png,.gif" multiple>
                                <div class="form-text">Vous pouvez sélectionner plusieurs fichiers en une seule fois.</div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="text-end">
                        <button type="submit" name="action" value="brouillon" class="btn btn-secondary btn-lg">
                            <i class="bi bi-save"></i> Enregistrer comme brouillon
                        </button>
                        <button type="submit" name="action" value="soumettre" class="btn btn-primary btn-lg">
                            <i class="bi bi-send"></i> Soumettre la demande
                        </button>
                    </div>
                </form>
            </main>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        const categories = <?php echo json_encode($categories); ?>;
        let ligneCount = 0;
        
        function ajouterLigne() {
            ligneCount++;
            const tbody = document.getElementById('lignesFrais');
            const tr = document.createElement('tr');
            tr.id = 'ligne_' + ligneCount;
            
            let optionsCategories = '';
            categories.forEach(cat => {
                optionsCategories += `<option value="${cat.id}">${cat.nom}</option>`;
            });
            
            tr.innerHTML = `
                <td>
                    <select class="form-select form-select-sm" name="ligne_categorie[]" required onchange="checkKm(${ligneCount}); remplirDescriptionCategorie(${ligneCount}); afficherPlafondMax(${ligneCount})">
                        <option value="">Choisir...</option>
                        ${optionsCategories}
                    </select>
                    <div id="plafond_info_${ligneCount}" class="mt-1 small" style="min-height: 20px;"></div>
                </td>
                <td><input type="date" class="form-control form-control-sm" name="ligne_date[]" required></td>
                <td><input type="text" class="form-control form-control-sm" name="ligne_description[]" id="description_input_${ligneCount}" required></td>
                <td>
                    <input type="number" step="0.01" class="form-control form-control-sm montant" 
                           name="ligne_montant[]" id="montant_${ligneCount}" required onchange="calculerTotal()">
                </td>
                <td>
                    <input type="number" class="form-control form-control-sm" 
                           name="ligne_km[]" id="km_${ligneCount}" onchange="calculerKm(${ligneCount})">
                    <input type="hidden" name="ligne_taux[]" id="taux_${ligneCount}" value="0.35">
                </td>
                <td>
                    <button type="button" class="btn btn-sm btn-danger" onclick="supprimerLigne(${ligneCount})">
                        <i class="bi bi-trash"></i>
                    </button>
                </td>
            `;
            
            tbody.appendChild(tr);
        }
        
        function remplirDescriptionCategorie(id) {
            const select = document.querySelector(`#ligne_${id} select[name="ligne_categorie[]"]`);
            const categorieId = select.value;
            const descriptionInput = document.getElementById('description_input_' + id);
            
            if (categorieId && descriptionInput) {
                const categorie = categories.find(cat => cat.id == categorieId);
                if (categorie && categorie.description) {
                    // Remplir le champ description avec la description de la catégorie
                    descriptionInput.value = categorie.description;
                }
            }
        }
        
        function afficherPlafondMax(id) {
            const select = document.querySelector(`#ligne_${id} select[name="ligne_categorie[]"]`);
            const categorieId = select.value;
            const plafondDiv = document.getElementById('plafond_info_' + id);
            const montantInput = document.getElementById('montant_' + id);
            
            if (categorieId && plafondDiv) {
                const categorie = categories.find(cat => cat.id == categorieId);
                if (categorie && categorie.plafond_max) {
                    const plafond = parseFloat(categorie.plafond_max);
                    plafondDiv.innerHTML = `<span class="badge bg-warning text-dark"><i class="bi bi-exclamation-triangle"></i> Plafond max: ${plafond.toFixed(2).replace('.', ',')} €</span>`;
                    plafondDiv.style.display = 'block';
                    
                    // Ajouter un événement pour vérifier le plafond quand le montant change
                    if (montantInput) {
                        montantInput.addEventListener('input', function() {
                            const montant = parseFloat(this.value) || 0;
                            if (montant > plafond) {
                                this.classList.add('is-invalid');
                                plafondDiv.innerHTML = `<span class="badge bg-danger"><i class="bi bi-exclamation-triangle-fill"></i> Plafond dépassé ! Max: ${plafond.toFixed(2).replace('.', ',')} €</span>`;
                            } else {
                                this.classList.remove('is-invalid');
                                plafondDiv.innerHTML = `<span class="badge bg-warning text-dark"><i class="bi bi-exclamation-triangle"></i> Plafond max: ${plafond.toFixed(2).replace('.', ',')} €</span>`;
                            }
                        });
                    }
                } else {
                    plafondDiv.innerHTML = '';
                    plafondDiv.style.display = 'none';
                }
            } else {
                plafondDiv.innerHTML = '';
                plafondDiv.style.display = 'none';
            }
        }
        
        function checkKm(id) {
            const select = document.querySelector(`#ligne_${id} select[name="ligne_categorie[]"]`);
            const selectedText = select.options[select.selectedIndex].text;
            const kmInput = document.getElementById('km_' + id);
            const montantInput = document.getElementById('montant_' + id);
            
            if (selectedText.includes('kilométrique')) {
                kmInput.style.display = 'block';
                montantInput.setAttribute('readonly', 'readonly');
            } else {
                kmInput.style.display = 'none';
                montantInput.removeAttribute('readonly');
            }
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
        
        // Ajouter une ligne par défaut
        ajouterLigne();
    </script>
</body>
</html>