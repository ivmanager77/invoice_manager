<?php
declare(strict_types=1);

require_once __DIR__ . '/auth.php';
require_login();

$userId = current_user_id();
$warrantyId = (int)($_GET['id'] ?? 0);
$pdo = get_db();

$stmt = $pdo->prepare(
    'SELECT w.*, s.name AS store_name, s.website_url AS store_url,
            i.invoice_date AS linked_invoice_date, i.amount AS linked_invoice_amount
     FROM warranties w
     INNER JOIN stores s ON s.id = w.store_id
     LEFT JOIN invoices i ON i.id = w.invoice_id AND i.user_id = w.user_id
     WHERE w.id = :id AND w.user_id = :user_id
     LIMIT 1'
);
$stmt->execute([':id' => $warrantyId, ':user_id' => $userId]);
$warranty = $stmt->fetch();

$pageTitle = 'Warranty Details - Invoice Manager';
require __DIR__ . '/header.php';
?>

<?php if ($warranty === false): ?>
    <div class="mx-auto max-w-lg rounded-2xl border border-red-200 bg-surface p-8 text-center shadow-sm">
        <h1 class="mb-2 text-xl font-bold text-text">Warranty Not Found</h1>
        <p class="mb-5 text-sm text-text-muted">This warranty does not exist or you do not have permission to view it.</p>
        <a href="warranties.php" class="inline-block rounded-lg bg-primary px-5 py-2.5 text-sm font-semibold text-white hover:bg-primary-hover">
            Go to Warranties
        </a>
    </div>
<?php else: ?>
    <?php
    $today = new DateTimeImmutable('today');
    $soonThreshold = $today->modify('+30 days');
    $endDateObj = new DateTimeImmutable($warranty['end_date']);

    if ($endDateObj < $today) {
        $statusLabel = 'Expired';
        $statusClass = 'bg-red-50 text-red-700 border border-red-200';
    } elseif ($endDateObj <= $soonThreshold) {
        $statusLabel = 'Expiring Soon';
        $statusClass = 'bg-amber-50 text-amber-700 border border-amber-200';
    } else {
        $statusLabel = 'Active';
        $statusClass = 'bg-emerald-50 text-emerald-700 border border-emerald-200';
    }
    ?>
    <div class="mx-auto max-w-3xl space-y-6">
        <div class="rounded-2xl border border-border bg-surface p-6 shadow-sm">
            <div class="mb-4 flex flex-wrap items-start justify-between gap-4 border-b border-border pb-4">
                <div>
                    <h1 class="text-2xl font-bold text-text"><?= e($warranty['product_name']) ?></h1>
                    <p class="mt-1 text-sm text-text-muted">Store: <?= e($warranty['store_name']) ?></p>
                </div>
                <div class="flex items-center gap-2">
                    <span class="inline-flex rounded-full px-3 py-1 text-xs font-semibold <?= $statusClass ?>">
                        <?= $statusLabel ?>
                    </span>
                    <a href="warranty_edit.php?id=<?= (int)$warranty['id'] ?>"
                       class="rounded-lg border border-border bg-surface-muted px-3 py-1.5 text-xs font-semibold text-text transition hover:bg-slate-200">
                        Edit
                    </a>
                </div>
            </div>

            <div class="grid gap-4 sm:grid-cols-3">
                <div>
                    <p class="text-xs font-medium uppercase text-text-muted">Start Date</p>
                    <p class="mt-1 text-base font-semibold text-text"><?= e($warranty['start_date']) ?></p>
                </div>
                <div>
                    <p class="text-xs font-medium uppercase text-text-muted">Duration</p>
                    <p class="mt-1 text-base font-semibold text-text"><?= (int)$warranty['duration'] ?> days</p>
                </div>
                <div>
                    <p class="text-xs font-medium uppercase text-text-muted">Expiration Date</p>
                    <p class="mt-1 text-base font-semibold text-text"><?= e($warranty['end_date']) ?></p>
                </div>
            </div>

            <div class="mt-5 flex flex-wrap gap-3 border-t border-border pt-4">
                <?php if (!empty($warranty['store_url'])): ?>
                    <a href="<?= e($warranty['store_url']) ?>" target="_blank" rel="noopener noreferrer"
                       class="rounded-lg bg-primary-soft px-3.5 py-2 text-xs font-semibold text-primary transition hover:bg-primary hover:text-white">
                        Store Website &nearr;
                    </a>
                <?php endif; ?>
                <?php if (!empty($warranty['invoice_id'])): ?>
                    <a href="invoice_view.php?id=<?= (int)$warranty['invoice_id'] ?>"
                       class="rounded-lg bg-primary px-3.5 py-2 text-xs font-semibold text-white transition hover:bg-primary-hover">
                        View Linked Invoice (<?= e($warranty['linked_invoice_date'] ?? '') ?>)
                    </a>
                <?php endif; ?>
            </div>

            <?php if (!empty($warranty['notes'])): ?>
                <div class="mt-4 border-t border-border pt-4">
                    <p class="text-xs font-medium uppercase text-text-muted">Notes</p>
                    <p class="mt-1 whitespace-pre-line text-sm text-text"><?= e($warranty['notes']) ?></p>
                </div>
            <?php endif; ?>
        </div>
    </div>
<?php endif; ?>

<?php require __DIR__ . '/footer.php'; ?>
