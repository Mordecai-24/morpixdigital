/**
 * Morpix Digital: newsletter pop-up.
 *
 * Shows after about 20 seconds, or after scrolling most of the page (never before 10 seconds).
 * It is remembered in the browser's local storage only: for 30 days once shown or closed,
 * for a year after subscribing. If storage is unavailable the pop-up never appears,
 * so it cannot keep returning on every page.
 * The security token and the Cloudflare Turnstile check are loaded only at the moment it appears.
 */
(function () {
    'use strict';

    var popup = document.querySelector('[data-newsletter-popup]');

    if (!popup) {
        return;
    }

    var STORAGE_KEY = 'morpix_newsletter_popup';
    var DAY_MS = 24 * 60 * 60 * 1000;
    var SHOW_AFTER_MS = 20000;   // show after 20 seconds...
    var MIN_DELAY_MS = 10000;    // ...or after scrolling, but never before 10 seconds
    var SCROLL_RATIO = 0.6;      // "scrolled a reasonable distance" = 60% of the page
    var HIDE_DAYS_AFTER_SHOWN = 30;
    var HIDE_DAYS_AFTER_SUBSCRIBED = 365;
    var CHECK_TIMEOUT_MS = 15000; // give up waiting for the security check after 15 seconds

    var form = popup.querySelector('[data-newsletter-form]');
    var message = popup.querySelector('[data-newsletter-message]');
    var hint = popup.querySelector('[data-newsletter-hint]');
    var closeButton = popup.querySelector('[data-newsletter-close]');
    var turnstileBox = popup.querySelector('[data-newsletter-turnstile]');
    var submitButton = form.querySelector('[type="submit"]');
    var csrfInput = form.querySelector('[name="csrf_token"]');

    var startedAt = Date.now();
    var shown = false;
    var widgetId = null;
    var pendingSubmit = false; // the visitor pressed Subscribe before the security check finished

    // ----- Remembering the visitor's choice (no personal data, just an expiry time) -----

    function storageWorks() {
        try {
            window.localStorage.setItem('morpix_storage_test', '1');
            window.localStorage.removeItem('morpix_storage_test');
            return true;
        } catch (error) {
            return false;
        }
    }

    function isSilenced() {
        try {
            var data = JSON.parse(window.localStorage.getItem(STORAGE_KEY));
            return Boolean(data) && typeof data.until === 'number' && Date.now() < data.until;
        } catch (error) {
            return false;
        }
    }

    function silenceFor(days) {
        try {
            window.localStorage.setItem(STORAGE_KEY, JSON.stringify({ until: Date.now() + days * DAY_MS }));
        } catch (error) {
            /* storage unavailable: nothing to do */
        }
    }

    if (!storageWorks() || isSilenced()) {
        return;
    }

    // ----- When to show it -----

    var timer = window.setTimeout(tryShow, SHOW_AFTER_MS);
    window.addEventListener('scroll', onScroll, { passive: true });

    function onScroll() {
        if (shown || Date.now() - startedAt < MIN_DELAY_MS) {
            return;
        }

        var scrollable = document.documentElement.scrollHeight - window.innerHeight;

        if (scrollable > 0 && window.scrollY / scrollable >= SCROLL_RATIO) {
            tryShow();
        }
    }

    function tryShow() {
        if (shown) {
            return;
        }

        // Never pop up in a background tab: wait until the visitor is looking at the page.
        if (document.hidden) {
            document.addEventListener('visibilitychange', tryShow, { once: true });
            return;
        }

        shown = true;
        window.clearTimeout(timer);
        window.removeEventListener('scroll', onScroll);
        prepareAndOpen();
    }

    function prepareAndOpen() {
        // Get a security token only now, so no session cookie is created for visitors who never see the pop-up.
        fetch(popup.getAttribute('data-token-url'), {
            credentials: 'same-origin',
            headers: { 'Accept': 'application/json' }
        })
            .then(function (response) { return response.ok ? response.json() : Promise.reject(); })
            .then(function (data) {
                if (!data || !data.ok || !data.token) {
                    return;
                }

                csrfInput.value = data.token;
                popup.hidden = false;
                silenceFor(HIDE_DAYS_AFTER_SHOWN);
                loadTurnstile();
            })
            .catch(function () {
                /* could not get a token: stay hidden */
            });
    }

    // ----- Messages and button state -----

    function showMessage(text, type) {
        message.className = 'alert alert--' + type + ' mt-4';
        message.textContent = text;
    }

    function clearMessage() {
        message.className = '';
        message.textContent = '';
    }

    function setBusy(isBusy, label) {
        submitButton.disabled = isBusy;
        submitButton.textContent = isBusy ? (label || 'Subscribing...') : 'Subscribe';
    }

    // ----- Cloudflare Turnstile (loaded only when the pop-up opens) -----

    function loadTurnstile() {
        if (window.turnstile) {
            renderWidget();
            return;
        }

        var script = document.createElement('script');
        script.src = 'https://challenges.cloudflare.com/turnstile/v0/api.js?render=explicit';
        script.async = true;
        script.defer = true;
        script.onload = function () {
            if (window.turnstile && typeof window.turnstile.ready === 'function') {
                window.turnstile.ready(renderWidget);
            } else {
                renderWidget();
            }
        };
        script.onerror = function () {
            securityCheckFailed('The security check could not load. Please check your connection, or turn off any content blocker for this site, and try again.');
        };
        document.head.appendChild(script);
    }

    function renderWidget() {
        if (!window.turnstile || widgetId !== null) {
            return;
        }

        widgetId = window.turnstile.render(turnstileBox, {
            sitekey: popup.getAttribute('data-sitekey'),
            action: 'newsletter',
            callback: function () {
                // The security check finished. If the visitor was already waiting, send now.
                if (pendingSubmit) {
                    pendingSubmit = false;
                    send();
                }
            },
            'error-callback': function () {
                securityCheckFailed('The security check could not be completed. Please try again.');
            },
            'timeout-callback': function () {
                securityCheckFailed('The security check timed out. Please try again.');
            }
        });
    }

    function hasToken() {
        if (widgetId === null || !window.turnstile) {
            return false;
        }

        return Boolean(window.turnstile.getResponse(widgetId));
    }

    function resetWidget() {
        if (widgetId !== null && window.turnstile) {
            window.turnstile.reset(widgetId);
        }
    }

    function securityCheckFailed(text) {
        pendingSubmit = false;
        setBusy(false);
        showMessage(text, 'error');
    }

    // ----- Closing -----

    function close() {
        popup.hidden = true;
        silenceFor(HIDE_DAYS_AFTER_SHOWN);
    }

    closeButton.addEventListener('click', close);

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape' && !popup.hidden) {
            close();
        }
    });

    // ----- Submitting -----

    form.addEventListener('submit', function (event) {
        event.preventDefault();
        clearMessage();

        if (!hasToken()) {
            // The security check is still running: send as soon as it finishes.
            pendingSubmit = true;
            setBusy(true, 'Checking...');

            window.setTimeout(function () {
                if (pendingSubmit) {
                    securityCheckFailed('The security check is taking too long. Please try again.');
                    resetWidget();
                }
            }, CHECK_TIMEOUT_MS);

            return;
        }

        send();
    });

    function send() {
        setBusy(true, 'Subscribing...');

        fetch(form.getAttribute('action'), {
            method: 'POST',
            body: new FormData(form),
            credentials: 'same-origin',
            headers: { 'Accept': 'application/json' }
        })
            .then(function (response) {
                return response.json().catch(function () { return null; });
            })
            .then(function (body) {
                if (body && body.ok) {
                    showMessage(body.message, 'success');
                    form.hidden = true;
                    hint.hidden = true;
                    silenceFor(HIDE_DAYS_AFTER_SUBSCRIBED);
                } else {
                    showMessage((body && body.message) || 'Something went wrong. Please try again.', 'error');
                    resetWidget();
                }
            })
            .catch(function () {
                showMessage('We could not reach the server. Please try again.', 'error');
                resetWidget();
            })
            .then(function () {
                setBusy(false);
            });
    }
})();