<?php
/**
 * All data of the Reports page. Each report is one function that reads the
 * database and returns the same things, so the table, totals, chart,
 * CSV file, and printed page always show the same numbers:
 *   columns: key => [label, type, add up in the total row?]
 *   rows:    the table
 *   cards:   label => value, the summary boxes
 *   chart:   labels and datasets for Chart.js
 *   note:    how the numbers are counted
 */

// report => [title, filters it can use, period when none is chosen]
const REPORTS = [
    'collection'  => ['Monthly Rental Collection', ['period', 'floor', 'room', 'tenant', 'status'], 'year'],
    'payments'    => ['Payment History',           ['period', 'floor', 'room', 'tenant', 'status'], 'month'],
    'outstanding' => ['Outstanding Balance',       ['period', 'floor', 'room', 'tenant', 'status'], 'all'],
    'overdue'     => ['Overdue Tenants',           ['period', 'floor', 'room', 'tenant'],           'all'],
    'tenants'     => ['Active Tenants',            ['floor', 'room', 'tenant'],                     'all'],
    'rooms'       => ['Room and Bed Availability', ['floor', 'room'],                               'all'],
    'occupancy'   => ['Occupancy per Floor',       ['floor'],                                       'all'],
    'moves'       => ['Move-in and Move-out',      ['period', 'floor', 'room', 'tenant'],           'year'],
];
const PERIOD_NAMES   = ['year' => 'This year', 'month' => 'This month', 'all' => 'All dates'];
const BILL_STATUSES  = ['Paid', 'Partially paid', 'Unpaid', 'Due soon', 'Overdue', 'Upcoming'];
const COLOR_EXPECTED = '#b8c3d6';
const COLOR_GREEN    = '#00875a';
const COLOR_RED      = '#dc3f3f';
const COLOR_YELLOW   = '#efbd35';

/** Read and check the filters in the address bar. */
function read_report_filters(string $report): array
{
    $get = fn($name) => is_string($_GET[$name] ?? null) ? $_GET[$name] : '';
    [, $uses, $defaultPeriod] = REPORTS[$report];

    $filters = [
        'month'  => preg_match('/^20\d\d-(0[1-9]|1[0-2])$/', $get('month')) ? $get('month') : '',
        'from'   => is_valid_date($get('from')) ? $get('from') : '',
        'to'     => is_valid_date($get('to')) ? $get('to') : '',
        'floor'  => substr($get('floor'), 0, 1),
        'room'   => substr($get('room'), 0, 5),
        'tenant' => (int) $get('tenant'),
        'status' => in_array($get('status'), BILL_STATUSES, true) ? $get('status') : '',
    ];
    foreach (['floor', 'room', 'tenant', 'status'] as $name) {
        if (!in_array($name, $uses, true)) {
            $filters[$name] = '';
        }
    }

    // Turn the chosen period into a first and last day
    if ($filters['month']) {
        $filters['start'] = $filters['month'] . '-01';
        $filters['end']   = date('Y-m-t', strtotime($filters['start']));
    } elseif ($filters['from'] || $filters['to']) {
        $filters['start'] = $filters['from'] ?: '2000-01-01';
        $filters['end']   = $filters['to'] ?: '2099-12-31';
    } else {
        [$filters['start'], $filters['end']] = match ($defaultPeriod) {
            'year'  => [date('Y-01-01'), date('Y-12-31')],
            'month' => [date('Y-m-01'), date('Y-m-t')],
            'all'   => ['2000-01-01', '2099-12-31'],
        };
    }
    return $filters;
}

/**
 * Build the WHERE part shared by the reports. $dateColumn can be null.
 * Returns [SQL text, values for the ? marks].
 */
function report_where(array $filters, ?string $dateColumn): array
{
    $sql    = '1 = 1';
    $values = [];
    if ($dateColumn) {
        $sql   .= " AND $dateColumn BETWEEN ? AND ?";
        $values = [$filters['start'], $filters['end']];
    }
    foreach (['floor' => 'floor_code', 'room' => 'room_id', 'tenant' => 'tenant_id'] as $filter => $column) {
        if ($filters[$filter]) {
            $sql     .= " AND $column = ?";
            $values[] = $filters[$filter];
        }
    }
    // The status belongs to the bill, so payments are matched through their bill
    if ($filters['status'] === 'Partially paid') {
        $sql .= ' AND bill_id IN (SELECT bill_id FROM v_bills WHERE is_partial)';
    } elseif ($filters['status'] === 'Unpaid') {
        $sql .= ' AND bill_id IN (SELECT bill_id FROM v_bills WHERE paid = 0 AND balance > 0)';
    } elseif ($filters['status']) {
        $sql     .= ' AND bill_id IN (SELECT bill_id FROM v_bills WHERE status = ?)';
        $values[] = $filters['status'];
    }
    return [$sql, $values];
}

