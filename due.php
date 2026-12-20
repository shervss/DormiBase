<?php
/** Due & Overdue: unpaid bills that need attention, with reminders. */
require 'includes/init.php';
require_role('admin', 'caretaker');

$bills = fetch_all(
    "SELECT v.*, DATEDIFF(CURDATE(), v.due_date) AS days_late,
            (SELECT MAX(sent_at) FROM reminders r WHERE r.bill_id = v.bill_id) AS last_reminder
     FROM v_bills v WHERE v.status IN ('Overdue', 'Due soon')
     ORDER BY v.due_date, v.tenant_name"
);
$groups = ['Overdue' => [], 'Due soon' => []];
foreach ($bills as $bill) {
    $groups[$bill['status']][] = $bill;
}

$pageTitle  = 'Due & Overdue';
$activePage = 'due.php';
require 'includes/header.php';
?>
<div class="stats">
    <?php foreach (['Overdue' => ['red', 'circle-alert'], 'Due soon' => ['green', 'calendar-clock']] as $status => [$color, $icon]): ?>
        <div class="stat">
            <span class="stat-icon <?= $color ?>"><i data-lucide="<?= $icon ?>"></i></span>
            <span><span class="stat-label"><?= $status ?>: <?= count($groups[$status]) ?> bills</span>
                <span class="stat-value money"><?= peso(array_sum(array_column($groups[$status], 'balance'))) ?></span></span>
        </div>
    <?php endforeach; ?>
</div>

<section class="panel">
    <div class="panel-head">
        <div><h2>Unpaid bills</h2>
            <span class="muted">Reminders appear in the tenant's DormiBase account.</span></div>
        <?php if ($bills): ?>
            <form method="post" action="remind.php" data-confirm="Send a reminder for every due and overdue bill that was not reminded today?">
                <?= csrf_field() ?><input type="hidden" name="all" value="1">
                <button class="btn btn-primary"><i data-lucide="bell-ring"></i>Remind all</button>
            </form>
        <?php endif; ?>
    </div>
    <table class="table data-table" data-empty="Everyone is up to date.">
        <thead><tr>
            <th>Tenant</th><th>Bed</th><th>Mobile</th><th>Due date</th><th class="num">Balance</th><th>Status</th>
            <th>Last reminder</th><th class="no-sort">Action</th>
        </tr></thead>
        <tbody>
        <?php foreach ($bills as $bill): ?>
            <tr>
                <td><a href="tenant.php?id=<?= $bill['tenant_id'] ?>"><?= e($bill['tenant_name']) ?></a></td>
                <td class="nowrap"><?= e($bill['bed_id']) ?></td>
                <td class="nowrap"><?= e(show_phone($bill['phone'])) ?></td>
                <td class="nowrap" data-order="<?= $bill['due_date'] ?>"><?= show_date($bill['due_date']) ?>
                    <?php if ($bill['days_late'] > 0): ?><br><small class="muted">Days late: <?= $bill['days_late'] ?></small><?php endif; ?></td>
                <td class="num" data-order="<?= $bill['balance'] ?>"><?= peso($bill['balance']) ?></td>
                <td><?= bill_badge($bill) ?></td>
                <td class="nowrap" data-order="<?= e($bill['last_reminder']) ?>"><?= $bill['last_reminder'] ? show_date($bill['last_reminder']) : 'None' ?></td>
                <td><div class="actions flex-nowrap">
                    <form method="post" action="remind.php">
                        <?= csrf_field() ?><input type="hidden" name="bill_id" value="<?= $bill['bill_id'] ?>">
                        <button class="btn btn-sm btn-outline-primary"><i data-lucide="message-circle"></i>Remind</button>
                    </form>
                    <button class="btn btn-sm btn-light text-nowrap" data-bs-toggle="modal" data-bs-target="#paymentModal"
                            data-fill-bill_id="<?= $bill['bill_id'] ?>" data-fill-amount="<?= $bill['balance'] ?>"
                            data-fill-label="<?= e($bill['tenant_name'] . ' – ' . show_month($bill['billing_month'])) ?>">Record payment</button>
                </div></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</section>
<?php
require 'includes/payment_modal.php';
require 'includes/footer.php';
