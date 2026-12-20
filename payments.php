<?php
/** Payment Records: monthly bills (default) and the payment history (?tab=history). */
require 'includes/init.php';
$user = require_role('admin', 'caretaker');

// Admin-only corrections
if (form_submitted() && is_admin()) {
    $action = post_text('action');
    $reason = post_text('reason');
    $back   = back_page('payments.php');

    if ($reason === '') {
        flash('danger', 'A reason is required.');
        redirect($back);
    }

    if ($action === 'void_payment') {
        // The payment stays in the records but no longer counts
        $changed = query('UPDATE payments SET voided_at = NOW(), voided_by = ?, void_reason = ?
                          WHERE payment_id = ? AND voided_at IS NULL',
                         [$user['user_id'], $reason, post_int('payment_id')])->rowCount();
        flash($changed ? 'success' : 'danger', $changed ? 'Payment voided. The balance is updated.' : 'Payment not found.');

    } elseif ($action === 'adjust_bill') {
        $billId = post_int('bill_id');
        $amount = post_money('new_amount');
        db()->beginTransaction();
        fetch_one('SELECT bill_id FROM bills WHERE bill_id = ? FOR UPDATE', [$billId]);
        $paid = fetch_value('SELECT paid FROM v_bills WHERE bill_id = ?', [$billId]);
        if ($amount === null || $paid === false || $amount < (float) $paid) {
            db()->rollBack();
            flash('danger', 'Enter a valid amount that is not less than what was already paid.');
        } else {
            query('UPDATE bills SET amount = ?, note = ? WHERE bill_id = ?', [$amount, $reason, $billId]);
            db()->commit();
            flash('success', 'Bill amount updated.');
        }
    }
    redirect($back);
}

$month       = selected_month();
$showHistory = ($_GET['tab'] ?? '') === 'history';
$monthQuery  = substr($month, 0, 7);
$search      = is_string($_GET['q'] ?? null) ? trim(mb_substr($_GET['q'], 0, 60)) : '';
$searchQuery = $search === '' ? '' : '&q=' . urlencode($search);

// Cash invoice numbers of each bill, shown under the paid amount
$billSql = "SELECT b.*, i.invoices FROM v_bills b
            LEFT JOIN (SELECT bill_id, GROUP_CONCAT(cash_invoice_no ORDER BY payment_id SEPARATOR ', ') AS invoices
                       FROM payments WHERE voided_at IS NULL GROUP BY bill_id) i ON i.bill_id = b.bill_id";

