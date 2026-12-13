<?php
// Activer l'affichage des erreurs pour le debug
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
require_once __DIR__ . '/../config/config.php';

// Si déjà connecté, rediriger
if (isset($_SESSION['user_id'])) {
    $role = $_SESSION['user_role'] ?? $_SESSION['role'] ?? null;
    switch ($role) {
        case 'admin':
            header('Location: ' . APP_URL . '/admin/dashboard.php');
            exit;
        case 'manager':
            header('Location: ' . APP_URL . '/manager/dashboard.php');
            exit;
        case 'employe':
            header('Location: ' . APP_URL . '/employe/dashboard.php');
            exit;
    }
    exit;
}

// Traitement du formulaire de connexion
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['login'])) {
  require_once __DIR__ . '/../config/database.php';

    $email = trim($_POST['email']);
    $password = $_POST['password'];
    
    // Validation
    if (empty($email) || empty($password)) {
        $_SESSION['error'] = "Veuillez remplir tous les champs";
    } else {
        try {
            $database = new Database();
            $db = $database->getConnection();
            
            // Requête pour récupérer l'utilisateur
            $query = "SELECT id, nom, prenom, email, mot_de_passe, role, manager_id, statut 
                      FROM users 
                      WHERE email = :email";
            
            $stmt = $db->prepare($query);
            $stmt->bindParam(':email', $email);
            $stmt->execute();
            
            if ($stmt->rowCount() == 1) {
                $user = $stmt->fetch(PDO::FETCH_ASSOC);
                
                // Vérifier le statut
                if ($user['statut'] != 'actif') {
                    $_SESSION['error'] = "Votre compte est désactivé. Contactez l'administrateur.";
                } 
                // Vérifier le mot de passe
                elseif (password_verify($password, $user['mot_de_passe'])) {
                    // Connexion réussie - Enregistrer dans la session
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['nom'] = $user['nom'];
                    $_SESSION['prenom'] = $user['prenom'];
                    $_SESSION['email'] = $user['email'];
                    $_SESSION['role'] = $user['role'];
                    $_SESSION['user_role'] = $user['role'];
                    $_SESSION['user_nom'] = $user['nom'];
                    $_SESSION['user_prenom'] = $user['prenom'];
                    $_SESSION['user_email'] = $user['email'];
                    $_SESSION['manager_id'] = $user['manager_id'];
                    $_SESSION['user_manager_id'] = $user['manager_id'];
                    
                    // Redirection selon le rôle
                    switch ($user['role']) {
                        case 'admin':
                            header('Location: ' . APP_URL . '/admin/dashboard.php');
                            exit;
                        case 'manager':
                            header('Location: ' . APP_URL . '/manager/dashboard.php');
                            exit;
                        case 'employe':
                            header('Location: ' . APP_URL . '/employe/dashboard.php');
                            exit;
                        default:
                            $_SESSION['error'] = "Rôle non reconnu";
                    }
                } else {
                    $_SESSION['error'] = "Email ou mot de passe incorrect";
                }
            } else {
                $_SESSION['error'] = "Email ou mot de passe incorrect";
            }
            
        } catch (PDOException $e) {
            $_SESSION['error'] = "Erreur de connexion à la base de données : " . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#e11d48">
    <title>Connexion - MoveExpense</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    
<style>
    :root {
        /* Nouvelle palette - Rouge moderne / Rose */
        --primary-gradient: linear-gradient(135deg, #e11d48 0%, #be123c 100%);
        --primary-color: #e11d48;
        --primary-dark: #be123c;
        --primary-light: #fda4af;
        --accent-gradient: linear-gradient(135deg, #f43f5e 0%, #e11d48 100%);
        
        /* Theme colors */
        --bg-primary: #ffffff;
        --bg-secondary: #f8fafc;
        --text-primary: #1e293b;
        --text-secondary: #475569;
        --text-muted: #94a3b8;
        --input-border: #e2e8f0;
        --input-bg: #ffffff;
        --shadow-soft: 0 4px 20px rgba(225, 29, 72, 0.15);
        --transition-smooth: 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    }
    
    [data-theme="dark"] {
        --bg-primary: #0f172a;
        --bg-secondary: #1e293b;
        --text-primary: #f1f5f9;
        --text-secondary: #cbd5e1;
        --text-muted: #64748b;
        --input-border: #334155;
        --input-bg: #1e293b;
        --shadow-soft: 0 4px 20px rgba(225, 29, 72, 0.25);
    }
    
    * {
        box-sizing: border-box;
        margin: 0;
        padding: 0;
    }
    
    html, body {
        height: 100%;
        font-family: 'Inter', 'Segoe UI', system-ui, -apple-system, sans-serif;
        background: var(--bg-primary);
        color: var(--text-primary);
        transition: background var(--transition-smooth), color var(--transition-smooth);
    }

    /* Main Container - Split Layout */
    .login-container {
        display: flex;
        min-height: 100vh;
    }
    
    /* Left Side - Image */
    .login-image-side {
        flex: 1;
        background: url('../assets/images/background.jpg') no-repeat center center;
        background-size: cover;
        position: relative;
        display: none;
    }
    
    @media (min-width: 992px) {
        .login-image-side {
            display: block;
        }
    }
    
    /* Overlay with gradient */
    .login-image-side::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background: linear-gradient(135deg, rgba(225, 29, 72, 0.65) 0%, rgba(190, 18, 60, 0.70) 100%);
    }
    
    /* Content overlay on image */
    .image-content {
        position: absolute;
        top: 50%;
        left: 50%;
        transform: translate(-50%, -50%);
        text-align: center;
        color: white;
        z-index: 1;
        padding: 2rem;
    }
    
    .image-content .logo-icon {
        width: 120px;
        height: 120px;
        background: rgba(255, 255, 255, 0.95);
        border-radius: 24px;
        display: flex;
        align-items: center;
        justify-content: center;
        margin: 0 auto 2rem;
        backdrop-filter: blur(10px);
        border: 1px solid rgba(255, 255, 255, 0.3);
        animation: float 6s ease-in-out infinite;
        padding: 15px;
    }
    
    .image-content .logo-icon img {
        width: 100%;
        height: 100%;
        object-fit: contain;
    }
    
    @keyframes float {
        0%, 100% { transform: translateY(0); }
        50% { transform: translateY(-15px); }
    }
    
    .image-content .logo-icon i {
        font-size: 3rem;
        color: var(--primary-color);
    }
    
    .image-content h1 {
        font-size: 2.5rem;
        font-weight: 700;
        margin-bottom: 1rem;
        text-shadow: 0 2px 10px rgba(0, 0, 0, 0.2);
    }
    
    .image-content p {
        font-size: 1.1rem;
        opacity: 0.95;
        max-width: 400px;
        margin: 0 auto;
        line-height: 1.6;
        font-weight: 500;
    }
    
    /* QR Code Section */
    .qr-section {
        margin-top: 2.5rem;
        padding-top: 2rem;
        border-top: 1px solid rgba(255, 255, 255, 0.2);
    }
    
    .qr-section .qr-title {
        font-size: 0.95rem;
        opacity: 0.9;
        margin-bottom: 1rem;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 0.5rem;
    }
    
    .qr-section .qr-container {
        background: white;
        padding: 12px;
        border-radius: 16px;
        display: inline-block;
        box-shadow: 0 8px 32px rgba(0, 0, 0, 0.15);
    }
    
    .qr-section .qr-container img {
        display: block;
        width: 140px;
        height: 140px;
    }
    
    .qr-section .qr-hint {
        font-size: 0.85rem;
        opacity: 0.8;
        margin-top: 1rem;
    }
    
    /* Decorative elements */
    .decorative-circles {
        position: absolute;
        width: 100%;
        height: 100%;
        overflow: hidden;
        z-index: 0;
    }
    
    .circle {
        position: absolute;
        border-radius: 50%;
        background: rgba(255, 255, 255, 0.1);
    }
    
    .circle-1 {
        width: 300px;
        height: 300px;
        top: -100px;
        left: -100px;
        animation: pulse 8s infinite;
    }
    
    .circle-2 {
        width: 200px;
        height: 200px;
        bottom: 10%;
        right: -50px;
        animation: pulse 6s infinite 1s;
    }
    
    .circle-3 {
        width: 150px;
        height: 150px;
        top: 40%;
        left: 10%;
        animation: pulse 7s infinite 0.5s;
    }
    
    @keyframes pulse {
        0%, 100% { transform: scale(1); opacity: 0.1; }
        50% { transform: scale(1.1); opacity: 0.15; }
    }
    
    /* Right Side - Form */
    .login-form-side {
        flex: 1;
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 2rem;
        background: var(--bg-primary);
        transition: background var(--transition-smooth);
    }
    
    .form-container {
        width: 100%;
        max-width: 420px;
        animation: slideIn 0.5s ease-out;
    }
    
    @keyframes slideIn {
        from {
            opacity: 0;
            transform: translateX(30px);
        }
        to {
            opacity: 1;
            transform: translateX(0);
        }
    }
    
    /* Mobile header */
    .mobile-header {
        text-align: center;
        margin-bottom: 2rem;
        display: block;
    }
    
    @media (min-width: 992px) {
        .mobile-header {
            display: none;
        }
    }
    
    .mobile-header .logo-icon-small {
        width: 60px;
        height: 60px;
        background: var(--primary-gradient);
        border-radius: 16px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        margin-bottom: 1rem;
    }
    
    .mobile-header .logo-icon-small i {
        font-size: 1.75rem;
        color: white;
    }
    
    .mobile-header h2 {
        font-size: 1.5rem;
        font-weight: 700;
        color: var(--text-primary);
        margin-bottom: 0.25rem;
    }
    
    /* Form Header */
    .form-header {
        margin-bottom: 2.5rem;
    }
    
    .form-header h2 {
        font-size: 2.25rem;
        font-weight: 700;
        color: var(--text-primary);
        margin-bottom: 0.75rem;
    }
    
    .form-header p {
        color: var(--text-muted);
        font-size: 1.1rem;
    }
    
    /* Form Labels */
    .form-label {
        font-weight: 600;
        color: var(--text-primary);
        margin-bottom: 0.75rem;
        font-size: 1.05rem;
        display: flex;
        align-items: center;
        gap: 0.5rem;
        transition: color var(--transition-smooth);
    }
    
    .form-label i {
        color: var(--primary-color);
        font-size: 1.1rem;
    }

    /* Form Inputs */
    .form-control {
        border: 2px solid var(--input-border);
        border-radius: 12px;
        padding: 1rem 1.25rem;
        font-size: 1.1rem;
        transition: all var(--transition-smooth);
        background: var(--input-bg);
        color: var(--text-primary);
    }
    
    .form-control::placeholder {
        color: var(--text-muted);
    }

    .form-control:focus {
        border-color: var(--primary-color);
        box-shadow: 0 0 0 4px rgba(225, 29, 72, 0.15);
        outline: none;
    }
    
    /* Input wrapper for icon */
    .input-wrapper {
        position: relative;
    }
    
    .input-icon {
        position: absolute;
        right: 1rem;
        top: 50%;
        transform: translateY(-50%);
        color: var(--text-muted);
        cursor: pointer;
        z-index: 10;
        transition: color var(--transition-smooth);
    }
    
    .input-icon:hover {
        color: var(--primary-color);
    }

    /* Login Button */
    .btn-login {
        background: var(--primary-gradient);
        border: none;
        padding: 1.1rem 1.5rem;
        font-weight: 600;
        font-size: 1.15rem;
        border-radius: 12px;
        letter-spacing: 0.3px;
        transition: all var(--transition-smooth);
        box-shadow: 0 8px 25px rgba(225, 29, 72, 0.35);
        position: relative;
        overflow: hidden;
    }
    
    .btn-login::before {
        content: '';
        position: absolute;
        top: 0;
        left: -100%;
        width: 100%;
        height: 100%;
        background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.2), transparent);
        transition: left 0.5s;
    }
    
    .btn-login:hover::before {
        left: 100%;
    }

    .btn-login:hover {
        transform: translateY(-2px);
        box-shadow: 0 12px 35px rgba(225, 29, 72, 0.45);
    }
    
    .btn-login:active {
        transform: translateY(0);
    }
    
    .btn-login i {
        margin-right: 0.5rem;
        transition: transform var(--transition-smooth);
    }
    
    .btn-login:hover i {
        transform: translateX(3px);
    }

    /* Alerts */
    .alert {
        border: none;
        border-radius: 12px;
        padding: 1rem 1.25rem;
        margin-bottom: 1.5rem;
    }
    
    .alert-danger {
        background: linear-gradient(135deg, rgba(239, 68, 68, 0.1) 0%, rgba(220, 38, 38, 0.1) 100%);
        color: #dc2626;
        border-left: 4px solid #dc2626;
    }
    
    .alert-success {
        background: linear-gradient(135deg, rgba(34, 197, 94, 0.1) 0%, rgba(22, 163, 74, 0.1) 100%);
        color: #16a34a;
        border-left: 4px solid #16a34a;
    }
    
    /* Divider */
    .divider {
        display: flex;
        align-items: center;
        margin: 1.5rem 0;
        color: var(--text-muted);
        font-size: 0.875rem;
    }
    
    .divider::before,
    .divider::after {
        content: '';
        flex: 1;
        height: 1px;
        background: var(--input-border);
    }
    
    .divider span {
        padding: 0 1rem;
    }
    
    /* Footer */
    .login-footer {
        text-align: center;
        color: var(--text-muted);
        font-size: 0.875rem;
    }
    
    .login-footer i {
        color: var(--primary-color);
        margin-right: 0.25rem;
    }
    
    /* Theme Toggle */
    .theme-toggle {
        position: fixed;
        top: 24px;
        right: 24px;
        width: 48px;
        height: 48px;
        border-radius: 12px;
        background: var(--bg-secondary);
        border: 1px solid var(--input-border);
        cursor: pointer;
        display: flex;
        align-items: center;
        justify-content: center;
        box-shadow: var(--shadow-soft);
        transition: all var(--transition-smooth);
        z-index: 1000;
    }
    
    .theme-toggle:hover {
        transform: scale(1.05);
        background: var(--primary-gradient);
    }
    
    .theme-toggle:hover i {
        color: white;
    }
    
    .theme-toggle i {
        font-size: 1.25rem;
        color: var(--text-primary);
        transition: color var(--transition-smooth);
    }
    
    .theme-toggle .bi-moon-stars-fill { display: block; }
    .theme-toggle .bi-sun-fill { display: none; }
    [data-theme="dark"] .theme-toggle .bi-moon-stars-fill { display: none; }
    [data-theme="dark"] .theme-toggle .bi-sun-fill { display: block; }

    /* Skip Link */
    .skip-link {
        position: absolute;
        top: -40px;
        left: 0;
        background: var(--primary-color);
        color: white;
        padding: 8px 16px;
        z-index: 100;
        transition: top 0.3s;
        border-radius: 0 0 8px 0;
    }
    
    .skip-link:focus {
        top: 0;
    }
    
    /* Responsive adjustments */
    @media (max-width: 991px) {
        .login-form-side {
            background: linear-gradient(135deg, var(--bg-primary) 0%, var(--bg-secondary) 100%);
        }
    }
</style>

    <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/accessibility.css">
</head>
<body>
    <a href="#main-content" class="skip-link">Aller au contenu principal</a>
    
    <!-- Theme Toggle -->
    <button class="theme-toggle" id="themeToggle" aria-label="Changer de thème" title="Mode sombre / clair">
        <i class="bi bi-moon-stars-fill"></i>
        <i class="bi bi-sun-fill"></i>
    </button>
    
    <div class="login-container">
        <!-- Left Side - Image -->
        <div class="login-image-side">
            <div class="decorative-circles">
                <div class="circle circle-1"></div>
                <div class="circle circle-2"></div>
                <div class="circle circle-3"></div>
            </div>
            <div class="image-content">
                <div class="logo-icon">
                    <img src="../assets/images/logo.png" alt="MoveExpense Logo">
                </div>
                <h1>MoveExpense</h1>
                <p>Simplifiez la gestion de vos déplacements et frais professionnels avec notre plateforme intuitive.</p>
                
                <!-- Optional QR Code Section: enable only for a public, approved URL. -->
                <?php if (getenv('MOVEEXPENSE_ENABLE_QR') === '1'):
                    $qr_url = APP_URL . '/auth/login.php';
                    $qr_api = 'https://api.qrserver.com/v1/create-qr-code/?size=140x140&data=' . urlencode($qr_url);
                ?>
                <div class="qr-section">
                    <div class="qr-title"><i class="bi bi-qr-code-scan"></i> Scannez pour ouvrir sur mobile</div>
                    <div class="qr-container"><img src="<?= htmlspecialchars($qr_api, ENT_QUOTES, 'UTF-8') ?>" alt="QR Code - MoveExpense"></div>
                </div>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Right Side - Form -->
        <div class="login-form-side">
            <div class="form-container" id="main-content">
                <!-- Mobile Header -->
                <div class="mobile-header">
                    <div class="logo-icon-small">
                        <img src="../assets/images/logo.png" alt="MoveExpense" style="width: 100%; height: 100%; object-fit: contain;">
                    </div>
                    <h2>MoveExpense</h2>
                </div>
                
                <div class="form-header">
                    <h2>Bienvenue 👋</h2>
                    <p>Connectez-vous à votre compte pour continuer</p>
                </div>
                
                <?php if (isset($_SESSION['error'])): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <i class="bi bi-exclamation-triangle me-2"></i>
                        <?php echo htmlspecialchars($_SESSION['error']); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fermer"></button>
                    </div>
                    <?php unset($_SESSION['error']); ?>
                <?php endif; ?>
                
                <?php if (isset($_SESSION['success'])): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <i class="bi bi-check-circle me-2"></i>
                        <?php echo htmlspecialchars($_SESSION['success']); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fermer"></button>
                    </div>
                    <?php unset($_SESSION['success']); ?>
                <?php endif; ?>
                
                <form method="POST" action="login.php" novalidate>
                    <div class="mb-3">
                        <label for="email" class="form-label">
                            <i class="bi bi-envelope-fill"></i>
                            <span>Adresse email</span>
                        </label>
                        <input type="email" 
                               class="form-control" 
                               id="email" 
                               name="email" 
                               placeholder="user@example.invalid"
                               required 
                               autofocus>
                    </div>
                    
                    <div class="mb-4">
                        <label for="password" class="form-label">
                            <i class="bi bi-lock-fill"></i>
                            <span>Mot de passe</span>
                        </label>
                        <div class="input-wrapper">
                            <input type="password" 
                                   class="form-control" 
                                   id="password" 
                                   name="password" 
                                   placeholder="Votre mot de passe"
                                   required>
                            <span class="input-icon" id="togglePassword" title="Afficher/masquer">
                                <i class="bi bi-eye"></i>
                            </span>
                        </div>
                    </div>
                    
                    <button type="submit" 
                            name="login" 
                            class="btn btn-login w-100 text-white">
                        <i class="bi bi-box-arrow-in-right"></i>
                        <span>Se connecter</span>
                    </button>
                </form>
                
                <div class="divider">
                    <span>Connexion sécurisée</span>
                </div>
                
                <div class="login-footer">
                    <i class="bi bi-shield-lock-fill"></i>
                    Vos données sont protégées
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        // Theme Toggle
        (function() {
            const STORAGE_KEY = 'theme-preference';
            const toggle = document.getElementById('themeToggle');
            
            function getTheme() {
                return localStorage.getItem(STORAGE_KEY) || 
                       (window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
            }
            
            function applyTheme(theme) {
                document.documentElement.setAttribute('data-theme', theme);
                localStorage.setItem(STORAGE_KEY, theme);
            }
            
            applyTheme(getTheme());
            
            toggle.addEventListener('click', function() {
                const current = document.documentElement.getAttribute('data-theme') || 'light';
                applyTheme(current === 'dark' ? 'light' : 'dark');
            });
        })();
        
        // Password visibility toggle
        const togglePassword = document.getElementById('togglePassword');
        const passwordInput = document.getElementById('password');
        
        togglePassword.addEventListener('click', function() {
            const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
            passwordInput.setAttribute('type', type);
            this.querySelector('i').classList.toggle('bi-eye');
            this.querySelector('i').classList.toggle('bi-eye-slash');
        });
    </script>
</body>
</html>