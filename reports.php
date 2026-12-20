<?php
/** Reports: table, totals, chart, CSV file, and printed page of one chosen report. */
require 'includes/init.php';
require 'includes/report_data.php';
require_role('admin', 'caretaker');

$report = is_string($_GET['report'] ?? null) && isset(REPORTS[$_GET['report']]) ? $_GET['report'] : 'collection';
[$title, $uses, $defaultPeriod] = REPORTS[$report];
$filters   = read_report_filters($report);
$data      = get_report($report, $filters);
$columns   = $data['columns'];
$hasTotals = $data['rows'] && array_filter($columns, fn($column) => $column[2] ?? false);
$floors    = array_column(fetch_all('SELECT * FROM floors ORDER BY floor_code'), 'floor_name', 'floor_code');

// The chosen filters in words, for the page, the CSV file, and the printed copy
$summary = [];
if ($filters['month']) {
    $summary[] = show_month($filters['start']);
} elseif ($filters['from'] || $filters['to']) {
    $summary[] = ($filters['from'] ? show_date($filters['from']) : 'Start') . ' to ' . ($filters['to'] ? show_date($filters['to']) : 'latest');
} elseif (in_array('period', $uses, true)) {
    $summary[] = PERIOD_NAMES[$defaultPeriod];
}
if ($filters['floor']) {
    $summary[] = $floors[$filters['floor']] ?? 'Unknown floor';
}
if ($filters['room']) {
    $summary[] = 'Room ' . $filters['room'];
}
if ($filters['tenant']) {
    $summary[] = fetch_value('SELECT full_name FROM v_tenants WHERE tenant_id = ?', [$filters['tenant']]) ?: 'Unknown tenant';
}
if ($filters['status']) {
    $summary[] = $filters['status'];
}
$summary = implode(' · ', $summary) ?: 'All records';

// ---------------------------------------------------------------------
// CSV file: the same rows and totals as the page
// ---------------------------------------------------------------------
if (isset($_GET['export'])) {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="dormibase-' . $report . '-' . date('Y-m-d') . '.csv"');
    $file = fopen('php://output', 'w');
    fwrite($file, "\xEF\xBB\xBF"); // helps Excel read special characters
    // Text starting with = + - @ could run as a formula in Excel, so add a quote
    $safe  = fn($text) => preg_match('/^[=+\-@\t]/', (string) $text) ? "'" . $text : $text;
    $write = fn(array $cells) => fputcsv($file, array_map($safe, $cells), ',', '"', '');

    $write([DORM_NAME . ' - ' . $title, $summary]);
    $write(array_column($columns, 0));
    foreach ($data['rows'] as $row) {
        $cells = [];
        foreach ($columns as $key => [, $type]) {
            // Money stays a plain number, so Excel can calculate with it
            $cells[] = in_array($type, ['month', 'phone'], true) ? show_cell($row[$key], $type) : $row[$key];
        }
        $write($cells);
    }
    if ($hasTotals) {
        $cells = [];
        foreach ($columns as $key => $column) {
            $sum     = total($data['rows'], $key);
            $cells[] = ($column[2] ?? false) ? ($column[1] === 'money' ? sprintf('%.2f', $sum) : $sum) : '';
        }
        $cells[0] = 'Total';
        $write($cells);
    }
    exit;
}

// ---------------------------------------------------------------------
// Page
// ---------------------------------------------------------------------
$chosen      = array_filter(array_intersect_key($filters, array_flip(['month', 'from', 'to', 'floor', 'room', 'tenant', 'status'])));
$exportLink  = 'reports.php?' . http_build_query(['report' => $report] + $chosen + ['export' => 1]);
$pageTitle   = 'Reports';
$activePage  = 'reports.php';
$pageScripts = ['assets/vendor/chart.umd.min.js', 'assets/js/reports.js'];
require 'includes/header.php';

/** A drop-down filter. $options: value => label */
function filter_select(string $name, string $label, array $options, string $selected, string $first): void
{
    echo '<div class="col-6 col-md-4 col-xl-2"><label class="form-label" for="f-' . $name . '">' . $label . '</label>
          <select class="form-select" id="f-' . $name . '" name="' . $name . '"><option value="">' . $first . '</option>';
    foreach ($options as $value => $text) {
        echo '<option value="' . e($value) . '"' . ((string) $value === $selected ? ' selected' : '') . '>' . e($text) . '</option>';
    }
    echo '</select></div>';
}

/** Numbers are aligned to the right. */
function cell_class(string $type): string
{
    return in_array($type, ['money', 'number', 'percent'], true) ? 'num' : ($type === 'tenant' ? '' : 'nowrap');
}
?>
<ul class="nav nav-pills report-tabs mb-3 no-print">
    <?php foreach (REPORTS as $key => [$name]): ?>
        <li class="nav-item"><a class="nav-link <?= $key === $report ? 'active' : '' ?>" href="reports.php?report=<?= $key ?>"><?= $name ?></a></li>
    <?php endforeach; ?>
</ul>

