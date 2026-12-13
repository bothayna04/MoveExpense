<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Vérifier si les fonctions existent déjà (définies dans config.php)
if (!function_exists('isLoggedIn')) {
    function isLoggedIn() {
        return isset($_SESSION['user_id']);
    }
}

if (!function_exists('requireLogin')) {
    function requireLogin() {
        if (!isLoggedIn()) {
            $url = defined('APP_URL') ? APP_URL . '/auth/login.php' : (defined('BASE_URL') ? BASE_URL . 'auth/login.php' : '../auth/login.php');
            header('Location: ' . $url);
            exit;
        }
    }
}

if (!function_exists('hasRole')) {
    function hasRole($role) {
        // Accepte les deux clés de session pour compatibilité
        $currentRole = $_SESSION['role'] ?? $_SESSION['user_role'] ?? null;
        if (is_array($role)) {
            return in_array($currentRole, $role, true);
        }
        return $currentRole === $role;
    }
}

if (!function_exists('requireRole')) {
    function requireRole($role) {
        requireLogin();
        if (!hasRole($role)) {
            $url = defined('APP_URL') ? APP_URL . '/index.php' : (defined('BASE_URL') ? BASE_URL . 'index.php' : '../index.php');
            header('Location: ' . $url);
            exit;
        }
    }
}

function getUserId() {
    return $_SESSION['user_id'] ?? null;
}

function getUserRole() {
    return $_SESSION['role'] ?? $_SESSION['user_role'] ?? null;
}

function getUserName() {
    $nom = $_SESSION['nom'] ?? $_SESSION['user_nom'] ?? '';
    $prenom = $_SESSION['prenom'] ?? $_SESSION['user_prenom'] ?? '';
    return trim($prenom . ' ' . $nom);
}

function getManagerId() {
    // Si déjà en session, le retourner
    if (isset($_SESSION['manager_id'])) {
        return $_SESSION['manager_id'];
    }
    
    // Sinon, récupérer depuis la base de données
    if (isset($_SESSION['user_id'])) {
        try {
            require_once __DIR__ . '/database.php';
            $database = new Database();
            $db = $database->getConnection();
            
            $query = "SELECT manager_id FROM users WHERE id = :user_id";
            $stmt = $db->prepare($query);
            $stmt->execute([':user_id' => $_SESSION['user_id']]);
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($result && isset($result['manager_id'])) {
                $_SESSION['manager_id'] = $result['manager_id']; // Mettre en cache pour la suite
                return $result['manager_id'];
            }
        } catch (Exception $e) {
            // En cas d'erreur, retourner null
            return null;
        }
    }
    
    return null;
}