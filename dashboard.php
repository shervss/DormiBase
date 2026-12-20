<?php
/** Dashboard for staff: totals, occupancy, rental status, and the next due bills. */
require 'includes/init.php';
require 'includes/dashboard_data.php';
require_role('admin', 'caretaker');

$month = selected_month();
$data  = get_dashboard_data($month);

// Month selector in the top bar
ob_start(); ?>
<form method="get">
    <select class="form-select" name="month" data-auto-submit aria-label="Month">
        <?php foreach (array_unique(array_merge(billing_months(), [$month])) as $option): ?>
            <option value="<?= substr($option, 0, 7) ?>" <?= $option === $month ? 'selected' : '' ?>>
                <?= show_month($option) ?>
            </option>
        <?php endforeach; ?>
    </select>
</form>
<?php
$topbarExtra = ob_get_clean();
$pageTitle   = 'Dashboard';
$activePage  = 'dashboard.php';
$pageScripts = ['assets/vendor/chart.umd.min.js', 'assets/js/dashboard.js'];
require 'includes/header.php';
?>
<h2 class="mb-3">Dormitory overview</h2>

<div class="stats">
    <a class="stat" href="tenants.php">
        <span class="stat-icon green"><i data-lucide="users-round"></i></span>
        <span><span class="stat-label">Active tenants</span><span class="stat-value" id="active_tenants"></span></span>
    </a>
    <a class="stat" href="rooms.php">
        <span class="stat-icon blue"><i data-lucide="bed"></i></span>
        <span><span class="stat-label">Total beds</span><span class="stat-value" id="total_beds"></span></span>
    </a>
    <a class="stat" href="rooms.php?show=available">
        <span class="stat-icon green"><i data-lucide="bed"></i></span>
        <span><span class="stat-label">Available beds</span><span class="stat-value" id="available_beds"></span></span>
    </a>
    <a class="stat" href="due.php">
        <span class="stat-icon red"><i data-lucide="circle-alert"></i></span>
        <span><span class="stat-label">Overdue tenants</span><span class="stat-value" id="overdue_tenants"></span></span>
    </a>
</div>

<?php
$shortMonth = date('M Y', strtotime($month));
$monthLink  = '&amp;month=' . substr($month, 0, 7);
$smallStats = [ // [data name, label, link]
    ['total_rooms',      'Total rooms',           'rooms.php'],
    ['occupied_beds',    'Occupied beds',         'reports.php?report=rooms'],
    ['occupancy_rate',   'Occupancy rate',        'reports.php?report=occupancy'],
    ['paid_tenants',     "Paid for $shortMonth",  'reports.php?report=collection&amp;status=Paid' . $monthLink],
    ['due_soon_tenants', 'Due soon tenants',      'due.php'],
    ['collections',      "Received $shortMonth", 'reports.php?report=payments' . $monthLink],
]; ?>
<div class="stats stats-small">
    <?php foreach ($smallStats as [$id, $label, $link]): ?>
        <a class="stat" href="<?= $link ?>">
            <span><span class="stat-label"><?= $label ?></span><span class="stat-value" id="<?= $id ?>"></span></span>
        </a>
    <?php endforeach; ?>
</div>

<div class="row g-3 mb-3">
    <div class="col-xl-6">
        <section class="panel h-100 mb-0">
            <h2>Occupancy by floor</h2>
            <div id="floors"></div>
        </section>
    </div>
    <div class="col-xl-6">
        <section class="panel h-100 mb-0">
            <div class="panel-head">
                <h2>Rental status</h2>
                <span class="muted"><?= show_month($month) ?></span>
            </div>
            <div class="rental">
                <div class="donut">
                    <canvas id="rental-chart" role="img" aria-label="Rental status chart"></canvas>
                    <div class="donut-center"><strong id="rental-total"></strong>billed<br>tenants</div>
                </div>
                <ul class="legend" id="rental-legend"></ul>
            </div>
            <p class="text-center muted mt-3 mb-0">
                <strong id="collected"></strong> paid of <span id="billed"></span> billed for <?= show_month($month) ?>
            </p>
        </section>
    </div>
</div>

<section class="panel">
    <div class="panel-head">
        <h2>Due &amp; overdue tenants</h2>
        <a href="due.php">View all</a>
    </div>
    <div class="table-responsive">
        <table class="table">
            <thead><tr>
                <th>Tenant</th><th>Room</th><th>Due date</th><th class="num">Balance</th><th>Status</th><th>Action</th>
            </tr></thead>
            <tbody id="due-rows"></tbody>
        </table>
    </div>
</section>

<!-- Data for dashboard.js -->
<script>
    const dashboard = <?= json_encode($data, JSON_HEX_TAG | JSON_HEX_AMP) ?>;
    const dashboardMonth = '<?= substr($month, 0, 7) ?>';
    const csrfToken = '<?= csrf_token() ?>';
</script>
<?php require 'includes/footer.php'; ?>
