<?php
/**
 * Collects all numbers shown on the dashboard, always fresh from the database.
 * It uses the same views (v_beds, v_tenants, v_bills, v_payments) as the reports.
 */

function get_dashboard_data(string $month): array
{
    $beds = fetch_one("SELECT COUNT(*) AS total, COUNT(DISTINCT room_id) AS rooms,
                              SUM(status = 'Available') AS available,
                              SUM(status = 'Occupied') AS occupied
                       FROM v_beds");
    $tenants = fetch_one("SELECT COUNT(DISTINCT IF(status = 'Overdue', tenant_id, NULL)) AS overdue,
                                 COUNT(DISTINCT IF(status = 'Due soon', tenant_id, NULL)) AS due_soon
                          FROM v_bills");

    // Rental status of the bills of the selected month
    $rental = ['Paid' => 0, 'Due soon' => 0, 'Overdue' => 0, 'Upcoming' => 0];
    $billed = $paid = 0;
    $rows = fetch_all('SELECT status, COUNT(*) AS total, SUM(amount) AS billed, SUM(paid) AS paid
                       FROM v_bills WHERE billing_month = ? GROUP BY status', [$month]);
    foreach ($rows as $row) {
        $rental[$row['status']] = (int) $row['total'];
        $billed += $row['billed'];
        $paid   += $row['paid'];
    }

    // Money received during the selected month, whichever month's rent it was for
    $received = fetch_value('SELECT COALESCE(SUM(amount), 0) FROM v_payments
                             WHERE voided_at IS NULL AND payment_date BETWEEN ? AND LAST_DAY(?)', [$month, $month]);

    // Oldest unpaid bills first
    $due = fetch_all("SELECT bill_id, tenant_id, tenant_name, room_id, due_date, balance, status
                      FROM v_bills WHERE status IN ('Overdue', 'Due soon')
                      ORDER BY due_date, tenant_name LIMIT 6");
    foreach ($due as &$bill) {
        $bill['due_date'] = show_date($bill['due_date']);
        $bill['balance']  = peso($bill['balance']);
    }
    unset($bill);

    return [
        'active_tenants'   => (int) fetch_value("SELECT COUNT(*) FROM v_tenants WHERE status = 'Active'"),
        'total_beds'       => (int) $beds['total'],
        'available_beds'   => (int) $beds['available'],
        'overdue_tenants'  => (int) $tenants['overdue'],
        'total_rooms'      => (int) $beds['rooms'],
        'occupied_beds'    => (int) $beds['occupied'],
        'occupancy_rate'   => ($beds['total'] ? round($beds['occupied'] / $beds['total'] * 100, 1) : 0) . '%',
        'paid_tenants'     => $rental['Paid'],
        'due_soon_tenants' => (int) $tenants['due_soon'],
        'collections'      => peso($received),
        'floors'           => fetch_all("SELECT floor_name, COUNT(*) AS total, SUM(status = 'Occupied') AS occupied
                                         FROM v_beds GROUP BY floor_code, floor_name ORDER BY floor_code"),
        'month_name'       => show_month($month),
        'rental'           => $rental,
        'billed'           => peso($billed),
        'collected'        => peso($paid),
        'due'              => $due,
    ];
}
