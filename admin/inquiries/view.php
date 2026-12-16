<?php
/**
 * Admin: one inquiry in full. Opening it marks it as read.
 */

use App\Controllers\AdminInquiryController;

$rawId = (string) ($params['id'] ?? '');

if (!ctype_digit($rawId) || (int) $rawId < 1) {
    require ROOT_PATH . '/admin/partials/not-found.php';
    return;
}

$id      = (int) $rawId;
$inquiry = (new AdminInquiryController())->view($id);

if ($inquiry === null) {
    require ROOT_PATH . '/admin/partials/not-found.php';
    return;
}

$adminTitle   = 'Inquiry from ' . $inquiry['full_name'];
$adminSection = 'inquiries';

require ROOT_PATH . '/admin/partials/header.php';

$email = (string) $inquiry['email'];
$phone = trim((string) ($inquiry['phone'] ?? ''));

// Phone links. A call link for any number; a WhatsApp link only for numbers clearly in international format.
$phoneDigits   = (string) preg_replace('/\D/', '', $phone);
$isInternational = str_starts_with($phone, '+');
$telHref       = $phone !== '' ? 'tel:' . ($isInternational ? '+' : '') . $phoneDigits : '';
$whatsappHref  = null;

if ($phone !== '' && ($isInternational || (str_starts_with($phoneDigits, '254') && strlen($phoneDigits) === 12))) {
    $whatsappHref = 'https://wa.me/' . $phoneDigits;
}

$mailHref = 'mailto:' . $email . '?subject=' . rawurlencode('Re: your website inquiry to ' . config('site.name'));
$received = strtotime((string) $inquiry['created_at']);
$actionUrl = url('/admin/inquiries/' . $id . '/action');
?>

<a href="<?= e(url('/admin/inquiries')) ?>" class="link text-sm"><span aria-hidden="true">&larr;</span> Back to inquiries</a>
<h1 class="heading heading--page mt-3"><?= e($inquiry['full_name']) ?></h1>
<p class="text text--small mt-1">Received <?= e(date('j F Y, H:i', $received)) ?></p>

<div class="mt-8 grid gap-8 lg:grid-cols-3">

    <!-- Message -->
    <section class="border border-line bg-white p-6 lg:col-span-2" aria-labelledby="message-heading">
        <h2 id="message-heading" class="heading heading--card">Message</h2>
        <!-- Shown as plain text: any link inside the message is NOT clickable on purpose. -->
        <div class="mt-4 whitespace-pre-wrap break-words text-base leading-relaxed text-ink"><?= e((string) $inquiry['message']) ?></div>

        <div class="mt-8 flex flex-wrap gap-3 border-t border-line pt-6">
            <a href="<?= e($mailHref) ?>" class="btn btn--primary">
                <?= icon('mail', 'h-5 w-5') ?> Reply by email
            </a>
            <?php if ($whatsappHref !== null): ?>
                <a href="<?= e($whatsappHref) ?>" class="btn btn--secondary" target="_blank" rel="noopener noreferrer">
                    <?= icon('whatsapp', 'h-5 w-5') ?> WhatsApp<span class="sr-only"> (opens in a new tab)</span>
                </a>
            <?php endif; ?>
        </div>
    </section>

    <!-- Details and actions -->
    <div class="space-y-6">

        <section class="border border-line bg-white p-6" aria-labelledby="sender-heading">
            <h2 id="sender-heading" class="heading heading--card">Sender</h2>
            <dl class="mt-4 space-y-4 text-sm">
                <div>
                    <dt class="font-heading font-semibold text-ink">Email</dt>
                    <dd class="mt-1 break-all"><a href="<?= e($mailHref) ?>" class="text-muted hover:text-brand-text"><?= e($email) ?></a></dd>
                </div>
                <div>
                    <dt class="font-heading font-semibold text-ink">Phone</dt>
                    <dd class="mt-1">
                        <?php if ($phone !== ''): ?>
                            <a href="<?= e($telHref) ?>" class="text-muted hover:text-brand-text"><?= e($phone) ?></a>
                        <?php else: ?>
                            <span class="text-muted">Not provided</span>
                        <?php endif; ?>
                    </dd>
                </div>
                <div>
                    <dt class="font-heading font-semibold text-ink">Service</dt>
                    <dd class="mt-1 text-muted"><?= e((string) $inquiry['service']) ?></dd>
                </div>
            </dl>
        </section>

        <section class="border border-line bg-white p-6" aria-labelledby="status-heading">
            <h2 id="status-heading" class="heading heading--card">Status</h2>

            <form method="post" action="<?= e($actionUrl) ?>" data-submit-once class="mt-4 space-y-3">
                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                <input type="hidden" name="action" value="set_status">
                <label for="status" class="sr-only">Status</label>
                <select id="status" name="status" class="form-input">
                    <?php foreach (AdminInquiryController::STATUSES as $value => $label): ?>
                        <option value="<?= e($value) ?>"<?= $inquiry['status'] === $value ? ' selected' : '' ?>><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select>
                <button type="submit" class="btn btn--secondary btn--small" data-loading-text="Saving...">Save status</button>
            </form>

            <form method="post" action="<?= e($actionUrl) ?>" class="mt-4 border-t border-line pt-4">
                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                <input type="hidden" name="action" value="mark_unread">
                <button type="submit" class="link text-sm">Mark as unread</button>
            </form>
        </section>

        <section class="border border-line bg-white p-6" aria-labelledby="delete-heading">
            <h2 id="delete-heading" class="heading heading--card">Delete</h2>
            <p class="text text--small mt-2">Permanently removes this inquiry. This cannot be undone.</p>
            <form method="post" action="<?= e($actionUrl) ?>" class="mt-4"
                  data-confirm="<?= e('Delete the inquiry from ' . $inquiry['full_name'] . '? This cannot be undone.') ?>">
                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                <input type="hidden" name="action" value="delete">
                <button type="submit" class="text-sm font-medium text-red-700 hover:underline">Delete inquiry</button>
            </form>
        </section>
    </div>
</div>

<script src="<?= e(asset('js/form.js')) ?>" defer></script>

<?php require ROOT_PATH . '/admin/partials/footer.php'; ?>