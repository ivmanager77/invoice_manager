<?php
declare(strict_types=1);

require_once __DIR__ . '/auth.php';
require_login();

$userId = current_user_id();
$pdo = get_db();

$storesStmt = $pdo->prepare('SELECT id, name FROM stores WHERE user_id = :uid ORDER BY name ASC');
$storesStmt->execute([':uid' => $userId]);
$stores = $storesStmt->fetchAll();

$selectedStoreIds = [];
if (isset($_GET['store_ids']) && is_array($_GET['store_ids'])) {
    foreach ($_GET['store_ids'] as $sid) {
        $intId = (int)$sid;
        if ($intId > 0) {
            $selectedStoreIds[] = $intId;
        }
    }
    $selectedStoreIds = array_values(array_unique($selectedStoreIds));
}

$dateFrom = trim((string)($_GET['date_from'] ?? ''));
$dateTo = trim((string)($_GET['date_to'] ?? ''));

$allTimeStmt = $pdo->prepare('SELECT COALESCE(SUM(amount), 0) AS total, COUNT(*) AS cnt FROM invoices WHERE user_id = :uid');
$allTimeStmt->execute([':uid' => $userId]);
$allTime = $allTimeStmt->fetch();

$where = ['i.user_id = :uid'];
$params = [':uid' => $userId];

if (!empty($selectedStoreIds)) {
    $placeholders = [];
    foreach ($selectedStoreIds as $idx => $sid) {
        $key = ':sid_' . $idx;
        $placeholders[] = $key;
        $params[$key] = $sid;
    }
    $where[] = 'i.store_id IN (' . implode(', ', $placeholders) . ')';
}

if ($dateFrom !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateFrom)) {
    $where[] = 'i.invoice_date >= :date_from';
    $params[':date_from'] = $dateFrom;
}

if ($dateTo !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateTo)) {
    $where[] = 'i.invoice_date <= :date_to';
    $params[':date_to'] = $dateTo;
}

$whereSql = implode(' AND ', $where);

$summaryStmt = $pdo->prepare(
    "SELECT COALESCE(SUM(i.amount), 0) AS total,
            COUNT(*) AS cnt,
            COALESCE(AVG(i.amount), 0) AS avg_amount
     FROM invoices i
     WHERE {$whereSql}"
);
$summaryStmt->execute($params);
$summary = $summaryStmt->fetch();

$byStoreStmt = $pdo->prepare(
    "SELECT s.id, s.name, COUNT(i.id) AS cnt, COALESCE(SUM(i.amount), 0) AS total
     FROM invoices i
     INNER JOIN stores s ON s.id = i.store_id
     WHERE {$whereSql}
     GROUP BY s.id, s.name
     ORDER BY total DESC"
);
$byStoreStmt->execute($params);
$storeBreakdown = $byStoreStmt->fetchAll();

$pageTitle = 'Expenses - Invoice Manager';
require __DIR__ . '/header.php';
?>

<div class="mb-6">
    <h1 class="text-2xl font-bold text-text">Expenses &amp; Spending</h1>
    <p class="mt-1 text-sm text-text-muted">Analyze your spending across specific stores and date ranges.</p>
</div>

