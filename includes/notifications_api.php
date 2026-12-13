<?php
/**
 * API AJAX pour les notifications
 * Permet de récupérer et mettre à jour les notifications en temps réel
 */

session_start();
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/notifications.php';

header('Content-Type: application/json');

// Vérifier que l'utilisateur est connecté
if (!isLoggedIn()) {
    echo json_encode(['error' => 'Non authentifié']);
    exit;
}

$user_id = $_SESSION['user_id'];
$action = $_GET['action'] ?? $_POST['action'] ?? 'get';

try {
    switch ($action) {
        case 'get':
            // Récupérer les notifications non lues
            $notifications = getUnreadNotifications($user_id, 10);
            $count = countUnreadNotifications($user_id);
            
            echo json_encode([
                'success' => true,
                'count' => $count,
                'notifications' => $notifications
            ]);
            break;
            
        case 'get_all':
            // Récupérer toutes les notifications
            $notifications = getAllNotifications($user_id, 20);
            
            echo json_encode([
                'success' => true,
                'notifications' => $notifications
            ]);
            break;
            
        case 'count':
            // Compter les notifications non lues
            $count = countUnreadNotifications($user_id);
            
            echo json_encode([
                'success' => true,
                'count' => $count
            ]);
            break;
            
        case 'mark_read':
            // Marquer une notification comme lue
            $notification_id = $_POST['notification_id'] ?? null;
            
            if (!$notification_id) {
                echo json_encode(['error' => 'ID de notification manquant']);
                exit;
            }
            
            $success = markNotificationAsRead($notification_id, $user_id);
            
            echo json_encode([
                'success' => $success
            ]);
            break;
            
        case 'mark_all_read':
            // Marquer toutes les notifications comme lues
            $success = markAllNotificationsAsRead($user_id);
            
            echo json_encode([
                'success' => $success
            ]);
            break;
            
        case 'delete':
            // Supprimer une notification
            $notification_id = $_POST['notification_id'] ?? null;
            
            if (!$notification_id) {
                echo json_encode(['error' => 'ID de notification manquant']);
                exit;
            }
            
            $success = deleteNotification($notification_id, $user_id);
            
            echo json_encode([
                'success' => $success
            ]);
            break;
            
        default:
            echo json_encode(['error' => 'Action non reconnue']);
            break;
    }
} catch (Exception $e) {
    echo json_encode([
        'error' => 'Erreur serveur: ' . $e->getMessage()
    ]);
}

