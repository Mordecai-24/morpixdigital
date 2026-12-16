<?php
/**
 * Admin: blog categories (add, rename, delete).
 */

use App\Controllers\AdminBlogCategoryController;

// A submitted form is processed (and redirected) BEFORE any HTML is output.
try {
    $categories = (new AdminBlogCategoryController())->handle();
    $loadError  = false;
} catch (Throwable $exception) {
    error_log('Admin categories failed: ' . $exception->getMessage());
    $categories = [];
    $loadError  = true;
}

$adminTitle   = 'Blog categories';
$adminSection = 'blog';

require ROOT_PATH . '/admin/partials/header.php';
?>

<a href="<?= e(url('/admin/blog')) ?>" class="link text-sm"><span aria-hidden="true">&larr;</span> Back to articles</a>
<h1 class="heading heading--page mt-3">Blog categories</h1>
<p class="text mt-3 max-w-3xl">
    Categories group your articles. A category appears on the public blog only when it has at least one live article.
    Renaming a category keeps its web address, so existing links keep working.
</p>

<form method="post" action="<?= e(url('/admin/blog/categories')) ?>" data-submit-once
      class="mt-8 flex max-w-xl flex-wrap items-end gap-3 border border-line bg-white p-5">
    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
    <input type="hidden" name="action" value="create">
    <div class="min-w-0 flex-1">
        <label for="new-category" class="form-label">New category</label>
        <input type="text" id="new-category" name="name" class="form-input" maxlength="80" required>
    </div>
    <button type="submit" class="btn btn--primary" data-loading-text="Adding...">Add category</button>
</form>

<?php if ($loadError): ?>
    <div class="alert alert--error mt-8" role="alert">The categories could not be loaded. Check the error log and try again.</div>

<?php elseif ($categories === []): ?>
    <p class="text mt-8">You have no categories yet. Add one above, then you can write your first article.</p>

<?php else: ?>
    <div class="mt-8 overflow-x-auto border border-line bg-white">
        <table class="w-full min-w-[40rem] text-left text-sm">
            <thead class="border-b border-line bg-surface text-xs uppercase tracking-wide text-muted">
                <tr>
                    <th scope="col" class="px-4 py-3 font-semibold">Name</th>
                    <th scope="col" class="px-4 py-3 font-semibold">Web address</th>
                    <th scope="col" class="px-4 py-3 font-semibold">Articles</th>
                    <th scope="col" class="px-4 py-3 font-semibold">Delete</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-line">
                <?php foreach ($categories as $category): ?>
                    <?php $categoryId = (int) $category['id']; $hasPosts = (int) $category['post_count'] > 0; ?>
                    <tr>
                        <td class="px-4 py-3">
                            <form method="post" action="<?= e(url('/admin/blog/categories')) ?>" class="flex items-center gap-2">
                                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                <input type="hidden" name="action" value="rename">
                                <input type="hidden" name="category_id" value="<?= e((string) $categoryId) ?>">
                                <label for="category-<?= e((string) $categoryId) ?>" class="sr-only">Name of <?= e($category['name']) ?></label>
                                <input type="text" id="category-<?= e((string) $categoryId) ?>" name="name"
                                       value="<?= e($category['name']) ?>" class="form-input" maxlength="80" required>
                                <button type="submit" class="btn btn--secondary btn--small">Rename</button>
                            </form>
                        </td>
                        <td class="px-4 py-3 text-muted">/blog/category/<?= e($category['slug']) ?></td>
                        <td class="px-4 py-3 text-muted"><?= e((string) $category['post_count']) ?></td>
                        <td class="px-4 py-3">
                            <?php if ($hasPosts): ?>
                                <span class="text-xs text-muted">Has articles</span>
                            <?php else: ?>
                                <form method="post" action="<?= e(url('/admin/blog/categories')) ?>" class="inline"
                                      data-confirm="<?= e('Delete the category "' . $category['name'] . '"? This cannot be undone.') ?>">
                                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="category_id" value="<?= e((string) $categoryId) ?>">
                                    <button type="submit" class="text-sm font-medium text-red-700 hover:underline">Delete</button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>

<script src="<?= e(asset('js/form.js')) ?>" defer></script>

<?php require ROOT_PATH . '/admin/partials/footer.php'; ?>