<?php
/**
 * The logged-in tenant's Dormitory ID.
 * my_id_file.php = JPG preview, ?type=jpg = download JPG, ?type=pdf = download PDF, ?type=print = print page
 * There is no tenant number in the address: the ID is always for the person who is logged in.
 */
require 'includes/init.php';
require 'includes/id_card.php';
$user   = require_role('tenant');
$find   = fn() => fetch_one('SELECT * FROM v_tenants WHERE tenant_id = ?', [$user['tenant_id']]);
$tenant = $find();

if ($problem = id_problem($tenant)) {
    http_response_code(403);
    exit($problem);
}
// The first time the card is opened becomes its "date issued". It starts again
// when the name, bed, or picture changes, because that makes a new card.
if (!$tenant['id_issued_on']) {
    query('UPDATE tenants SET id_issued_on = CURDATE() WHERE tenant_id = ?', [$user['tenant_id']]);
    $tenant = $find();
}

$type = $_GET['type'] ?? '';
$name = 'Dormitory-ID-' . tenant_code($tenant['tenant_id']);
header('Cache-Control: private, no-store');

if ($type === 'print') { ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8"><title><?= $name ?></title>
    <style>
        @page { size: <?= ID_WIDTH_MM ?>mm <?= ID_HEIGHT_MM ?>mm; margin: 0; }
        body { margin: 0; }
        img { display: block; width: <?= ID_WIDTH_MM ?>mm; height: <?= ID_HEIGHT_MM - 0.05 ?>mm; }
    </style>
</head>
<body><img src="my_id_file.php" alt="Dormitory ID" onload="window.print()"></body>
</html>
<?php
    exit;
}

$file = draw_id_card($tenant);
if ($type === 'pdf') {
    $file = id_card_pdf($file);
    header('Content-Type: application/pdf');
    header("Content-Disposition: attachment; filename=\"$name.pdf\"");
} else {
    header('Content-Type: image/jpeg');
    header('Content-Disposition: ' . ($type === 'jpg' ? 'attachment' : 'inline') . "; filename=\"$name.jpg\"");
}
header('Content-Length: ' . strlen($file));
echo $file;