/** Add up one column of the rows. */
function total(array $rows, string $column): float
{
    return array_sum(array_column($rows, $column));
}

/** Add up a column (or count rows) for each different value of $group, for the charts. */
function total_by(array $rows, string $group, string $column = ''): array
{
    $totals = [];
    foreach ($rows as $row) {
        $totals[$row[$group]] = ($totals[$row[$group]] ?? 0) + ($column === '' ? 1 : (float) $row[$column]);
    }
    ksort($totals);
    return $totals;
}

/** Same as total_by(), for each floor name. */
function total_by_floor(array $rows, string $column = ''): array
{
    $totals = [];
    $names  = array_column(fetch_all('SELECT floor_code, floor_name FROM floors'), 'floor_name', 'floor_code');
    foreach (total_by($rows, 'floor_code', $column) as $code => $total) {
        $totals[$names[$code]] = $total;
    }
    return $totals;
}

/** One set of bars in a chart. */
function bars(string $label, array $data, string $color = COLOR_GREEN): array
{
    return ['label' => $label, 'data' => array_map('floatval', array_values($data)), 'backgroundColor' => $color];
}

/** Run the chosen report: 'payments' calls report_payments(). */
function get_report(string $report, array $filters): array
{
    return ('report_' . $report)($filters);
}

/** A value as shown on the page. */
function show_cell($value, string $type): string
{
    return match ($type) {
        'money'   => peso($value),
        'date'    => show_date($value),
        'month'   => date('M Y', strtotime($value)),
        'phone'   => show_phone($value),
        'percent' => $value . '%',
        default   => (string) ($value ?? '—'),
    };
}

// ---------------------------------------------------------------------
// Money
// ---------------------------------------------------------------------

/** Charges are counted by due date. Payments are counted by the day they were received. */
function report_collection(array $filters): array
{
    $empty = ['bills' => 0, 'expected' => 0, 'paid' => 0, 'outstanding' => 0, 'overdue' => 0, 'received' => 0];
    $rows  = [];

    [$where, $values] = report_where($filters, 'due_date');
    $charges = fetch_all(
        "SELECT billing_month AS month, COUNT(*) AS bills, SUM(amount) AS expected, SUM(paid) AS paid,
                SUM(balance) AS outstanding, SUM(IF(status = 'Overdue', balance, 0)) AS overdue
         FROM v_bills WHERE $where GROUP BY billing_month",
        $values
    );
    foreach ($charges as $row) {
        $rows[$row['month']] = $row + $empty;
    }

    [$where, $values] = report_where($filters, 'payment_date');
    $payments = fetch_all(
        "SELECT DATE_FORMAT(payment_date, '%Y-%m-01') AS month, SUM(amount) AS received
         FROM v_payments WHERE $where AND voided_at IS NULL GROUP BY month",
        $values
    );
    foreach ($payments as $row) {
        $rows[$row['month']] = array_merge($rows[$row['month']] ?? $empty, $row);
    }
    ksort($rows);
    $rows = array_values($rows);

    return [
        'columns' => [
            'month'       => ['Month', 'month'],
            'bills'       => ['Bills', 'number', true],
            'expected'    => ['Expected charges', 'money', true],
            'paid'        => ['Paid on these charges', 'money', true],
            'outstanding' => ['Outstanding', 'money', true],
            'overdue'     => ['Overdue', 'money', true],
            'received'    => ['Payments received', 'money', true],
        ],
        'rows'  => $rows,
        'cards' => [
            'Total expected rental charges' => peso(total($rows, 'expected')),
            'Total recorded payments'       => peso(total($rows, 'received')),
            'Total outstanding balance'     => peso(total($rows, 'outstanding')),
            'Total overdue balance'         => peso(total($rows, 'overdue')),
        ],
        'chart' => [
            'money'    => true,
            'labels'   => array_map(fn($row) => date('M Y', strtotime($row['month'])), $rows),
            'datasets' => [
                bars('Expected charges', array_column($rows, 'expected'), COLOR_EXPECTED),
                bars('Payments received', array_column($rows, 'received')),
                bars('Outstanding', array_column($rows, 'outstanding'), COLOR_YELLOW),
            ],
        ],
        'note' => 'Payments are counted on the day they were received, so they can include rent for another month. '
                . 'Expected charges minus “Paid on these charges” equals Outstanding.',
    ];
}

