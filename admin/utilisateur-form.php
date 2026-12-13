<?php
$pageTitle = "Formulaire utilisateur";
require_once __DIR__ . '/../config/config.php';
requireRole('admin');

$pdo = getConnection();
$userId = isset($_GET['id']) ? (int)$_GET['id'] : null;
$user = null;
$errors = [];

// Récupérer les managers pour le select
$stmt = $pdo->query("SELECT id, nom, prenom FROM users WHERE role = 'manager' AND actif = 1 ORDER BY nom");
$managers = $stmt->fetchAll();

// Si modification, récupérer l'utilisateur
if ($userId) {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$userId]);
    $user = $stmt->fetch();
    if (!$user) {
        setFlash('error', "Utilisateur non trouvé.");
        redirect(APP_URL . '/admin/utilisateurs.php');
    }
    $pageTitle = "Modifier l'utilisateur";
} else {
    $pageTitle = "Nouvel utilisateur";
}

// Traitement du formulaire
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nom = trim($_POST['nom'] ?? '');
    $prenom = trim($_POST['prenom'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $role = $_POST['role'] ?? 'employe';
    $managerId = !empty($_POST['manager_id']) ? (int)$_POST['manager_id'] : null;
    $password = $_POST['password'] ?? '';
    $actif = isset($_POST['actif']) ? 1 : 0;
    
    // Validation
    if (empty($nom)) $errors[] = "Le nom est requis.";
    if (empty($prenom)) $errors[] = "Le prénom est requis.";
    if (empty($email)) $errors[] = "L'email est requis.";
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = "L'email n'est pas valide.";
    if (!$userId && empty($password)) $errors[] = "Le mot de passe est requis pour un nouvel utilisateur.";
    if ($password && strlen($password) < 6) $errors[] = "Le mot de passe doit contenir au moins 6 caractères.";
    
    // Vérifier l'unicité de l'email
    $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
    $stmt->execute([$email, $userId ?? 0]);
    if ($stmt->fetch()) {
        $errors[] = "Cet email est déjà utilisé.";
    }
    
    if (empty($errors)) {
        try {
            if ($userId) {
                // Modification
                if ($password) {
                    $stmt = $pdo->prepare("
                        UPDATE users SET nom = ?, prenom = ?, email = ?, role = ?, manager_id = ?, mot_de_passe = ?, actif = ?
                        WHERE id = ?
                    ");
                    $stmt->execute([$nom, $prenom, $email, $role, $managerId, password_hash($password, PASSWORD_DEFAULT), $actif, $userId]);
                } else {
                    $stmt = $pdo->prepare("
                        UPDATE users SET nom = ?, prenom = ?, email = ?, role = ?, manager_id = ?, actif = ?
                        WHERE id = ?
                    ");
                    $stmt->execute([$nom, $prenom, $email, $role, $managerId, $actif, $userId]);
                }
                setFlash('success', "Utilisateur modifié avec succès.");
            } else {
                // Création
                $stmt = $pdo->prepare("
                    INSERT INTO users (nom, prenom, email, role, manager_id, mot_de_passe, actif)
                    VALUES (?, ?, ?, ?, ?, ?, ?)
                ");
                $stmt->execute([$nom, $prenom, $email, $role, $managerId, password_hash($password, PASSWORD_DEFAULT), $actif]);
                setFlash('success', "Utilisateur créé avec succès.");
            }
            redirect(APP_URL . '/admin/utilisateurs.php');
        } catch (PDOException $e) {
            $errors[] = "Une erreur est survenue lors de l'enregistrement.";
        }
    }
}

require_once __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h4 class="mb-0"><?= $pageTitle ?></h4>
    <a href="utilisateurs.php" class="btn btn-outline-secondary">
        <i class="bi bi-arrow-left me-2"></i>Retour
    </a>
</div>

<?php if (!empty($errors)): ?>
    <div class="alert alert-danger">
        <ul class="mb-0">
            <?php foreach ($errors as $error): ?>
                <li><?= e($error) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<div class="card">
    <div class="card-body">
        <form method="POST">
            <div class="row g-3">
                <div class="col-md-6">
                    <label for="prenom" class="form-label">Prénom *</label>
                    <input type="text" class="form-control" id="prenom" name="prenom" 
                           value="<?= e($_POST['prenom'] ?? $user['prenom'] ?? '') ?>" required>
                </div>
                <div class="col-md-6">
                    <label for="nom" class="form-label">Nom *</label>
                    <input type="text" class="form-control" id="nom" name="nom" 
                           value="<?= e($_POST['nom'] ?? $user['nom'] ?? '') ?>" required>
                </div>
                <div class="col-md-6">
                    <label for="email" class="form-label">Email *</label>
                    <input type="email" class="form-control" id="email" name="email" 
                           value="<?= e($_POST['email'] ?? $user['email'] ?? '') ?>" required>
                </div>
                <div class="col-md-6">
                    <label for="password" class="form-label">
                        Mot de passe <?= $userId ? '(laisser vide pour conserver)' : '*' ?>
                    </label>
                    <input type="password" class="form-control" id="password" name="password" 
                           <?= !$userId ? 'required' : '' ?>>
                </div>
                <div class="col-md-6">
                    <label for="role" class="form-label">Rôle *</label>
                    <select class="form-select" id="role" name="role" required>
                        <option value="employe" <?= ($_POST['role'] ?? $user['role'] ?? '') === 'employe' ? 'selected' : '' ?>>Employé</option>
                        <option value="manager" <?= ($_POST['role'] ?? $user['role'] ?? '') === 'manager' ? 'selected' : '' ?>>Manager</option>
                        <option value="admin" <?= ($_POST['role'] ?? $user['role'] ?? '') === 'admin' ? 'selected' : '' ?>>Administrateur</option>
                    </select>
                </div>
                <div class="col-md-6">
                    <label for="manager_id" class="form-label">Manager (pour les employés)</label>
                    <select class="form-select" id="manager_id" name="manager_id">
                        <option value="">-- Aucun --</option>
                        <?php foreach ($managers as $manager): ?>
                            <option value="<?= $manager['id'] ?>" 
                                    <?= ($_POST['manager_id'] ?? $user['manager_id'] ?? '') == $manager['id'] ? 'selected' : '' ?>>
                                <?= e($manager['prenom'] . ' ' . $manager['nom']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-12">
                    <div class="form-check">
                        <input type="checkbox" class="form-check-input" id="actif" name="actif" value="1"
                               <?= ($_POST['actif'] ?? $user['actif'] ?? 1) ? 'checked' : '' ?>>
                        <label class="form-check-label" for="actif">Utilisateur actif</label>
                    </div>
                </div>
            </div>
            <div class="mt-4">
                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-save me-2"></i>Enregistrer
                </button>
            </div>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
