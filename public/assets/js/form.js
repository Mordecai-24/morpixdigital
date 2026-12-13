/**
 * Morpix Digital: form helper.
 * Forms with the data-submit-once attribute disable their submit button after the first submit.
 */
(function () {
    'use strict';

    var forms = document.querySelectorAll('form[data-submit-once]');

    forms.forEach(function (form) {
        var button = form.querySelector('[type="submit"]');

        if (!button) {
            return;
        }

        var originalText = button.textContent;

        form.addEventListener('submit', function () {
            // Wait one tick so the browser still sends the form before the button is disabled.
            setTimeout(function () {
                button.disabled = true;
                button.textContent = button.getAttribute('data-loading-text') || 'Sending...';
            }, 0);
        });

        // If the visitor comes back with the browser's Back button, reset the button.
        window.addEventListener('pageshow', function (event) {
            if (event.persisted) {
                button.disabled = false;
                button.textContent = originalText;
            }
        });
    });
})();