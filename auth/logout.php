<?php
require_once __DIR__ . '/../config/config.php';

// Démarrer la session si elle n'est pas déjà démarrée
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Sauvegarder le message flash avant de nettoyer
$flash_message = 'Vous avez été déconnecté avec succès.';

// Nettoyer toutes les variables de session
$_SESSION = array();

// Régénérer l'ID de session pour la sécurité
session_regenerate_id(true);

// Définir le message de succès dans la nouvelle session
setFlash('success', $flash_message);

// Rediriger vers la page de connexion
redirect(APP_URL . '/auth/login.php');
?>