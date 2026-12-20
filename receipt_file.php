<?php
/**
 * Opens or downloads a receipt: receipt_file.php?id=5  or  ?id=5&download=1
 * The uploads folder is blocked, so this page is the only way to reach a
 * receipt, and it checks that tenants can open ONLY their own.
 */
require 'includes/init.php';
$user = require_role('admin', 'caretaker', 'tenant');

$receipt = fetch_one(
    'SELECT r.*, b.tenant_id FROM receipts r
     JOIN payments p ON p.payment_id = r.payment_id
     JOIN bills b    ON b.bill_id = p.bill_id
     WHERE r.receipt_id = ?',
    [(int) ($_GET['id'] ?? 0)]
);
$allowed = $receipt && ($user['role'] !== 'tenant'
        || ($receipt['tenant_id'] === $user['tenant_id'] && !$receipt['replaced_at'])); // tenants see only the current file
$path    = $allowed ? RECEIPT_FOLDER . $receipt['stored_name'] : '';

if (!$allowed || !is_file($path)) {
    http_response_code(404);
    exit('Receipt not found.');
}

$disposition = isset($_GET['download']) ? 'attachment' : 'inline';
$safeName    = preg_replace('/[^A-Za-z0-9._ -]/', '_', $receipt['original_name']);
send_file($path, $receipt['mime_type'], $disposition . '; filename="' . $safeName . '"');
