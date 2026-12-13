<?php
/**
 * API pour le calcul des indemnités kilométriques
 * Appelée via AJAX depuis le JavaScript
 */

session_start();
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/calcul_km.php';

header('Content-Type: application/json');

// Vérifier que l'utilisateur est connecté
if (!isLoggedIn()) {
    echo json_encode(['error' => 'Non authentifié']);
    exit;
}

// Récupérer les données JSON
$input = json_decode(file_get_contents('php://input'), true);
$action = $input['action'] ?? '';

try {
    switch ($action) {
        case 'calculer_adresses':
            $adresse_depart = $input['adresse_depart'] ?? '';
            $adresse_arrivee = $input['adresse_arrivee'] ?? '';
            $taux_km = $input['taux_km'] ?? getTauxKm();
            
            if (empty($adresse_depart) || empty($adresse_arrivee)) {
                echo json_encode([
                    'success' => false,
                    'message' => 'Les deux adresses sont requises'
                ]);
                exit;
            }
            
            $result = calculerIndemniteDepuisAdresses($adresse_depart, $adresse_arrivee, $taux_km);
            echo json_encode($result);
            break;
            
        case 'calculer_manuel':
            $distance = $input['distance'] ?? 0;
            $taux_km = $input['taux_km'] ?? getTauxKm();
            
            $result = calculerIndemniteDistanceManuelle($distance, $taux_km);
            echo json_encode($result);
            break;
            
        case 'get_taux':
            echo json_encode([
                'success' => true,
                'taux' => getTauxKm()
            ]);
            break;
            
        default:
            echo json_encode([
                'success' => false,
                'message' => 'Action non reconnue'
            ]);
            break;
    }
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Erreur: ' . $e->getMessage()
    ]);
}

