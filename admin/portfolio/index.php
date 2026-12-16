<?php
/**
 * Admin: list of portfolio projects.
 */

use App\Repositories\PortfolioRepository;

try {
    $projects  = (new PortfolioRepository())->all();
    $loadError = false;
} catch (Throwable $exception) {
    error_log('Admin portfolio list failed: ' . $exception->getMessage());
    $projects  = [];
    $loadError = true;
}

$adminTitle   = 'Portfolio';
$adminSection = 'portfolio';

require ROOT_PATH . '/admin/partials/header.php';

/** One small button that posts an action for a project (publish, delete...). */
$actionForm = static function (int $id, string $action, string $label, string $token, string $class, ?string $confirm = null): string {
    return '<form method="post" action="' . e(url('/admin/portfolio/' . $id . '/action')) . '" class="inline"'
        . ($confirm !== null ? ' data-confirm="' . e($confirm) . '"' : '') . '>'
        . '<input type="hidden" name="csrf_token" value="' . e($token) . '">'
        . '<input type="hidden" name="action" value="' . e($action) . '">'
        . '<button type="submit" class="text-sm font-medium ' . $class . '">' . e($label) . '</button>'
        . '</form>';
};
?>

<div class="flex flex-wrap items-center justify-between gap-4">
    <h1 class="heading heading--page">Portfolio</h1>
    <a href="<?= e(url('/admin/portfolio/new')) ?>" class="btn btn--primary">Add project</a>
</div>

<p class="text mt-3 max-w-3xl">
    Published projects appear on the Portfolio page. Featured projects also appear on the homepage:
    up to three, with the lowest order number first.
</p>

<?php if ($loadError): ?>
    <div class="alert alert--error mt-8" role="alert">The projects could not be loaded. Check the error log and try again.</div>

<?php elseif ($projects === []): ?>
    <div class="mt-8 border border-line bg-white p-8 text-center">
        <p class="text">You have not added any projects yet.</p>
        <a href="<?= e(url('/admin/portfolio/new')) ?>" class="btn btn--primary mt-5">Add your first project</a>
    </div>

<?php else: ?>
    <div class="mt-8 overflow-x-auto border border-line bg-white">
        <table class="w-full min-w-[46rem] text-left text-sm">
            <thead class="border-b border-line bg-surface text-xs uppercase tracking-wide text-muted">
                <tr>
                    <th scope="col" class="px-4 py-3 font-semibold">Project</th>
                    <th scope="col" class="px-4 py-3 font-semibold">Status</th>
                    <th scope="col" class="px-4 py-3 font-semibold">Order</th>
                    <th scope="col" class="px-4 py-3 font-semibold">Updated</th>
                    <th scope="col" class="px-4 py-3 font-semibold">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-line">
                <?php foreach ($projects as $project): ?>
                    <?php
                    $id          = (int) $project['id'];
                    $isPublished = (int) $project['is_published'] === 1;
                    $isFeatured  = (int) $project['is_featured'] === 1;
                    $host        = $project['website_url'] ? (string) parse_url((string) $project['website_url'], PHP_URL_HOST) : '';
                    ?>
                    <tr>
                        <td class="px-4 py-3">
                            <div class="flex items-center gap-3">
                                <img src="<?= e(upload_url($project['image_path'])) ?>" alt=""
                                     width="64" height="48" loading="lazy"
                                     class="h-12 w-16 shrink-0 border border-line object-cover">
                                <div class="min-w-0">
                                    <a href="<?= e(url('/admin/portfolio/' . $id . '/edit')) ?>"
                                       class="font-heading font-medium text-ink hover:text-brand-text"><?= e($project['title']) ?></a>
                                    <p class="truncate text-xs text-muted"><?= $host !== '' ? e($host) : 'No website link' ?></p>
                                </div>
                            </div>
                        </td>
                        <td class="px-4 py-3">
                            <span class="inline-block border px-2 py-0.5 text-xs font-medium <?= $isPublished ? 'border-green-700 bg-green-50 text-green-800' : 'border-line bg-surface text-muted' ?>">
                                <?= $isPublished ? 'Published' : 'Draft' ?>
                            </span>
                            <?php if ($isFeatured): ?>
                                <span class="inline-block border border-brand bg-brand-tint px-2 py-0.5 text-xs font-medium text-ink">Featured</span>
                            <?php endif; ?>
                        </td>
                        <td class="px-4 py-3 text-muted"><?= e((string) $project['sort_order']) ?></td>
                        <td class="whitespace-nowrap px-4 py-3 text-muted"><?= e(date('j M Y', strtotime((string) $project['updated_at']))) ?></td>
                        <td class="px-4 py-3">
                            <div class="flex flex-wrap items-center gap-x-4 gap-y-1">
                                <a href="<?= e(url('/admin/portfolio/' . $id . '/edit')) ?>" class="text-sm font-medium text-ink hover:text-brand-text">Edit</a>
                                <?= $isPublished
                                    ? $actionForm($id, 'unpublish', 'Unpublish', $csrfToken, 'text-ink hover:text-brand-text')
                                    : $actionForm($id, 'publish', 'Publish', $csrfToken, 'text-ink hover:text-brand-text') ?>
                                <?= $isFeatured
                                    ? $actionForm($id, 'unfeature', 'Unfeature', $csrfToken, 'text-ink hover:text-brand-text')
                                    : $actionForm($id, 'feature', 'Feature', $csrfToken, 'text-ink hover:text-brand-text') ?>
                                <?= $actionForm($id, 'delete', 'Delete', $csrfToken, 'text-red-700 hover:underline',
                                    'Delete "' . $project['title'] . '"? This cannot be undone.') ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>

<?php require ROOT_PATH . '/admin/partials/footer.php'; ?>