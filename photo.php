<?php
/**
 * Shows a tenant's profile picture: photo.php?id=5
 * Staff can see every picture. A tenant can see ONLY their own.
 */
require 'includes/init.php';
$user     = require_role('admin', 'caretaker', 'tenant');
$tenantId = (int) ($_GET['id'] ?? 0);
$allowed  = $user['role'] !== 'tenant' || $user['tenant_id'] === $tenantId;
$photo    = $allowed ? fetch_value('SELECT photo FROM tenants WHERE tenant_id = ?', [$tenantId]) : null;

if (!$photo || !is_file(PHOTO_FOLDER . $photo)) {
    http_response_code(404);
    exit('Picture not found.');
}
send_file(PHOTO_FOLDER . $photo, 'image/jpeg');
