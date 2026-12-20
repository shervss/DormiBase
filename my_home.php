<?php
/** Tenant dashboard: own bed, balance, reminders, and emergency contacts. */
require 'includes/init.php';
$user     = require_role('tenant');
$tenantId = $user['tenant_id']; // always from the login, never from the address bar

if (form_submitted()) {
    query('UPDATE reminders r JOIN bills b ON b.bill_id = r.bill_id SET r.read_at = NOW()
           WHERE b.tenant_id = ? AND r.read_at IS NULL', [$tenantId]);
    redirect('my_home.php');
}

$tenant    = fetch_one('SELECT * FROM v_tenants WHERE tenant_id = ?', [$tenantId]);
$contacts  = fetch_all('SELECT * FROM emergency_contacts WHERE tenant_id = ? ORDER BY contact_id', [$tenantId]);
$unpaid    = fetch_all("SELECT * FROM v_bills WHERE tenant_id = ? AND status <> 'Paid' ORDER BY due_date", [$tenantId]);
$reminders = fetch_all('SELECT r.* FROM reminders r JOIN bills b ON b.bill_id = r.bill_id
                        WHERE b.tenant_id = ? ORDER BY r.reminder_id DESC LIMIT 5', [$tenantId]);
$hasUnread = in_array(null, array_column($reminders, 'read_at'), true);
$overdue   = array_filter($unpaid, fn($bill) => $bill['status'] === 'Overdue');

$pageTitle  = 'My Dashboard';
$activePage = 'my_home.php';
require 'includes/header.php';
?>
<div class="d-flex align-items-center gap-3 mb-3">
    <a href="account.php"><img class="photo" src="<?= e(photo_url($tenantId, $tenant['photo'])) ?>" alt="My profile picture"></a>
    <div><h2>Hello, <?= e($tenant['first_name']) ?></h2><span class="muted">Tenant ID: <?= tenant_code($tenantId) ?></span></div>
</div>

<?php if ($overdue): ?>
    <div class="alert alert-danger">You have an overdue balance of <strong><?= peso(array_sum(array_column($overdue, 'balance'))) ?></strong>.
        Please settle it at the dormitory office.</div>
<?php elseif ($unpaid && $unpaid[0]['status'] === 'Due soon'): ?>
    <div class="alert alert-warning">Your rent of <strong><?= peso($unpaid[0]['balance']) ?></strong> is due on <?= show_date($unpaid[0]['due_date']) ?>.</div>
<?php endif; ?>

<div class="stats">
    <div class="stat"><span class="stat-icon blue"><i data-lucide="bed"></i></span>
        <span><span class="stat-label">My bed</span><span class="stat-value money"><?= e($tenant['bed_id'] ?? 'None') ?></span></span></div>
    <div class="stat"><span class="stat-icon green"><i data-lucide="wallet"></i></span>
        <span><span class="stat-label">Balance</span><span class="stat-value money"><?= peso(array_sum(array_column($unpaid, 'balance'))) ?></span></span></div>
    <div class="stat"><span class="stat-icon <?= $overdue ? 'red' : 'green' ?>"><i data-lucide="calendar-days"></i></span>
        <span><span class="stat-label">Next due date</span><span class="stat-value money"><?= $unpaid ? show_date($unpaid[0]['due_date']) : 'All paid' ?></span></span></div>
</div>

<div class="row g-3">
    <div class="col-lg-7">
        <section class="panel h-100 mb-0" id="reminders">
            <div class="panel-head">
                <h2>Payment reminders</h2>
                <?php if ($hasUnread): ?>
                    <form method="post"><?= csrf_field() ?><button class="btn btn-sm btn-outline-primary">Mark as read</button></form>
                <?php endif; ?>
            </div>
            <?php foreach ($reminders as $reminder): ?>
                <div class="d-flex gap-3 py-2 <?= $reminder['read_at'] ? 'muted' : '' ?>">
                    <i data-lucide="<?= $reminder['read_at'] ? 'bell' : 'bell-ring' ?>"></i>
                    <div><?= e($reminder['message']) ?><br><small class="muted"><?= show_date($reminder['sent_at']) ?></small></div>
                </div>
            <?php endforeach; ?>
            <?php if (!$reminders): ?><p class="muted mb-0">You have no reminders.</p><?php endif; ?>
        </section>
    </div>
    <div class="col-lg-5">
        <section class="panel h-100 mb-0">
            <h2 class="mb-3">My information</h2>
            <dl class="details">
                <dt>Mobile</dt><dd><?= e(show_phone($tenant['phone'])) ?></dd>
                <dt>Email</dt><dd><?= e($tenant['email'] ?? '—') ?></dd>
                <?php if ($tenant['bed_id']): ?>
                    <dt>Moved in</dt><dd><?= show_date($tenant['moved_in_on']) ?></dd>
                    <dt>Monthly rent</dt><dd><?= peso($tenant['monthly_rent']) ?></dd>
                <?php endif; ?>
                <?php foreach ($contacts as $contact): ?>
                    <dt>Emergency</dt><dd><?= e($contact['full_name']) ?> (<?= e($contact['relationship']) ?>), <?= e(show_phone($contact['phone'])) ?></dd>
                <?php endforeach; ?>
            </dl>
            <p class="muted small mt-3 mb-0">Something wrong? Ask the office to update it.</p>
        </section>
    </div>
</div>
<?php require 'includes/footer.php'; ?>
