<?php
/**
 * Système de validation amélioré pour les fichiers uploadés
 * Améliore la sécurité en vérifiant le type MIME réel, la taille, et les extensions
 */

/**
 * Valide un fichier uploadé avec des vérifications renforcées
 * 
 * @param array $file Le fichier $_FILES
 * @return array ['success' => bool, 'message' => string, 'filename' => string|null]
 */
function validateUploadedFile($file) {
    // Vérifier les erreurs d'upload
    if (!isset($file['error']) || $file['error'] !== UPLOAD_ERR_OK) {
        $errorMessages = [
            UPLOAD_ERR_INI_SIZE => 'Le fichier dépasse la taille maximale autorisée par le serveur',
            UPLOAD_ERR_FORM_SIZE => 'Le fichier dépasse la taille maximale autorisée par le formulaire',
            UPLOAD_ERR_PARTIAL => 'Le fichier n\'a été que partiellement uploadé',
            UPLOAD_ERR_NO_FILE => 'Aucun fichier n\'a été uploadé',
            UPLOAD_ERR_NO_TMP_DIR => 'Dossier temporaire manquant',
            UPLOAD_ERR_CANT_WRITE => 'Échec de l\'écriture du fichier sur le disque',
            UPLOAD_ERR_EXTENSION => 'Une extension PHP a arrêté l\'upload du fichier'
        ];
        $error = $file['error'] ?? UPLOAD_ERR_NO_FILE;
        return [
            'success' => false,
            'message' => $errorMessages[$error] ?? 'Erreur inconnue lors de l\'upload'
        ];
    }
    
    // Vérifier que le fichier existe
    if (!isset($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) {
        return [
            'success' => false,
            'message' => 'Fichier invalide ou non uploadé correctement'
        ];
    }
    
    // Vérifier la taille
    if (!isset($file['size']) || $file['size'] > MAX_FILE_SIZE) {
        $maxSizeMB = MAX_FILE_SIZE / (1024 * 1024);
        return [
            'success' => false,
            'message' => "Le fichier est trop volumineux. Taille maximale : {$maxSizeMB} MB"
        ];
    }
    
    // Vérifier la taille minimale (fichier vide ou corrompu)
    if ($file['size'] < 100) {
        return [
            'success' => false,
            'message' => 'Le fichier semble être vide ou corrompu'
        ];
    }
    
    // Obtenir l'extension
    $file_extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    
    // Vérifier l'extension
    if (!in_array($file_extension, ALLOWED_EXTENSIONS)) {
        return [
            'success' => false,
            'message' => 'Extension non autorisée. Extensions autorisées : ' . implode(', ', ALLOWED_EXTENSIONS)
        ];
    }
    
    // Vérifier le type MIME réel du fichier (plus sécurisé que $_FILES['type'])
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime_type = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);
    
    // Mapping des extensions autorisées vers leurs types MIME
    $allowed_mime_types = [
        'pdf' => ['application/pdf'],
        'jpg' => ['image/jpeg'],
        'jpeg' => ['image/jpeg'],
        'png' => ['image/png'],
        'gif' => ['image/gif']
    ];
    
    // Vérifier que le type MIME correspond à l'extension
    if (!isset($allowed_mime_types[$file_extension]) || 
        !in_array($mime_type, $allowed_mime_types[$file_extension])) {
        return [
            'success' => false,
            'message' => 'Le type MIME du fichier ne correspond pas à son extension. Fichier suspect.'
        ];
    }
    
    // Vérifications supplémentaires pour les images
    if (in_array($file_extension, ['jpg', 'jpeg', 'png', 'gif'])) {
        // Vérifier que c'est une vraie image en essayant de la lire
        $image_info = @getimagesize($file['tmp_name']);
        if ($image_info === false) {
            return [
                'success' => false,
                'message' => 'Le fichier n\'est pas une image valide'
            ];
        }
        
        // Vérifier les dimensions (optionnel - pour éviter les images trop grandes)
        $max_width = 10000;
        $max_height = 10000;
        if ($image_info[0] > $max_width || $image_info[1] > $max_height) {
            return [
                'success' => false,
                'message' => "Les dimensions de l'image sont trop grandes (max {$max_width}x{$max_height}px)"
            ];
        }
    }
    
    // Vérifications pour les PDF
    if ($file_extension === 'pdf') {
        // Vérifier que c'est un vrai PDF en lisant les premiers octets
        $handle = fopen($file['tmp_name'], 'rb');
        $header = fread($handle, 4);
        fclose($handle);
        
        // Les PDF commencent par %PDF
        if (substr($header, 0, 4) !== '%PDF') {
            return [
                'success' => false,
                'message' => 'Le fichier n\'est pas un PDF valide'
            ];
        }
    }
    
    // Vérifier le nom du fichier (sécurité contre les injections)
    $filename = basename($file['name']);
    if (preg_match('/[^a-zA-Z0-9._-]/', $filename)) {
        return [
            'success' => false,
            'message' => 'Le nom du fichier contient des caractères non autorisés'
        ];
    }
    
    // Toutes les validations sont passées
    return [
        'success' => true,
        'message' => 'Fichier valide',
        'mime_type' => $mime_type,
        'extension' => $file_extension,
        'size' => $file['size']
    ];
}

/**
 * Upload sécurisé d'un fichier avec validation
 * 
 * @param array $file Le fichier $_FILES
 * @param int $demande_id L'ID de la demande
 * @return array ['success' => bool, 'message' => string, 'filename' => string|null]
 */
function uploadFileSecure($file, $demande_id) {
    // Valider d'abord le fichier
    $validation = validateUploadedFile($file);
    
    if (!$validation['success']) {
        return $validation;
    }
    
    // Créer le dossier de destination
    $target_dir = UPLOAD_DIR . $demande_id . '/';
    if (!file_exists($target_dir)) {
        if (!mkdir($target_dir, 0755, true)) {
            return [
                'success' => false,
                'message' => 'Impossible de créer le dossier de destination'
            ];
        }
    }
    
    // Générer un nom de fichier sécurisé
    $extension = $validation['extension'];
    $new_filename = uniqid('file_', true) . '_' . time() . '.' . $extension;
    $target_file = $target_dir . $new_filename;
    
    // Déplacer le fichier
    if (!move_uploaded_file($file['tmp_name'], $target_file)) {
        return [
            'success' => false,
            'message' => 'Erreur lors du déplacement du fichier'
        ];
    }
    
    // Vérifier que le fichier a bien été créé
    if (!file_exists($target_file)) {
        return [
            'success' => false,
            'message' => 'Le fichier n\'a pas pu être sauvegardé'
        ];
    }
    
    // Définir les permissions (lecture/écriture pour le propriétaire, lecture pour les autres)
    chmod($target_file, 0644);
    
    return [
        'success' => true,
        'message' => 'Fichier uploadé avec succès',
        'filename' => $demande_id . '/' . $new_filename,
        'full_path' => $target_file,
        'size' => filesize($target_file)
    ];
}

/**
 * Nettoie un nom de fichier pour éviter les injections
 * 
 * @param string $filename Le nom du fichier
 * @return string Le nom nettoyé
 */
function sanitizeFilename($filename) {
    // Supprimer les caractères dangereux
    $filename = preg_replace('/[^a-zA-Z0-9._-]/', '_', $filename);
    // Limiter la longueur
    $filename = substr($filename, 0, 255);
    return $filename;
}

