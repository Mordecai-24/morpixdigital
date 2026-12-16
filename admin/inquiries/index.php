<?php
/**
 * Admin: list of contact form inquiries, with filter tabs, search and pages.
 */

use App\Controllers\AdminInquiryController;
use App\Repositories\InquiryAdminRepository;

$filters = ['all' => 'All', 'unread' => 'Unread', 'new' => 'New', 'in_progress' => 'In progress', 'closed' => 'Closed'];
$filter  = (isset($_GET['status']) && is_string($_GET['status']) && isset($filters[$_GET['status']])) ? $_GET['status'] : 'all';
$search  = (isset($_GET['q']) && is_string($_GET['q'])) ? mb_substr(trim($_GET['q']), 0, 100) : '';
$search  = (string) preg_replace('/[\x00-\x1F\x7F]/', '', $search);

$perPage = 20;
$page    = (isset($_GET['page']) && is_string($_GET['page']) && ctype_digit($_GET['page'])) ? max(1, (int) $_GET['page']) : 1;

try {
    $repository = new InquiryAdminRepository();
    $counts     = $repository->counts();
    $total      = $repository->count($filter, $search);
    $totalPages = max(1, (int) ceil($total / $perPage));
    $page       = min($page, $totalPages);
    $inquiries  = $repository->list($filter, $search, $perPage, ($page - 1) * $perPage);
    $loadError  = false;
} catch (Throwable $exception) {
    error_log('Admin inquiries list failed: ' . $exception->getMessage());
    $counts     = ['total' => 0, 'unread' => 0, 'new' => 0, 'in_progress' => 0, 'closed' => 0];
    $total      = 0;
    $totalPages = 1;
    $inquiries  = [];
    $loadError  = true;
}

$tabCounts = [
    'all'         => $counts['total'],
    'unread'      => $counts['unread'],
    'new'         => $counts['new'],
    'in_progress' => $counts['in_progress'],
    'closed'      => $counts['closed'],
];

/** A link to this page with the given filter, search and page number. */
$listLink = static function (string $status, string $q, int $pageNumber): string {
    $query = [];

    if ($status !== 'all') {
        $query['status'] = $status;
    }

    if ($q !== '') {
        $query['q'] = $q;
    }

    if ($pageNumber > 1) {
        $query['page'] = $pageNumber;
    }

    return url('/admin/inquiries') . ($query === [] ? '' : '?' . http_build_query($query));
};

$statusBadge = [
    'new'         => 'border-brand bg-brand-tint text-ink',
    'in_progress' => 'border-blue-700 bg-blue-50 text-blue-800',
    'closed'      => 'border-line bg-surface text-muted',
];

$adminTitle   = 'Inquiries';
$adminSection = 'inquiries';

require ROOT_PATH . '/admin/partials/header.php';
?>

<h1 class="heading heading--page">Inquiries</h1>
<p class="text mt-3 max-w-3xl">
    Messages sent through the contact form on your website. Opening an inquiry marks it as read.
</p>

<nav class="mt-6 flex flex-wrap gap-x-6 gap-y-2 border-b border-line" aria-label="Filter inquiries">
    <?php foreach ($filters as $key => $label): ?>
        <a href="<?= e($listLink($key, $search, 1)) ?>"
           class="-mb-px border-b-2 pb-3 text-sm font-medium <?= $filter === $key ? 'border-brand text-ink' : 'border-transparent text-muted hover:text-ink' ?>"
           <?= $filter === $key ? 'aria-current="page"' : '' ?>>
            <?= e($label) ?> <span class="text-muted">(<?= e((string) $tabCounts[$key]) ?>)</span>
        </a>
    <?php endforeach; ?>
</nav>

<form method="get" action="<?= e(url('/admin/inquiries')) ?>" class="mt-6 flex max-w-xl flex-wrap items-end gap-3">
    <?php if ($filter !== 'all'): ?><input type="hidden" name="status" value="<?= e($filter) ?>"><?php endif; ?>
    <div class="min-w-0 flex-1">
        <label for="q" class="form-label">Search</label>
        <input type="search" id="q" name="q" value="<?= e($search) ?>" class="form-input" maxlength="100"
               placeholder="Name, email, phone or service">
    </div>
    <button type="submit" class="btn btn--secondary">Search</button>
    <?php if ($search !== ''): ?>
        <a href="<?= e($listLink($filter, '', 1)) ?>" class="link text-sm">Clear search</a>
    <?php endif; ?>
