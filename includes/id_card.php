<?php
/**
 * Digital Dormitory ID. The server draws the card from the database,
 * so nothing on it can be typed or changed by the tenant.
 * Size: 85.60 x 53.98 mm (standard ID card) at 600 dots per inch.
 */
require_once __DIR__ . '/images.php';

const ID_WIDTH_MM  = 85.60;
const ID_HEIGHT_MM = 53.98;
const ID_DPI       = 600;

/** Why this tenant cannot have an ID right now, or null when they can. */
function id_problem(array $tenant): ?string
{
    if ($tenant['status'] !== 'Active') {
        return 'Only active tenants can have a Dormitory ID.';
    }
    if (!$tenant['photo'] || !is_file(PHOTO_FOLDER . $tenant['photo'])) {
        return 'Upload a profile picture first. It appears on your Dormitory ID.';
    }
    return null;
}

/** Draw the card and return it as JPG data. $tenant is a row of v_tenants. */
function draw_id_card(array $tenant): string
{
    $mm    = ID_DPI / 25.4; // pixels in one millimeter
    $card  = imagecreatetruecolor((int) round(ID_WIDTH_MM * $mm), (int) round(ID_HEIGHT_MM * $mm));
    [$navy, $green, $white] = [0x0A2547, 0x009B70, 0xFFFFFF];
    $box = fn($x, $y, $w, $h, $color) => imagefilledrectangle(
        $card, (int) round($x * $mm), (int) round($y * $mm), (int) round(($x + $w) * $mm) - 1, (int) round(($y + $h) * $mm) - 1, $color);
    $text = fn($words, $x, $y, $size, $color, $weight, $max = INF, $align = 'left') => draw_text(
        $card, $words, $x * $mm, $y * $mm, $size * $mm, $color, $weight, $max * $mm, $align);

    imagefill($card, 0, 0, $white);

    // Header: logo and dormitory name
    $logo = imagecreatefrompng(__DIR__ . '/../assets/img/logo.png');
    $logoWidth = 31;
    imagecopyresampled($card, $logo, (int) (4 * $mm), (int) (3.2 * $mm), 0, 0, (int) ($logoWidth * $mm),
        (int) ($logoWidth * $mm * imagesy($logo) / imagesx($logo)), imagesx($logo), imagesy($logo));
    $text(DORM_NAME, 81.6, 8, 2.9, $navy, '700Bold', 43, 'right');

    // Title band
    $box(0, 12.8, ID_WIDTH_MM, 5.8, $navy);
    $box(0, 18.6, ID_WIDTH_MM, 0.8, $green);
    $text('TENANT IDENTIFICATION CARD', ID_WIDTH_MM / 2, 16.85, 3.1, $white, '700Bold', 76, 'center');

    // Profile picture with a green frame, and the status below it
    $photo = imagecreatefromjpeg(PHOTO_FOLDER . $tenant['photo']);
    $box(4, 22.4, 21.2, 21.2, $green);
    imagecopyresampled($card, $photo, (int) (4.6 * $mm), (int) (23 * $mm), 0, 0, (int) (20 * $mm), (int) (20 * $mm), imagesx($photo), imagesy($photo));
    $box(4, 43.6, 21.2, 4.8, $green);
    $text(strtoupper($tenant['status']), 14.6, 46.95, 2.8, $white, '700Bold', 19, 'center');

    // Name and details
    $text($tenant['complete_name'], 28.5, 26.4, 4.5, $navy, '700Bold', 52.6);
    $box(28.5, 28.2, 53.1, 0.25, $green);
    $details = [
        ['TENANT ID',    tenant_code($tenant['tenant_id']),      28.5, 31.9],
        ['STATUS',       $tenant['status'],                      56,   31.9],
        ['ROOM',         $tenant['room_id'],                     28.5, 38.6],
        ['BED',          $tenant['bed_id'],                      56,   38.6],
        ['MOVE-IN DATE', show_date($tenant['moved_in_on']),       28.5, 45.3],
        ['DATE ISSUED',  show_date($tenant['id_issued_on']),     56,   45.3],
    ];
    foreach ($details as [$label, $value, $x, $y]) {
        $text($label, $x, $y, 1.95, $green, '700Bold', 25);
        $text($value, $x, $y + 3.5, 3.1, $navy, '600SemiBold', 25.5);
    }
    $box(0, 51.6, ID_WIDTH_MM, 2.5, $navy);

    imageresolution($card, ID_DPI, ID_DPI); // programs that print the JPG use the real card size
    ob_start();
    imagejpeg($card, null, 95);
    return ob_get_clean();
}

/** Put the JPG on a one-page PDF that has the exact size of the card. */
function id_card_pdf(string $jpg): string
{
    [$pixelWidth, $pixelHeight] = getimagesizefromstring($jpg);
    [$width, $height] = [round(ID_WIDTH_MM / 25.4 * 72, 3), round(ID_HEIGHT_MM / 25.4 * 72, 3)]; // PDF units: 72 per inch
    $drawing = "q $width 0 0 $height 0 0 cm /Card Do Q";
    $objects = [
        '<< /Type /Catalog /Pages 2 0 R >>',
        '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
        "<< /Type /Page /Parent 2 0 R /MediaBox [0 0 $width $height] /Contents 4 0 R /Resources << /XObject << /Card 5 0 R >> >> >>",
        '<< /Length ' . strlen($drawing) . " >>\nstream\n$drawing\nendstream",
        "<< /Type /XObject /Subtype /Image /Width $pixelWidth /Height $pixelHeight /ColorSpace /DeviceRGB /BitsPerComponent 8"
            . ' /Filter /DCTDecode /Length ' . strlen($jpg) . " >>\nstream\n$jpg\nendstream",
        '<< /Title (Dormitory ID) /Producer (' . APP_NAME . ') >>',
    ];
    $pdf = "%PDF-1.4\n";
    $index = '';
    foreach ($objects as $i => $object) {
        $index .= sprintf("%010d 00000 n \n", strlen($pdf));
        $pdf   .= ($i + 1) . " 0 obj\n$object\nendobj\n";
    }
    $count = count($objects) + 1;
    return $pdf . "xref\n0 $count\n0000000000 65535 f \n" . $index
         . "trailer << /Size $count /Root 1 0 R /Info 6 0 R >>\nstartxref\n" . strlen($pdf) . "\n%%EOF";
}
