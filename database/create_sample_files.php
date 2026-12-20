<?php
/**
 * Draws the pictures used by the fictional sample data (email @example.com):
 *   1. a cartoon profile picture for each sample tenant who has none
 *   2. a sample cash invoice for each sample payment that has no receipt
 * Run in Command Prompt:   C:\xampp\php\php.exe create_sample_files.php
 * Redo one invoice:        C:\xampp\php\php.exe create_sample_files.php 0000123
 * Real receipts are never created here. Staff upload them on the website.
 */
if (PHP_SAPI !== 'cli') {
    exit('Run this file from the command line.');
}
require __DIR__ . '/../config/config.php';
require __DIR__ . '/../includes/db.php';
require __DIR__ . '/../includes/functions.php';
require __DIR__ . '/../includes/images.php';

// ---------------------------------------------------------------------
// 1. Profile pictures
// ---------------------------------------------------------------------

/** A simple cartoon person. The tenant number decides the colors and hair style. */
function draw_avatar(int $n, bool $isWoman): GdImage
{
    $image = imagecreatetruecolor(600, 600); // drawn large, then made smaller for smooth edges
    $pick  = fn(array $colors, int $step) => $colors[intdiv($n, $step) % count($colors)];
    $back  = $pick([0xCFE8DD, 0xD6E0F0, 0xF6E3C5, 0xE6DAF0, 0xF3D6D6, 0xD3EAF0, 0xE4EBCF], 1);
    $skin  = $pick([0xF0C8A0, 0xE0AC7E, 0xC98E62, 0xB0764B], 2);
    $hair  = $pick([0x1E1A1A, 0x35241C, 0x4A3023], 3);
    $shirt = $pick([0x0A2547, 0x009B70, 0xC0504D, 0xE0A030, 0x5B4B8A, 0x3E7CB1, 0xF4F4F4, 0x37474F], 1);
    $dark  = 0x2A1F1B;
    // Positions below are for a 1200-pixel drawing, so every number is divided by 2
    $half   = fn(...$numbers) => array_map(fn($number) => intdiv($number, 2), $numbers);
    $circle = fn($x, $y, $w, $h, $color) => imagefilledellipse($image, ...[...$half($x, $y, $w, $h), $color]);
    $box    = fn($x1, $y1, $x2, $y2, $color) => imagefilledrectangle($image, ...[...$half($x1, $y1, $x2, $y2), $color]);

    imagefill($image, 0, 0, $back);
    $long = $isWoman && $n % 3 !== 0;
    if ($long) { // long hair behind the shoulders
        $circle(600, 520, 620, 660, $hair);
        $box(290, 520, 910, 900, $hair);
    } elseif ($isWoman) { // bun
        $circle(600, 205, 230, 210, $hair);
    }
    $circle(600, 1230, 1000, 660, $shirt);
    $box(510, 760, 690, 930, $skin);
    $circle(600, 925, 260, 150, $skin);
    $circle(365, 570, 90, 130, $skin);
    $circle(835, 570, 90, 130, $skin);
    $circle(600, 540, 480, 590, $skin);

    // Hair on top
    imagefilledarc($image, 300, 220, 260, 220, 180, 360, $hair, IMG_ARC_PIE);
    if ($isWoman) {
        $circle($n % 2 ? 480 : 720, 400, 330, 210, $hair);
    } elseif ($n % 3 === 0) {
        for ($x = 400; $x <= 800; $x += 80) {
            $circle($x, 320, 150, 170, $hair);
        }
    } else {
        $circle($n % 2 ? 520 : 680, 360, 420, 170, $hair);
    }

    // Face
    foreach ([505, 695] as $x) {
        $circle($x, 570, 44, 52, $dark);
        $circle($x + 8, 560, 14, 16, 0xFFFFFF);
        $box($x - 42, 500, $x + 42, 512, $hair);
        if ($n % 4 === 1) { // eyeglasses
            imagesetthickness($image, 6);
            imagearc($image, intdiv($x, 2), 286, 75, 65, 0, 360, $dark);
            imageline($image, 290, 283, 310, 283, $dark);
        }
    }
    imagesetthickness($image, 8);
    for ($i = 0; $i < 7; $i++) {
        imagearc($image, 300, 330 + $i, 85, 55, 20, 160, 0xA33E3E);
    }

    $small = imagecreatetruecolor(300, 300);
    imagecopyresampled($small, $image, 0, 0, 0, 0, 300, 300, 600, 600);
    return $small;
}

$women = ['Maria', 'Alyssa', 'Katrina', 'Camille', 'Hannah', 'Tricia', 'Ella', 'Grace', 'Leah', 'Patricia', 'Bea', 'Jasmine',
          'Samantha', 'Danica', 'Isabella', 'Nicole', 'Rica', 'Andrea', 'Faith'];
$tenants = fetch_all("SELECT tenant_id, first_name FROM tenants WHERE photo IS NULL AND email LIKE '%@example.com'");
if (!isset($argv[1])) {
    foreach ($tenants as $tenant) {
        $name = bin2hex(random_bytes(16)) . '.jpg';
        imagejpeg(draw_avatar($tenant['tenant_id'], in_array(strtok($tenant['first_name'], ' '), $women, true)), PHOTO_FOLDER . $name, 88);
        set_photo($tenant['tenant_id'], $name);
    }
    echo 'Profile pictures created: ' . count($tenants) . "\n";
}

// ---------------------------------------------------------------------
// 2. Cash invoices
// ---------------------------------------------------------------------

