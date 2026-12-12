/**
 * Morpix Digital: shared JavaScript.
 * Currently: mobile menu toggle.
 */
(function () {
    'use strict';

    var toggle = document.querySelector('[data-menu-toggle]');
    var menu = document.getElementById('mobile-menu');

    if (!toggle || !menu) {
        return;
    }

    var openIcon = toggle.querySelector('[data-icon-open]');
    var closeIcon = toggle.querySelector('[data-icon-close]');

    function setOpen(isOpen) {
        menu.classList.toggle('hidden', !isOpen);
        toggle.setAttribute('aria-expanded', String(isOpen));
        toggle.setAttribute('aria-label', isOpen ? 'Close menu' : 'Open menu');
        openIcon.classList.toggle('hidden', isOpen);
        closeIcon.classList.toggle('hidden', !isOpen);
    }

    toggle.addEventListener('click', function () {
        setOpen(toggle.getAttribute('aria-expanded') !== 'true');
    });

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') {
            setOpen(false);
        }
    });

    // If the window grows to desktop size, make sure the mobile menu is closed.
    window.matchMedia('(min-width: 1024px)').addEventListener('change', function (event) {
        if (event.matches) {
            setOpen(false);
        }
    });
})();