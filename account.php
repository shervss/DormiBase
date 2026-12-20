<?php
/**
 * My account: every role can change their own password here. Tenants also see
 * their official information, profile picture, and Dormitory ID.
 */
require 'includes/init.php';
require 'includes/id_card.php';
$user      = require_role('admin', 'caretaker', 'tenant');
$error     = '';
$tenantId  = $user['tenant_id']; // null for staff. Always from the login, never from the address bar.
$firstTime = $user['must_change_password']; // only the password form is shown until it is changed

if (form_submitted()) {
    $action = post_text('action');

    if ($action === 'save_photo' && $tenantId && !$firstTime) {
        $file    = $_FILES['photo'] ?? ['error' => UPLOAD_ERR_NO_FILE, 'size' => 0];
        $problem = save_photo($file, $tenantId);
        flash($problem ? 'danger' : 'success', $problem ?? 'Your profile picture was saved.');
        redirect('account.php');
    }
    if ($action === 'remove_photo' && $tenantId && !$firstTime) {
        set_photo($tenantId, null);
        flash('success', 'Your profile picture was removed.');
        redirect('account.php');
    }

    // Change password
    $current = (string) ($_POST['current_password'] ?? '');
    $new     = (string) ($_POST['new_password'] ?? '');

    if (!password_verify($current, $user['password_hash'])) {
        $error = 'The current password is incorrect.';
    } elseif (strlen($new) < 8) {
        $error = 'The new password must have at least 8 characters.';
    } elseif ($new === $current) {
        $error = 'Choose a password that is different from the current one.';
    } elseif ($new !== ($_POST['confirm_password'] ?? '')) {
        $error = 'The new passwords do not match.';
    } else {
        query('UPDATE users SET password_hash = ?, must_change_password = 0 WHERE user_id = ?',
              [password_hash($new, PASSWORD_DEFAULT), $user['user_id']]);
        session_regenerate_id(true);
        flash('success', 'Your password was changed.');
        redirect(home_page($user));
    }
}

if ($tenantId) {
    $tenant    = fetch_one('SELECT * FROM v_tenants WHERE tenant_id = ?', [$tenantId]);
    $contacts  = fetch_all('SELECT * FROM emergency_contacts WHERE tenant_id = ? ORDER BY contact_id', [$tenantId]);
    $idProblem = id_problem($tenant);
}

$pageTitle  = 'My Account';
$activePage = 'account.php';
require 'includes/header.php';
?>
<?php if ($tenantId && !$firstTime): ?>
<div class="row g-3 mb-3">
    <div class="col-lg-4">
        <section class="panel h-100 mb-0 text-center">
            <h2 class="mb-3 text-start">Profile picture</h2>
            <img class="photo photo-large mb-3" id="photo-preview" src="<?= e(photo_url($tenantId, $tenant['photo'])) ?>" alt="My profile picture">
            <form method="post" enctype="multipart/form-data">
                <?= csrf_field() ?><input type="hidden" name="action" value="save_photo">
                <input class="form-control" name="photo" type="file" accept=".jpg,.jpeg,.png" required
                       data-preview="photo-preview" data-max-size="<?= PHOTO_MAX_SIZE ?>" aria-label="Choose a profile picture">
                <div class="form-text mb-3">JPG or PNG, up to 2 MB. Check the preview, then save.</div>
                <button class="btn btn-primary"><i data-lucide="upload"></i>Save picture</button>
            </form>
            <?php if ($tenant['photo']): ?>
                <form method="post" class="mt-2" data-confirm="Remove your profile picture?">
                    <?= csrf_field() ?><input type="hidden" name="action" value="remove_photo">
                    <button class="btn btn-sm btn-light">Remove picture</button>
                </form>
            <?php endif; ?>
        </section>
    </div>
    <div class="col-lg-8">
        <section class="panel h-100 mb-0">
            <div class="panel-head"><h2>My information</h2><?= status_badge($tenant['status']) ?></div>
            <dl class="details">
                <dt>Full name</dt><dd><?= e($tenant['complete_name']) ?></dd>
                <dt>Tenant ID</dt><dd><?= tenant_code($tenantId) ?></dd>
                <dt>Username</dt><dd><?= e($user['username']) ?></dd>
                <dt>Mobile number</dt><dd><?= e(show_phone($tenant['phone'])) ?></dd>
                <dt>Email address</dt><dd><?= e($tenant['email'] ?? '—') ?></dd>
                <dt>Floor</dt><dd><?= e($tenant['floor_name'] ?? '—') ?></dd>
                <dt>Room</dt><dd><?= e($tenant['room_id'] ?? '—') ?></dd>
                <dt>Bed</dt><dd><?= e($tenant['bed_id'] ?? '—') ?></dd>
                <dt>Move-in date</dt><dd><?= show_date($tenant['moved_in_on']) ?></dd>
                <?php foreach ($contacts as $contact): ?>
                    <dt>Emergency</dt><dd><?= e($contact['full_name']) ?> (<?= e($contact['relationship']) ?>), <?= e(show_phone($contact['phone'])) ?></dd>
                <?php endforeach; ?>
            </dl>
            <p class="muted small mt-3 mb-0">To correct any of these details, contact the administrator or caretaker.</p>
        </section>
    </div>
