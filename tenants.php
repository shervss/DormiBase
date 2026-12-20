<?php
/** List of tenants: active (default) or moved out (?show=moved-out). */
require 'includes/init.php';
require_role('admin', 'caretaker');

$show    = ($_GET['show'] ?? '') === 'moved-out' ? 'Moved out' : 'Active';
$tenants = fetch_all(
    "SELECT t.*, COALESCE(b.balance, 0) AS balance
     FROM v_tenants t
     LEFT JOIN (SELECT tenant_id, SUM(balance) AS balance FROM v_bills GROUP BY tenant_id) b ON b.tenant_id = t.tenant_id
     WHERE t.status = ? ORDER BY t.last_name, t.first_name",
    [$show]
);

$pageTitle  = 'Tenants';
$activePage = 'tenants.php';
require 'includes/header.php';
?>
<section class="panel">
    <div class="panel-head">
        <ul class="nav nav-pills">
            <li class="nav-item"><a class="nav-link <?= $show === 'Active' ? 'active' : '' ?>" href="tenants.php">Active</a></li>
            <li class="nav-item"><a class="nav-link <?= $show === 'Moved out' ? 'active' : '' ?>" href="tenants.php?show=moved-out">Moved out</a></li>
        </ul>
        <a class="btn btn-primary" href="tenant_form.php"><i data-lucide="plus"></i>Add tenant</a>
    </div>
    <table class="table data-table" data-empty="No tenants in this list.">
        <thead><tr>
            <th>Tenant ID</th><th>Tenant</th><th>Bed</th><th>Mobile</th><th>Move-in</th><th class="num">Balance</th><th class="no-sort">Action</th>
        </tr></thead>
        <tbody>
        <?php foreach ($tenants as $tenant): ?>
            <tr>
                <td class="nowrap"><?= tenant_code($tenant['tenant_id']) ?></td>
                <td><a href="tenant.php?id=<?= $tenant['tenant_id'] ?>"><?= e($tenant['last_name'] . ', ' . $tenant['first_name']) ?></a></td>
                <td class="nowrap"><?= e($tenant['bed_id'] ?? '—') ?></td>
                <td class="nowrap"><?= e(show_phone($tenant['phone'])) ?></td>
                <td class="nowrap" data-order="<?= e($tenant['moved_in_on']) ?>"><?= show_date($tenant['moved_in_on']) ?></td>
                <td class="num" data-order="<?= $tenant['balance'] ?>"><?= peso($tenant['balance']) ?></td>
                <td><a class="btn btn-sm btn-outline-primary" href="tenant.php?id=<?= $tenant['tenant_id'] ?>">View</a></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</section>
<?php require 'includes/footer.php'; ?>