function report_payments(array $filters): array
{
    [$where, $values] = report_where($filters, 'payment_date');
    $rows = fetch_all("SELECT * FROM v_payments WHERE $where AND voided_at IS NULL ORDER BY payment_date, cash_invoice_no", $values);
    $byMethod = total_by($rows, 'method', 'amount');

    return [
        'columns' => [
            'payment_date'     => ['Date paid', 'date'],
            'cash_invoice_no'  => ['Cash Invoice No.', 'text'],
            'tenant_name'      => ['Tenant', 'tenant'],
            'bed_id'           => ['Bed', 'text'],
            'billing_month'    => ['Rental month', 'month'],
            'method'           => ['Method', 'text'],
            'recorded_by_name' => ['Received by', 'text'],
            'amount'           => ['Amount', 'money', true],
        ],
        'rows'  => $rows,
        'cards' => ['Payments' => count($rows), 'Total recorded payments' => peso(total($rows, 'amount'))],
        'chart' => ['money' => true, 'labels' => array_keys($byMethod), 'datasets' => [bars('Payments received by method', $byMethod)]],
        'note'  => 'Voided payments are not included.',
    ];
}

function report_outstanding(array $filters): array
{
    [$where, $values] = report_where($filters, 'due_date');
    $rows = fetch_all("SELECT * FROM v_bills WHERE $where AND balance > 0 ORDER BY due_date, tenant_name", $values);
    $byStatus = total_by($rows, 'status', 'balance');

    return [
        'columns' => [
            'tenant_name'   => ['Tenant', 'tenant'],
            'bed_id'        => ['Bed', 'text'],
            'billing_month' => ['Rental month', 'month'],
            'due_date'      => ['Due date', 'date'],
            'amount'        => ['Rent', 'money', true],
            'paid'          => ['Paid', 'money', true],
            'balance'       => ['Balance', 'money', true],
            'status'        => ['Status', 'status'],
        ],
        'rows'  => $rows,
        'cards' => [
            'Unpaid bills'              => count($rows),
            'Tenants with a balance'    => count(array_unique(array_column($rows, 'tenant_id'))),
            'Total outstanding balance' => peso(total($rows, 'balance')),
            'Total overdue balance'     => peso($byStatus['Overdue'] ?? 0),
        ],
        'chart' => ['money' => true, 'labels' => array_keys($byStatus), 'datasets' => [bars('Balance by status', $byStatus, COLOR_YELLOW)]],
        'note'  => 'Balance = rent minus all valid payments for that bill.',
    ];
}

function report_overdue(array $filters): array
{
    [$where, $values] = report_where($filters, 'due_date');
    $rows = fetch_all(
        "SELECT tenant_id, tenant_name, phone, MAX(floor_code) AS floor_code, MAX(bed_id) AS bed_id, COUNT(*) AS bills,
                MIN(due_date) AS oldest_due, DATEDIFF(CURDATE(), MIN(due_date)) AS days_late, SUM(balance) AS balance
         FROM v_bills WHERE $where AND status = 'Overdue'
         GROUP BY tenant_id, tenant_name, phone ORDER BY oldest_due, tenant_name",
        $values
    );
    $byFloor = total_by_floor($rows, 'balance');

    return [
        'columns' => [
            'tenant_name' => ['Tenant', 'tenant'],
            'bed_id'      => ['Bed', 'text'],
            'phone'       => ['Mobile', 'phone'],
            'oldest_due'  => ['Oldest due date', 'date'],
            'days_late'   => ['Days late', 'number'],
            'bills'       => ['Overdue bills', 'number', true],
            'balance'     => ['Overdue balance', 'money', true],
        ],
        'rows'  => $rows,
        'cards' => [
            'Overdue tenants'       => count($rows),
            'Overdue bills'         => (int) total($rows, 'bills'),
            'Total overdue balance' => peso(total($rows, 'balance')),
        ],
        'chart' => ['money' => true, 'labels' => array_keys($byFloor), 'datasets' => [bars('Overdue balance by floor', $byFloor, COLOR_RED)]],
        'note'  => 'A bill is overdue when its due date has passed and it still has a balance.',
    ];
}