</div>

<section class="panel">
    <div class="panel-head">
        <div><h2>Dormitory ID</h2><span class="muted">Made from your official records.</span></div>
        <?php if (!$idProblem): ?>
            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#idModal"><i data-lucide="id-card"></i>Preview ID</button>
            <a class="btn btn-outline-primary" href="my_id_file.php?type=pdf"><i data-lucide="download"></i>Download as PDF</a>
            <a class="btn btn-outline-primary" href="my_id_file.php?type=jpg"><i data-lucide="download"></i>Download as JPG</a>
            <a class="btn btn-outline-primary" href="my_id_file.php?type=print" target="_blank"><i data-lucide="printer"></i>Print ID</a>
        <?php endif; ?>
    </div>
    <?php if ($idProblem): ?><p class="mb-0"><?= e($idProblem) ?></p><?php else: ?>
        <p class="muted small mb-0">When printing, choose “Actual size” or 100% so the card comes out at 85.60 × 53.98 mm.</p>
    <?php endif; ?>
</section>
<?php if (!$idProblem): ?>
<div class="modal fade" id="idModal" tabindex="-1" aria-labelledby="idTitle" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header"><h2 id="idTitle">My Dormitory ID</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
            <div class="modal-body text-center">
                <img class="id-preview" src="my_id_file.php" loading="lazy" alt="Dormitory ID of <?= e($tenant['complete_name']) ?>">
            </div>
        </div>
    </div>
</div>
<?php endif; endif; ?>

<section class="panel" style="max-width: 520px">
    <?php if (!$tenantId || $firstTime): ?>
        <dl class="details mb-4">
            <dt>Name</dt><dd><?= e($user['full_name']) ?></dd>
            <dt>Username</dt><dd><?= e($user['username']) ?></dd>
            <dt>Role</dt><dd><?= ROLE_NAMES[$user['role']] ?></dd>
        </dl>
    <?php endif; ?>
    <h2 class="mb-3">Change password</h2>
    <?php if ($error): ?><div class="alert alert-danger" role="alert"><?= e($error) ?></div><?php endif; ?>
    <form method="post">
        <?= csrf_field() ?>
        <label class="form-label" for="current">Current password</label>
        <input class="form-control mb-3" id="current" name="current_password" type="password" autocomplete="current-password" required>
        <label class="form-label" for="new">New password</label>
        <input class="form-control mb-3" id="new" name="new_password" type="password" minlength="8" autocomplete="new-password" required>
        <label class="form-label" for="confirm">Repeat new password</label>
        <input class="form-control mb-4" id="confirm" name="confirm_password" type="password" minlength="8" autocomplete="new-password" required>
        <button class="btn btn-primary" type="submit">Change password</button>
    </form>
</section>
<?php require 'includes/footer.php'; ?>