/** Blank invoice with the watermark. Drawn once, then copied for each payment. */
function blank_invoice(): GdImage
{
    static $blank = null;
    if (!$blank) {
        $blank = imagecreatetruecolor(900, 640);
        $font  = __DIR__ . '/../assets/fonts/NotoSans_700Bold.ttf';
        imagefill($blank, 0, 0, 0xFFFFFF);
        imagettftext($blank, 105, 22, 190, 520, 0xDCE6E9, $font, 'SAMPLE');
        imagettftext($blank, 27, 22, 215, 575, 0xDCE6E9, $font, 'FOR DEMONSTRATION ONLY');
    }
    return $blank;
}

/** Draw the invoice of one payment. Every detail comes from its database record. */
function draw_invoice(array $payment): GdImage
{
    $image = imagecreatetruecolor(900, 640);
    [$navy, $green, $gray, $line] = [0x0A2547, 0x009B70, 0x55617C, 0xC9D1E0];
    $text = fn(...$settings) => draw_text($image, ...$settings);
    imagecopy($image, blank_invoice(), 0, 0, 0, 0, 900, 640);

    imagesetthickness($image, 3);
    imagerectangle($image, 16, 16, 883, 623, $navy);
    imagefilledrectangle($image, 18, 18, 881, 24, $green);

    $text(DORM_NAME, 48, 76, 29, $navy, '700Bold', 480);
    $text('Dormitory rental payment', 48, 104, 16, $gray);
    $text('CASH INVOICE', 852, 70, 25, $navy, '700Bold', 300, 'right');
    $text('Cash Invoice No. ' . $payment['cash_invoice_no'], 852, 104, 22, 0xB01C1C, '700Bold', 320, 'right');
    imagefilledrectangle($image, 48, 124, 852, 126, $navy);

    $month = strtotime($payment['billing_month']);
    $rows  = [
        'Received from'         => $payment['complete_name'],
        'Tenant ID'             => tenant_code($payment['tenant_id']),
        'Room and bed'          => 'Room ' . $payment['room_id'] . ', Bed ' . $payment['bed_number'] . ' (' . $payment['bed_id'] . ')',
        'Payment date'          => show_date($payment['payment_date']),
        'Rental period covered' => date('F 1', $month) . ' to ' . date('F t, Y', $month),
        'Method of payment'     => $payment['method'],
    ];
    $y = 168;
    foreach ($rows as $label => $value) {
        $text($label, 48, $y, 18, $gray);
        $text($value, 290, $y, 20, $navy, '600SemiBold', 560);
        imagefilledrectangle($image, 290, $y + 9, 852, $y + 9, $line);
        $y += 43;
    }

    imagefilledrectangle($image, 48, 420, 852, 422, $navy);
    $text('Amount received', 48, 458, 20, $navy, '600SemiBold');
    $text(peso($payment['amount']), 852, 461, 30, $green, '700Bold', 400, 'right');
    $text('Remaining balance', 48, 494, 18, $gray);
    $text($payment['remaining'] > 0 ? peso($payment['remaining']) : 'None, fully paid', 852, 494, 20, $navy, '600SemiBold', 400, 'right');

    $text($payment['recorded_by_name'], 700, 553, 19, $navy, '600SemiBold', 290, 'center');
    imagefilledrectangle($image, 550, 562, 850, 563, $navy);
    $text('Received by', 700, 582, 15, $gray, '400Regular', 290, 'center');
    $text('SAMPLE — FOR DEMONSTRATION ONLY', 48, 570, 18, 0xB01C1C, '700Bold', 470);
    $text('Fictional record. Not an official receipt.', 48, 594, 15, $gray);

    imagetruecolortopalette($image, false, 64); // small files: only a few colors are needed
    return $image;
}

// "remaining" is the balance right after this payment: rent minus all valid payments up to this one
$payments = fetch_all(
    "SELECT v.*, t.complete_name, bd.bed_number,
            b.amount - (SELECT SUM(p.amount) FROM payments p
                        WHERE p.bill_id = v.bill_id AND p.voided_at IS NULL
                          AND (p.payment_date, p.payment_id) <= (v.payment_date, v.payment_id)) AS remaining
     FROM v_payments v
     JOIN bills b     ON b.bill_id = v.bill_id
     JOIN beds bd     ON bd.bed_id = v.bed_id
     JOIN v_tenants t ON t.tenant_id = v.tenant_id
     WHERE v.voided_at IS NULL AND t.email LIKE '%@example.com'
       AND " . (isset($argv[1]) ? 'v.cash_invoice_no = ?' : 'v.receipt_id IS NULL') . ' ORDER BY v.cash_invoice_no',
    isset($argv[1]) ? [$argv[1]] : []
);
foreach ($payments as $payment) {
    $storedName = bin2hex(random_bytes(16)) . '.png';
    imagepng(draw_invoice($payment), RECEIPT_FOLDER . $storedName, 6);
    $staff = fetch_value('SELECT recorded_by FROM payments WHERE payment_id = ?', [$payment['payment_id']]);
    add_receipt($payment['payment_id'], 'Sample-Cash-Invoice-' . $payment['cash_invoice_no'] . '.png',
                $storedName, 'image/png', filesize(RECEIPT_FOLDER . $storedName), $staff);
}
echo 'Sample invoices created: ' . count($payments) . "\n";

// Refresh the table statistics, so MySQL keeps choosing the fast way to join them.
fetch_all('ANALYZE TABLE tenants, payments, receipts');
