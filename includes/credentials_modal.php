<?php /** Shows a new username and temporary password once. The page must set $newLogin (see accounts.php). */
if ($newLogin): ?>
<div class="modal fade" id="credentialsModal" tabindex="-1" aria-labelledby="credentialsTitle" aria-hidden="true"
     data-bs-backdrop="static" data-open-now>
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header"><h2 id="credentialsTitle">Login details</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
            <div class="modal-body">
                <p>Give these to <strong><?= e($newLogin['full_name']) ?></strong>. The password is shown only once and
                    must be changed at the first login.</p>
                <dl class="details credentials">
                    <dt>Username</dt><dd id="new-username"><?= e($newLogin['username']) ?></dd>
                    <dt>Temporary password</dt><dd id="new-password"><?= e($newLogin['password']) ?></dd>
                </dl>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-primary" data-copy="<?= e(APP_NAME . " login\nUsername: " . $newLogin['username'] . "\nTemporary password: " . $newLogin['password']) ?>">
                    <i data-lucide="copy"></i><span>Copy Credentials</span></button>
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Done</button>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>
