<?php
/**
 * Système d'export de données (PDF, Excel, CSV)
 * Permet aux administrateurs d'exporter les rapports
 */

session_start();
require_once '../config/config.php';
require_once '../config/database.php';

// Vérifier les permissions
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header('Location: ../auth/login.php');
    exit;
}

$database = new Database();
$db = $database->getConnection();

// Récupérer les paramètres
$format = $_GET['format'] ?? 'csv';
$type = $_GET['type'] ?? 'demandes';
$date_debut = $_GET['date_debut'] ?? null;
$date_fin = $_GET['date_fin'] ?? null;

// Validation du format
$allowed_formats = ['csv', 'excel', 'pdf'];
if (!in_array($format, $allowed_formats)) {
    $_SESSION['error'] = 'Format non autorisé';
    header('Location: dashboard.php');
    exit;
}

// Récupérer les données selon le type
$data = [];
$headers = [];

switch ($type) {
    case 'demandes':
        $query = "SELECT 
                    df.id,
                    df.numero_demande,
                    df.objet_mission,
                    df.lieu_deplacement,
                    df.date_debut,
                    df.date_fin,
                    df.montant_total,
                    df.statut,
                    df.date_creation,
                    u.nom as employe_nom,
                    u.prenom as employe_prenom,
                    u.email as employe_email,
                    m.nom as manager_nom,
                    m.prenom as manager_prenom
                  FROM demandes_frais df
                  JOIN users u ON df.user_id = u.id
                  LEFT JOIN users m ON df.manager_id = m.id
                  WHERE 1=1";
        
        $params = [];
        
        if ($date_debut) {
            $query .= " AND df.date_creation >= :date_debut";
            $params[':date_debut'] = $date_debut;
        }
        
        if ($date_fin) {
            $query .= " AND df.date_creation <= :date_fin";
            $params[':date_fin'] = $date_fin;
        }
        
        $query .= " ORDER BY df.date_creation DESC";
        
        $stmt = $db->prepare($query);
        $stmt->execute($params);
        $data = $stmt->fetchAll();
        
        $headers = [
            'ID',
            'N° Demande',
            'Objet',
            'Lieu',
            'Date début',
            'Date fin',
            'Montant (€)',
            'Statut',
            'Date création',
            'Employé',
            'Email employé',
            'Manager'
        ];
        break;
        
    case 'utilisateurs':
        // Détecter si la colonne created_at existe
        try {
            $check_query = "SHOW COLUMNS FROM users LIKE 'created_at'";
            $check_stmt = $db->prepare($check_query);
            $check_stmt->execute();
            $has_created_at = $check_stmt->rowCount() > 0;
        } catch (Exception $e) {
            $has_created_at = false;
        }
        
        if ($has_created_at) {
            $query = "SELECT 
                        id,
                        nom,
                        prenom,
                        email,
                        role,
                        statut,
                        created_at
                      FROM users
                      ORDER BY created_at DESC";
        } else {
            // Si la colonne n'existe pas, utiliser id pour le tri
            $query = "SELECT 
                        id,
                        nom,
                        prenom,
                        email,
                        role,
                        statut,
                        NULL as created_at
                      FROM users
                      ORDER BY id DESC";
        }
        
        $stmt = $db->prepare($query);
        $stmt->execute();
        $data = $stmt->fetchAll();
        
        $headers = [
            'ID',
            'Nom',
            'Prénom',
            'Email',
            'Rôle',
            'Statut',
            'Date création'
        ];
        break;
        
    case 'statistiques':
        $query = "SELECT 
                    df.statut,
                    COUNT(*) as nombre,
                    SUM(df.montant_total) as montant_total
                  FROM demandes_frais df
                  GROUP BY df.statut";
        
        $stmt = $db->prepare($query);
        $stmt->execute();
        $data = $stmt->fetchAll();
        
        $headers = [
            'Statut',
            'Nombre de demandes',
            'Montant total (€)'
        ];
        break;
        
    case 'audit':
        // Récupérer les paramètres de filtrage depuis l'URL
        $demande_id = $_GET['demande_id'] ?? null;
        $user_id_filter = $_GET['user_id'] ?? null;
        $statut_filter = $_GET['statut'] ?? null;
        
        $query = "SELECT 
                    hs.id,
                    hs.demande_id,
                    hs.ancien_statut,
                    hs.nouveau_statut,
                    hs.commentaire,
                    hs.user_id,
                    COALESCE(hs.date_changement, hs.created_at) as date_changement,
                    df.numero_demande,
                    df.objet_mission,
                    df.montant_total,
                    u.nom as user_nom,
                    u.prenom as user_prenom,
                    u.email as user_email,
                    u.role as user_role
                  FROM historique_statuts hs
                  LEFT JOIN demandes_frais df ON hs.demande_id = df.id
                  LEFT JOIN users u ON hs.user_id = u.id
                  WHERE 1=1";
        
        $params = [];
        
        if ($demande_id) {
            $query .= " AND hs.demande_id = :demande_id";
            $params[':demande_id'] = $demande_id;
        }
        
        if ($user_id_filter) {
            $query .= " AND hs.user_id = :user_id";
            $params[':user_id'] = $user_id_filter;
        }
        
        if ($date_debut) {
            $query .= " AND DATE(COALESCE(hs.date_changement, hs.created_at)) >= :date_debut";
            $params[':date_debut'] = $date_debut;
        }
        
        if ($date_fin) {
            $query .= " AND DATE(COALESCE(hs.date_changement, hs.created_at)) <= :date_fin";
            $params[':date_fin'] = $date_fin;
        }
        
        if ($statut_filter) {
            $query .= " AND hs.nouveau_statut = :statut";
            $params[':statut'] = $statut_filter;
        }
        
        $query .= " ORDER BY COALESCE(hs.date_changement, hs.created_at) DESC LIMIT 5000";
        
        $stmt = $db->prepare($query);
        $stmt->execute($params);
        $data = $stmt->fetchAll();
        
        $headers = [
            'ID',
            'Date/Heure',
            'N° Demande',
            'Objet Mission',
            'Montant (€)',
            'Utilisateur',
            'Email',
            'Rôle',
            'Ancien statut',
            'Nouveau statut',
            'Commentaire'
        ];
        break;
}

