<?php
/**
 * Shows one screenshot of the manual. The folder always comes from the user's
 * own role, so a tenant can never open an administrator's picture.
 */
require 'includes/init.php';
require 'includes/help/components.php';
$user = require_role('admin', 'caretaker', 'tenant');
session_write_close(); // lets several pictures load at the same time

$file = is_string($_GET['file'] ?? null) ? $_GET['file'] : '';
$path = __DIR__ . '/assets/help/' . HELP_FOLDERS[$user['role']] . '/' . $file;
if (!preg_match('~^[a-z-]+/[a-z0-9-]+\.png$~', $file) || !is_file($path)) {
    http_response_code(404);
    exit('Picture not found.');
}
send_file($path, 'image/png', 'inline', 'max-age=86400');
