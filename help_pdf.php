<?php
/**
 * Downloads the PDF user manual of the logged-in role. The file is chosen from
 * the role only, so nothing in the address can open another role's manual.
 */
require 'includes/init.php';
$user = require_role('admin', 'caretaker', 'tenant');
session_write_close();

$files = [
    'admin'     => 'DormiBase_Administrator_User_Manual.pdf',
    'caretaker' => 'DormiBase_Caretaker_User_Manual.pdf',
    'tenant'    => 'DormiBase_Tenant_User_Manual.pdf',
];
$name = $files[$user['role']];
$path = __DIR__ . '/docs/manuals/' . $name;
if (!is_file($path)) {
    http_response_code(404);
    exit('The PDF manual is not available yet. Please tell the administrator.');
}
send_file($path, 'application/pdf', 'attachment; filename="' . $name . '"', 'no-cache');
