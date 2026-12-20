<?php
/** Sends one reminder (bill_id) or a reminder for every due/overdue bill (all=1). */
require 'includes/init.php';
$user = require_role('admin', 'caretaker');

if (form_submitted()) {
    if (post_int('all') === 1) {
        // Skip bills that were already reminded today
        $bills = fetch_all("SELECT v.* FROM v_bills v
                            WHERE v.status IN ('Overdue', 'Due soon')
                              AND NOT EXISTS (SELECT 1 FROM reminders r
                                              WHERE r.bill_id = v.bill_id AND DATE(r.sent_at) = CURDATE())");
    } else {
        $bills = fetch_all("SELECT * FROM v_bills WHERE bill_id = ? AND status <> 'Paid'", [post_int('bill_id')]);
    }

    $withoutLogin = [];
    foreach ($bills as $bill) {
        $verb = $bill['status'] === 'Overdue' ? 'was due on' : 'is due on';
        $message = 'Your ' . show_month($bill['billing_month']) . ' rent ' . $verb . ' ' . show_date($bill['due_date'])
                 . '. Remaining balance: ' . peso($bill['balance']) . '. Please settle it at the dormitory office.';
        query('INSERT INTO reminders (bill_id, message, sent_by) VALUES (?, ?, ?)',
              [$bill['bill_id'], $message, $user['user_id']]);

        if (!fetch_value('SELECT 1 FROM users WHERE tenant_id = ? AND is_active = 1', [$bill['tenant_id']])) {
            $withoutLogin[] = $bill;
        }
    }

    if (!$bills) {
        flash('warning', 'No new reminders to send. They were already sent today, or the bills are paid.');
    } elseif (count($bills) === 1 && $withoutLogin) {
        flash('warning', 'Reminder saved, but ' . $bills[0]['tenant_name'] . ' has no active DormiBase login. '
                       . 'Please also contact them at ' . show_phone($bills[0]['phone']) . '.');
    } elseif (count($bills) === 1) {
        flash('success', 'Reminder sent to ' . $bills[0]['tenant_name'] . '.');
    } else {
        flash('success', count($bills) . ' reminders saved. ' . count($withoutLogin)
                       . ' of these tenants have no active DormiBase login and should be contacted by phone.');
    }
}
redirect(back_page('due.php'));
