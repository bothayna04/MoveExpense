<?php
/**
 * Helpers pour créer des notifications automatiquement
 * À utiliser dans les processus de validation, rejet, etc.
 */

require_once __DIR__ . '/notifications.php';
require_once __DIR__ . '/../config/database.php';

// Fonction locale pour formater les montants
if (!function_exists('formatMontant')) {
    function formatMontant($montant) {
        return number_format((float)$montant, 2, ',', ' ') . ' €';
    }
}

/**
 * Notifier un utilisateur lors de la validation d'une demande par le manager
 */
function notifyDemandeValideeManager($demande_id, $user_id) {
    try {
        $database = new Database();
        $db = $database->getConnection();
        
        // Récupérer les infos de la demande
        $query = "SELECT numero_demande, objet_mission, montant_total FROM demandes_frais WHERE id = :id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':id', $demande_id);
        $stmt->execute();
        $demande = $stmt->fetch();
        
        if ($demande) {
            $message = "Votre demande #{$demande['numero_demande']} ({$demande['objet_mission']}) a été validée par votre manager. Montant : " . formatMontant($demande['montant_total']);
            return createNotification($user_id, 'validation', $message);
        }
    } catch (Exception $e) {
        error_log("Erreur notification validation manager: " . $e->getMessage());
    }
    return false;
}

/**
 * Notifier un utilisateur lors du rejet d'une demande par le manager
 */
function notifyDemandeRejeteeManager($demande_id, $user_id, $commentaire = '') {
    try {
        $database = new Database();
        $db = $database->getConnection();
        
        $query = "SELECT numero_demande, objet_mission FROM demandes_frais WHERE id = :id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':id', $demande_id);
        $stmt->execute();
        $demande = $stmt->fetch();
        
        if ($demande) {
            $message = "Votre demande #{$demande['numero_demande']} ({$demande['objet_mission']}) a été rejetée par votre manager.";
            if ($commentaire) {
                $message .= " Commentaire : " . substr($commentaire, 0, 100);
            }
            return createNotification($user_id, 'rejet', $message);
        }
    } catch (Exception $e) {
        error_log("Erreur notification rejet manager: " . $e->getMessage());
    }
    return false;
}

/**
 * Notifier un utilisateur lors de la validation finale par l'admin
 */
function notifyDemandeValideeAdmin($demande_id, $user_id) {
    try {
        $database = new Database();
        $db = $database->getConnection();
        
        $query = "SELECT numero_demande, objet_mission, montant_total FROM demandes_frais WHERE id = :id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':id', $demande_id);
        $stmt->execute();
        $demande = $stmt->fetch();
        
        if ($demande) {
            $message = "Votre demande #{$demande['numero_demande']} ({$demande['objet_mission']}) a été validée définitivement. Montant : " . formatMontant($demande['montant_total']);
            return createNotification($user_id, 'validation', $message);
        }
    } catch (Exception $e) {
        error_log("Erreur notification validation admin: " . $e->getMessage());
    }
    return false;
}

/**
 * Notifier un utilisateur lors du rejet d'une demande par l'admin
 */
function notifyDemandeRejeteeAdmin($demande_id, $user_id, $commentaire = '') {
    try {
        $database = new Database();
        $db = $database->getConnection();
        
        $query = "SELECT numero_demande, objet_mission FROM demandes_frais WHERE id = :id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':id', $demande_id);
        $stmt->execute();
        $demande = $stmt->fetch();
        
        if ($demande) {
            $message = "Votre demande #{$demande['numero_demande']} ({$demande['objet_mission']}) a été rejetée par l'administrateur.";
            if ($commentaire) {
                $message .= " Commentaire : " . substr($commentaire, 0, 100);
            }
            return createNotification($user_id, 'rejet', $message);
        }
    } catch (Exception $e) {
        error_log("Erreur notification rejet admin: " . $e->getMessage());
    }
    return false;
}

/**
 * Notifier un utilisateur lors du remboursement
 */
function notifyDemandeRemboursee($demande_id, $user_id) {
    try {
        $database = new Database();
        $db = $database->getConnection();
        
        $query = "SELECT numero_demande, objet_mission, montant_total FROM demandes_frais WHERE id = :id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':id', $demande_id);
        $stmt->execute();
        $demande = $stmt->fetch();
        
        if ($demande) {
            $message = "Votre demande #{$demande['numero_demande']} ({$demande['objet_mission']}) a été remboursée. Montant : " . formatMontant($demande['montant_total']);
            return createNotification($user_id, 'remboursement', $message);
        }
    } catch (Exception $e) {
        error_log("Erreur notification remboursement: " . $e->getMessage());
    }
    return false;
}

/**
 * Notifier un manager lorsqu'une nouvelle demande est soumise
 */
function notifyNouvelleDemande($demande_id, $manager_id) {
    try {
        $database = new Database();
        $db = $database->getConnection();
        
        $query = "SELECT df.numero_demande, df.objet_mission, df.montant_total, u.prenom, u.nom 
                  FROM demandes_frais df 
                  JOIN users u ON df.user_id = u.id 
                  WHERE df.id = :id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':id', $demande_id);
        $stmt->execute();
        $demande = $stmt->fetch();
        
        if ($demande && $manager_id) {
            $message = "Nouvelle demande de {$demande['prenom']} {$demande['nom']} : #{$demande['numero_demande']} - {$demande['objet_mission']} (" . formatMontant($demande['montant_total']) . ")";
            return createNotification($manager_id, 'nouvelle_demande', $message);
        }
    } catch (Exception $e) {
        error_log("Erreur notification nouvelle demande: " . $e->getMessage());
    }
    return false;
}

/**
 * Notifier l'admin lorsqu'une demande est validée par le manager
 */
function notifyDemandeValideePourAdmin($demande_id, $admin_ids) {
    try {
        $database = new Database();
        $db = $database->getConnection();
        
        $query = "SELECT df.numero_demande, df.objet_mission, df.montant_total, u.prenom, u.nom 
                  FROM demandes_frais df 
                  JOIN users u ON df.user_id = u.id 
                  WHERE df.id = :id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':id', $demande_id);
        $stmt->execute();
        $demande = $stmt->fetch();
        
        if ($demande && is_array($admin_ids)) {
            $message = "Demande validée par manager : #{$demande['numero_demande']} - {$demande['objet_mission']} (" . formatMontant($demande['montant_total']) . ")";
            foreach ($admin_ids as $admin_id) {
                createNotification($admin_id, 'nouvelle_demande', $message);
            }
            return true;
        }
    } catch (Exception $e) {
        error_log("Erreur notification admin: " . $e->getMessage());
    }
    return false;
}

