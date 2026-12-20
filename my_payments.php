<?php
/** A tenant's own bills and payments. */
require 'includes/init.php';
$user = require_role('tenant');

$bills    = fetch_all('SELECT * FROM v_bills WHERE tenant_id = ? ORDER BY billing_month DESC', [$user['tenant_id']]);
$payments = fetch_all('SELECT * FROM v_payments WHERE tenant_id = ? AND voided_at IS NULL
                       ORDER BY payment_date DESC, payment_id DESC', [$user['tenant_id']]);

$pageTitle  = 'Bills & Payments';
$activePage = 'my_payments.php';
require 'includes/header.php';
?>
<section class="panel">
    <h2 class="mb-3">Monthly bills</h2>
    <table class="table data-table" data-empty="No bills yet.">
        <thead><tr><th>Month</th><th>Due date</th><th class="num">Rent</th><th class="num">Paid</th><th class="num">Balance</th><th>Status</th></tr></thead>
        <tbody>
        <?php foreach ($bills as $bill): ?>
            <tr>
                <td class="nowrap" data-order="<?= $bill['billing_month'] ?>"><?= show_month($bill['billing_month']) ?></td>
                <td class="nowrap" data-order="<?= $bill['due_date'] ?>"><?= show_date($bill['due_date']) ?></td>
                <td class="num"><?= peso($bill['amount']) ?></td>
                <td class="num"><?= peso($bill['paid']) ?></td>
                <td class="num"><?= peso($bill['balance']) ?></td>
                <td><?= bill_badge($bill) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</section>

<section class="panel">
    <h2 class="mb-3">Payment history</h2>
    <table class="table data-table" data-empty="No payments recorded yet.">
        <thead><tr><th>Date paid</th><th>Cash Invoice No.</th><th>For</th><th class="num">Amount</th><th>Method</th><th class="no-sort">Receipt</th></tr></thead>
        <tbody>
        <?php foreach ($payments as $payment): ?>
            <tr>
                <td class="nowrap" data-order="<?= $payment['payment_date'] ?>"><?= show_date($payment['payment_date']) ?></td>
                <td><?= e($payment['cash_invoice_no']) ?></td>
                <td class="nowrap" data-order="<?= $payment['billing_month'] ?>"><?= show_month($payment['billing_month']) ?></td>
                <td class="num"><?= peso($payment['amount']) ?></td>
                <td><?= e($payment['method']) ?></td>
                <td><?php if ($payment['receipt_id']): ?><a href="receipt_file.php?id=<?= $payment['receipt_id'] ?>" target="_blank">View</a>
                    <?php else: ?>Not uploaded yet<?php endif; ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</section>
<?php require 'includes/footer.php'; ?>
