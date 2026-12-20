<?php
/** A tenant's own receipts, to view or download. */
require 'includes/init.php';
$user = require_role('tenant');

$receipts = fetch_all(
    'SELECT v.*, r.original_name FROM v_payments v JOIN receipts r ON r.receipt_id = v.receipt_id
     WHERE v.tenant_id = ? ORDER BY v.payment_date DESC, v.payment_id DESC',
    [$user['tenant_id']]
);

$pageTitle  = 'My Receipts';
$activePage = 'my_receipts.php';
require 'includes/header.php';
?>
<section class="panel">
    <table class="table data-table" data-empty="No receipts yet. They appear here after the office uploads them.">
        <thead><tr><th>Cash Invoice No.</th><th>For</th><th>Date paid</th><th class="num">Amount</th><th>File</th><th class="no-sort">Action</th></tr></thead>
        <tbody>
        <?php foreach ($receipts as $receipt): ?>
            <tr>
                <td><?= e($receipt['cash_invoice_no']) ?></td>
                <td class="nowrap" data-order="<?= $receipt['billing_month'] ?>"><?= show_month($receipt['billing_month']) ?></td>
                <td class="nowrap" data-order="<?= $receipt['payment_date'] ?>"><?= show_date($receipt['payment_date']) ?></td>
                <td class="num"><?= peso($receipt['amount']) ?></td>
                <td class="text-break"><?= e($receipt['original_name']) ?></td>
                <td><div class="actions flex-nowrap">
                    <a class="btn btn-sm btn-outline-primary" href="receipt_file.php?id=<?= $receipt['receipt_id'] ?>" target="_blank">View</a>
                    <a class="btn btn-sm btn-light" href="receipt_file.php?id=<?= $receipt['receipt_id'] ?>&amp;download=1">Download</a>
                </div></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</section>
<?php require 'includes/footer.php'; ?>