// A search looks in every month. Without a search, only the chosen month is shown.
if ($showHistory && $search !== '') {
    [$where, $values] = search_filter($search, "cash_invoice_no, tenant_name, bed_id, method, recorded_by_name,
        FORMAT(amount, 2), DATE_FORMAT(payment_date, '%b %e, %Y'), DATE_FORMAT(billing_month, '%M %Y')");
    $payments = fetch_all("SELECT * FROM v_payments WHERE $where ORDER BY payment_date DESC, payment_id DESC", $values);
} elseif ($search !== '') {
    [$where, $values] = search_filter($search, "i.invoices, b.tenant_name, b.bed_id, b.status,
        FORMAT(b.amount, 2), DATE_FORMAT(b.due_date, '%b %e, %Y'), DATE_FORMAT(b.billing_month, '%M %Y')");
    $bills = fetch_all("$billSql WHERE $where ORDER BY b.billing_month DESC, b.tenant_name", $values);
} elseif ($showHistory) {
    $payments = fetch_all('SELECT * FROM v_payments WHERE payment_date BETWEEN ? AND LAST_DAY(?)
                           ORDER BY payment_date DESC, payment_id DESC', [$month, $month]);
} else {
    // Unpaid bills first
    $bills = fetch_all("$billSql WHERE b.billing_month = ?
                        ORDER BY FIELD(b.status, 'Overdue', 'Due soon', 'Upcoming', 'Paid'), b.due_date, b.tenant_name", [$month]);
}

$pageTitle  = 'Payment Records';
$activePage = 'payments.php';
require 'includes/header.php';
?>
<section class="panel">
    <div class="panel-head">
        <ul class="nav nav-pills">
            <li class="nav-item"><a class="nav-link <?= $showHistory ? '' : 'active' ?>" href="payments.php?month=<?= e($monthQuery . $searchQuery) ?>">Monthly bills</a></li>
            <li class="nav-item"><a class="nav-link <?= $showHistory ? 'active' : '' ?>" href="payments.php?tab=history&amp;month=<?= e($monthQuery . $searchQuery) ?>">Payment history</a></li>
        </ul>
        <form method="get" class="d-flex gap-2">
            <?php if ($showHistory): ?><input type="hidden" name="tab" value="history"><?php endif; ?>
            <input type="hidden" name="month" value="<?= $monthQuery ?>">
            <input class="form-control" type="search" name="q" value="<?= e($search) ?>" maxlength="60"
                   placeholder="Invoice no. or tenant" aria-label="Search all months by cash invoice number or tenant">
            <button class="btn btn-outline-primary"><i data-lucide="search"></i>Search</button>
        </form>
        <form method="get">
            <?php if ($showHistory): ?><input type="hidden" name="tab" value="history"><?php endif; ?>
            <select class="form-select" name="month" data-auto-submit aria-label="Month">
                <?php foreach (array_unique(array_merge(billing_months(), [$month])) as $option): ?>
                    <option value="<?= substr($option, 0, 7) ?>" <?= $option === $month ? 'selected' : '' ?>><?= show_month($option) ?></option>
                <?php endforeach; ?>
            </select>
        </form>
    </div>
    <?php if ($search !== ''): ?>
        <p><?= count($showHistory ? $payments : $bills) ?> result(s) for “<?= e($search) ?>” in all months.
            <a href="payments.php?<?= $showHistory ? 'tab=history&amp;' : '' ?>month=<?= $monthQuery ?>">Clear search</a></p>
    <?php endif; ?>

<?php if ($showHistory): ?>
    <table class="table data-table" data-no-search data-empty="<?= $search !== '' ? 'No payment matches your search.' : 'No payments were recorded for this month.' ?>">
        <thead><tr>
            <th>Date paid</th><th>Cash Invoice No.</th><th>Tenant</th><th>For</th><th class="num">Amount</th><th>Method</th>
            <th>Recorded by</th><th>Receipt</th><?php if (is_admin()): ?><th class="no-sort">Action</th><?php endif; ?>
        </tr></thead>
        <tbody>
        <?php foreach ($payments as $payment): ?>
            <tr class="<?= $payment['voided_at'] ? 'voided' : '' ?>">
                <td class="nowrap" data-order="<?= $payment['payment_date'] ?>"><?= show_date($payment['payment_date']) ?></td>
                <td title="<?= e($payment['notes']) ?>"><?= e($payment['cash_invoice_no']) ?></td>
                <td><a href="tenant.php?id=<?= $payment['tenant_id'] ?>"><?= e($payment['tenant_name']) ?></a></td>
                <td class="nowrap" data-order="<?= $payment['billing_month'] ?>"><?= date('M Y', strtotime($payment['billing_month'])) ?></td>
                <td class="num" data-order="<?= $payment['amount'] ?>"><?= peso($payment['amount']) ?></td>
                <td><?= e($payment['method']) ?></td>
                <td><?= e($payment['recorded_by_name']) ?></td>
                <td class="keep"><?php if ($payment['receipt_id']): ?>
                        <a href="receipt_file.php?id=<?= $payment['receipt_id'] ?>" target="_blank">View</a>
                    <?php elseif (!$payment['voided_at']): ?>
                        <button class="btn btn-sm btn-light" data-bs-toggle="modal" data-bs-target="#receiptModal"
                                data-fill-payment_id="<?= $payment['payment_id'] ?>"
                                data-fill-label="<?= e($payment['tenant_name'] . ' – ' . peso($payment['amount'])) ?>">Upload</button>
                    <?php else: ?>—<?php endif; ?></td>
                <?php if (is_admin()): ?>
                <td class="keep"><?php if ($payment['voided_at']): ?>
                        <small title="<?= e($payment['void_reason']) ?>">Voided: <?= e($payment['void_reason']) ?></small>
                    <?php else: ?>
                        <button class="btn btn-sm btn-light" data-bs-toggle="modal" data-bs-target="#voidModal"
                                data-fill-payment_id="<?= $payment['payment_id'] ?>"
                                data-fill-label="<?= e($payment['tenant_name'] . ' – ' . peso($payment['amount'])) ?>">Void</button>
                    <?php endif; ?></td>
                <?php endif; ?>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
<?php else: ?>
    <table class="table data-table" data-no-search data-empty="<?= $search !== '' ? 'No bill matches your search.' : 'No bills for this month.' ?>">
        <thead><tr>
            <th>Tenant</th><th>Bed</th><th>Due date</th><th class="num">Rent</th><th class="num">Paid</th>
            <th class="num">Balance</th><th>Status</th><th class="no-sort">Action</th>
        </tr></thead>
        <tbody>
        <?php foreach ($bills as $bill): $label = e($bill['tenant_name'] . ' – ' . show_month($bill['billing_month'])); ?>
            <tr>
                <td><a href="tenant.php?id=<?= $bill['tenant_id'] ?>"><?= e($bill['tenant_name']) ?></a>
                    <?php if ($bill['note']): ?><br><small class="muted"><?= e($bill['note']) ?></small><?php endif; ?></td>
                <td class="nowrap"><?= e($bill['bed_id']) ?></td>
                <td class="nowrap" data-order="<?= $bill['due_date'] ?>"><?= show_date($bill['due_date']) ?></td>
                <td class="num" data-order="<?= $bill['amount'] ?>"><?= peso($bill['amount']) ?></td>
                <td class="num" data-order="<?= $bill['paid'] ?>"><?= peso($bill['paid']) ?>
                    <?php if ($bill['invoices']): ?><br><small class="muted">No. <?= e($bill['invoices']) ?></small><?php endif; ?></td>
                <td class="num" data-order="<?= $bill['balance'] ?>"><?= peso($bill['balance']) ?></td>
                <td><?= bill_badge($bill) ?></td>
                <td><div class="actions flex-nowrap">
                    <?php if ($bill['balance'] > 0): ?>
                        <button class="btn btn-sm btn-outline-primary text-nowrap" data-bs-toggle="modal" data-bs-target="#paymentModal"
                                data-fill-bill_id="<?= $bill['bill_id'] ?>" data-fill-amount="<?= $bill['balance'] ?>"
                                data-fill-label="<?= $label ?>">Record payment</button>
                        <?php if (is_admin()): ?>
                            <button class="btn btn-sm btn-light" data-bs-toggle="modal" data-bs-target="#adjustModal"
                                    data-fill-bill_id="<?= $bill['bill_id'] ?>" data-fill-new_amount="<?= $bill['amount'] ?>"
                                    data-fill-label="<?= $label ?>">Adjust</button>
                        <?php endif; ?>
                    <?php endif; ?>
                </div></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
<?php endif; ?>
</section>

<?php if (is_admin()): ?>
<div class="modal fade" id="voidModal" tabindex="-1" aria-labelledby="voidTitle" aria-hidden="true">
    <div class="modal-dialog">
        <form class="modal-content" method="post">
            <div class="modal-header"><h2 id="voidTitle">Void payment</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
            <div class="modal-body">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="void_payment">
                <input type="hidden" name="payment_id">
                <input type="hidden" name="back" value="<?= e(current_page()) ?>">
                <p><strong data-show="label"></strong><br>The payment stays in the history, but the amount returns to the tenant's balance.</p>
                <label class="form-label" for="voidReason">Reason</label>
                <input class="form-control" id="voidReason" name="reason" maxlength="255" required>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-danger">Void payment</button></div>
        </form>
    </div>
</div>
<div class="modal fade" id="adjustModal" tabindex="-1" aria-labelledby="adjustTitle" aria-hidden="true">
    <div class="modal-dialog">
        <form class="modal-content" method="post">
            <div class="modal-header"><h2 id="adjustTitle">Adjust bill</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
            <div class="modal-body">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="adjust_bill">
                <input type="hidden" name="bill_id">
                <input type="hidden" name="back" value="<?= e(current_page()) ?>">
                <p><strong data-show="label"></strong></p>
                <label class="form-label" for="newAmount">New bill amount (₱)</label>
                <input class="form-control mb-3" id="newAmount" name="new_amount" type="number" min="0" step="0.01" required>
                <label class="form-label" for="adjustReason">Reason</label>
                <input class="form-control" id="adjustReason" name="reason" maxlength="255" placeholder="Example: half-month stay" required>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary">Save amount</button></div>
        </form>
    </div>
</div>
<?php endif;
require 'includes/payment_modal.php';
require 'includes/receipt_modal.php';
require 'includes/footer.php';
