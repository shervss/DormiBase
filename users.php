<?php
/** User Accounts (administrators only). */
require 'includes/init.php';
require 'includes/accounts.php';
$user = require_role('admin');

if (form_submitted()) {
    $action   = post_text('action');
    $targetId = post_int('user_id');
    $username = strtolower(post_text('username', 50));

    if (in_array($action, ['add', 'change_username'], true) && !preg_match('/^[a-z0-9._-]{3,50}$/', $username)) {
        flash('danger', 'Usernames need 3 or more letters, numbers, dots, dashes, or underscores.');

    } elseif ($action === 'add') {
        // Staff accounts only. Tenant accounts are created when a tenant is registered.
        $role     = post_text('role');
        $fullName = post_text('full_name', 120);
        if (!in_array($role, ['admin', 'caretaker'], true) || $fullName === '') {
            flash('danger', 'Choose a role and enter the full name.');
        } else {
            try {
                query("INSERT INTO users (username, password_hash, full_name, role) VALUES (?, '!', ?, ?)", [$username, $fullName, $role]);
                show_login_next((int) db()->lastInsertId());
            } catch (PDOException $exception) {
                if ($exception->getCode() !== '23000') {
                    throw $exception;
                }
                flash('danger', 'That username is already taken.');
            }
        }

    } elseif ($action === 'change_username') {
        try {
            query('UPDATE users SET username = ? WHERE user_id = ?', [$username, $targetId]);
            flash('success', "Username changed to \"$username\". Please tell the user.");
        } catch (PDOException $exception) {
            if ($exception->getCode() !== '23000') {
                throw $exception;
            }
            flash('danger', 'That username is already taken.');
        }

    } elseif ($action === 'reset_password' && $targetId !== $user['user_id']) {
        show_login_next($targetId); // the next page shows the new temporary password once

    } elseif ($action === 'toggle_active') {
        // Admins cannot disable themselves, so one working admin always remains
        if ($targetId === $user['user_id']) {
            flash('danger', 'You cannot disable your own account.');
        } else {
            query('UPDATE users SET is_active = 1 - is_active WHERE user_id = ?', [$targetId]);
            flash('success', 'Account status updated.');
        }
    }
    redirect('users.php');
}

$accounts = fetch_all("SELECT * FROM users ORDER BY FIELD(role, 'admin', 'caretaker', 'tenant'), full_name");
$newLogin = new_login_to_show();

$pageTitle  = 'User Accounts';
$activePage = 'users.php';
require 'includes/header.php';
?>
<section class="panel">
    <div class="panel-head">
        <span class="muted">Tenant accounts are created automatically when a tenant is added. Accounts are disabled, not deleted.</span>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#userModal"><i data-lucide="plus"></i>Add staff account</button>
    </div>
    <table class="table data-table">
        <thead><tr><th>Name</th><th>Username</th><th>Role</th><th>Status</th><th class="no-sort">Action</th></tr></thead>
        <tbody>
        <?php foreach ($accounts as $account): ?>
            <tr>
                <td><?php if ($account['tenant_id']): ?><a href="tenant.php?id=<?= $account['tenant_id'] ?>"><?= e($account['full_name']) ?></a>
                    <?php else: ?><?= e($account['full_name']) ?><?php endif; ?></td>
                <td><?= e($account['username']) ?></td>
                <td><?= ROLE_NAMES[$account['role']] ?></td>
                <td><?= status_badge($account['is_active'] ? 'Active' : 'Disabled') ?></td>
                <td><div class="actions flex-nowrap">
                    <?php if ($account['user_id'] === $user['user_id']): ?>
                        <a class="btn btn-sm btn-light" href="account.php">My account</a>
                    <?php else: ?>
                        <form method="post" data-confirm="Create a new temporary password for <?= e($account['full_name']) ?>? The old one will stop working.">
                            <?= csrf_field() ?><input type="hidden" name="action" value="reset_password">
                            <input type="hidden" name="user_id" value="<?= $account['user_id'] ?>">
                            <button class="btn btn-sm btn-outline-primary text-nowrap">Reset password</button>
                        </form>
                        <button class="btn btn-sm btn-light text-nowrap" data-bs-toggle="modal" data-bs-target="#usernameModal"
                                data-fill-user_id="<?= $account['user_id'] ?>" data-fill-username="<?= e($account['username']) ?>"
                                data-fill-label="<?= e($account['full_name']) ?>">Change username</button>
                        <form method="post" data-confirm="<?= $account['is_active'] ? 'Disable' : 'Enable' ?> this account?">
                            <?= csrf_field() ?><input type="hidden" name="action" value="toggle_active">
                            <input type="hidden" name="user_id" value="<?= $account['user_id'] ?>">
                            <button class="btn btn-sm btn-light"><?= $account['is_active'] ? 'Disable' : 'Enable' ?></button>
                        </form>
                    <?php endif; ?>
                </div></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</section>

<div class="modal fade" id="userModal" tabindex="-1" aria-labelledby="userTitle" aria-hidden="true">
    <div class="modal-dialog">
        <form class="modal-content" method="post" autocomplete="off">
            <div class="modal-header"><h2 id="userTitle">Add staff account</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
            <div class="modal-body">
                <?= csrf_field() ?><input type="hidden" name="action" value="add">
                <label class="form-label" for="role">Role</label>
                <select class="form-select mb-3" id="role" name="role">
                    <option value="caretaker">Caretaker</option>
                    <option value="admin">Administrator</option>
                </select>
                <label class="form-label" for="fullName">Full name</label>
                <input class="form-control mb-3" id="fullName" name="full_name" maxlength="120" required>
                <label class="form-label" for="newUsername">Username</label>
                <input class="form-control" id="newUsername" name="username" maxlength="50" minlength="3" required>
                <div class="form-text">A temporary password is created automatically and shown after you save.</div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary">Create account</button></div>
        </form>
    </div>
</div>

<div class="modal fade" id="usernameModal" tabindex="-1" aria-labelledby="usernameTitle" aria-hidden="true">
    <div class="modal-dialog">
        <form class="modal-content" method="post" autocomplete="off">
            <div class="modal-header"><h2 id="usernameTitle">Change username</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
            <div class="modal-body">
                <?= csrf_field() ?><input type="hidden" name="action" value="change_username"><input type="hidden" name="user_id">
                <p>Account: <strong data-show="label"></strong></p>
                <label class="form-label" for="changeUsername">Username</label>
                <input class="form-control" id="changeUsername" name="username" maxlength="50" minlength="3" required>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary">Save username</button></div>
        </form>
    </div>
</div>
<?php
require 'includes/credentials_modal.php';
require 'includes/footer.php';
