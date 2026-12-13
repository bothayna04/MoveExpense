<?php
/**
 * sidebar_counts.php - Helper pour obtenir les compteurs de notifications et messages
 * Ce fichier doit être inclus dans toutes les pages avec une sidebar
 */

// S'assurer que les fichiers nécessaires sont inclus
$base_path = dirname(__DIR__);

// Inclure les fichiers si pas déjà fait
if (!function_exists('countMessagesNonLus')) {
    require_once $base_path . '/includes/messagerie.php';
}

if (!function_exists('countUnreadNotifications')) {
    require_once $base_path . '/includes/notifications.php';
}

// Obtenir l'ID utilisateur
$sidebar_user_id = null;
if (function_exists('getUserId')) {
    $sidebar_user_id = getUserId();
} elseif (isset($_SESSION['user_id'])) {
    $sidebar_user_id = $_SESSION['user_id'];
}

// Initialiser les compteurs
$notifications_non_lues = 0;
$messages_non_lus = 0;

if ($sidebar_user_id) {
    try {
        $notifications_non_lues = countUnreadNotifications($sidebar_user_id);
    } catch (Exception $e) {
        $notifications_non_lues = 0;
    }
    
    try {
        $messages_non_lus = countMessagesNonLus($sidebar_user_id);
    } catch (Exception $e) {
        $messages_non_lus = 0;
    }
}
?>
