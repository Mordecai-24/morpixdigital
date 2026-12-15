/**
 * Morpix Digital: remember on this device that the visitor has subscribed,
 * so the newsletter pop-up does not appear again.
 */
try {
    window.localStorage.setItem('morpix_newsletter_popup', JSON.stringify({
        until: Date.now() + 365 * 24 * 60 * 60 * 1000
    }));
} catch (error) {
    /* storage unavailable: nothing to do */
}