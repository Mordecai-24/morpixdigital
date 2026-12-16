<?php
/**
 * Admin: write or edit a blog article.
 * /admin/blog/new has no id; /admin/blog/{id}/edit has one.
 */

use App\Controllers\AdminBlogController;

$rawId = $params['id'] ?? null;

if ($rawId !== null && (!ctype_digit((string) $rawId) || (int) $rawId < 1)) {
    require ROOT_PATH . '/admin/partials/not-found.php';
    return;
}

$id    = $rawId !== null ? (int) $rawId : null;
$state = (new AdminBlogController())->form($id);

if ($state === null) {
    require ROOT_PATH . '/admin/partials/not-found.php';
    return;
}

$isEdit       = $state['isEdit'];
$values       = $state['values'];
$errors       = $state['errors'];
$categories   = $state['categories'];
$currentImage = $state['currentImage'];

$adminTitle   = $isEdit ? 'Edit article' : 'Write article';
$adminSection = 'blog';

require ROOT_PATH . '/admin/partials/header.php';

$fieldClass = static fn (string $name): string => 'form-input' . (isset($errors[$name]) ? ' form-input--error' : '');
$fieldAria  = static fn (string $name): string => isset($errors[$name]) ? ' aria-invalid="true" aria-describedby="' . $name . '-error"' : '';
$formAction = $isEdit ? '/admin/blog/' . $id . '/edit' : '/admin/blog/new';
$toolbarButton = 'border border-line bg-white px-2.5 py-1 text-sm font-medium text-ink hover:bg-brand-tint';
?>

<a href="<?= e(url('/admin/blog')) ?>" class="link text-sm"><span aria-hidden="true">&larr;</span> Back to articles</a>
<h1 class="heading heading--page mt-3"><?= e($adminTitle) ?></h1>

<?php if ($state['formError'] !== null): ?>
    <div class="alert alert--error mt-6" role="alert"><?= e($state['formError']) ?></div>
<?php endif; ?>

<?php if ($categories === []): ?>
    <div class="alert alert--error mt-6" role="alert">
        You need at least one category before you can save an article.
        <a href="<?= e(url('/admin/blog/categories')) ?>" class="font-medium underline">Add a category first</a>.
    </div>
<?php endif; ?>

