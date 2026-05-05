/**
 * Theme Toggle for Autonova
 * Light/Dark mode switcher with localStorage persistence
 */

(function() {
    'use strict';

    // Theme configuration
    const THEME_KEY = 'autonova-theme';
    const DEFAULT_THEME = 'light';

    // Get stored theme or default
    function getStoredTheme() {
        try {
            return localStorage.getItem(THEME_KEY) || DEFAULT_THEME;
        } catch (e) {
            return DEFAULT_THEME;
        }
    }

    // Set theme
    function setTheme(theme) {
        document.documentElement.setAttribute('data-theme', theme);
        try {
            localStorage.setItem(THEME_KEY, theme);
        } catch (e) {
            console.warn('Could not save theme preference');
        }
    }

    // Toggle theme
    function toggleTheme() {
        const currentTheme = document.documentElement.getAttribute('data-theme');
        const newTheme = currentTheme === 'dark' ? 'light' : 'dark';
        setTheme(newTheme);
    }

    // Initialize theme
    function initTheme() {
        const storedTheme = getStoredTheme();
        setTheme(storedTheme);
    }

    // Create theme toggle button
    function createThemeToggle() {
        const button = document.createElement('button');
        button.className = 'theme-toggle';
        button.setAttribute('aria-label', 'Toggle theme');
        button.setAttribute('title', 'Toggle light/dark mode');
        button.innerHTML = `
            <svg class="sun" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <circle cx="12" cy="12" r="5"/>
                <line x1="12" y1="1" x2="12" y2="3"/>
                <line x1="12" y1="21" x2="12" y2="23"/>
                <line x1="4.22" y1="4.22" x2="5.64" y2="5.64"/>
                <line x1="18.36" y1="18.36" x2="19.78" y2="19.78"/>
                <line x1="1" y1="12" x2="3" y2="12"/>
                <line x1="21" y1="12" x2="23" y2="12"/>
                <line x1="4.22" y1="19.78" x2="5.64" y2="18.36"/>
                <line x1="18.36" y1="5.64" x2="19.78" y2="4.22"/>
            </svg>
            <svg class="moon" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/>
            </svg>
        `;

        button.addEventListener('click', toggleTheme);

        return button;
    }

    // Add theme toggle to page
    function addThemeToggle() {
        // Don't add if already exists
        if (document.querySelector('.theme-toggle')) {
            return;
        }

        // Don't add on login/register pages (they have their own design)
        const path = window.location.pathname;
        if (path.includes('login.php') || path.includes('register.php')) {
            return;
        }

        const button = createThemeToggle();
        document.body.appendChild(button);
    }

    // Initialize theme IMMEDIATELY to prevent FOUC
    initTheme();

    // Initialize UI on DOM ready
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', addThemeToggle);
    } else {
        addThemeToggle();
    }

    // Expose to global scope for manual control
    window.ThemeToggle = {
        set: setTheme,
        toggle: toggleTheme,
        get: function() {
            return document.documentElement.getAttribute('data-theme');
        }
    };
})();
