<?php
/**
 * Fonctions pour générer les données des graphiques
 */

require_once __DIR__ . '/../config/database.php';

/**
 * Récupérer les données pour le graphique des statuts (Admin)
 */
function getStatutsChartData($db) {
    $query = "SELECT 
                statut,
                COUNT(*) as count,
                SUM(montant_total) as montant_total
              FROM demandes_frais
              GROUP BY statut";
    
    $stmt = $db->prepare($query);
    $stmt->execute();
    return $stmt->fetchAll();
}

/**
 * Récupérer les données pour le graphique des dépenses par mois (Admin)
 */
function getDepensesParMois($db, $limit = 12) {
    $query = "SELECT 
                DATE_FORMAT(date_creation, '%Y-%m') as mois,
                DATE_FORMAT(date_creation, '%m/%Y') as mois_format,
                COUNT(*) as nb_demandes,
                SUM(montant_total) as montant_total
              FROM demandes_frais
              WHERE statut IN ('validee_admin', 'remboursee')
              GROUP BY DATE_FORMAT(date_creation, '%Y-%m'), DATE_FORMAT(date_creation, '%m/%Y')
              ORDER BY mois DESC
              LIMIT :limit";
    
    $stmt = $db->prepare($query);
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll();
}

/**
 * Récupérer les données pour le graphique des dépenses par catégorie
 */
function getDepensesParCategorie($db) {
    $query = "SELECT 
                cf.nom as categorie,
                COUNT(df.id) as nb_depenses,
                SUM(df.montant) as montant_total
              FROM details_frais df
              LEFT JOIN categories_frais cf ON df.categorie_id = cf.id
              JOIN demandes_frais d ON df.demande_id = d.id
              WHERE d.statut IN ('validee_admin', 'remboursee')
              GROUP BY cf.id, cf.nom
              ORDER BY montant_total DESC
              LIMIT 10";
    
    $stmt = $db->prepare($query);
    $stmt->execute();
    return $stmt->fetchAll();
}

/**
 * Récupérer les données pour le graphique des dépenses par employé
 */
function getDepensesParEmploye($db, $limit = 10) {
    $query = "SELECT 
                u.id,
                u.prenom,
                u.nom,
                COUNT(df.id) as nb_demandes,
                SUM(df.montant_total) as montant_total
              FROM demandes_frais df
              JOIN users u ON df.user_id = u.id
              WHERE df.statut IN ('validee_admin', 'remboursee')
              GROUP BY u.id, u.prenom, u.nom
              ORDER BY montant_total DESC
              LIMIT :limit";
    
    $stmt = $db->prepare($query);
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll();
}

/**
 * Récupérer les types de frais les plus fréquents
 */
function getTypesFraisFrequents($db, $limit = 10) {
    $query = "SELECT 
                df.description,
                COUNT(*) as frequence,
                SUM(df.montant) as montant_total,
                AVG(df.montant) as montant_moyen
              FROM details_frais df
              JOIN demandes_frais d ON df.demande_id = d.id
              WHERE d.statut IN ('validee_admin', 'remboursee')
                AND df.description IS NOT NULL
                AND df.description != ''
              GROUP BY df.description
              ORDER BY frequence DESC, montant_total DESC
              LIMIT :limit";
    
    $stmt = $db->prepare($query);
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll();
}

/**
 * Récupérer les dépenses par département (basé sur les managers)
 */
function getDepensesParDepartement($db) {
    $query = "SELECT 
                COALESCE(m.nom, 'Non assigné') as manager_nom,
                COALESCE(m.prenom, '') as manager_prenom,
                COUNT(df.id) as nb_demandes,
                SUM(df.montant_total) as montant_total
              FROM demandes_frais df
              LEFT JOIN users m ON df.manager_id = m.id
              WHERE df.statut IN ('validee_admin', 'remboursee')
              GROUP BY m.id, m.nom, m.prenom
              ORDER BY montant_total DESC";
    
    $stmt = $db->prepare($query);
    $stmt->execute();
    return $stmt->fetchAll();
}

/**
 * Récupérer l'évolution des dépenses sur les 6 derniers mois
 */
function getEvolution6Mois($db) {
    $query = "SELECT 
                DATE_FORMAT(date_creation, '%Y-%m') as mois,
                DATE_FORMAT(date_creation, '%b %Y') as mois_label,
                COUNT(*) as nb_demandes,
                SUM(montant_total) as montant_total
              FROM demandes_frais
              WHERE statut IN ('validee_admin', 'remboursee')
                AND date_creation >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
              GROUP BY DATE_FORMAT(date_creation, '%Y-%m'), DATE_FORMAT(date_creation, '%b %Y')
              ORDER BY mois ASC";
    
    $stmt = $db->prepare($query);
    $stmt->execute();
    return $stmt->fetchAll();
}

/**
 * Récupérer les données pour le graphique des dépenses par employé (Manager)
 */
function getDepensesParEmployeManager($db, $manager_id) {
    $query = "SELECT 
                u.prenom,
                u.nom,
                COUNT(df.id) as nb_demandes,
                SUM(df.montant_total) as montant_total
              FROM demandes_frais df
              JOIN users u ON df.user_id = u.id
              WHERE df.manager_id = :manager_id
                AND df.statut IN ('validee_manager', 'validee_admin', 'remboursee')
              GROUP BY u.id, u.prenom, u.nom
              ORDER BY montant_total DESC
              LIMIT 10";
    
    $stmt = $db->prepare($query);
    $stmt->bindParam(':manager_id', $manager_id);
    $stmt->execute();
    return $stmt->fetchAll();
}

/**
 * Récupérer les données pour le graphique d'évolution personnelle (Employé)
 */
function getEvolutionPersonnelle($db, $user_id, $limit = 6) {
    $query = "SELECT 
                DATE_FORMAT(date_creation, '%Y-%m') as mois,
                DATE_FORMAT(date_creation, '%b %Y') as mois_label,
                COUNT(*) as nb_demandes,
                SUM(montant_total) as montant_total
              FROM demandes_frais
              WHERE user_id = :user_id
              GROUP BY DATE_FORMAT(date_creation, '%Y-%m'), DATE_FORMAT(date_creation, '%b %Y')
              ORDER BY mois DESC
              LIMIT :limit";
    
    $stmt = $db->prepare($query);
    $stmt->bindParam(':user_id', $user_id);
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll();
}

