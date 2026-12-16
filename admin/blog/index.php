<?php
/**
 * Admin: list of blog articles.
 */

use App\Repositories\BlogAdminRepository;

$filters = ['all' => 'All', 'published' => 'Published', 'scheduled' => 'Scheduled', 'draft' => 'Drafts'];
$filter  = (isset($_GET['status']) && is_string($_GET['status']) && isset($filters[$_GET['status']])) ? $_GET['status'] : 'all';

try {
    $repository = new BlogAdminRepository();
    $counts     = $repository->counts();
    $posts      = $repository->posts($filter);
    $loadError  = false;
} catch (Throwable $exception) {
    error_log('Admin blog list failed: ' . $exception->getMessage());
    $counts    = ['total' => 0, 'live' => 0, 'scheduled' => 0, 'draft' => 0];
    $posts     = [];
    $loadError = true;
}

$tabCounts = ['all' => $counts['total'], 'published' => $counts['live'], 'scheduled' => $counts['scheduled'], 'draft' => $counts['draft']];

$adminTitle   = 'Blog';
$adminSection = 'blog';

require ROOT_PATH . '/admin/partials/header.php';

/** One small button that posts an action for an article (publish, delete...). */
$actionForm = static function (int $id, string $action, string $label, string $token, string $class, ?string $confirm = null): string {
    return '<form method="post" action="' . e(url('/admin/blog/' . $id . '/action')) . '" class="inline"'
        . ($confirm !== null ? ' data-confirm="' . e($confirm) . '"' : '') . '>'
        . '<input type="hidden" name="csrf_token" value="' . e($token) . '">'
        . '<input type="hidden" name="action" value="' . e($action) . '">'
        . '<button type="submit" class="text-sm font-medium ' . $class . '">' . e($label) . '</button>'
        . '</form>';
};
?>

<div class="flex flex-wrap items-center justify-between gap-4">
    <h1 class="heading heading--page">Blog</h1>
    <div class="flex flex-wrap gap-3">
        <a href="<?= e(url('/admin/blog/categories')) ?>" class="btn btn--secondary">Manage categories</a>
        <a href="<?= e(url('/admin/blog/new')) ?>" class="btn btn--primary">Write article</a>
    </div>
</div>

<p class="text mt-3 max-w-3xl">
    Published articles appear on the Blog page. Scheduled articles go live automatically at their date and time.
    Drafts are never visible to visitors.
</p>

<nav class="mt-6 flex flex-wrap gap-x-6 gap-y-2 border-b border-line" aria-label="Filter articles">
    <?php foreach ($filters as $key => $label): ?>
        <a href="<?= e(url('/admin/blog') . ($key === 'all' ? '' : '?status=' . $key)) ?>"
           class="-mb-px border-b-2 pb-3 text-sm font-medium <?= $filter === $key ? 'border-brand text-ink' : 'border-transparent text-muted hover:text-ink' ?>"
           <?= $filter === $key ? 'aria-current="page"' : '' ?>>
            <?= e($label) ?> <span class="text-muted">(<?= e((string) $tabCounts[$key]) ?>)</span>
        </a>
    <?php endforeach; ?>
</nav>

<?php if ($loadError): ?>
    <div class="alert alert--error mt-8" role="alert">The articles could not be loaded. Check the error log and try again.</div>

<?php elseif ($posts === []): ?>
    <div class="mt-8 border border-line bg-white p-8 text-center">
        <p class="text"><?= $filter === 'all' ? 'You have not written any articles yet.' : 'No articles match this filter.' ?></p>
        <?php if ($filter === 'all'): ?>
            <a href="<?= e(url('/admin/blog/new')) ?>" class="btn btn--primary mt-5">Write your first article</a>
        <?php endif; ?>
    </div>

<?php else: ?>
    <div class="mt-6 overflow-x-auto border border-line bg-white">
        <table class="w-full min-w-[48rem] text-left text-sm">
            <thead class="border-b border-line bg-surface text-xs uppercase tracking-wide text-muted">
                <tr>
                    <th scope="col" class="px-4 py-3 font-semibold">Article</th>
                    <th scope="col" class="px-4 py-3 font-semibold">Status</th>
                    <th scope="col" class="px-4 py-3 font-semibold">Date</th>
                    <th scope="col" class="px-4 py-3 font-semibold">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-line">
                <?php foreach ($posts as $post): ?>
                    <?php
                    $id          = (int) $post['id'];
                    $isDraft     = $post['status'] === 'draft';
                    $publishedAt = !empty($post['published_at']) ? strtotime((string) $post['published_at']) : null;
                    $isScheduled = !$isDraft && $publishedAt !== null && $publishedAt > time();
                    $isLive      = !$isDraft && !$isScheduled && $publishedAt !== null;
                    ?>
                    <tr>
                        <td class="px-4 py-3">
                            <a href="<?= e(url('/admin/blog/' . $id . '/edit')) ?>"
                               class="font-heading font-medium text-ink hover:text-brand-text"><?= e($post['title']) ?></a>
                            <p class="text-xs text-muted"><?= e($post['category_name']) ?> &middot; /blog/<?= e($post['slug']) ?></p>
                        </td>
                        <td class="px-4 py-3">
                            <?php if ($isDraft): ?>
                                <span class="inline-block border border-line bg-surface px-2 py-0.5 text-xs font-medium text-muted">Draft</span>
                            <?php elseif ($isScheduled): ?>
                                <span class="inline-block border border-brand bg-brand-tint px-2 py-0.5 text-xs font-medium text-ink">Scheduled</span>
                            <?php else: ?>
                                <span class="inline-block border border-green-700 bg-green-50 px-2 py-0.5 text-xs font-medium text-green-800">Published</span>
                            <?php endif; ?>
                        </td>
                        <td class="whitespace-nowrap px-4 py-3 text-muted">
                            <?= $publishedAt !== null
                                ? e(date('j M Y, H:i', $publishedAt))
                                : 'Updated ' . e(date('j M Y', strtotime((string) $post['updated_at']))) ?>
                        </td>
                        <td class="px-4 py-3">
                            <div class="flex flex-wrap items-center gap-x-4 gap-y-1">
                                <a href="<?= e(url('/admin/blog/' . $id . '/edit')) ?>" class="text-sm font-medium text-ink hover:text-brand-text">Edit</a>
                                <?php if ($isLive): ?>
                                    <a href="<?= e(url('/blog/' . $post['slug'])) ?>" target="_blank" rel="noopener"
                                       class="text-sm font-medium text-ink hover:text-brand-text">View<span class="sr-only"> on the website (opens in a new tab)</span></a>
                                <?php endif; ?>
                                <?= $isDraft
                                    ? $actionForm($id, 'publish', 'Publish', $csrfToken, 'text-ink hover:text-brand-text')
                                    : $actionForm($id, 'unpublish', 'Unpublish', $csrfToken, 'text-ink hover:text-brand-text') ?>
                                <?= $actionForm($id, 'delete', 'Delete', $csrfToken, 'text-red-700 hover:underline',
                                    'Delete "' . $post['title'] . '"? This cannot be undone.') ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>

<?php require ROOT_PATH . '/admin/partials/footer.php'; ?>