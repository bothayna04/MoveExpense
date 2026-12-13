<?php
// Configuration de l'application
// Vérifier si les constantes existent déjà (définies dans config.php)
if (!defined('APP_NAME')) {
    define('APP_NAME', 'Gestion des Frais de Déplacement');
}
// Harmonise avec APP_URL défini dans config/config.php si présent
if (!defined('APP_URL')) {
    define('BASE_URL', 'http://localhost/php-app/');
} else {
    // Assure un slash final pour les redirections héritées
    define('BASE_URL', rtrim(APP_URL, '/') . '/');
}
define('UPLOAD_DIR', __DIR__ . '/../assets/uploads/');
if (!defined('MAX_FILE_SIZE')) {
    define('MAX_FILE_SIZE', 5242880); // 5MB
}
if (!defined('ALLOWED_EXTENSIONS')) {
    define('ALLOWED_EXTENSIONS', ['pdf', 'jpg', 'jpeg', 'png', 'gif']);
}

// Statuts des demandes
define('STATUT_BROUILLON', 'brouillon');
define('STATUT_SOUMISE', 'soumise');
define('STATUT_VALIDEE_MANAGER', 'validee_manager');
define('STATUT_REJETEE_MANAGER', 'rejetee_manager');
define('STATUT_VALIDEE_ADMIN', 'validee_admin');
define('STATUT_REJETEE_ADMIN', 'rejetee_admin');
define('STATUT_REMBOURSEE', 'remboursee');

// Rôles
define('ROLE_EMPLOYE', 'employe');
define('ROLE_MANAGER', 'manager');
define('ROLE_ADMIN', 'admin');

// Taux kilométrique (€/km)
define('TAUX_KM_DEFAULT', 0.35);

// Fonctions utilitaires
function formatMontant($montant) {
    return number_format($montant, 2, ',', ' ') . ' €';
}

function getBadgeStatut($statut) {
    $badges = [
        'brouillon' => 'secondary',
        'soumise' => 'info',
        'validee_manager' => 'primary',
        'rejetee_manager' => 'danger',
        'validee_admin' => 'success',
        'rejetee_admin' => 'danger',
        'remboursee' => 'success'
    ];
    
    $labels = [
        'brouillon' => 'Brouillon',
        'soumise' => 'En attente',
        'validee_manager' => 'Validée Manager',
        'rejetee_manager' => 'Rejetée Manager',
        'validee_admin' => 'Validée Admin',
        'rejetee_admin' => 'Rejetée Admin',
        'remboursee' => 'Remboursée'
    ];
    
    $classe = $badges[$statut] ?? 'secondary';
    $label = $labels[$statut] ?? $statut;
    
    return '<span class="badge bg-' . $classe . '">' . htmlspecialchars($label) . '</span>';
}

function genererNumeroDemande() {
    return 'DF' . date('Ym') . rand(1000, 9999);
}

function securiser($data) {
    return htmlspecialchars(strip_tags(trim($data)));
}

function uploadFichier($file, $demande_id) {
    $target_dir = UPLOAD_DIR . $demande_id . '/';
    
    if (!file_exists($target_dir)) {
        mkdir($target_dir, 0777, true);
    }
    
    $file_extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    
    if (!in_array($file_extension, ALLOWED_EXTENSIONS)) {
        return ['success' => false, 'message' => 'Extension non autorisée'];
    }
    
    if ($file['size'] > MAX_FILE_SIZE) {
        return ['success' => false, 'message' => 'Fichier trop volumineux (max 5MB)'];
    }
    
    $new_filename = uniqid() . '_' . time() . '.' . $file_extension;
    $target_file = $target_dir . $new_filename;
    
    if (move_uploaded_file($file['tmp_name'], $target_file)) {
        return ['success' => true, 'filename' => $demande_id . '/' . $new_filename];
    }
    
    return ['success' => false, 'message' => 'Erreur lors de l\'upload'];
}