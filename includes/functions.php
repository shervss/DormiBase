<?php
/** Small helper functions shared by all pages. */

const ROLE_NAMES = ['admin' => 'Administrator', 'caretaker' => 'Caretaker', 'tenant' => 'Tenant'];

// ---------------------------------------------------------------------
// Display helpers
// ---------------------------------------------------------------------

/** Escape text before printing it in HTML (prevents script injection). */
function e($text): string
{
    return htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8');
}

function peso($amount): string
{
    return '₱' . number_format((float) $amount, 2);
}

/** 2026-12-05 -> Dec 5, 2026 */
function show_date(?string $date): string
{
    return $date ? date('M j, Y', strtotime($date)) : '—';
}

/** 2026-12-01 -> December 2026 */
function show_month(string $date): string
{
    return date('F Y', strtotime($date));
}

/** Tenant number as shown on pages and IDs: 5 -> T-0005 */
function tenant_code(int $tenantId): string
{
    return sprintf('T-%04d', $tenantId);
}

/** 09171234567 -> 0917 123 4567 */
function show_phone(?string $phone): string
{
    return preg_replace('/^(09\d\d)(\d{3})(\d{4})$/', '$1 $2 $3', (string) $phone);
}

/** Address of a tenant's picture, or the default avatar when there is none. */
function photo_url(int $tenantId, ?string $photo): string
{
    return $photo ? 'photo.php?id=' . $tenantId . '&v=' . substr($photo, 0, 8) : 'assets/img/avatar.svg';
}

/** A bill's status label, with a second label when only part of it is paid. */
function bill_badge(array $bill): string
{
    return status_badge($bill['status']) . ($bill['is_partial'] ? ' ' . status_badge('Partially paid') : '');
}

/** Coloured label for a bill, bed, or tenant status. */
function status_badge(string $status): string
{
    $class = 'badge-' . strtolower(str_replace(' ', '-', $status));
    return '<span class="status-badge ' . $class . '">' . e($status) . '</span>';
}

/** First letters of a name, for the round avatar. */
function initials(string $name): string
{
    $words = preg_split('/\s+/', trim($name));
    if (count($words) === 1) {
        return strtoupper(mb_substr($words[0], 0, 2));
    }
    return strtoupper(mb_substr($words[0], 0, 1) . mb_substr(end($words), 0, 1));
}

// ---------------------------------------------------------------------
// Page flow helpers
// ---------------------------------------------------------------------

function redirect(string $page): void
{
    header('Location: ' . $page);
    exit;
}

/** Save a message to show on the next page. Type: success, danger, warning */
function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

/** The page a shared form came from. Only DormiBase pages are accepted. */
function back_page(string $default): string
{
    $page = $_POST['back'] ?? '';
    return preg_match('/^[a-z_]+\.php(\?[A-Za-z0-9_=&%+.-]*)?\z/', $page) ? $page : $default;
}

/** This page's address, for the "back" field of shared forms. */
function current_page(): string
{
    $query = $_SERVER['QUERY_STRING'] ?? '';
    return basename($_SERVER['SCRIPT_NAME']) . ($query !== '' ? '?' . $query : '');
}

/**
 * Send a file from a blocked folder to the browser. Check the user's
 * permission before calling this. $disposition: inline or attachment.
 */
function send_file(string $path, string $type, string $disposition = 'inline', string $cache = 'no-store'): void
{
    header('Content-Type: ' . $type);
    header('Content-Length: ' . filesize($path));
    header('Content-Disposition: ' . $disposition);
    header('Cache-Control: private, ' . $cache);
    header('X-Content-Type-Options: nosniff');
    readfile($path);
}

// ---------------------------------------------------------------------
// Input helpers
// ---------------------------------------------------------------------

/** Trimmed text from a submitted form, cut to a maximum length. */
function post_text(string $name, int $maxLength = 255): string
{
    $value = $_POST[$name] ?? '';
    return is_string($value) ? mb_substr(trim($value), 0, $maxLength) : '';
}

function post_int(string $name): int
{
    return (int) post_text($name, 12);
}

/** A money amount rounded to centavos, or null when it is not a valid number. */
function post_money(string $name): ?float
{
    $value = post_text($name, 12);
    return preg_match('/^\d{1,7}(\.\d{1,2})?$/', $value) ? (float) $value : null;
}

