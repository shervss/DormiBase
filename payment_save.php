<?php
/** Saves a payment from the "Record payment" window. */
require 'includes/init.php';
$user = require_role('admin', 'caretaker');

if (!form_submitted()) {
    redirect('payments.php');
}
$back      = back_page('payments.php');
$billId    = post_int('bill_id');
$amount    = post_money('amount');
$date      = post_text('payment_date');
$method    = post_text('method');
$invoiceNo = post_text('cash_invoice_no', 20); // text, not a number, so the zeros in front are kept

if (!$amount) {
    flash('danger', 'Enter a valid payment amount.');
    redirect($back);
}
if (!is_valid_date($date) || $date > date('Y-m-d')) {
    flash('danger', 'Enter a valid payment date that is not in the future.');
    redirect($back);
}
if (!in_array($method, PAYMENT_METHODS, true)) {
    flash('danger', 'Choose a payment method.');
    redirect($back);
}
if (!preg_match('/^[0-9]{7}$/', $invoiceNo)) {
    flash('danger', 'The Cash Invoice No. must have exactly 7 digits, such as 0000123.');
    redirect($back);
}

// A transaction with a locked bill stops two people from recording
// payments for the same bill at the same moment and overpaying it.
db()->beginTransaction();
fetch_one('SELECT bill_id FROM bills WHERE bill_id = ? FOR UPDATE', [$billId]);
$bill = fetch_one('SELECT * FROM v_bills WHERE bill_id = ?', [$billId]);

if (!$bill || $amount > (float) $bill['balance']) {
    db()->rollBack();
    flash('danger', $bill ? 'The payment is more than the balance of ' . peso($bill['balance']) . '.' : 'Bill not found.');
    redirect($back);
}
try {
    query(
        'INSERT INTO payments (bill_id, amount, payment_date, method, cash_invoice_no, notes, recorded_by)
         VALUES (?, ?, ?, ?, ?, ?, ?)',
        [$billId, $amount, $date, $method, $invoiceNo, post_text('notes') ?: null, $user['user_id']]
    );
} catch (PDOException $exception) {
    db()->rollBack();
    if ($exception->getCode() !== '23000') {
        throw $exception;
    }
    // The database allows each number on only one valid payment
    flash('danger', "Cash Invoice No. $invoiceNo is already used by another payment.");
    redirect($back);
}
$paymentId = (int) db()->lastInsertId();
db()->commit();

flash('success', 'Payment of ' . peso($amount) . ' recorded for ' . $bill['tenant_name'] . '.');

// Optional receipt
if (($_FILES['receipt']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
    $error = save_receipt($_FILES['receipt'], $paymentId, (int) $user['user_id']);
    if ($error) {
        flash('warning', 'The payment was saved, but the receipt was not: ' . $error);
    }
}
redirect($back);