// Fonction pour formater les données selon le format
function formatDataForExport($data, $type) {
    $formatted = [];
    
    foreach ($data as $row) {
        $formatted_row = [];
        
        switch ($type) {
            case 'demandes':
                $formatted_row = [
                    $row['id'],
                    $row['numero_demande'],
                    $row['objet_mission'],
                    $row['lieu_deplacement'],
                    date('d/m/Y', strtotime($row['date_debut'])),
                    date('d/m/Y', strtotime($row['date_fin'])),
                    number_format($row['montant_total'], 2, ',', ' '),
                    $row['statut'],
                    date('d/m/Y H:i', strtotime($row['date_creation'])),
                    $row['employe_prenom'] . ' ' . $row['employe_nom'],
                    $row['employe_email'],
                    ($row['manager_prenom'] ?? '') . ' ' . ($row['manager_nom'] ?? 'N/A')
                ];
                break;
                
            case 'utilisateurs':
                $formatted_row = [
                    $row['id'],
                    $row['nom'],
                    $row['prenom'],
                    $row['email'],
                    $row['role'],
                    $row['statut'],
                    isset($row['created_at']) && $row['created_at'] ? date('d/m/Y H:i', strtotime($row['created_at'])) : 'N/A'
                ];
                break;
                
            case 'statistiques':
                $formatted_row = [
                    $row['statut'],
                    $row['nombre'],
                    number_format($row['montant_total'], 2, ',', ' ')
                ];
                break;
                
            case 'audit':
                // Fonction pour formater le statut
                $formatStatut = function($statut) {
                    $labels = [
                        'brouillon' => 'Brouillon',
                        'soumise' => 'Soumise',
                        'validee_manager' => 'Validée Manager',
                        'rejetee_manager' => 'Rejetée Manager',
                        'validee_admin' => 'Validée Admin',
                        'rejetee_admin' => 'Rejetée Admin',
                        'remboursee' => 'Remboursée'
                    ];
                    return $labels[$statut] ?? $statut;
                };
                
                $formatted_row = [
                    $row['id'],
                    date('d/m/Y H:i:s', strtotime($row['date_changement'])),
                    $row['numero_demande'] ?? 'N/A',
                    $row['objet_mission'] ?? 'N/A',
                    isset($row['montant_total']) ? number_format($row['montant_total'], 2, ',', ' ') : 'N/A',
                    ($row['user_prenom'] ?? '') . ' ' . ($row['user_nom'] ?? 'Système'),
                    $row['user_email'] ?? 'N/A',
                    $row['user_role'] ?? 'N/A',
                    $row['ancien_statut'] ? $formatStatut($row['ancien_statut']) : '-',
                    $formatStatut($row['nouveau_statut']),
                    $row['commentaire'] ?? '-'
                ];
                break;
        }
        
        $formatted[] = $formatted_row;
    }
    
    return $formatted;
}