/** True only for real dates written as YYYY-MM-DD. */
function is_valid_date(string $date): bool
{
    $parsed = DateTime::createFromFormat('!Y-m-d', $date);
    return $parsed && $parsed->format('Y-m-d') === $date;
}

function is_valid_phone(string $phone): bool
{
    return (bool) preg_match('/^[0-9+\-() ]{7,20}$/', $phone);
}

/** A Philippine mobile number as 09XXXXXXXXX, or null. Accepts spaces, dashes, and +63. */
function clean_mobile(string $phone): ?string
{
    $digits = preg_replace('/[\s().+-]/', '', $phone);
    $digits = preg_replace('/^639/', '09', $digits);
    return preg_match('/^09\d{9}$/', $digits) ? $digits : null;
}

/** Month from the address bar (?month=2026-12) as 2026-12-01. Defaults to this month. */
function selected_month(): string
{
    $month = $_GET['month'] ?? '';
    if (is_string($month) && preg_match('/^20\d\d-(0[1-9]|1[0-2])$/', $month)) {
        return $month . '-01';
    }
    return date('Y-m-01');
}

// ---------------------------------------------------------------------
// Dormitory rules
// ---------------------------------------------------------------------

/** Bed ID format: room ID + "-B" + bed number, e.g. A02-B1 */
function make_bed_id(string $roomId, int $bedNumber): string
{
    return $roomId . '-B' . $bedNumber;
}

/** Create any monthly bills that do not exist yet (stored procedure). */
function generate_bills(): void
{
    query('CALL generate_bills()')->closeCursor();
}

/** Beds that can be given to a tenant right now. */
function available_beds(): array
{
    return fetch_all("SELECT bed_id, floor_name, monthly_rate FROM v_beds
                      WHERE status = 'Available' ORDER BY room_id, bed_number");
}

/** Months that have bills, newest first. Always includes the current month. */
function billing_months(): array
{
    $months = array_column(
        fetch_all('SELECT DISTINCT billing_month FROM bills ORDER BY billing_month DESC'),
        'billing_month'
    );
    if (!in_array(date('Y-m-01'), $months, true)) {
        $months[] = date('Y-m-01');
        rsort($months);
    }
    return $months;
}

/**
 * Save an uploaded receipt and link it to a payment. If the payment already has
 * a receipt, the new file replaces it and the old one is kept in the records.
 * Returns an error message, or null when it worked.
 */
function save_receipt(array $file, int $paymentId, int $userId): ?string
{
    if ($file['error'] === UPLOAD_ERR_INI_SIZE || $file['size'] > RECEIPT_MAX_SIZE) {
        return 'The receipt is larger than 5 MB.';
    }
    if ($file['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
        return 'The receipt did not upload. Please try again.';
    }

    // Check the real file contents, not just the file name
    $mimeType = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    if (!isset(RECEIPT_TYPES[$mimeType])) {
        return 'Receipts must be JPG, PNG, or PDF files.';
    }

    // A random name prevents overwriting and guessing
    $storedName = bin2hex(random_bytes(16)) . '.' . RECEIPT_TYPES[$mimeType];
    if (!move_uploaded_file($file['tmp_name'], RECEIPT_FOLDER . $storedName)) {
        return 'The receipt could not be saved on the server.';
    }

    add_receipt($paymentId, mb_substr(basename($file['name']), -150), $storedName, $mimeType, $file['size'], $userId);
    return null;
}

/** Make a saved file the current receipt of a payment. */
function add_receipt(int $paymentId, string $originalName, string $storedName, string $mimeType, int $size, int $userId): void
{
    db()->beginTransaction();
    query('UPDATE receipts SET replaced_at = NOW() WHERE payment_id = ? AND replaced_at IS NULL', [$paymentId]);
    query('INSERT INTO receipts (payment_id, original_name, stored_name, mime_type, file_size, uploaded_by)
           VALUES (?, ?, ?, ?, ?, ?)', [$paymentId, $originalName, $storedName, $mimeType, $size, $userId]);
    db()->commit();
}

/** Builds the WHERE part of a search. Every word typed must appear in one of the columns. */
function search_filter(string $text, string $columns): array
{
    $words  = preg_split('/\s+/', $text, -1, PREG_SPLIT_NO_EMPTY);
    $where  = implode(' AND ', array_fill(0, count($words), "CONCAT_WS(' ', $columns) LIKE ?"));
    $values = array_map(fn($word) => '%' . addcslashes($word, '\\%_') . '%', $words);
    return [$where, $values];
}