<form method="GET" action="expenses.php" class="mb-8 rounded-2xl border border-border bg-surface p-5 shadow-sm space-y-4">
    <div>
        <p class="mb-2 text-xs font-semibold uppercase text-text-muted">Select Stores (leave unchecked for all stores)</p>
        <?php if (empty($stores)): ?>
            <p class="text-sm text-text-muted">No stores available yet.</p>
        <?php else: ?>
            <div class="flex flex-wrap gap-2">
                <?php foreach ($stores as $st): ?>
                    <?php $checked = in_array((int)$st['id'], $selectedStoreIds, true); ?>
                    <label class="inline-flex cursor-pointer items-center gap-2 rounded-lg border px-3 py-1.5 text-xs font-medium transition <?= $checked ? 'border-primary bg-primary-soft text-primary' : 'border-border bg-surface-muted text-text hover:bg-slate-200' ?>">
                        <input type="checkbox" name="store_ids[]" value="<?= (int)$st['id'] ?>" <?= $checked ? 'checked' : '' ?> class="accent-primary">
                        <span><?= e($st['name']) ?></span>
                    </label>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <div class="grid gap-3 sm:grid-cols-3">
        <div>
            <label for="date_from" class="mb-1 block text-xs font-medium text-text-muted">From Date</label>
            <input type="date" id="date_from" name="date_from" value="<?= e($dateFrom) ?>"
                   class="w-full rounded-lg border border-slate-300 bg-surface px-3 py-2 text-sm text-text focus:border-primary focus:outline-none">
        </div>

        <div>
            <label for="date_to" class="mb-1 block text-xs font-medium text-text-muted">To Date</label>
            <input type="date" id="date_to" name="date_to" value="<?= e($dateTo) ?>"
                   class="w-full rounded-lg border border-slate-300 bg-surface px-3 py-2 text-sm text-text focus:border-primary focus:outline-none">
        </div>

        <div class="flex items-end gap-2">
            <button type="submit" class="flex-1 rounded-lg bg-primary px-4 py-2 text-sm font-semibold text-white transition hover:bg-primary-hover">
                Calculate
            </button>
            <a href="expenses.php" class="rounded-lg border border-border bg-surface-muted px-4 py-2 text-sm font-medium text-text transition hover:bg-slate-200">
                Reset
            </a>
        </div>
    </div>
</form>

<section class="mb-8 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
    <div class="rounded-2xl border border-border bg-surface p-5 shadow-sm">
        <p class="text-xs font-medium uppercase text-text-muted">Filtered Total</p>
        <p class="mt-2 text-3xl font-bold text-primary"><?= number_format((float)$summary['total'], 2) ?></p>
        <p class="mt-1 text-xs text-text-muted"><?= (int)$summary['cnt'] ?> invoice(s)</p>
    </div>

    <div class="rounded-2xl border border-border bg-surface p-5 shadow-sm">
        <p class="text-xs font-medium uppercase text-text-muted">Average / Invoice</p>
        <p class="mt-2 text-3xl font-bold text-text"><?= number_format((float)$summary['avg_amount'], 2) ?></p>
        <p class="mt-1 text-xs text-text-muted">In selected filter</p>
    </div>

    <div class="rounded-2xl border border-border bg-surface p-5 shadow-sm">
        <p class="text-xs font-medium uppercase text-text-muted">All-Time Total</p>
        <p class="mt-2 text-3xl font-bold text-text"><?= number_format((float)$allTime['total'], 2) ?></p>
        <p class="mt-1 text-xs text-text-muted"><?= (int)$allTime['cnt'] ?> total invoice(s)</p>
    </div>

    <div class="rounded-2xl border border-border bg-surface p-5 shadow-sm">
        <p class="text-xs font-medium uppercase text-text-muted">Stores Matched</p>
        <p class="mt-2 text-3xl font-bold text-text"><?= count($storeBreakdown) ?></p>
        <p class="mt-1 text-xs text-text-muted">With spending records</p>
    </div>
</section>

<section class="rounded-2xl border border-border bg-surface p-6 shadow-sm">
    <h2 class="mb-4 text-lg font-bold text-text">Spending by Store</h2>
    <?php if (empty($storeBreakdown)): ?>
        <p class="text-sm text-text-muted">No spending records found for the selected filter.</p>
    <?php else: ?>
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <?php foreach ($storeBreakdown as $row): ?>
                <div class="rounded-xl border border-border bg-surface-muted/60 p-4">
                    <div class="flex items-center justify-between gap-2">
                        <h3 class="truncate font-semibold text-text"><?= e($row['name']) ?></h3>
                        <span class="rounded-full bg-primary-soft px-2.5 py-0.5 text-xs font-semibold text-primary">
                            <?= (int)$row['cnt'] ?> inv
                        </span>
                    </div>
                    <p class="mt-2 text-2xl font-bold text-text"><?= number_format((float)$row['total'], 2) ?></p>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<?php require __DIR__ . '/footer.php'; ?>
