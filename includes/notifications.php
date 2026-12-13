<?php
/**
 * Système de notifications amélioré
 * Utilise la table notifications existante
 */

require_once __DIR__ . '/../config/database.php';

/**
 * Créer une notification pour un utilisateur
 * 
 * @param int $user_id ID de l'utilisateur
 * @param string $type Type de notification (validation, rejet, nouvelle_demande, etc.)
 * @param string $message Message de la notification
 * @return bool Succès de l'opération
 */
function createNotification($user_id, $type, $message) {
    try {
        $database = new Database();
        $db = $database->getConnection();
        
        $query = "INSERT INTO notifications (user_id, type, message, lu, created_at) 
                  VALUES (:user_id, :type, :message, 0, NOW())";
        
        $stmt = $db->prepare($query);
        $stmt->bindParam(':user_id', $user_id);
        $stmt->bindParam(':type', $type);
        $stmt->bindParam(':message', $message);
        
        return $stmt->execute();
    } catch (PDOException $e) {
        // En mode debug, on veut voir l'erreur !
        if (strpos($_SERVER['REQUEST_URI'], 'check_config.php') !== false) {
             echo "<div style='background:#f8d7da;color:#721c24;padding:10px;border:1px solid #f5c6cb;margin:10px 0;'>
                    <strong>Erreur SQL :</strong> " . $e->getMessage() . "
                  </div>";
        }
        error_log("Erreur création notification: " . $e->getMessage());
        return false;
    }
}

/**
 * Récupérer les notifications non lues d'un utilisateur
 * 
 * @param int $user_id ID de l'utilisateur
 * @param int $limit Nombre maximum de notifications
 * @return array Liste des notifications
 */
function getUnreadNotifications($user_id, $limit = 10) {
    try {
        $database = new Database();
        $db = $database->getConnection();
        
        $query = "SELECT * FROM notifications 
                  WHERE user_id = :user_id AND lu = 0 
                  ORDER BY created_at DESC 
                  LIMIT :limit";
        
        $stmt = $db->prepare($query);
        $stmt->bindParam(':user_id', $user_id, PDO::PARAM_INT);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        
        return $stmt->fetchAll();
    } catch (PDOException $e) {
        error_log("Erreur récupération notifications: " . $e->getMessage());
        return [];
    }
}

/**
 * Récupérer toutes les notifications d'un utilisateur
 * 
 * @param int $user_id ID de l'utilisateur
 * @param int $limit Nombre maximum de notifications
 * @return array Liste des notifications
 */
function getAllNotifications($user_id, $limit = 20) {
    try {
        $database = new Database();
        $db = $database->getConnection();
        
        $query = "SELECT * FROM notifications 
                  WHERE user_id = :user_id 
                  ORDER BY created_at DESC 
                  LIMIT :limit";
        
        $stmt = $db->prepare($query);
        $stmt->bindParam(':user_id', $user_id, PDO::PARAM_INT);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        
        return $stmt->fetchAll();
    } catch (PDOException $e) {
        error_log("Erreur récupération notifications: " . $e->getMessage());
        return [];
    }
}

/**
 * Compter les notifications non lues
 * 
 * @param int $user_id ID de l'utilisateur
 * @return int Nombre de notifications non lues
 */
function countUnreadNotifications($user_id) {
    try {
        $database = new Database();
        $db = $database->getConnection();
        
        $query = "SELECT COUNT(*) as count FROM notifications 
                  WHERE user_id = :user_id AND lu = 0";
        
        $stmt = $db->prepare($query);
        $stmt->bindParam(':user_id', $user_id, PDO::PARAM_INT);
        $stmt->execute();
        
        $result = $stmt->fetch();
        return (int)$result['count'];
    } catch (PDOException $e) {
        error_log("Erreur comptage notifications: " . $e->getMessage());
        return 0;
    }
}

/**
 * Marquer une notification comme lue
 * 
 * @param int $notification_id ID de la notification
 * @param int $user_id ID de l'utilisateur (vérification de sécurité)
 * @return bool Succès de l'opération
 */
function markNotificationAsRead($notification_id, $user_id) {
    try {
        $database = new Database();
        $db = $database->getConnection();
        
        $query = "UPDATE notifications 
                  SET lu = 1 
                  WHERE id = :id AND user_id = :user_id";
        
        $stmt = $db->prepare($query);
        $stmt->bindParam(':id', $notification_id, PDO::PARAM_INT);
        $stmt->bindParam(':user_id', $user_id, PDO::PARAM_INT);
        
        return $stmt->execute();
    } catch (PDOException $e) {
        error_log("Erreur marquage notification: " . $e->getMessage());
        return false;
    }
}

/**
 * Marquer toutes les notifications comme lues
 * 
 * @param int $user_id ID de l'utilisateur
 * @return bool Succès de l'opération
 */
function markAllNotificationsAsRead($user_id) {
    try {
        $database = new Database();
        $db = $database->getConnection();
        
        $query = "UPDATE notifications 
                  SET lu = 1 
                  WHERE user_id = :user_id AND lu = 0";
        
        $stmt = $db->prepare($query);
        $stmt->bindParam(':user_id', $user_id, PDO::PARAM_INT);
        
        return $stmt->execute();
    } catch (PDOException $e) {
        error_log("Erreur marquage toutes notifications: " . $e->getMessage());
        return false;
    }
}

/**
 * Supprimer une notification
 * 
 * @param int $notification_id ID de la notification
 * @param int $user_id ID de l'utilisateur (vérification de sécurité)
 * @return bool Succès de l'opération
 */
function deleteNotification($notification_id, $user_id) {
    try {
        $database = new Database();
        $db = $database->getConnection();
        
        $query = "DELETE FROM notifications 
                  WHERE id = :id AND user_id = :user_id";
        
        $stmt = $db->prepare($query);
        $stmt->bindParam(':id', $notification_id, PDO::PARAM_INT);
        $stmt->bindParam(':user_id', $user_id, PDO::PARAM_INT);
        
        return $stmt->execute();
    } catch (PDOException $e) {
        error_log("Erreur suppression notification: " . $e->getMessage());
        return false;
    }
}

/**
 * Obtenir l'icône selon le type de notification
 * 
 * @param string $type Type de notification
 * @return string Classe Bootstrap Icon
 */
function getNotificationIcon($type) {
    $icons = [
        'validation' => 'bi-check-circle',
        'rejet' => 'bi-x-circle',
        'nouvelle_demande' => 'bi-file-earmark-plus',
        'remboursement' => 'bi-cash-coin',
        'info' => 'bi-info-circle',
        'warning' => 'bi-exclamation-triangle',
        'success' => 'bi-check-circle-fill'
    ];
    
    return $icons[$type] ?? 'bi-bell';
}

/**
 * Obtenir la classe Bootstrap selon le type de notification
 * 
 * @param string $type Type de notification
 * @return string Classe Bootstrap
 */
function getNotificationClass($type) {
    $classes = [
        'validation' => 'success',
        'rejet' => 'danger',
        'nouvelle_demande' => 'info',
        'remboursement' => 'success',
        'info' => 'info',
        'warning' => 'warning',
        'success' => 'success'
    ];
    
    return $classes[$type] ?? 'secondary';
}