</form>

<?php if ($loadError): ?>
    <div class="alert alert--error mt-8" role="alert">The inquiries could not be loaded. Check the error log and try again.</div>

<?php elseif ($inquiries === []): ?>
    <div class="mt-8 border border-line bg-white p-8 text-center">
        <p class="text">
            <?= ($search !== '' || $filter !== 'all') ? 'No inquiries match this filter or search.' : 'No inquiries yet. Messages from your contact form will appear here.' ?>
        </p>
    </div>

<?php else: ?>
    <div class="mt-6 overflow-x-auto border border-line bg-white">
        <table class="w-full min-w-[52rem] text-left text-sm">
            <thead class="border-b border-line bg-surface text-xs uppercase tracking-wide text-muted">
                <tr>
                    <th scope="col" class="px-4 py-3 font-semibold">Sender</th>
                    <th scope="col" class="px-4 py-3 font-semibold">Message</th>
                    <th scope="col" class="px-4 py-3 font-semibold">Service</th>
                    <th scope="col" class="px-4 py-3 font-semibold">Status</th>
                    <th scope="col" class="px-4 py-3 font-semibold">Received</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-line">
                <?php foreach ($inquiries as $inquiry): ?>
                    <?php
                    $unread = (int) $inquiry['is_read'] === 0;
                    $link   = url('/admin/inquiries/' . (int) $inquiry['id']);
                    $preview = trim((string) $inquiry['preview']);
                    ?>
                    <tr class="<?= $unread ? 'bg-brand-tint/40' : '' ?>">
                        <td class="px-4 py-3">
                            <a href="<?= e($link) ?>" class="<?= $unread ? 'font-semibold' : 'font-medium' ?> font-heading text-ink hover:text-brand-text">
                                <?php if ($unread): ?><span class="mr-1 inline-block h-2 w-2 bg-brand" aria-hidden="true"></span><span class="sr-only">Unread: </span><?php endif; ?><?= e($inquiry['full_name']) ?>
                            </a>
                            <p class="break-all text-xs text-muted"><?= e($inquiry['email']) ?></p>
                        </td>
                        <td class="max-w-xs px-4 py-3 text-muted">
                            <?= e(mb_strlen($preview) >= 140 ? mb_substr($preview, 0, 120) . '...' : $preview) ?>
                        </td>
                        <td class="px-4 py-3 text-muted"><?= e($inquiry['service']) ?></td>
                        <td class="px-4 py-3">
                            <span class="inline-block border px-2 py-0.5 text-xs font-medium <?= e($statusBadge[$inquiry['status']] ?? $statusBadge['closed']) ?>">
                                <?= e(AdminInquiryController::STATUSES[$inquiry['status']] ?? (string) $inquiry['status']) ?>
                            </span>
                        </td>
                        <td class="whitespace-nowrap px-4 py-3 text-muted"><?= e(date('j M Y, H:i', strtotime((string) $inquiry['created_at']))) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <?php if ($totalPages > 1): ?>
        <nav class="mt-6 flex items-center justify-between gap-4" aria-label="Pagination">
            <div class="w-32">
                <?php if ($page > 1): ?>
                    <a href="<?= e($listLink($filter, $search, $page - 1)) ?>" class="link" rel="prev"><span aria-hidden="true">&larr;</span> Previous</a>
                <?php endif; ?>
            </div>
            <p class="text text--small">Page <?= e((string) $page) ?> of <?= e((string) $totalPages) ?> (<?= e((string) $total) ?> inquiries)</p>
            <div class="w-32 text-right">
                <?php if ($page < $totalPages): ?>
                    <a href="<?= e($listLink($filter, $search, $page + 1)) ?>" class="link" rel="next">Next <span aria-hidden="true">&rarr;</span></a>
                <?php endif; ?>
            </div>
        </nav>
    <?php endif; ?>
<?php endif; ?>

<?php require ROOT_PATH . '/admin/partials/footer.php'; ?>