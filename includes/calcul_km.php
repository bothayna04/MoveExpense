<?php
/**
 * Système de calcul automatique des indemnités kilométriques
 * Supporte plusieurs méthodes de calcul
 */

/**
 * Calculer la distance entre deux points (formule de Haversine)
 * 
 * @param float $lat1 Latitude du point de départ
 * @param float $lon1 Longitude du point de départ
 * @param float $lat2 Latitude du point d'arrivée
 * @param float $lon2 Longitude du point d'arrivée
 * @return float Distance en kilomètres
 */
function calculerDistance($lat1, $lon1, $lat2, $lon2) {
    $earth_radius = 6371; // Rayon de la Terre en km
    
    $dLat = deg2rad($lat2 - $lat1);
    $dLon = deg2rad($lon2 - $lon1);
    
    $a = sin($dLat/2) * sin($dLat/2) +
         cos(deg2rad($lat1)) * cos(deg2rad($lat2)) *
         sin($dLon/2) * sin($dLon/2);
    
    $c = 2 * atan2(sqrt($a), sqrt(1-$a));
    
    return round($earth_radius * $c, 2);
}

/**
 * Calculer l'indemnité kilométrique
 * 
 * @param float $distance Distance en kilomètres
 * @param float $taux_km Taux kilométrique par km (défaut depuis constants)
 * @return float Montant de l'indemnité
 */
function calculerIndemniteKm($distance, $taux_km = null) {
    if ($taux_km === null) {
        $taux_km = defined('TAUX_KM_DEFAULT') ? TAUX_KM_DEFAULT : 0.35;
    }
    
    return round($distance * $taux_km, 2);
}

/**
 * Obtenir les coordonnées GPS d'une adresse via l'API Nominatim (OpenStreetMap)
 * Note: Cette fonction nécessite une connexion Internet
 * 
 * @param string $adresse Adresse complète
 * @return array|false ['lat' => float, 'lon' => float] ou false en cas d'erreur
 */
function geocoderAdresse($adresse) {
    $adresse_encoded = urlencode($adresse);
    $url = "https://nominatim.openstreetmap.org/search?q={$adresse_encoded}&format=json&limit=1";
    
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_USERAGENT, 'GestionFraisApp/1.0');
    curl_setopt($ch, CURLOPT_TIMEOUT, 5);
    
    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    if ($http_code === 200 && $response) {
        $data = json_decode($response, true);
        if (!empty($data) && isset($data[0]['lat']) && isset($data[0]['lon'])) {
            return [
                'lat' => (float)$data[0]['lat'],
                'lon' => (float)$data[0]['lon']
            ];
        }
    }
    
    return false;
}

/**
 * Calculer l'indemnité kilométrique à partir de deux adresses
 * 
 * @param string $adresse_depart Adresse de départ
 * @param string $adresse_arrivee Adresse d'arrivée
 * @param float $taux_km Taux kilométrique (optionnel)
 * @return array ['success' => bool, 'distance' => float, 'montant' => float, 'message' => string]
 */
function calculerIndemniteDepuisAdresses($adresse_depart, $adresse_arrivee, $taux_km = null) {
    // Géocoder les deux adresses
    $coord_depart = geocoderAdresse($adresse_depart);
    if (!$coord_depart) {
        return [
            'success' => false,
            'message' => 'Impossible de géocoder l\'adresse de départ'
        ];
    }
    
    $coord_arrivee = geocoderAdresse($adresse_arrivee);
    if (!$coord_arrivee) {
        return [
            'success' => false,
            'message' => 'Impossible de géocoder l\'adresse d\'arrivée'
        ];
    }
    
    // Calculer la distance
    $distance = calculerDistance(
        $coord_depart['lat'],
        $coord_depart['lon'],
        $coord_arrivee['lat'],
        $coord_arrivee['lon']
    );
    
    // Calculer l'indemnité
    $montant = calculerIndemniteKm($distance, $taux_km);
    
    return [
        'success' => true,
        'distance' => $distance,
        'montant' => $montant,
        'coord_depart' => $coord_depart,
        'coord_arrivee' => $coord_arrivee,
        'message' => "Distance calculée : {$distance} km"
    ];
}

/**
 * Calculer l'indemnité kilométrique avec distance manuelle
 * 
 * @param float $distance_km Distance en kilomètres (saisie manuelle)
 * @param float $taux_km Taux kilométrique (optionnel)
 * @return array ['success' => bool, 'montant' => float]
 */
function calculerIndemniteDistanceManuelle($distance_km, $taux_km = null) {
    if ($distance_km <= 0) {
        return [
            'success' => false,
            'message' => 'La distance doit être supérieure à 0'
        ];
    }
    
    $montant = calculerIndemniteKm($distance_km, $taux_km);
    
    return [
        'success' => true,
        'distance' => $distance_km,
        'montant' => $montant,
        'message' => "Indemnité calculée : {$montant} €"
    ];
}

/**
 * Obtenir le taux kilométrique actuel
 * 
 * @return float Taux kilométrique
 */
function getTauxKm() {
    return defined('TAUX_KM_DEFAULT') ? TAUX_KM_DEFAULT : 0.35;
}

