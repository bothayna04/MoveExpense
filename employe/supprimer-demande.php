<?php
session_start();
require_once '../config/database.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'employe') {
    header('Location: ../login.php');
    exit;
}

$demande_id = $_GET['id'] ?? 0;
$user_id = $_SESSION['user_id'];

$database = new Database();
$db = $database->getConnection();

// Vérifier que la demande existe, appartient à l'utilisateur et est en brouillon
$query = "SELECT * FROM demandes_frais WHERE id = :id AND user_id = :user_id AND statut = 'brouillon'";
$stmt = $db->prepare($query);
$stmt->execute([':id' => $demande_id, ':user_id' => $user_id]);
$demande = $stmt->fetch();

if ($demande) {
    try {
        // Supprimer la demande (les lignes seront supprimées en cascade grâce au ON DELETE CASCADE)
        $query = "DELETE FROM demandes_frais WHERE id = :id";
        $stmt = $db->prepare($query);
        $stmt->execute([':id' => $demande_id]);
        
        $_SESSION['success'] = "Demande supprimée avec succès";
    } catch (Exception $e) {
        $_SESSION['error'] = "Erreur lors de la suppression : " . $e->getMessage();
    }
} else {
    $_SESSION['error'] = "Impossible de supprimer cette demande. Elle n'existe pas ou n'est plus en brouillon.";
}

header('Location: mes-demandes.php');
exit;
?>