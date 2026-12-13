/**
 * Theme Toggle - Dark/Light Mode
 * Gestion des Frais - Premium UI
 */

(function () {
    'use strict';

    // Configuration
    const STORAGE_KEY = 'theme-preference';
    const DARK_THEME = 'dark';
    const LIGHT_THEME = 'light';

    // Get the user's theme preference from localStorage or system
    function getThemePreference() {
        const storedTheme = localStorage.getItem(STORAGE_KEY);
        if (storedTheme) {
            return storedTheme;
        }
        // Check system preference
        return window.matchMedia('(prefers-color-scheme: dark)').matches ? DARK_THEME : LIGHT_THEME;
    }

    // Apply the theme to the document
    function applyTheme(theme) {
        document.documentElement.setAttribute('data-theme', theme);
        localStorage.setItem(STORAGE_KEY, theme);

        // Update meta theme-color for mobile browsers
        const metaThemeColor = document.querySelector('meta[name="theme-color"]');
        if (metaThemeColor) {
            metaThemeColor.setAttribute('content', theme === DARK_THEME ? '#0f172a' : '#f8fafc');
        }
    }

    // Toggle between light and dark themes
    function toggleTheme() {
        const currentTheme = document.documentElement.getAttribute('data-theme') || getThemePreference();
        const newTheme = currentTheme === DARK_THEME ? LIGHT_THEME : DARK_THEME;
        applyTheme(newTheme);
    }

    // Create and inject the toggle button
    function createToggleButton() {
        // Check if button already exists
        if (document.querySelector('.theme-toggle')) {
            return;
        }

        const button = document.createElement('button');
        button.className = 'theme-toggle';
        button.setAttribute('aria-label', 'Changer de thème');
        button.setAttribute('title', 'Mode sombre / clair');
        button.innerHTML = `
            <i class="bi bi-moon-stars-fill"></i>
            <i class="bi bi-sun-fill"></i>
        `;

        button.addEventListener('click', toggleTheme);
        document.body.appendChild(button);
    }

    // Listen for system theme changes
    function watchSystemTheme() {
        window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', (e) => {
            // Only apply if user hasn't set a manual preference
            if (!localStorage.getItem(STORAGE_KEY)) {
                applyTheme(e.matches ? DARK_THEME : LIGHT_THEME);
            }
        });
    }

    // Initialize
    function init() {
        // Apply saved or system theme immediately
        applyTheme(getThemePreference());

        // Create toggle button when DOM is ready
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', () => {
                createToggleButton();
            });
        } else {
            createToggleButton();
        }

        // Watch for system theme changes
        watchSystemTheme();
    }

    // Start initialization
    init();

})();
