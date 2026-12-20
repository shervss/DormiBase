<?php
/** Uploads a receipt for a payment that is already recorded. */
require 'includes/init.php';
$user = require_role('admin', 'caretaker');

if (!form_submitted()) {
    redirect('receipts.php');
}
$paymentId = post_int('payment_id');

if (!fetch_value('SELECT 1 FROM payments WHERE payment_id = ? AND voided_at IS NULL', [$paymentId])) {
    flash('danger', 'Payment not found, or it was voided.');
} elseif (($_FILES['receipt']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
    flash('danger', 'Choose a receipt file first.');
} elseif ($error = save_receipt($_FILES['receipt'], $paymentId, (int) $user['user_id'])) {
    flash('danger', $error);
} else {
    flash('success', 'Receipt uploaded. The tenant can now view it.');
}
redirect(back_page('receipts.php'));
