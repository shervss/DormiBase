<?php
/** Uploaded receipts (default) and payments that still need one (?tab=missing). */
require 'includes/init.php';
require_role('admin', 'caretaker');

// Delete a wrong upload (admin only)
if (form_submitted() && is_admin()) {
    $receipt = fetch_one('SELECT * FROM receipts WHERE receipt_id = ?', [post_int('receipt_id')]);
    if ($receipt) {
        query('DELETE FROM receipts WHERE receipt_id = ?', [$receipt['receipt_id']]);
        if (is_file(RECEIPT_FOLDER . $receipt['stored_name'])) {
            unlink(RECEIPT_FOLDER . $receipt['stored_name']);
        }
        flash('success', 'Receipt deleted.');
    }
    redirect('receipts.php');
}

$showMissing = ($_GET['tab'] ?? '') === 'missing';
if ($showMissing) {
    $rows = fetch_all('SELECT * FROM v_payments WHERE receipt_id IS NULL AND voided_at IS NULL
                       ORDER BY payment_date DESC, payment_id DESC');
} else {
    $rows = fetch_all('SELECT v.*, r.original_name, r.uploaded_at, u.full_name AS uploaded_by_name
                       FROM v_payments v
                       JOIN receipts r ON r.receipt_id = v.receipt_id
                       JOIN users u    ON u.user_id = r.uploaded_by
                       ORDER BY v.payment_date DESC, v.payment_id DESC');
}

$pageTitle  = 'Receipts';
$activePage = 'receipts.php';
require 'includes/header.php';
?>
<section class="panel">
    <div class="panel-head">
        <ul class="nav nav-pills">
            <li class="nav-item"><a class="nav-link <?= $showMissing ? '' : 'active' ?>" href="receipts.php">Uploaded receipts</a></li>
            <li class="nav-item"><a class="nav-link <?= $showMissing ? 'active' : '' ?>" href="receipts.php?tab=missing">Payments without a receipt</a></li>
        </ul>
    </div>
    <table class="table data-table" data-empty="<?= $showMissing ? 'Every payment has a receipt.' : 'No receipts yet. Open “Payments without a receipt” to upload one.' ?>">
        <thead><tr>
            <th>Cash Invoice No.</th><th>Tenant</th><th>For</th><th>Date paid</th><th class="num">Amount</th>
            <?php if (!$showMissing): ?><th>File</th><th>Uploaded by</th><?php endif; ?>
            <th class="no-sort">Action</th>
        </tr></thead>
        <tbody>
        <?php foreach ($rows as $row): ?>
            <tr>
                <td><?= e($row['cash_invoice_no']) ?></td>
                <td><a href="tenant.php?id=<?= $row['tenant_id'] ?>"><?= e($row['tenant_name']) ?></a></td>
                <td class="nowrap" data-order="<?= $row['billing_month'] ?>"><?= show_month($row['billing_month']) ?></td>
                <td class="nowrap" data-order="<?= $row['payment_date'] ?>"><?= show_date($row['payment_date']) ?></td>
                <td class="num" data-order="<?= $row['amount'] ?>"><?= peso($row['amount']) ?></td>
                <?php if ($showMissing): ?>
                    <td><button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#receiptModal"
                                data-fill-payment_id="<?= $row['payment_id'] ?>"
                                data-fill-label="<?= e($row['tenant_name'] . ' – ' . peso($row['amount'])) ?>"><i data-lucide="upload"></i>Upload</button></td>
                <?php else: ?>
                    <td class="text-break"><?= e($row['original_name']) ?></td>
                    <td><?= e($row['uploaded_by_name']) ?><br><small class="muted"><?= show_date($row['uploaded_at']) ?></small></td>
                    <td><div class="actions flex-nowrap">
                        <a class="btn btn-sm btn-outline-primary" href="receipt_file.php?id=<?= $row['receipt_id'] ?>" target="_blank">View</a>
                        <a class="btn btn-sm btn-light" href="receipt_file.php?id=<?= $row['receipt_id'] ?>&amp;download=1">Download</a>
                        <?php if (!$row['voided_at']): ?>
                            <button class="btn btn-sm btn-light" data-bs-toggle="modal" data-bs-target="#receiptModal"
                                    data-fill-payment_id="<?= $row['payment_id'] ?>"
                                    data-fill-label="<?= e('Replace receipt ' . $row['cash_invoice_no'] . ' – ' . $row['tenant_name']) ?>">Replace</button>
                        <?php endif; ?>
                        <?php if (is_admin()): ?>
                            <form method="post" data-confirm="Delete this receipt file?">
                                <?= csrf_field() ?><input type="hidden" name="receipt_id" value="<?= $row['receipt_id'] ?>">
                                <button class="btn btn-sm btn-light">Delete</button>
                            </form>
                        <?php endif; ?>
                    </div></td>
                <?php endif; ?>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</section>
<?php
require 'includes/receipt_modal.php';
require 'includes/footer.php';