// ---------------------------------------------------------------------
// Tenants, rooms, and beds (always as of today)
// ---------------------------------------------------------------------

function report_tenants(array $filters): array
{
    [$where, $values] = report_where($filters, null);
    $rows = fetch_all(
        "SELECT t.*, t.full_name AS tenant_name, COALESCE(b.balance, 0) AS balance
         FROM (SELECT * FROM v_tenants WHERE $where AND status = 'Active') AS t
         LEFT JOIN (SELECT tenant_id, SUM(balance) AS balance FROM v_bills GROUP BY tenant_id) AS b ON b.tenant_id = t.tenant_id
         ORDER BY t.bed_id",
        $values
    );
    foreach ($rows as $i => $row) {
        $rows[$i]['tenant_code'] = tenant_code($row['tenant_id']);
    }
    $byFloor = total_by_floor($rows);

    return [
        'columns' => [
            'tenant_code'  => ['Tenant ID', 'text'],
            'tenant_name'  => ['Tenant', 'tenant'],
            'phone'        => ['Mobile', 'phone'],
            'room_id'      => ['Room', 'text'],
            'bed_id'       => ['Bed', 'text'],
            'moved_in_on'  => ['Move-in date', 'date'],
            'due_day'      => ['Due day', 'number'],
            'monthly_rent' => ['Monthly rent', 'money', true],
            'balance'      => ['Balance', 'money', true],
        ],
        'rows'  => $rows,
        'cards' => [
            'Active tenants'            => count($rows),
            'Total monthly rent'        => peso(total($rows, 'monthly_rent')),
            'Total outstanding balance' => peso(total($rows, 'balance')),
        ],
        'chart' => ['money' => false, 'labels' => array_keys($byFloor), 'datasets' => [bars('Active tenants by floor', $byFloor)]],
        'note'  => 'As of today.',
    ];
}

function report_rooms(array $filters): array
{
    [$where, $values] = report_where($filters, null);
    $rows = fetch_all(
        "SELECT room_id, floor_code, floor_name, COUNT(*) AS beds, SUM(status = 'Occupied') AS occupied,
                SUM(status = 'Available') AS available, SUM(status = 'Maintenance') AS maintenance,
                GROUP_CONCAT(IF(status = 'Available', bed_id, NULL) ORDER BY bed_number SEPARATOR ', ') AS free_beds
         FROM v_beds WHERE $where GROUP BY room_id, floor_code, floor_name ORDER BY room_id",
        $values
    );
    $byFloor = total_by_floor($rows, 'available');

    return [
        'columns' => [
            'room_id'     => ['Room', 'text'],
            'floor_name'  => ['Floor', 'text'],
            'beds'        => ['Beds', 'number', true],
            'occupied'    => ['Occupied', 'number', true],
            'available'   => ['Available', 'number', true],
            'maintenance' => ['Maintenance', 'number', true],
            'free_beds'   => ['Available bed IDs', 'text'],
        ],
        'rows'  => $rows,
        'cards' => [
            'Rooms'          => count($rows),
            'Beds'           => (int) total($rows, 'beds'),
            'Occupied beds'  => (int) total($rows, 'occupied'),
            'Available beds' => (int) total($rows, 'available'),
        ],
        'chart' => ['money' => false, 'labels' => array_keys($byFloor), 'datasets' => [bars('Available beds by floor', $byFloor)]],
        'note'  => 'As of today.',
    ];
}

