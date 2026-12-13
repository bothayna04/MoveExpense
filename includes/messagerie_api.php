<?php
/**
 * API AJAX pour la messagerie
 * Permet de récupérer les messages en temps réel
 */

session_start();
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/messagerie.php';

header('Content-Type: application/json');

// Vérifier que l'utilisateur est connecté
if (!isLoggedIn()) {
    echo json_encode(['error' => 'Non authentifié']);
    exit;
}

$user_id = $_SESSION['user_id'];
$action = $_GET['action'] ?? $_POST['action'] ?? 'count';

try {
    switch ($action) {
        case 'count':
            // Compter les messages non lus
            $count = countMessagesNonLus($user_id);
            
            echo json_encode([
                'success' => true,
                'count' => $count
            ]);
            break;
            
        case 'conversations':
            // Récupérer les conversations
            $conversations = getConversations($user_id);
            
            echo json_encode([
                'success' => true,
                'conversations' => $conversations
            ]);
            break;
            
        case 'messages':
            // Récupérer les messages d'une conversation
            $autre_user_id = intval($_GET['user_id'] ?? 0);
            
            if (!$autre_user_id) {
                echo json_encode(['error' => 'ID utilisateur manquant']);
                exit;
            }
            
            $messages = getMessagesConversation($user_id, $autre_user_id);
            
            // Marquer comme lus
            marquerMessagesLus($user_id, $autre_user_id);
            
            echo json_encode([
                'success' => true,
                'messages' => $messages
            ]);
            break;
            
        case 'send':
            // Envoyer un message
            $destinataire_id = intval($_POST['destinataire_id'] ?? 0);
            $message = trim($_POST['message'] ?? '');
            $sujet = trim($_POST['sujet'] ?? '');
            
            if (empty($destinataire_id) || empty($message)) {
                echo json_encode(['error' => 'Champs manquants']);
                exit;
            }
            
            if (!peutEnvoyerMessage($user_id, $destinataire_id)) {
                echo json_encode(['error' => 'Permission refusée']);
                exit;
            }
            
            $message_id = envoyerMessage($user_id, $destinataire_id, $message, $sujet);
            
            if ($message_id) {
                echo json_encode([
                    'success' => true,
                    'message_id' => $message_id
                ]);
            } else {
                echo json_encode(['error' => 'Erreur lors de l\'envoi']);
            }
            break;
            
        default:
            echo json_encode(['error' => 'Action invalide']);
    }
} catch (Exception $e) {
    error_log("Erreur API messagerie: " . $e->getMessage());
    echo json_encode(['error' => 'Erreur serveur']);
}

