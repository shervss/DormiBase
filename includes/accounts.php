<?php
/** Tenant logins: automatic usernames and temporary passwords. */

/** Lowercase letters only: "Dela Cruz" -> delacruz, "Peña-Reyes" -> penareyes */
function letters_only(string $text): string
{
    $plain = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $text) ?: '';
    return preg_replace('/[^a-z]/', '', strtolower($plain));
}

/** First letter of first name + surname + last 4 digits: Maria Santos, 09170001234 -> msantos1234 */
function make_username(string $firstName, string $lastName, string $mobile): string
{
    return substr(letters_only($firstName), 0, 1) . substr(letters_only($lastName), 0, 40) . substr($mobile, -4);
}

/** A random password such as K7MX-P4QR. Letters that look alike (0/O, 1/I/L) are not used. */
function random_password(): string
{
    $characters = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';
    $password   = '';
    for ($i = 0; $i < 8; $i++) {
        $password .= ($i === 4 ? '-' : '') . $characters[random_int(0, strlen($characters) - 1)];
    }
    return $password;
}

/**
 * Create the one login of a tenant and return its user ID.
 * The UNIQUE key on users.username finds duplicates, even when two people
 * save at the same moment. A duplicate gets a number: msantos1234 -> msantos12342
 */
function create_tenant_login(int $tenantId): int
{
    $tenant   = fetch_one('SELECT * FROM v_tenants WHERE tenant_id = ?', [$tenantId]);
    $username = make_username($tenant['first_name'], $tenant['last_name'], $tenant['phone']);

    for ($number = 1; ; $number++) {
        try {
            // '!' is not a valid hash, so nobody can log in until issue_password() runs
            query("INSERT INTO users (username, password_hash, full_name, role, tenant_id, is_active)
                   VALUES (?, '!', ?, 'tenant', ?, ?)",
                  [$username . ($number > 1 ? $number : ''), $tenant['full_name'], $tenantId, (int) ($tenant['status'] === 'Active')]);
            return (int) db()->lastInsertId();
        } catch (PDOException $exception) {
            if (!str_contains($exception->getMessage(), "username'")) { // the name of the broken UNIQUE key
                throw $exception;
            }
        }
    }
}

/** Set a new temporary password and return it. Only its hash is saved. */
function issue_password(int $userId): string
{
    $password = random_password();
    query('UPDATE users SET password_hash = ?, must_change_password = 1 WHERE user_id = ?',
          [password_hash($password, PASSWORD_DEFAULT), $userId]);
    return $password;
}

/**
 * Showing new credentials: the saving page only remembers WHICH account to show.
 * The next page creates the temporary password and shows it once, so the
 * password itself is never stored anywhere.
 */
function show_login_next(int $userId): void
{
    $_SESSION['show_login_for'] = $userId;
}

function new_login_to_show(): ?array
{
    $userId = $_SESSION['show_login_for'] ?? null;
    unset($_SESSION['show_login_for']);
    $login = $userId ? fetch_one('SELECT user_id, username, full_name FROM users WHERE user_id = ?', [$userId]) : null;
    return $login ? $login + ['password' => issue_password($userId)] : null;
}
