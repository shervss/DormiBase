<?php
/**
 * Every page starts with: require 'includes/init.php';
 * It loads the settings, starts the session, and handles login checks.
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/functions.php';

session_name('dormibase');
session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
session_start();

// ---------------------------------------------------------------------
// Who is logged in?
// ---------------------------------------------------------------------

/** The logged-in user, or null. Read from the database on every page, so a
 *  deactivated account loses access immediately. */
function current_user(): ?array
{
    static $user = false;
    if ($user === false) {
        $user = isset($_SESSION['user_id'])
            ? fetch_one('SELECT u.*, t.photo FROM users u LEFT JOIN tenants t ON t.tenant_id = u.tenant_id
                         WHERE u.user_id = ? AND u.is_active = 1', [$_SESSION['user_id']])
            : null;
    }
    return $user;
}

function is_admin(): bool
{
    return (current_user()['role'] ?? '') === 'admin';
}

/** First page shown to each role. */
function home_page(array $user): string
{
    return $user['role'] === 'tenant' ? 'my_home.php' : 'dashboard.php';
}

/**
 * Put at the top of a page to limit who can open it.
 * Example: require_role('admin', 'caretaker');
 */
function require_role(string ...$allowedRoles): array
{
    $user = current_user();

    if (!$user) {
        unset($_SESSION['user_id']);
        redirect('login.php');
    }
    if ($user['must_change_password'] && !in_array(basename($_SERVER['SCRIPT_NAME']), ['account.php', 'photo.php'], true)) {
        flash('warning', 'Please set your own password before continuing.');
        redirect('account.php');
    }
    if (!in_array($user['role'], $allowedRoles, true)) {
        http_response_code(403);
        $pageTitle = 'Access denied';
        $activePage = '';
        require __DIR__ . '/header.php';
        echo '<div class="panel empty-state"><i data-lucide="lock"></i>
              <p>Your account does not have permission to open this page.</p>
              <a class="btn btn-primary" href="' . home_page($user) . '">Go to my home page</a></div>';
        require __DIR__ . '/footer.php';
        exit;
    }

    // Automatic billing: once per day for each login session
    if (($_SESSION['bills_checked'] ?? '') !== date('Y-m-d')) {
        generate_bills();
        $_SESSION['bills_checked'] = date('Y-m-d');
    }
    return $user;
}

// ---------------------------------------------------------------------
// Form protection (CSRF): each form carries a secret token, so other
// websites cannot submit DormiBase forms on a user's behalf.
// ---------------------------------------------------------------------

function csrf_token(): string
{
    return $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . csrf_token() . '">';
}

/** True when a form was submitted. Stops the page if its token is wrong. */
function form_submitted(): bool
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        return false;
    }
    // PHP empties the form when an upload is bigger than post_max_size
    if (!$_POST && ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
        flash('danger', 'The uploaded file is too large.');
        redirect('index.php');
    }
    if (!hash_equals(csrf_token(), (string) ($_POST['csrf'] ?? ''))) {
        http_response_code(400);
        exit('This form has expired. Please go back, refresh the page, and try again.');
    }
    return true;
}
