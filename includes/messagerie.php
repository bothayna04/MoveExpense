<?php
/**
 * Système de messagerie
 * Permet la communication entre employé/manager et manager/admin
 */

require_once __DIR__ . '/../config/database.php';

/**
 * Envoyer un message
 * 
 * @param int $expediteur_id ID de l'expéditeur
 * @param int $destinataire_id ID du destinataire
 * @param string $message Contenu du message
 * @param string $sujet Sujet du message (optionnel)
 * @return int|false ID du message créé ou false en cas d'erreur
 */
function envoyerMessage($expediteur_id, $destinataire_id, $message, $sujet = null) {
    try {
        $database = new Database();
        $db = $database->getConnection();
        
        // Vérifier que l'expéditeur peut envoyer un message au destinataire
        if (!peutEnvoyerMessage($expediteur_id, $destinataire_id)) {
            error_log("Permission refusée: expediteur_id=$expediteur_id, destinataire_id=$destinataire_id");
            return false;
        }
        
        // Convertir le sujet en NULL si vide
        if (empty($sujet)) {
            $sujet = null;
        }
        
        $query = "INSERT INTO messages (expediteur_id, destinataire_id, sujet, message, lu, date_envoi) 
                  VALUES (:expediteur_id, :destinataire_id, :sujet, :message, 0, NOW())";
        
        $stmt = $db->prepare($query);
        $stmt->bindValue(':expediteur_id', $expediteur_id, PDO::PARAM_INT);
        $stmt->bindValue(':destinataire_id', $destinataire_id, PDO::PARAM_INT);
        $stmt->bindValue(':sujet', $sujet);
        $stmt->bindValue(':message', $message);
        
        if ($stmt->execute()) {
            $message_id = $db->lastInsertId();
            error_log("Message envoyé avec succès: ID=$message_id, expediteur_id=$expediteur_id, destinataire_id=$destinataire_id");
            return $message_id;
        }
        
        error_log("Échec de l'exécution de la requête INSERT");
        return false;
    } catch (PDOException $e) {
        error_log("Erreur envoi message: " . $e->getMessage());
        error_log("Trace: " . $e->getTraceAsString());
        return false;
    }
}

/**
 * Vérifier si un utilisateur peut envoyer un message à un autre
 * Règles :
 * - Employé peut envoyer à son manager
 * - Manager peut envoyer à ses employés et aux admins
 * - Admin peut envoyer à tous les managers
 * 
 * @param int $expediteur_id ID de l'expéditeur
 * @param int $destinataire_id ID du destinataire
 * @return bool
 */
function peutEnvoyerMessage($expediteur_id, $destinataire_id) {
    try {
        $database = new Database();
        $db = $database->getConnection();
        
        // Récupérer les rôles des deux utilisateurs
        $query = "SELECT id, role, manager_id FROM users WHERE id = :expediteur_id OR id = :destinataire_id";
        $stmt = $db->prepare($query);
        $stmt->execute([
            ':expediteur_id' => $expediteur_id,
            ':destinataire_id' => $destinataire_id
        ]);
        
        $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        if (count($users) != 2) {
            return false;
        }
        
        $expediteur = null;
        $destinataire = null;
        
        foreach ($users as $user) {
            if ($user['id'] == $expediteur_id) {
                $expediteur = $user;
            } else {
                $destinataire = $user;
            }
        }
        
        if (!$expediteur || !$destinataire) {
            return false;
        }
        
        // Employé peut envoyer à son manager
        if ($expediteur['role'] == 'employe' && $destinataire['role'] == 'manager' && $expediteur['manager_id'] == $destinataire_id) {
            return true;
        }
        
        // Manager peut envoyer à ses employés
        if ($expediteur['role'] == 'manager' && $destinataire['role'] == 'employe' && $destinataire['manager_id'] == $expediteur_id) {
            return true;
        }
        
        // Manager peut envoyer aux admins
        if ($expediteur['role'] == 'manager' && $destinataire['role'] == 'admin') {
            return true;
        }
        
        // Admin peut envoyer aux managers
        if ($expediteur['role'] == 'admin' && $destinataire['role'] == 'manager') {
            return true;
        }
        
        return false;
    } catch (PDOException $e) {
        error_log("Erreur vérification permission message: " . $e->getMessage());
        return false;
    }
}

/**
 * Récupérer les conversations d'un utilisateur
 * Retourne la liste des utilisateurs avec qui l'utilisateur a échangé des messages
 * 
 * @param int $user_id ID de l'utilisateur
 * @return array Liste des conversations
 */