<form method="post" action="<?= e(url($formAction)) ?>" enctype="multipart/form-data" data-submit-once
      class="mt-6 grid gap-8 lg:grid-cols-3">
    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">

    <!-- Main column -->
    <div class="space-y-6 lg:col-span-2">

        <div class="space-y-6 border border-line bg-white p-6">
            <div>
                <label for="title" class="form-label">Title <span aria-hidden="true">*</span></label>
                <input type="text" id="title" name="title" value="<?= e($values['title']) ?>"
                       class="<?= e($fieldClass('title')) ?>" maxlength="200" required<?= $fieldAria('title') ?>>
                <?php if (isset($errors['title'])): ?><p id="title-error" class="form-error"><?= e($errors['title']) ?></p><?php endif; ?>
            </div>

            <div>
                <label for="slug" class="form-label">Web address</label>
                <div class="flex items-center gap-2">
                    <span class="shrink-0 text-sm text-muted">/blog/</span>
                    <input type="text" id="slug" name="slug" value="<?= e($values['slug']) ?>"
                           class="<?= e($fieldClass('slug')) ?>" maxlength="200" autocomplete="off"
                           <?= $values['slug'] === '' ? 'data-slug-auto' : '' ?><?= $fieldAria('slug') ?>>
                </div>
                <?php if (isset($errors['slug'])): ?>
                    <p id="slug-error" class="form-error"><?= e($errors['slug']) ?></p>
                <?php elseif ($state['wasLive']): ?>
                    <p class="form-hint">Careful: changing the web address of a published article breaks any existing links to it.</p>
                <?php else: ?>
                    <p class="form-hint">Created from the title. Lowercase letters, numbers and hyphens only.</p>
                <?php endif; ?>
            </div>

            <div>
                <label for="excerpt" class="form-label">Summary <span aria-hidden="true">*</span></label>
                <textarea id="excerpt" name="excerpt" rows="3" maxlength="300"
                          class="<?= e($fieldClass('excerpt')) ?>" required<?= $fieldAria('excerpt') ?>><?= e($values['excerpt']) ?></textarea>
                <?php if (isset($errors['excerpt'])): ?>
                    <p id="excerpt-error" class="form-error"><?= e($errors['excerpt']) ?></p>
                <?php else: ?>
                    <p class="form-hint">Shown on blog cards and used when sharing. 20 to 300 characters.
                        <span data-count-for="excerpt" data-max="300"></span></p>
                <?php endif; ?>
            </div>
        </div>

        <!-- Article editor -->
        <div data-editor data-preview-url="<?= e(url('/admin/blog/preview')) ?>">
            <label for="content" class="form-label">Article <span aria-hidden="true">*</span></label>

            <div class="border bg-white focus-within:outline focus-within:outline-2 focus-within:outline-ink <?= isset($errors['content']) ? 'border-red-700' : 'border-line' ?>">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-line bg-surface px-2 py-2">
                    <div class="flex gap-1" role="tablist" aria-label="Editor view">
                        <button type="button" role="tab" aria-selected="true" data-editor-tab="write"
                                class="border border-line bg-white px-3 py-1 text-sm font-medium text-ink">Write</button>
                        <button type="button" role="tab" aria-selected="false" data-editor-tab="preview"
                                class="border border-transparent px-3 py-1 text-sm font-medium text-muted hover:text-ink">Preview</button>
                    </div>

                    <div class="flex flex-wrap gap-1" data-editor-toolbar>
                        <button type="button" data-command="bold" class="<?= $toolbarButton ?> font-bold" title="Bold" aria-label="Bold">B</button>
                        <button type="button" data-command="italic" class="<?= $toolbarButton ?> italic" title="Italic" aria-label="Italic">I</button>
                        <button type="button" data-command="h2" class="<?= $toolbarButton ?>" title="Heading" aria-label="Heading">H2</button>
                        <button type="button" data-command="h3" class="<?= $toolbarButton ?>" title="Smaller heading" aria-label="Smaller heading">H3</button>
                        <button type="button" data-command="quote" class="<?= $toolbarButton ?>" title="Quote" aria-label="Quote">Quote</button>
                        <button type="button" data-command="ul" class="<?= $toolbarButton ?>" title="Bulleted list" aria-label="Bulleted list">Bullets</button>
                        <button type="button" data-command="ol" class="<?= $toolbarButton ?>" title="Numbered list" aria-label="Numbered list">Numbers</button>
                        <button type="button" data-command="link" class="<?= $toolbarButton ?>" title="Link" aria-label="Link">Link</button>
                    </div>
                </div>

                <div data-editor-write>
                    <textarea id="content" name="content" data-editor-input rows="22" maxlength="100000" spellcheck="true"
                              class="block w-full resize-y border-0 p-4 font-mono text-sm leading-relaxed text-ink focus:outline-none"
                              required<?= $fieldAria('content') ?>><?= e($values['content']) ?></textarea>
                </div>

                <div data-editor-preview class="p-5" hidden>
                    <div class="article-body" data-editor-preview-body></div>
                </div>
            </div>

            <?php if (isset($errors['content'])): ?>
                <p id="content-error" class="form-error"><?= e($errors['content']) ?></p>
            <?php else: ?>
                <p class="form-hint">
                    Leave a blank line between paragraphs. Select text and use the buttons to format it.
                    Scripts and unsafe links are removed automatically when you save.
                </p>
            <?php endif; ?>
        </div>
    </div>

    <!-- Side column -->
    <div class="space-y-6">

        <div class="space-y-4 border border-line bg-white p-6">
            <p class="form-label">Publishing</p>

            <div>
                <label for="status" class="form-label">Status</label>
                <select id="status" name="status" class="<?= e($fieldClass('status')) ?>"<?= $fieldAria('status') ?>>
                    <option value="draft"<?= $values['status'] === 'draft' ? ' selected' : '' ?>>Draft (not visible)</option>
                    <option value="published"<?= $values['status'] === 'published' ? ' selected' : '' ?>>Published</option>
                </select>
                <?php if (isset($errors['status'])): ?><p id="status-error" class="form-error"><?= e($errors['status']) ?></p><?php endif; ?>
            </div>

            <div>
                <label for="published_at" class="form-label">Publish date and time</label>
                <input type="datetime-local" id="published_at" name="published_at" value="<?= e($values['published_at']) ?>"
                       class="<?= e($fieldClass('published_at')) ?>"<?= $fieldAria('published_at') ?>>
                <?php if (isset($errors['published_at'])): ?>
                    <p id="published_at-error" class="form-error"><?= e($errors['published_at']) ?></p>
                <?php else: ?>
                    <p class="form-hint">Leave empty to publish now. Choose a future time to schedule it (Nairobi time).</p>
                <?php endif; ?>
            </div>

            <div>
                <label for="category_id" class="form-label">Category <span aria-hidden="true">*</span></label>
                <select id="category_id" name="category_id" class="<?= e($fieldClass('category_id')) ?>" required<?= $fieldAria('category_id') ?>>
                    <option value="">Choose a category</option>
                    <?php foreach ($categories as $category): ?>
                        <option value="<?= e((string) $category['id']) ?>"<?= $values['category_id'] === (string) $category['id'] ? ' selected' : '' ?>><?= e($category['name']) ?></option>
                    <?php endforeach; ?>
                </select>
                <?php if (isset($errors['category_id'])): ?><p id="category_id-error" class="form-error"><?= e($errors['category_id']) ?></p><?php endif; ?>
            </div>

            <div>
                <label for="author_name" class="form-label">Author</label>
                <input type="text" id="author_name" name="author_name" value="<?= e($values['author_name']) ?>"
                       class="<?= e($fieldClass('author_name')) ?>" maxlength="100"<?= $fieldAria('author_name') ?>>
                <?php if (isset($errors['author_name'])): ?><p id="author_name-error" class="form-error"><?= e($errors['author_name']) ?></p><?php endif; ?>
            </div>
        </div>

        <div class="border border-line bg-white p-6">
            <p class="form-label">Featured image</p>

            <img data-image-preview
                 src="<?= e(upload_url($currentImage)) ?>"
                 alt="Preview of the featured image"
                 width="1200" height="675"
                 class="aspect-[16/9] w-full border border-line object-cover">

            <label for="image" class="sr-only">Choose an image</label>
            <input type="file" id="image" name="image" data-image-input
                   accept="image/jpeg,image/png,image/webp"
                   class="<?= e($fieldClass('image')) ?> mt-3"<?= $fieldAria('image') ?>>
            <?php if (isset($errors['image'])): ?><p id="image-error" class="form-error"><?= e($errors['image']) ?></p><?php endif; ?>

            <p class="form-hint">
                JPG, PNG or WebP, up to 2 MB, at least 600 x 338 pixels. Cropped from the centre to 16:9 (1200 x 675).
            </p>

            <div class="mt-4">
                <label for="featured_image_alt" class="form-label">Image description</label>
                <input type="text" id="featured_image_alt" name="featured_image_alt" value="<?= e($values['featured_image_alt']) ?>"
                       class="<?= e($fieldClass('featured_image_alt')) ?>" maxlength="200"<?= $fieldAria('featured_image_alt') ?>>
                <?php if (isset($errors['featured_image_alt'])): ?>
                    <p id="featured_image_alt-error" class="form-error"><?= e($errors['featured_image_alt']) ?></p>
                <?php else: ?>
                    <p class="form-hint">Describes the picture for screen readers and Google. If empty, the title is used.</p>
                <?php endif; ?>
            </div>

            <?php if ($isEdit && $currentImage): ?>
                <label class="mt-4 flex items-center gap-2 text-sm">
                    <input type="checkbox" name="remove_image" value="1" class="h-4 w-4 accent-brand"<?= $values['remove_image'] ? ' checked' : '' ?>>
                    Remove the current image
                </label>
            <?php endif; ?>
        </div>

        <div class="space-y-4 border border-line bg-white p-6">
            <p class="form-label">Search engines (optional)</p>

            <div>
                <label for="seo_title" class="form-label">Search title</label>
                <input type="text" id="seo_title" name="seo_title" value="<?= e($values['seo_title']) ?>"
                       class="<?= e($fieldClass('seo_title')) ?>" maxlength="70"<?= $fieldAria('seo_title') ?>>
                <?php if (isset($errors['seo_title'])): ?>
                    <p id="seo_title-error" class="form-error"><?= e($errors['seo_title']) ?></p>
                <?php else: ?>
                    <p class="form-hint">Up to 70 characters. If empty, the title and site name are used.
                        <span data-count-for="seo_title" data-max="70"></span></p>
                <?php endif; ?>
            </div>

            <div>
                <label for="meta_description" class="form-label">Search description</label>
                <textarea id="meta_description" name="meta_description" rows="3" maxlength="170"
                          class="<?= e($fieldClass('meta_description')) ?>"<?= $fieldAria('meta_description') ?>><?= e($values['meta_description']) ?></textarea>
                <?php if (isset($errors['meta_description'])): ?>
                    <p id="meta_description-error" class="form-error"><?= e($errors['meta_description']) ?></p>
                <?php else: ?>
                    <p class="form-hint">Up to 170 characters. If empty, the summary is used.
                        <span data-count-for="meta_description" data-max="170"></span></p>
                <?php endif; ?>
            </div>

            <div>
                <label for="canonical_url" class="form-label">Canonical address</label>
                <input type="text" id="canonical_url" name="canonical_url" value="<?= e($values['canonical_url']) ?>"
                       class="<?= e($fieldClass('canonical_url')) ?>" maxlength="500" placeholder="https://" autocomplete="off"<?= $fieldAria('canonical_url') ?>>
                <?php if (isset($errors['canonical_url'])): ?>
                    <p id="canonical_url-error" class="form-error"><?= e($errors['canonical_url']) ?></p>
                <?php else: ?>
                    <p class="form-hint">Only if this article was first published somewhere else. Otherwise leave empty.</p>
                <?php endif; ?>
            </div>
        </div>

        <div class="flex flex-wrap gap-3">
            <button type="submit" class="btn btn--primary" data-loading-text="Saving...">
                <?= $isEdit ? 'Save changes' : 'Save article' ?>
            </button>
            <a href="<?= e(url('/admin/blog')) ?>" class="btn btn--secondary">Cancel</a>
        </div>
    </div>
</form>

<script src="<?= e(asset('js/form.js')) ?>" defer></script>
<script src="<?= e(asset('js/blog-editor.js')) ?>" defer></script>

<?php require ROOT_PATH . '/admin/partials/footer.php'; ?>