<form class="panel no-print" method="get" id="report-filters">
    <input type="hidden" name="report" value="<?= $report ?>">
    <div class="row g-3 align-items-end">
        <?php
        if (in_array('period', $uses, true)):
            $months = [];
            foreach (billing_months() as $month) {
                $months[substr($month, 0, 7)] = show_month($month);
            }
            filter_select('month', 'Month and year', $months, $filters['month'], PERIOD_NAMES[$defaultPeriod]); ?>
            <div class="col-6 col-md-4 col-xl-2"><label class="form-label" for="f-from">From date</label>
                <input class="form-control" id="f-from" name="from" type="date" value="<?= $filters['month'] ? '' : $filters['from'] ?>"></div>
            <div class="col-6 col-md-4 col-xl-2"><label class="form-label" for="f-to">To date</label>
                <input class="form-control" id="f-to" name="to" type="date" value="<?= $filters['month'] ? '' : $filters['to'] ?>"></div>
        <?php endif;
        filter_select('floor', 'Floor', $floors, $filters['floor'], 'All floors');
        if (in_array('room', $uses, true)) {
            $rooms = array_column(fetch_all('SELECT room_id FROM rooms ORDER BY room_id'), 'room_id', 'room_id');
            filter_select('room', 'Room', $rooms, $filters['room'], 'All rooms');
        }
        if (in_array('tenant', $uses, true)) {
            $tenants = fetch_all("SELECT tenant_id, CONCAT(last_name, ', ', first_name) AS name FROM tenants ORDER BY name");
            filter_select('tenant', 'Tenant', array_column($tenants, 'name', 'tenant_id'), (string) $filters['tenant'], 'All tenants');
        }
        if (in_array('status', $uses, true)) {
            $choices = $report === 'outstanding' ? array_slice(BILL_STATUSES, 1) : BILL_STATUSES; // a paid bill has no balance
            filter_select('status', 'Payment status', array_combine($choices, $choices), $filters['status'], 'All statuses');
        } ?>
        <div class="col-auto d-flex gap-2">
            <button class="btn btn-primary"><i data-lucide="list-filter"></i>Apply</button>
            <a class="btn btn-light" href="reports.php?report=<?= $report ?>">Clear</a>
        </div>
    </div>
</form>

<div class="print-only"><strong><?= e(DORM_NAME) ?></strong><br>Printed on <?= date('F j, Y, g:i A') ?></div>
<div class="panel-head">
    <div><h2><?= $title ?></h2><span class="muted" id="report-summary"><?= e($summary) ?></span></div>
    <a class="btn btn-outline-primary no-print" id="export" href="<?= e($exportLink) ?>"><i data-lucide="download"></i>Download CSV</a>
    <button class="btn btn-outline-primary no-print" onclick="window.print()"><i data-lucide="printer"></i>Print</button>
</div>

<div class="stats">
    <?php foreach ($data['cards'] as $label => $value): ?>
        <div class="stat"><span><span class="stat-label"><?= $label ?></span><span class="stat-value money"><?= $value ?></span></span></div>
    <?php endforeach; ?>
</div>

<?php if ($data['rows']): ?>
    <section class="panel">
        <div style="height: 250px"><canvas id="report-chart" role="img" aria-label="Chart of <?= $title ?>"></canvas></div>
    </section>
<?php endif; ?>

<section class="panel">
    <table class="table data-table" data-no-search data-empty="No records match these filters.">
        <thead><tr>
            <?php foreach ($columns as [$label, $type]): ?><th class="<?= cell_class($type) ?>"><?= $label ?></th><?php endforeach; ?>
        </tr></thead>
        <tbody>
        <?php foreach ($data['rows'] as $row): ?>
            <tr>
                <?php foreach ($columns as $key => [, $type]): ?>
                    <td class="<?= cell_class($type) ?>" data-order="<?= e($row[$key]) ?>"><?= match ($type) {
                        'tenant' => '<a href="tenant.php?id=' . $row['tenant_id'] . '">' . e($row[$key]) . '</a>',
                        'status' => bill_badge($row),
                        default  => e(show_cell($row[$key], $type)),
                    } ?></td>
                <?php endforeach; ?>
            </tr>
        <?php endforeach; ?>
        </tbody>
        <?php if ($hasTotals): ?>
            <tfoot><tr>
                <?php $first = true;
                foreach ($columns as $key => $column): ?>
                    <th class="<?= cell_class($column[1]) ?>"><?= $first ? 'Total' : (($column[2] ?? false) ? show_cell(total($data['rows'], $key), $column[1]) : '') ?></th>
                <?php $first = false;
                endforeach; ?>
            </tr></tfoot>
        <?php endif; ?>
    </table>
    <p class="muted small mt-3 mb-0"><?= e($data['note']) ?></p>
</section>

<!-- Data for reports.js -->
<script>
    const reportChart = <?= json_encode($data['chart'], JSON_HEX_TAG | JSON_HEX_AMP) ?>;
</script>
<?php require 'includes/footer.php'; ?>