function report_occupancy(array $filters): array
{
    [$where, $values] = report_where($filters, null);
    $rows = fetch_all(
        "SELECT floor_name, COUNT(DISTINCT room_id) AS rooms, COUNT(*) AS beds, SUM(status = 'Occupied') AS occupied,
                SUM(status = 'Available') AS available, SUM(status = 'Maintenance') AS maintenance,
                ROUND(SUM(status = 'Occupied') / COUNT(*) * 100, 1) AS rate
         FROM v_beds WHERE $where GROUP BY floor_code, floor_name ORDER BY floor_code",
        $values
    );
    $beds     = (int) total($rows, 'beds');
    $occupied = (int) total($rows, 'occupied');

    return [
        'columns' => [
            'floor_name'  => ['Floor', 'text'],
            'rooms'       => ['Rooms', 'number', true],
            'beds'        => ['Beds', 'number', true],
            'occupied'    => ['Occupied', 'number', true],
            'available'   => ['Available', 'number', true],
            'maintenance' => ['Maintenance', 'number', true],
            'rate'        => ['Occupancy rate', 'percent'],
        ],
        'rows'  => $rows,
        'cards' => [
            'Beds'           => $beds,
            'Occupied beds'  => $occupied,
            'Available beds' => (int) total($rows, 'available'),
            'Occupancy rate' => ($beds ? round($occupied / $beds * 100, 1) : 0) . '%',
        ],
        'chart' => [
            'money'    => false,
            'labels'   => array_column($rows, 'floor_name'),
            'datasets' => [bars('Occupied beds', array_column($rows, 'occupied')),
                           bars('Available beds', array_column($rows, 'available'), COLOR_EXPECTED)],
        ],
        'note' => 'As of today. Occupancy rate = occupied beds ÷ all beds.',
    ];
}

/** All beds used during one stay share the same moved_in_on date, so a later bed is a transfer. */
function report_moves(array $filters): array
{
    [$where, $values] = report_where($filters, 'day');
    $rows = fetch_all(
        "SELECT m.* FROM (
            SELECT a.tenant_id, t.full_name AS tenant_name, a.bed_id, b.room_id, b.floor_code, a.start_date AS day,
                   IF(EXISTS (SELECT 1 FROM bed_assignments x WHERE x.tenant_id = a.tenant_id
                              AND x.moved_in_on = a.moved_in_on AND x.assignment_id < a.assignment_id), 'Transfer', 'Move-in') AS type
            FROM bed_assignments a
            JOIN v_tenants t ON t.tenant_id = a.tenant_id
            JOIN v_beds b    ON b.bed_id = a.bed_id
            UNION ALL
            SELECT a.tenant_id, t.full_name, a.bed_id, b.room_id, b.floor_code, a.end_date, 'Move-out'
            FROM bed_assignments a
            JOIN v_tenants t ON t.tenant_id = a.tenant_id
            JOIN v_beds b    ON b.bed_id = a.bed_id
            WHERE a.end_date IS NOT NULL
              AND NOT EXISTS (SELECT 1 FROM bed_assignments x WHERE x.tenant_id = a.tenant_id
                              AND x.moved_in_on = a.moved_in_on AND x.assignment_id > a.assignment_id)
         ) AS m
         WHERE $where ORDER BY day, tenant_name",
        $values
    );

    // Count each type per month for the chart
    $months = [];
    foreach ($rows as $row) {
        $month = substr($row['day'], 0, 7);
        $months[$month] ??= ['Move-in' => 0, 'Move-out' => 0, 'Transfer' => 0];
        $months[$month][$row['type']]++;
    }

    return [
        'columns' => [
            'day'         => ['Date', 'date'],
            'type'        => ['Type', 'text'],
            'tenant_name' => ['Tenant', 'tenant'],
            'room_id'     => ['Room', 'text'],
            'bed_id'      => ['Bed', 'text'],
        ],
        'rows'  => $rows,
        'cards' => [
            'Move-ins'  => array_sum(array_column($months, 'Move-in')),
            'Move-outs' => array_sum(array_column($months, 'Move-out')),
            'Transfers' => array_sum(array_column($months, 'Transfer')),
        ],
        'chart' => [
            'money'    => false,
            'labels'   => array_map(fn($month) => date('M Y', strtotime($month . '-01')), array_keys($months)),
            'datasets' => [bars('Move-ins', array_column($months, 'Move-in')),
                           bars('Move-outs', array_column($months, 'Move-out'), COLOR_RED),
                           bars('Transfers', array_column($months, 'Transfer'), COLOR_EXPECTED)],
        ],
        'note' => 'A transfer shows the new bed.',
    ];
}
