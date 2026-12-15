/**
 * Morpix Digital: admin area script.
 * On small screens the sidebar is a slide-in drawer. On desktop it is always visible.
 */
(function () {
    'use strict';

    var sidebar = document.querySelector('[data-admin-sidebar]');
    var overlay = document.querySelector('[data-admin-overlay]');
    var toggle = document.querySelector('[data-admin-menu-toggle]');
    var closeButton = document.querySelector('[data-admin-menu-close]');

    if (!sidebar || !overlay || !toggle) {
        return;
    }

    var desktop = window.matchMedia('(min-width: 1024px)');
    var isOpen = false;

    function render() {
        sidebar.classList.toggle('-translate-x-full', !isOpen);
        overlay.classList.toggle('hidden', !isOpen);
        toggle.setAttribute('aria-expanded', String(isOpen));
        document.body.style.overflow = isOpen ? 'hidden' : '';

        // Keep the off-screen menu out of the keyboard tab order while it is closed on small screens.
        sidebar.inert = !desktop.matches && !isOpen;
    }

    function open() {
        isOpen = true;
        render();

        var first = sidebar.querySelector('a[href], button');

        if (first) {
            first.focus();
        }
    }

    function close(returnFocus) {
        isOpen = false;
        render();

        if (returnFocus) {
            toggle.focus();
        }
    }

    toggle.addEventListener('click', open);
    overlay.addEventListener('click', function () { close(true); });

    if (closeButton) {
        closeButton.addEventListener('click', function () { close(true); });
    }

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape' && isOpen) {
            close(true);
        }
    });

    // Growing the window to desktop size closes the drawer state.
    desktop.addEventListener('change', function () {
        isOpen = false;
        render();
    });

    render();
})();