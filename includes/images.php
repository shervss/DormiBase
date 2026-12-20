<?php
/** Profile pictures and drawing helpers. Uses PHP's built-in GD image extension. */

/**
 * Save a tenant's profile picture. Returns an error message, or null when it worked.
 * The picture is redrawn as a new 600 x 600 JPG, so hidden data in the
 * uploaded file (such as the GPS location of a phone photo) is never kept.
 */
function save_photo(array $file, int $tenantId): ?string
{
    if ($file['error'] === UPLOAD_ERR_INI_SIZE || $file['size'] > PHOTO_MAX_SIZE) {
        return 'The picture is larger than 2 MB.';
    }
    if ($file['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
        return 'The picture did not upload. Please try again.';
    }
    $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $info      = @getimagesize($file['tmp_name']); // reads the real contents, not the file name
    if (!in_array($extension, ['jpg', 'jpeg', 'png'], true) || !$info || !in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG], true)) {
        return 'Profile pictures must be JPG, JPEG, or PNG files.';
    }
    if ($info[0] * $info[1] > 40_000_000) {
        return 'The picture has too many pixels. Please use a smaller one.';
    }
    $source = $info[2] === IMAGETYPE_JPEG ? @imagecreatefromjpeg($file['tmp_name']) : @imagecreatefrompng($file['tmp_name']);
    if (!$source) {
        return 'The picture could not be read. Please try another file.';
    }

    // Phones save some photos sideways and note the rotation in the file
    $rotation = $info[2] === IMAGETYPE_JPEG ? (@exif_read_data($file['tmp_name'])['Orientation'] ?? 1) : 1;
    if ($angle = [3 => 180, 6 => 270, 8 => 90][$rotation] ?? 0) {
        $source = imagerotate($source, $angle, 0);
    }

    // Cut the middle square and resize it. Transparent areas become white.
    [$width, $height] = [imagesx($source), imagesy($source)];
    $side  = min($width, $height);
    $photo = imagecreatetruecolor(600, 600);
    imagefill($photo, 0, 0, 0xFFFFFF);
    imagecopyresampled($photo, $source, 0, 0, intdiv($width - $side, 2), intdiv($height - $side, 2), 600, 600, $side, $side);

    $name = bin2hex(random_bytes(16)) . '.jpg';
    if (!imagejpeg($photo, PHOTO_FOLDER . $name, 90)) {
        return 'The picture could not be saved on the server.';
    }
    set_photo($tenantId, $name);
    return null;
}

/** Change or remove (null) a tenant's picture and delete the old file. */
function set_photo(int $tenantId, ?string $name): void
{
    $old = fetch_value('SELECT photo FROM tenants WHERE tenant_id = ?', [$tenantId]);
    query('UPDATE tenants SET photo = ?, id_issued_on = NULL WHERE tenant_id = ?', [$name, $tenantId]);
    if ($old && is_file(PHOTO_FOLDER . $old)) {
        unlink(PHOTO_FOLDER . $old);
    }
}

/**
 * Write text on a picture. $size is the letter height in pixels and $y is the baseline.
 * The text shrinks when it is wider than $maxWidth. $align: left, center, or right of $x.
 */
function draw_text(GdImage $image, string $text, float $x, float $y, float $size, int $color,
                   string $weight = '400Regular', float $maxWidth = INF, string $align = 'left'): void
{
    $font  = __DIR__ . '/../assets/fonts/NotoSans_' . $weight . '.ttf';
    $width = text_width($text, $size, $font);
    if ($width > $maxWidth) {
        $size *= $maxWidth / $width;
        $width = $maxWidth;
    }
    $x -= ['left' => 0, 'center' => $width / 2, 'right' => $width][$align];
    imagettftext($image, $size * 0.75, 0, (int) round($x), (int) round($y), $color, $font, $text);
}

function text_width(string $text, float $size, string $font): float
{
    $box = imagettfbbox($size * 0.75, 0, $font, $text); // GD sizes are in points: 0.75 point = 1 pixel
    return $box[2] - $box[0];
}
