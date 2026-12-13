<?php
/**
 * Contact page.
 */

use App\Controllers\ContactController;
use App\Core\Env;
use App\Security\Csrf;
use App\Security\Turnstile;

$seo = [
    'title'       => 'Contact Morpix Digital | Get a Website Quote',
    'description' => 'Contact Morpix Digital to discuss your website project. Send us a message, call, or chat with us on WhatsApp to get a quote.',
];

$breadcrumbs = [
    ['label' => 'Home', 'path' => '/'],
    ['label' => 'Contact'],
];

// Process the form BEFORE any HTML is output: a successful submission redirects, and the
// session cookie for the CSRF token can only be sent before output starts.
$contact   = (new ContactController())->handle();
$csrfToken = Csrf::token();

$errors = $contact['errors'];
$values = $contact['values'];

// Small helpers that mark a field as invalid for styling and screen readers.
$fieldClass = static fn (string $name): string => 'form-input' . (isset($errors[$name]) ? ' form-input--error' : '');
$fieldAria  = static fn (string $name): string => isset($errors[$name]) ? ' aria-invalid="true" aria-describedby="' . $name . '-error"' : '';

require ROOT_PATH . '/components/header.php';
require ROOT_PATH . '/components/breadcrumbs.php';
?>

<!-- Introduction -->
<section class="py-10 lg:py-14">
    <div class="site-container max-w-3xl">
        <h1 class="heading heading--page">Contact Us</h1>
        <p class="text mt-5">
            Tell us about your business and the website you have in mind. We will get back to you to discuss your project.
        </p>
    </div>
</section>

