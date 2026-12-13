<?php
// Vérifier si l'utilisateur est connecté
function estConnecte() {
    return isset($_SESSION['user_id']);
}

// Vérifier le rôle de l'utilisateur
function aRole($role) {
    return isset($_SESSION['role']) && $_SESSION['role'] === $role;
}

// Rediriger selon le rôle
function redirigerSelonRole() {
    if (!estConnecte()) {
        header('Location: ../login.php');
        exit;
    }
    
    $role = $_SESSION['role'];
    $current_dir = basename(dirname($_SERVER['PHP_SELF']));
    
    if ($role !== $current_dir && $current_dir !== 'gestion-frais') {
        header('Location: ../' . $role . '/dashboard.php');
        exit;
    }
}

// Formater le statut
function formaterStatut($statut) {
    $statuts = [
        'en_attente' => '<span class="badge bg-warning">En attente</span>',
        'validee_manager' => '<span class="badge bg-info">Validée Manager</span>',
        'rejetee_manager' => '<span class="badge bg-danger">Rejetée Manager</span>',
        'approuvee_admin' => '<span class="badge bg-success">Approuvée</span>',
        'rejetee_admin' => '<span class="badge bg-danger">Rejetée Admin</span>'
    ];
    return $statuts[$statut] ?? $statut;
}

// Formater la date
function formaterDate($date) {
    return date('d/m/Y', strtotime($date));
}

// Formater le montant
function formaterMontant($montant) {
    return number_format($montant, 2, ',', ' ') . ' DH';
}

// Upload de fichier
function uploaderFichier($fichier) {
    $upload_dir = '../assets/uploads/';
    $allowed_types = ['image/jpeg', 'image/png', 'image/jpg', 'application/pdf'];
    $max_size = 5 * 1024 * 1024; // 5MB
    
    if ($fichier['error'] !== UPLOAD_ERR_OK) {
        return ['success' => false, 'message' => 'Erreur lors de l\'upload'];
    }
    
    if (!in_array($fichier['type'], $allowed_types)) {
        return ['success' => false, 'message' => 'Type de fichier non autorisé'];
    }
    
    if ($fichier['size'] > $max_size) {
        return ['success' => false, 'message' => 'Fichier trop volumineux'];
    }
    
    $extension = pathinfo($fichier['name'], PATHINFO_EXTENSION);
    $filename = uniqid() . '_' . time() . '.' . $extension;
    $filepath = $upload_dir . $filename;
    
    if (move_uploaded_file($fichier['tmp_name'], $filepath)) {
        return ['success' => true, 'filename' => $filename];
    }
    
    return ['success' => false, 'message' => 'Erreur lors du déplacement du fichier'];
}

// Nettoyer les données
function nettoyer($data) {
    return htmlspecialchars(strip_tags(trim($data)));
}
?>