function getConversations($user_id) {
    try {
        $database = new Database();
        $db = $database->getConnection();
        
        // Récupérer tous les utilisateurs avec qui l'utilisateur a échangé des messages
        // Utiliser des paramètres distincts pour éviter les conflits avec PDO
        $query = "SELECT DISTINCT
                    u.id,
                    u.nom,
                    u.prenom,
                    u.role
                  FROM messages m
                  INNER JOIN users u ON (
                    (m.expediteur_id = :user_id1 AND u.id = m.destinataire_id)
                    OR
                    (m.destinataire_id = :user_id2 AND u.id = m.expediteur_id)
                  )
                  WHERE m.expediteur_id = :user_id3 OR m.destinataire_id = :user_id4";
        
        $stmt = $db->prepare($query);
        $stmt->bindValue(':user_id1', $user_id, PDO::PARAM_INT);
        $stmt->bindValue(':user_id2', $user_id, PDO::PARAM_INT);
        $stmt->bindValue(':user_id3', $user_id, PDO::PARAM_INT);
        $stmt->bindValue(':user_id4', $user_id, PDO::PARAM_INT);
        $stmt->execute();
        
        $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        $conversations = [];
        
        // Pour chaque utilisateur, récupérer les détails de la conversation
        foreach ($users as $user) {
            $autre_user_id = $user['id'];
            
            // Récupérer le dernier message
            $query_last = "SELECT message, date_envoi 
                          FROM messages 
                          WHERE (expediteur_id = :user_id1 AND destinataire_id = :autre_id1)
                             OR (expediteur_id = :autre_id2 AND destinataire_id = :user_id2)
                          ORDER BY date_envoi DESC 
                          LIMIT 1";
            
            $stmt_last = $db->prepare($query_last);
            $stmt_last->bindValue(':user_id1', $user_id, PDO::PARAM_INT);
            $stmt_last->bindValue(':autre_id1', $autre_user_id, PDO::PARAM_INT);
            $stmt_last->bindValue(':autre_id2', $autre_user_id, PDO::PARAM_INT);
            $stmt_last->bindValue(':user_id2', $user_id, PDO::PARAM_INT);
            $stmt_last->execute();
            $last_msg = $stmt_last->fetch();
            
            // Compter les messages non lus
            $query_unread = "SELECT COUNT(*) as count 
                            FROM messages 
                            WHERE destinataire_id = :user_id 
                              AND expediteur_id = :autre_id 
                              AND lu = 0";
            
            $stmt_unread = $db->prepare($query_unread);
            $stmt_unread->execute([
                ':user_id' => $user_id,
                ':autre_id' => $autre_user_id
            ]);
            $unread = $stmt_unread->fetch();
            
            $conversations[] = [
                'id' => $user['id'],
                'nom' => $user['nom'],
                'prenom' => $user['prenom'],
                'role' => $user['role'],
                'dernier_message' => $last_msg ? $last_msg['message'] : 'Aucun message',
                'derniere_message_date' => $last_msg ? $last_msg['date_envoi'] : date('Y-m-d H:i:s'),
                'messages_non_lus' => (int)($unread['count'] ?? 0)
            ];
        }
        
        // Trier par date du dernier message (plus récent en premier)
        usort($conversations, function($a, $b) {
            return strtotime($b['derniere_message_date']) - strtotime($a['derniere_message_date']);
        });
        
        return $conversations;
    } catch (PDOException $e) {
        error_log("Erreur récupération conversations: " . $e->getMessage());
        return [];
    }
}

/**
 * Récupérer les messages d'une conversation entre deux utilisateurs
 * 
 * @param int $user_id ID de l'utilisateur actuel
 * @param int $autre_user_id ID de l'autre utilisateur
 * @return array Liste des messages
 */
function getMessagesConversation($user_id, $autre_user_id) {
    try {
        $database = new Database();
        $db = $database->getConnection();
        
        // Utiliser des paramètres distincts pour éviter les conflits avec PDO
        $query = "SELECT m.*, 
                    e.nom as expediteur_nom, e.prenom as expediteur_prenom,
                    d.nom as destinataire_nom, d.prenom as destinataire_prenom
                  FROM messages m
                  JOIN users e ON m.expediteur_id = e.id
                  JOIN users d ON m.destinataire_id = d.id
                  WHERE (m.expediteur_id = :user_id1 AND m.destinataire_id = :autre_user_id1)
                     OR (m.expediteur_id = :autre_user_id2 AND m.destinataire_id = :user_id2)
                  ORDER BY m.date_envoi ASC";
        
        $stmt = $db->prepare($query);
        $stmt->bindValue(':user_id1', $user_id, PDO::PARAM_INT);
        $stmt->bindValue(':autre_user_id1', $autre_user_id, PDO::PARAM_INT);
        $stmt->bindValue(':autre_user_id2', $autre_user_id, PDO::PARAM_INT);
        $stmt->bindValue(':user_id2', $user_id, PDO::PARAM_INT);
        $stmt->execute();
        
        $messages = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        return $messages;
    } catch (PDOException $e) {
        error_log("Erreur récupération messages: " . $e->getMessage());
        error_log("Query: " . $query);
        error_log("User ID: " . $user_id . ", Autre User ID: " . $autre_user_id);
        return [];
    }
}

