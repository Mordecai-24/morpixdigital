<?php
/**
 * Admin: add or edit a portfolio project.
 * /admin/portfolio/new has no id; /admin/portfolio/{id}/edit has one.
 */

use App\Controllers\AdminPortfolioController;

$rawId = $params['id'] ?? null;

if ($rawId !== null && (!ctype_digit((string) $rawId) || (int) $rawId < 1)) {
    require ROOT_PATH . '/admin/partials/not-found.php';
    return;
}

$id    = $rawId !== null ? (int) $rawId : null;
$state = (new AdminPortfolioController())->form($id);

if ($state === null) {
    require ROOT_PATH . '/admin/partials/not-found.php';
    return;
}

$isEdit       = $state['isEdit'];
$values       = $state['values'];
$errors       = $state['errors'];
$currentImage = $state['currentImage'];

$adminTitle   = $isEdit ? 'Edit project' : 'Add project';
$adminSection = 'portfolio';

require ROOT_PATH . '/admin/partials/header.php';

$fieldClass = static fn (string $name): string => 'form-input' . (isset($errors[$name]) ? ' form-input--error' : '');
$fieldAria  = static fn (string $name): string => isset($errors[$name]) ? ' aria-invalid="true" aria-describedby="' . $name . '-error"' : '';
$formAction = $isEdit ? '/admin/portfolio/' . $id . '/edit' : '/admin/portfolio/new';
?>

<a href="<?= e(url('/admin/portfolio')) ?>" class="link text-sm"><span aria-hidden="true">&larr;</span> Back to portfolio</a>
<h1 class="heading heading--page mt-3"><?= e($adminTitle) ?></h1>

<?php if ($state['formError'] !== null): ?>
    <div class="alert alert--error mt-6" role="alert"><?= e($state['formError']) ?></div>
<?php endif; ?>

<form method="post" action="<?= e(url($formAction)) ?>" enctype="multipart/form-data" data-submit-once
      class="mt-6 grid gap-8 lg:grid-cols-3">
    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">

    <!-- Main details -->
    <div class="space-y-6 border border-line bg-white p-6 lg:col-span-2">
        <div>
            <label for="title" class="form-label">Project title <span aria-hidden="true">*</span></label>
            <input type="text" id="title" name="title" value="<?= e($values['title']) ?>"
                   class="<?= e($fieldClass('title')) ?>" maxlength="150" required<?= $fieldAria('title') ?>>
            <?php if (isset($errors['title'])): ?><p id="title-error" class="form-error"><?= e($errors['title']) ?></p><?php endif; ?>
        </div>

        <div>
            <label for="description" class="form-label">Short description <span aria-hidden="true">*</span></label>
            <textarea id="description" name="description" rows="4" maxlength="500"
                      class="<?= e($fieldClass('description')) ?>" required<?= $fieldAria('description') ?>><?= e($values['description']) ?></textarea>
            <?php if (isset($errors['description'])): ?>
                <p id="description-error" class="form-error"><?= e($errors['description']) ?></p>
            <?php else: ?>
                <p class="form-hint">10 to 500 characters. Shown on the project card.</p>
            <?php endif; ?>
        </div>

        <div>
            <label for="website_url" class="form-label">Website address <span class="font-normal text-muted">(optional)</span></label>
            <input type="text" id="website_url" name="website_url" value="<?= e($values['website_url']) ?>"
                   class="<?= e($fieldClass('website_url')) ?>" maxlength="500" placeholder="https://example.com"
                   inputmode="url" autocomplete="off"<?= $fieldAria('website_url') ?>>
            <?php if (isset($errors['website_url'])): ?>
                <p id="website_url-error" class="form-error"><?= e($errors['website_url']) ?></p>
            <?php else: ?>
                <p class="form-hint">The "View Project" button opens this address in a new tab.</p>
            <?php endif; ?>
        </div>
    </div>

    <!-- Side column -->
    <div class="space-y-6">

        <div class="border border-line bg-white p-6">
            <p class="form-label">Project image</p>

            <img data-image-preview
                 src="<?= e(upload_url($currentImage)) ?>"
                 alt="Preview of the project image"
                 width="1200" height="900"
                 class="aspect-[4/3] w-full border border-line object-cover">

            <label for="image" class="sr-only">Choose an image</label>
            <input type="file" id="image" name="image" data-image-input
                   accept="image/jpeg,image/png,image/webp"
                   class="<?= e($fieldClass('image')) ?> mt-3"<?= $fieldAria('image') ?>>
            <?php if (isset($errors['image'])): ?><p id="image-error" class="form-error"><?= e($errors['image']) ?></p><?php endif; ?>

            <p class="form-hint">
                JPG, PNG or WebP, up to 2 MB, at least 600 x 450 pixels. The image is cropped from the centre to 4:3
                (1200 x 900) and saved as a JPG.
            </p>

            <?php if ($isEdit && $currentImage): ?>
                <label class="mt-3 flex items-center gap-2 text-sm">
                    <input type="checkbox" name="remove_image" value="1" class="h-4 w-4 accent-brand"<?= $values['remove_image'] ? ' checked' : '' ?>>
                    Remove the current image
                </label>
            <?php endif; ?>
        </div>

        <div class="space-y-4 border border-line bg-white p-6">
            <p class="form-label">Publishing</p>

            <label class="flex items-start gap-2 text-sm">
                <input type="checkbox" name="is_published" value="1" class="mt-0.5 h-4 w-4 accent-brand"<?= $values['is_published'] ? ' checked' : '' ?>>
                <span><strong class="font-medium text-ink">Published</strong><br><span class="text-muted">Shown on the Portfolio page.</span></span>
            </label>

            <label class="flex items-start gap-2 text-sm">
                <input type="checkbox" name="is_featured" value="1" class="mt-0.5 h-4 w-4 accent-brand"<?= $values['is_featured'] ? ' checked' : '' ?>>
                <span><strong class="font-medium text-ink">Featured</strong><br><span class="text-muted">Also shown on the homepage (published projects only).</span></span>
            </label>

            <div>
                <label for="sort_order" class="form-label">Display order</label>
                <input type="text" id="sort_order" name="sort_order" value="<?= e((string) $values['sort_order']) ?>"
                       class="<?= e($fieldClass('sort_order')) ?>" maxlength="4" inputmode="numeric"<?= $fieldAria('sort_order') ?>>
                <?php if (isset($errors['sort_order'])): ?>
                    <p id="sort_order-error" class="form-error"><?= e($errors['sort_order']) ?></p>
                <?php else: ?>
                    <p class="form-hint">Lowest numbers come first. Projects with the same number show the newest first.</p>
                <?php endif; ?>
            </div>
        </div>

        <div class="flex flex-wrap gap-3">
            <button type="submit" class="btn btn--primary" data-loading-text="Saving...">
                <?= $isEdit ? 'Save changes' : 'Add project' ?>
            </button>
            <a href="<?= e(url('/admin/portfolio')) ?>" class="btn btn--secondary">Cancel</a>
        </div>
    </div>
</form>

<script src="<?= e(asset('js/form.js')) ?>" defer></script>

<?php require ROOT_PATH . '/admin/partials/footer.php'; ?>