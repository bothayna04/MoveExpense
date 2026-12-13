<?php
/**
 * Redirection vers la nouvelle page de notifications
 * Le dossier notifications a été déplacé dans chaque sous-dossier utilisateur
 */

session_start();
require_once __DIR__ . '/../config/session.php';

// Récupérer le rôle de l'utilisateur
$role = $_SESSION['role'] ?? $_SESSION['user_role'] ?? 'employe';

// Rediriger vers la page appropriée
$redirect_url = "../{$role}/notifications/voir.php";
header("Location: $redirect_url");
exit;