/**
 * Marquer les messages comme lus
 * 
 * @param int $user_id ID de l'utilisateur
 * @param int $autre_user_id ID de l'autre utilisateur de la conversation
 * @return bool
 */
function marquerMessagesLus($user_id, $autre_user_id) {
    try {
        $database = new Database();
        $db = $database->getConnection();
        
        $query = "UPDATE messages 
                  SET lu = 1, date_lecture = NOW()
                  WHERE destinataire_id = :user_id 
                    AND expediteur_id = :autre_user_id 
                    AND lu = 0";
        
        $stmt = $db->prepare($query);
        return $stmt->execute([
            ':user_id' => $user_id,
            ':autre_user_id' => $autre_user_id
        ]);
    } catch (PDOException $e) {
        error_log("Erreur marquage messages lus: " . $e->getMessage());
        return false;
    }
}

/**
 * Compter les messages non lus d'un utilisateur
 * 
 * @param int $user_id ID de l'utilisateur
 * @return int Nombre de messages non lus
 */
function countMessagesNonLus($user_id) {
    try {
        $database = new Database();
        $db = $database->getConnection();
        
        $query = "SELECT COUNT(*) as count FROM messages 
                  WHERE destinataire_id = :user_id AND lu = 0";
        
        $stmt = $db->prepare($query);
        $stmt->execute([':user_id' => $user_id]);
        
        $result = $stmt->fetch();
        return (int)$result['count'];
    } catch (PDOException $e) {
        error_log("Erreur comptage messages non lus: " . $e->getMessage());
        return 0;
    }
}

/**
 * Récupérer les utilisateurs disponibles pour envoyer un message
 * Selon le rôle de l'utilisateur connecté
 * 
 * @param int $user_id ID de l'utilisateur
 * @return array Liste des utilisateurs disponibles
 */
function getUtilisateursDisponibles($user_id) {
    try {
        $database = new Database();
        $db = $database->getConnection();
        
        // Récupérer le rôle de l'utilisateur
        $query = "SELECT role, manager_id FROM users WHERE id = :user_id";
        $stmt = $db->prepare($query);
        $stmt->execute([':user_id' => $user_id]);
        $user = $stmt->fetch();
        
        if (!$user) {
            return [];
        }
        
        $users_disponibles = [];
        
        switch ($user['role']) {
            case 'employe':
                // Employé peut envoyer à son manager
                if ($user['manager_id']) {
                    $query = "SELECT id, nom, prenom, role FROM users WHERE id = :manager_id";
                    $stmt = $db->prepare($query);
                    $stmt->execute([':manager_id' => $user['manager_id']]);
                    $users_disponibles = $stmt->fetchAll(PDO::FETCH_ASSOC);
                }
                break;
                
            case 'manager':
                // Manager peut envoyer à ses employés et aux admins
                $query = "SELECT id, nom, prenom, role FROM users 
                          WHERE (role = 'employe' AND manager_id = :user_id) 
                             OR role = 'admin'
                          ORDER BY role DESC, nom ASC";
                $stmt = $db->prepare($query);
                $stmt->execute([':user_id' => $user_id]);
                $users_disponibles = $stmt->fetchAll(PDO::FETCH_ASSOC);
                break;
                
            case 'admin':
                // Admin peut envoyer à tous les managers
                $query = "SELECT id, nom, prenom, role FROM users 
                          WHERE role = 'manager' AND statut = 'actif'
                          ORDER BY nom ASC";
                $stmt = $db->prepare($query);
                $stmt->execute();
                $users_disponibles = $stmt->fetchAll(PDO::FETCH_ASSOC);
                break;
        }
        
        return $users_disponibles;
    } catch (PDOException $e) {
        error_log("Erreur récupération utilisateurs disponibles: " . $e->getMessage());
        return [];
    }
}

