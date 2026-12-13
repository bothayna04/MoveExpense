/**
 * Améliorations d'accessibilité JavaScript
 * Navigation au clavier, gestion du contraste, mode sombre/clair
 */

(function() {
    'use strict';

    // ============================================
    // GESTION DU MODE SOMBRE/CLAIR
    // ============================================
    
    function initThemeToggle() {
        // Détecter la préférence système
        const prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
        
        // Vérifier si un thème est sauvegardé
        const savedTheme = localStorage.getItem('theme');
        
        // Déterminer le thème initial
        let currentTheme = savedTheme || (prefersDark ? 'dark' : 'light');
        
        // Appliquer le thème
        applyTheme(currentTheme);
        
        // Créer le bouton de basculement
        const themeToggle = document.createElement('button');
        themeToggle.setAttribute('id', 'theme-toggle');
        themeToggle.setAttribute('aria-label', 'Basculer entre le mode clair et sombre');
        themeToggle.setAttribute('title', 'Changer le thème');
        themeToggle.className = 'btn btn-sm btn-outline-secondary position-fixed';
        themeToggle.style.cssText = 'bottom: 20px; right: 80px; z-index: 1000; min-width: 44px; min-height: 44px;';
        
        updateThemeButton(themeToggle, currentTheme);
        
        themeToggle.addEventListener('click', function() {
            currentTheme = currentTheme === 'dark' ? 'light' : 'dark';
            applyTheme(currentTheme);
            localStorage.setItem('theme', currentTheme);
            updateThemeButton(themeToggle, currentTheme);
        });
        
        document.body.appendChild(themeToggle);
        
        // Écouter les changements de préférence système
        window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', (e) => {
            if (!savedTheme) {
                currentTheme = e.matches ? 'dark' : 'light';
                applyTheme(currentTheme);
                updateThemeButton(themeToggle, currentTheme);
            }
        });
    }
    
    function applyTheme(theme) {
        document.documentElement.setAttribute('data-theme', theme);
        document.documentElement.classList.toggle('dark-mode', theme === 'dark');
    }
    
    function updateThemeButton(button, theme) {
        if (theme === 'dark') {
            button.innerHTML = '<i class="bi bi-sun-fill" aria-hidden="true"></i>';
            button.setAttribute('aria-label', 'Passer en mode clair');
            button.setAttribute('title', 'Passer en mode clair');
        } else {
            button.innerHTML = '<i class="bi bi-moon-fill" aria-hidden="true"></i>';
            button.setAttribute('aria-label', 'Passer en mode sombre');
            button.setAttribute('title', 'Passer en mode sombre');
        }
    }

    // ============================================
    // GESTION DU MODE CONTRASTE ÉLEVÉ
    // ============================================
    
    function initHighContrastToggle() {
        const highContrastEnabled = localStorage.getItem('highContrast') === 'true';
        
        if (highContrastEnabled) {
            document.documentElement.classList.add('high-contrast');
        }
        
        const toggleBtn = document.createElement('button');
        toggleBtn.setAttribute('id', 'contrast-toggle');
        toggleBtn.setAttribute('aria-label', 'Activer le mode contraste élevé');
        toggleBtn.setAttribute('title', 'Basculer le mode contraste élevé');
        toggleBtn.className = 'btn btn-sm btn-outline-secondary position-fixed';
        toggleBtn.style.cssText = 'bottom: 20px; right: 20px; z-index: 1000; min-width: 44px; min-height: 44px;';
        toggleBtn.innerHTML = '<i class="bi bi-contrast" aria-hidden="true"></i>';
        
        toggleBtn.addEventListener('click', function() {
            const isHighContrast = document.documentElement.classList.toggle('high-contrast');
            localStorage.setItem('highContrast', isHighContrast);
            
            toggleBtn.setAttribute('aria-label', 
                isHighContrast ? 'Désactiver le mode contraste élevé' : 'Activer le mode contraste élevé');
            toggleBtn.setAttribute('title', 
                isHighContrast ? 'Désactiver le mode contraste élevé' : 'Activer le mode contraste élevé');
        });
        
        document.body.appendChild(toggleBtn);
    }

    // ============================================
    // NAVIGATION AU CLAVIER AMÉLIORÉE
    // ============================================
    
    function initKeyboardNavigation() {
        document.addEventListener('keydown', function(e) {
            // Escape pour fermer les modals/dropdowns
            if (e.key === 'Escape') {
                const openDropdowns = document.querySelectorAll('.dropdown-menu.show');
                openDropdowns.forEach(dropdown => {
                    const toggle = dropdown.previousElementSibling;
                    if (toggle) {
                        toggle.click();
                    }
                });
                
                const openModals = document.querySelectorAll('.modal.show');
                openModals.forEach(modal => {
                    const closeBtn = modal.querySelector('.btn-close, [data-bs-dismiss="modal"]');
                    if (closeBtn) {
                        closeBtn.click();
                    }
                });
            }
        });
        
        // Navigation dans les formulaires
        const forms = document.querySelectorAll('form');
        forms.forEach(form => {
            form.addEventListener('keydown', function(e) {
                if (e.key === 'Enter' && e.target.tagName !== 'TEXTAREA' && e.target.tagName !== 'BUTTON') {
                    const submitBtn = form.querySelector('button[type="submit"], input[type="submit"]');
                    if (submitBtn && !e.target.closest('.dropdown-menu')) {
                        e.preventDefault();
                        submitBtn.click();
                    }
                }
            });
        });
    }

    // ============================================
    // GESTION DES MESSAGES D'ERREUR ACCESSIBLES
    // ============================================
    
    function initFormValidation() {
        const forms = document.querySelectorAll('form[novalidate]');
        
        forms.forEach(form => {
            form.addEventListener('submit', function(e) {
                const invalidFields = form.querySelectorAll(':invalid');
                
                if (invalidFields.length > 0) {
                    e.preventDefault();
                    invalidFields[0].focus();
                    
                    const errorMsg = document.createElement('div');
                    errorMsg.setAttribute('role', 'alert');
                    errorMsg.setAttribute('aria-live', 'polite');
                    errorMsg.className = 'alert alert-danger';
                    errorMsg.textContent = `Le formulaire contient ${invalidFields.length} erreur(s). Veuillez corriger les champs marqués.`;
                    
                    form.insertBefore(errorMsg, form.firstChild);
                    
                    setTimeout(() => {
                        errorMsg.remove();
                    }, 5000);
                }
            });
            
            const inputs = form.querySelectorAll('input, textarea, select');
            inputs.forEach(input => {
                input.addEventListener('blur', function() {
                    if (!input.validity.valid) {
                        input.classList.add('is-invalid');
                        
                        let errorMsg = input.parentElement.querySelector('.invalid-feedback');
                        if (!errorMsg) {
                            errorMsg = document.createElement('div');
                            errorMsg.className = 'invalid-feedback';
                            errorMsg.setAttribute('role', 'alert');
                            input.parentElement.appendChild(errorMsg);
                        }
                        
                        if (input.validity.valueMissing) {
                            errorMsg.textContent = 'Ce champ est obligatoire.';
                        } else if (input.validity.typeMismatch) {
                            errorMsg.textContent = 'Le format saisi n\'est pas valide.';
                        } else {
                            errorMsg.textContent = input.validationMessage || 'Valeur invalide.';
                        }
                        
                        input.setAttribute('aria-invalid', 'true');
                    } else {
                        input.classList.remove('is-invalid');
                        input.setAttribute('aria-invalid', 'false');
                        const errorMsg = input.parentElement.querySelector('.invalid-feedback');
                        if (errorMsg) {
                            errorMsg.remove();
                        }
                    }
                });
            });
        });
    }

    // ============================================
    // AMÉLIORATION DES ALERTES
    // ============================================
    
    function initAlerts() {
        const alerts = document.querySelectorAll('.alert');
        
        alerts.forEach(alert => {
            if (!alert.getAttribute('role')) {
                alert.setAttribute('role', 'alert');
            }
            
            if (alert.classList.contains('alert-danger') || alert.classList.contains('alert-warning')) {
                alert.setAttribute('aria-live', 'assertive');
            } else {
                alert.setAttribute('aria-live', 'polite');
            }
        });
    }

    // ============================================
    // SKIP TO MAIN CONTENT
    // ============================================
    
    function initSkipLink() {
        const skipLink = document.createElement('a');
        skipLink.href = '#main-content';
        skipLink.className = 'skip-link';
        skipLink.textContent = 'Aller au contenu principal';
        skipLink.setAttribute('aria-label', 'Passer la navigation et aller au contenu principal');
        
        document.body.insertBefore(skipLink, document.body.firstChild);
        
        const mainContent = document.querySelector('main, .main-content, [role="main"]');
        if (mainContent && !mainContent.id) {
            mainContent.id = 'main-content';
        }
    }

    // ============================================
    // AMÉLIORATION DES ICÔNES
    // ============================================
    
    function initIcons() {
        const icons = document.querySelectorAll('i.bi, .bi');
        icons.forEach(icon => {
            const parent = icon.parentElement;
            if (parent && parent.textContent.trim() === icon.textContent.trim()) {
                icon.setAttribute('aria-hidden', 'true');
            } else if (!icon.getAttribute('aria-label') && !icon.getAttribute('aria-labelledby')) {
                icon.setAttribute('aria-hidden', 'true');
            }
        });
    }

    // ============================================
    // INITIALISATION
    // ============================================
    
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
    
    function init() {
        initThemeToggle();
        initHighContrastToggle();
        initKeyboardNavigation();
        initFormValidation();
        initAlerts();
        initSkipLink();
        initIcons();
    }

})();
