<?php
/**
 * Configuration générale de l'application
 */

// --- Démarrage de la session (safe)
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// --- Paramètres de debug (seulement en dev)
// ini_set('display_errors', 1);
// ini_set('display_startup_errors', 1);
// error_reporting(E_ALL);

// --- Configuration de l'application
define('APP_NAME', 'MoveExpense');
define('APP_VERSION', '1.0.0');

// --- Adresse IP locale pour l'accès mobile (QR Code)
// Mettez ici l'IP de votre PC sur votre réseau WiFi
// Trouvez-la avec: ipconfig dans le terminal
define('LOCAL_IP', getenv('MOVEEXPENSE_LOCAL_IP') ?: 'localhost');

// URL de base dynamique - s'adapte automatiquement à l'hôte (localhost ou IP)
$protocol = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') ? 'https' : 'http';
$host = $_SERVER['HTTP_HOST'] ?? 'localhost';
define('APP_URL', rtrim(getenv('MOVEEXPENSE_APP_URL') ?: 'http://localhost/php-app', '/'));

// --- Chemins
define('ROOT_PATH', dirname(__DIR__));          // si config/ se trouve à la racine (ex: project/config/config.php)
define('UPLOAD_PATH', ROOT_PATH . '/uploads/'); // adapte si tu veux utiliser assets/uploads: ROOT_PATH . '/assets/uploads/'
define('MAX_FILE_SIZE', 5 * 1024 * 1024); // 5 Mo

// --- Extensions autorisées pour les justificatifs (PHP 7+)
define('ALLOWED_EXTENSIONS', ['pdf', 'jpg', 'jpeg', 'png']);

/**
 * Connexion à la base de données avec PDO
 */
function getConnection() {
    $host = getenv('MOVEEXPENSE_DB_HOST') ?: '127.0.0.1';
    $db = getenv('MOVEEXPENSE_DB_NAME') ?: 'gestion_frais_deplacement';
    $user = getenv('MOVEEXPENSE_DB_USER') ?: 'moveexpense';
    $pass = getenv('MOVEEXPENSE_DB_PASSWORD');
    if ($pass === false || $pass === '') { die('Configure MOVEEXPENSE_DB_PASSWORD.'); }
    $charset = 'utf8mb4';

    $dsn = "mysql:host=$host;dbname=$db;charset=$charset";
    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];

    try {
        return new PDO($dsn, $user, $pass, $options);
    } catch (PDOException $e) {
        // En dev: afficher l'erreur, en prod: logger et message générique
        if (defined('DEBUG') && DEBUG) {
            die("Erreur de connexion à la base de données : " . $e->getMessage());
        } else {
            die("Erreur de connexion à la base de données.");
        }
    }
}

/**
 * Fonctions utilitaires
 */

// Redirection (assure-toi qu'aucun output n'a été envoyé avant)
function redirect($url) {
    header("Location: $url");
    exit();
}

// Vérification de connexion
function isLoggedIn() {
    return !empty($_SESSION['user_id']);
}

// Vérification du rôle (compatibilité avec clés de session existantes)
function hasRole($role) {
    if (!isLoggedIn()) return false;
    $sessionRole = $_SESSION['user_role'] ?? $_SESSION['role'] ?? null;
    if (is_array($role)) {
        return in_array($sessionRole, $role, true);
    }
    return $sessionRole === $role;
}

// Protection des pages
function requireLogin() {
    if (!isLoggedIn()) {
        setFlash('error', "Vous devez être connecté pour accéder à cette page.");
        // Ajout du slash manquant
        redirect(APP_URL . '/auth/login.php');
    }
}

// Protection par rôle
function requireRole($roles) {
    requireLogin();
    if (!hasRole($roles)) {
        setFlash('error', "Vous n'avez pas les droits pour accéder à cette page.");
        redirect(APP_URL . '/auth/index.php');
    }
}

// Échappement HTML
function e($string) {
    return htmlspecialchars($string, ENT_QUOTES, 'UTF-8');
}

// Messages flash (cohérent : setFlash/getFlash)
function setFlash($type, $message) {
    $_SESSION['flash_' . $type] = $message;
}

function getFlash($type) {
    $key = 'flash_' . $type;
    if (isset($_SESSION[$key])) {
        $message = $_SESSION[$key];
        unset($_SESSION[$key]);
        return $message;
    }
    return null;
}

// Formater une date
function formatDate($date, $format = 'd/m/Y') {
    return date($format, strtotime($date));
}

// Formater un montant
function formatMoney($amount) {
    return number_format((float)$amount, 2, ',', ' ') . ' €';
}

// Générer un nom de fichier unique
function generateFileName($extension) {
    return uniqid('', true) . '.' . ltrim($extension, '.');
}

// Labels des statuts
function getStatutLabel($statut) {
    // Harmonisé avec config/constants.php
    $labels = [
        'brouillon' => ['text' => 'Brouillon', 'class' => 'bg-secondary'],
        'soumise' => ['text' => 'En attente', 'class' => 'bg-info'],
        'validee_manager' => ['text' => 'Validée Manager', 'class' => 'bg-primary'],
        'rejetee_manager' => ['text' => 'Rejetée Manager', 'class' => 'bg-danger'],
        'validee_admin' => ['text' => 'Validée Admin', 'class' => 'bg-success'],
        'rejetee_admin' => ['text' => 'Rejetée Admin', 'class' => 'bg-danger'],
        'remboursee' => ['text' => 'Remboursée', 'class' => 'bg-success'],
    ];
    return $labels[$statut] ?? ['text' => $statut, 'class' => 'bg-secondary'];
}