<section class="section pt-0">
    <div class="site-container grid gap-12 lg:grid-cols-12 lg:gap-16">

        <!-- Column 1: contact form -->
        <div class="lg:col-span-7">
            <?php if ($contact['sent']): ?>
                <div class="alert alert--success" role="status">
                    <h2 class="heading heading--card">Thank you for your message</h2>
                    <p class="mt-2">Your message has been sent. We will get back to you soon.</p>
                </div>
                <a href="<?= e(url('/')) ?>" class="btn btn--secondary mt-6">Back to Homepage</a>
            <?php else: ?>

                <?php if ($contact['formError'] !== null): ?>
                    <div class="alert alert--error mb-6" role="alert"><?= e($contact['formError']) ?></div>
                <?php endif; ?>

                <?php if (!Turnstile::isConfigured() && Env::isDebug()): ?>
                    <div class="alert alert--error mb-6" role="alert">
                        Developer note: Turnstile keys are missing in .env, so the form cannot be sent.
                    </div>
                <?php endif; ?>

                <form method="post" action="<?= e(url('/contact')) ?>" data-submit-once class="space-y-6">
                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">

                    <!-- Honeypot: hidden from people, tempting to bots -->
                    <div class="hp-field" aria-hidden="true">
                        <label for="homepage_url">Leave this field empty</label>
                        <input type="text" id="homepage_url" name="homepage_url" value="" tabindex="-1" autocomplete="off">
                    </div>

                    <div>
                        <label for="full_name" class="form-label">Full name <span aria-hidden="true">*</span></label>
                        <input type="text" id="full_name" name="full_name" value="<?= e($values['full_name']) ?>"
                               class="<?= e($fieldClass('full_name')) ?>" maxlength="100" autocomplete="name" required<?= $fieldAria('full_name') ?>>
                        <?php if (isset($errors['full_name'])): ?><p id="full_name-error" class="form-error"><?= e($errors['full_name']) ?></p><?php endif; ?>
                    </div>

                    <div>
                        <label for="email" class="form-label">Email address <span aria-hidden="true">*</span></label>
                        <input type="email" id="email" name="email" value="<?= e($values['email']) ?>"
                               class="<?= e($fieldClass('email')) ?>" maxlength="190" autocomplete="email" required<?= $fieldAria('email') ?>>
                        <?php if (isset($errors['email'])): ?><p id="email-error" class="form-error"><?= e($errors['email']) ?></p><?php endif; ?>
                    </div>

                    <div>
                        <label for="phone" class="form-label">Phone number <span class="font-normal text-muted">(optional)</span></label>
                        <input type="tel" id="phone" name="phone" value="<?= e($values['phone']) ?>"
                               class="<?= e($fieldClass('phone')) ?>" maxlength="30" autocomplete="tel"<?= $fieldAria('phone') ?>>
                        <?php if (isset($errors['phone'])): ?><p id="phone-error" class="form-error"><?= e($errors['phone']) ?></p><?php endif; ?>
                    </div>

                    <div>
                        <label for="service" class="form-label">Service interested in <span aria-hidden="true">*</span></label>
                        <select id="service" name="service" class="<?= e($fieldClass('service')) ?>" required<?= $fieldAria('service') ?>>
                            <?php foreach ($contact['serviceOptions'] as $optionValue => $optionLabel): ?>
                                <option value="<?= e($optionValue) ?>"<?= $values['service'] === $optionValue ? ' selected' : '' ?>><?= e($optionLabel) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <?php if (isset($errors['service'])): ?><p id="service-error" class="form-error"><?= e($errors['service']) ?></p><?php endif; ?>
                    </div>

                    <div>
                        <label for="message" class="form-label">Message <span aria-hidden="true">*</span></label>
                        <textarea id="message" name="message" rows="6" maxlength="3000"
                                  class="<?= e($fieldClass('message')) ?>" required<?= $fieldAria('message') ?>><?= e($values['message']) ?></textarea>
                        <?php if (isset($errors['message'])): ?>
                            <p id="message-error" class="form-error"><?= e($errors['message']) ?></p>
                        <?php else: ?>
                            <p class="form-hint">You can include up to 2 links, for example your current website.</p>
                        <?php endif; ?>
                    </div>

                    <!-- Cloudflare Turnstile -->
                    <div class="cf-turnstile" data-sitekey="<?= e(Turnstile::siteKey()) ?>" data-action="contact"></div>

                    <div>
                        <button type="submit" class="btn btn--primary" data-loading-text="Sending...">Send Message</button>
                        <p class="form-hint mt-3">
                            Fields marked * are required. Read how we handle your information in our
                            <a href="<?= e(url('/privacy')) ?>" class="underline hover:text-brand-text">Privacy Policy</a>.
                        </p>
                    </div>
                </form>

                <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
                <script src="<?= e(asset('js/form.js')) ?>" defer></script>
            <?php endif; ?>
        </div>

        <!-- Column 2: contact information -->
        <aside class="border-t border-line pt-10 lg:col-span-5 lg:border-t-0 lg:pt-0" aria-label="Contact information">
            <h2 class="heading heading--section">Get in Touch</h2>
            <p class="text mt-4">Prefer to talk? Reach us directly.</p>

            <a href="<?= e(whatsapp_url((string) config('contact.whatsapp_message'))) ?>"
               class="btn btn--secondary mt-6"
               target="_blank" rel="noopener noreferrer">
                <?= icon('whatsapp', 'h-5 w-5') ?> Chat on WhatsApp
            </a>

            <dl class="mt-10 space-y-6">
                <div>
                    <dt class="font-heading text-sm font-semibold text-ink">Phone</dt>
                    <dd class="mt-1"><a href="tel:<?= e((string) config('contact.phone_link')) ?>" class="text-muted hover:text-brand-text"><?= e((string) config('contact.phone_display')) ?></a></dd>
                </div>
                <div>
                    <dt class="font-heading text-sm font-semibold text-ink">WhatsApp</dt>
                    <dd class="mt-1"><a href="<?= e(whatsapp_url()) ?>" class="text-muted hover:text-brand-text" target="_blank" rel="noopener noreferrer"><?= e((string) config('contact.phone_display')) ?></a></dd>
                </div>
                <div>
                    <dt class="font-heading text-sm font-semibold text-ink">Email</dt>
                    <dd class="mt-1"><a href="mailto:<?= e((string) config('contact.email')) ?>" class="text-muted hover:text-brand-text"><?= e((string) config('contact.email')) ?></a></dd>
                </div>
                <div>
                    <dt class="font-heading text-sm font-semibold text-ink">Website</dt>
                    <dd class="mt-1"><a href="<?= e((string) config('contact.website')) ?>" class="text-muted hover:text-brand-text"><?= e((string) config('contact.website')) ?></a></dd>
                </div>
                <div>
                    <dt class="font-heading text-sm font-semibold text-ink">Social media</dt>
                    <dd class="mt-2 flex flex-wrap gap-x-6 gap-y-2">
                        <a href="<?= e(social_url('facebook')) ?>" class="inline-flex items-center gap-2 text-muted hover:text-brand-text" target="_blank" rel="noopener noreferrer"><?= icon('facebook', 'h-4 w-4') ?> Facebook</a>
                        <a href="<?= e(social_url('instagram')) ?>" class="inline-flex items-center gap-2 text-muted hover:text-brand-text" target="_blank" rel="noopener noreferrer"><?= icon('instagram', 'h-4 w-4') ?> Instagram</a>
                    </dd>
                </div>
            </dl>
        </aside>
    </div>
</section>

<?php require ROOT_PATH . '/components/footer.php'; ?>