// Générer l'export selon le format
switch ($format) {
    case 'csv':
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="export_' . $type . '_' . date('Y-m-d') . '.csv"');
        
        // Ajouter BOM pour Excel
        echo "\xEF\xBB\xBF";
        
        $output = fopen('php://output', 'w');
        
        // En-têtes
        fputcsv($output, $headers, ';');
        
        // Données
        $formatted_data = formatDataForExport($data, $type);
        foreach ($formatted_data as $row) {
            fputcsv($output, $row, ';');
        }
        
        fclose($output);
        exit;
        
    case 'excel':
        header('Content-Type: application/vnd.ms-excel; charset=UTF-8');
        header('Content-Disposition: attachment; filename="export_' . $type . '_' . date('Y-m-d') . '.xls"');
        
        echo '<table border="1">';
        echo '<tr>';
        foreach ($headers as $header) {
            echo '<th>' . htmlspecialchars($header) . '</th>';
        }
        echo '</tr>';
        
        $formatted_data = formatDataForExport($data, $type);
        foreach ($formatted_data as $row) {
            echo '<tr>';
            foreach ($row as $cell) {
                echo '<td>' . htmlspecialchars($cell) . '</td>';
            }
            echo '</tr>';
        }
        
        echo '</table>';
        exit;
        
    case 'pdf':
        // Pour le PDF, on utilise une bibliothèque comme TCPDF ou FPDF
        // Ici, on génère un HTML simple qui peut être converti en PDF
        header('Content-Type: text/html; charset=UTF-8');
        
        echo '<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Export ' . ucfirst($type) . '</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
        th { background-color: #667eea; color: white; }
        tr:nth-child(even) { background-color: #f2f2f2; }
        h1 { color: #667eea; }
    </style>
</head>
<body>
    <h1>Export ' . ucfirst($type) . ' - ' . date('d/m/Y H:i') . '</h1>
    <table>
        <thead>
            <tr>';
        
        foreach ($headers as $header) {
            echo '<th>' . htmlspecialchars($header) . '</th>';
        }
        
        echo '</tr>
        </thead>
        <tbody>';
        
        $formatted_data = formatDataForExport($data, $type);
        foreach ($formatted_data as $row) {
            echo '<tr>';
            foreach ($row as $cell) {
                echo '<td>' . htmlspecialchars($cell) . '</td>';
            }
            echo '</tr>';
        }
        
        echo '</tbody>
    </table>
    <p style="margin-top: 20px; color: #666; font-size: 12px;">
        Généré le ' . date('d/m/Y à H:i') . ' par ' . htmlspecialchars($_SESSION['prenom'] . ' ' . $_SESSION['nom']) . '
    </p>
</body>
</html>';
        
        // Note: Pour un vrai PDF, il faudrait utiliser une bibliothèque comme TCPDF
        // ou rediriger vers une page d'impression
        exit;
}

