<?php
session_start();
require_once '../config/database.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    
    if (empty($email) || empty($password)) {
        $_SESSION['error'] = "Veuillez remplir tous les champs";
        header('Location: ../auth/login.php'); // CORRIGÉ
        exit;
    }
    
    $database = new Database();
    $db = $database->getConnection();
    
    $query = "SELECT id, nom, prenom, email, mot_de_passe, role, manager_id 
              FROM users 
              WHERE email = :email ";
    
    $stmt = $db->prepare($query);
    $stmt->bindParam(':email', $email);
    $stmt->execute();
    
    if ($stmt->rowCount() == 1) {
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (password_verify($password, $user['mot_de_passe'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['nom'] = $user['nom'];
            $_SESSION['prenom'] = $user['prenom'];
            $_SESSION['email'] = $user['email'];
            $_SESSION['user_role'] = $user['role'];
            $_SESSION['role'] = $user['role']; // Pour compatibilité
            $_SESSION['manager_id'] = $user['manager_id']; // Stocker le manager_id
            
            switch ($user['role']) {
                case 'admin':
                    header('Location: ../admin/dashboard.php');
                    break;
                case 'manager':
                    header('Location: ../manager/dashboard.php');
                    break;
                case 'employe':
                    header('Location: ../employe/dashboard.php');
                    break;
                default:
                    header('Location: ../index.php');
            }
            exit;
        }
    }
    
    $_SESSION['error'] = "Email ou mot de passe incorrect";
    header('Location: ../auth/login.php'); // CORRIGÉ
    exit;
}

header('Location: ../auth/login.php'); // CORRIGÉ
exit;
?>