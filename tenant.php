<?php
/** One tenant's complete record: profile, contacts, bed, bills, payments, and stays. */
require 'includes/init.php';
require 'includes/stays.php';
require 'includes/accounts.php';
require_role('admin', 'caretaker');

$tenantId = (int) ($_GET['id'] ?? 0);
$tenant   = fetch_one('SELECT * FROM v_tenants WHERE tenant_id = ?', [$tenantId]);
if (!$tenant) {
    flash('danger', 'Tenant not found.');
    redirect('tenants.php');
}
$isActive = $tenant['status'] === 'Active';

// ---------------------------------------------------------------------
// Actions (each form on this page sends an "action" name)
// ---------------------------------------------------------------------
if (form_submitted()) {
    $action = post_text('action');

    try {
        if ($action === 'save_contact') {
            $contact = [post_text('full_name', 120), post_text('relationship', 40), post_text('phone', 20)];
            $contact[2] = clean_mobile($contact[2]) ?? $contact[2];
            if ($contact[0] === '' || $contact[1] === '' || !is_valid_phone($contact[2])) {
                flash('danger', 'Complete the contact name, relationship, and a valid phone number.');
            } elseif ($contactId = post_int('contact_id')) {
                query('UPDATE emergency_contacts SET full_name = ?, relationship = ?, phone = ?
                       WHERE contact_id = ? AND tenant_id = ?', [...$contact, $contactId, $tenantId]);
                flash('success', 'Emergency contact updated.');
            } else {
                query('INSERT INTO emergency_contacts (full_name, relationship, phone, tenant_id) VALUES (?, ?, ?, ?)',
                      [...$contact, $tenantId]);
                flash('success', 'Emergency contact added.');
            }

        } elseif ($action === 'delete_contact') {
            if (fetch_value('SELECT COUNT(*) FROM emergency_contacts WHERE tenant_id = ?', [$tenantId]) < 2) {
                flash('danger', 'A tenant must have at least one emergency contact.');
            } else {
                query('DELETE FROM emergency_contacts WHERE contact_id = ? AND tenant_id = ?', [post_int('contact_id'), $tenantId]);
                flash('success', 'Emergency contact removed.');
            }

        } elseif ($action === 'assign_bed' && !$isActive) {
            [$stay, $error] = read_stay_form();
            if ($error) {
                flash('danger', $error);
            } else {
                db()->beginTransaction();
                start_stay($tenantId, $stay);
                query('UPDATE users SET is_active = 1 WHERE tenant_id = ?', [$tenantId]);
                query('UPDATE tenants SET id_issued_on = NULL WHERE tenant_id = ?', [$tenantId]);
                db()->commit();
                generate_bills();
                flash('success', 'Tenant assigned to bed ' . $stay['bed_id'] . '.');
            }

        } elseif ($action === 'change_terms' && $isActive) {
            $rent   = post_money('monthly_rent');
            $dueDay = post_int('due_day');
            if ($rent === null || $dueDay < 1 || $dueDay > 31) {
                flash('danger', 'Enter a valid rent and a due day from 1 to 31.');
            } else {
                query('UPDATE bed_assignments SET monthly_rent = ?, due_day = ? WHERE assignment_id = ?',
                      [$rent, $dueDay, $tenant['assignment_id']]);
                flash('success', 'Rent terms updated. They apply to the next bills; existing bills stay the same.');
            }

        } elseif ($action === 'transfer' && $isActive) {
            $bed  = post_text('bed_id', 10);
            $rent = post_money('monthly_rent');
            if ($rent === null || !fetch_value("SELECT 1 FROM v_beds WHERE bed_id = ? AND status = 'Available'", [$bed])) {
                flash('danger', 'Choose an available bed and enter a valid rent.');
            } else {
                // End the old stay and start the new one together
                db()->beginTransaction();
                query('UPDATE bed_assignments SET end_date = CURDATE() WHERE assignment_id = ?', [$tenant['assignment_id']]);
                query("INSERT INTO bed_assignments (tenant_id, bed_id, start_date, moved_in_on, monthly_rent, due_day, billing_start)
                       SELECT tenant_id, ?, CURDATE(), moved_in_on, ?, due_day,
                              GREATEST(billing_start, CAST(DATE_FORMAT(CURDATE(), '%Y-%m-01') AS DATE))
                       FROM bed_assignments WHERE assignment_id = ?", [$bed, $rent, $tenant['assignment_id']]);
                query('UPDATE tenants SET id_issued_on = NULL WHERE tenant_id = ?', [$tenantId]); // the ID shows the bed
                db()->commit();
                flash('success', 'Tenant moved from ' . $tenant['bed_id'] . ' to ' . $bed . '.');
            }

        } elseif ($action === 'move_out' && $isActive) {
            $endDate = post_text('end_date', 10);
            if (!is_valid_date($endDate) || $endDate < $tenant['start_date'] || $endDate > date('Y-m-d')) {
                flash('danger', 'The move-out date must be between the move-in date and today.');
            } else {
                db()->beginTransaction();
                query('UPDATE bed_assignments SET end_date = ? WHERE assignment_id = ?', [$endDate, $tenant['assignment_id']]);
                // Remove bills for the months after the move-out, unless something was already paid
                query('DELETE FROM bills WHERE tenant_id = ? AND billing_month > ?
                       AND NOT EXISTS (SELECT 1 FROM payments p WHERE p.bill_id = bills.bill_id)', [$tenantId, $endDate]);
                query('UPDATE tenants SET id_issued_on = NULL WHERE tenant_id = ?', [$tenantId]);
                if (post_int('disable_login') === 1) {
                    query('UPDATE users SET is_active = 0 WHERE tenant_id = ?', [$tenantId]);
                }
                db()->commit();
                flash('success', $tenant['full_name'] . ' has moved out. Bed ' . $tenant['bed_id'] . ' is now available.');
            }

        } elseif ($action === 'new_password') {
            // Works only on this tenant's own login, so caretakers can never reach a staff account
            $userId = fetch_value("SELECT user_id FROM users WHERE tenant_id = ? AND role = 'tenant'", [$tenantId])
                   ?: create_tenant_login($tenantId);
            show_login_next($userId);
        }
    } catch (PDOException $exception) {
        if (db()->inTransaction()) {
            db()->rollBack();
        }
        if ($exception->getCode() !== '23000') {
            throw $exception;
        }
        flash('danger', 'That bed was just taken. Please choose another one.');
    }
    redirect('tenant.php?id=' . $tenantId);
}

// ---------------------------------------------------------------------
// Information shown on the page
// ---------------------------------------------------------------------
$contacts = fetch_all('SELECT * FROM emergency_contacts WHERE tenant_id = ? ORDER BY contact_id', [$tenantId]);
$stays    = fetch_all('SELECT * FROM bed_assignments WHERE tenant_id = ? ORDER BY assignment_id DESC', [$tenantId]);
$login    = fetch_one('SELECT * FROM users WHERE tenant_id = ?', [$tenantId]);
$bills    = fetch_all('SELECT * FROM v_bills WHERE tenant_id = ? ORDER BY billing_month DESC', [$tenantId]);
$balance  = array_sum(array_column($bills, 'balance')); // all bills minus all valid payments
$payments = fetch_all('SELECT * FROM v_payments WHERE tenant_id = ? ORDER BY payment_date DESC, payment_id DESC', [$tenantId]);
$newLogin = new_login_to_show();

$pageTitle  = $tenant['full_name'];
$activePage = 'tenants.php';
require 'includes/header.php';
?>
<div class="actions mb-3">
    <a class="btn btn-light me-auto" href="tenants.php"><i data-lucide="arrow-left"></i>All tenants</a>
    <a class="btn btn-outline-primary" href="tenant_form.php?id=<?= $tenantId ?>"><i data-lucide="pencil"></i>Edit information</a>
    <?php if ($isActive): ?>
        <button class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#transferModal"><i data-lucide="arrow-left-right"></i>Transfer bed</button>
        <button class="btn btn-outline-danger" data-bs-toggle="modal" data-bs-target="#moveOutModal"><i data-lucide="log-out"></i>Move out</button>
    <?php else: ?>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#assignModal"><i data-lucide="bed"></i>Assign bed</button>
    <?php endif; ?>
</div>

<div class="row g-3 mb-3">
    <div class="col-lg-4">
        <section class="panel h-100 mb-0">
            <div class="d-flex align-items-center gap-3 mb-3">
                <img class="photo" src="<?= e(photo_url($tenantId, $tenant['photo'])) ?>" alt="Profile picture">
                <div><strong><?= e($tenant['complete_name']) ?></strong><br><span class="muted"><?= tenant_code($tenantId) ?></span>
                    <?= status_badge($tenant['status']) ?></div>
            </div>
            <dl class="details">
                <dt>Mobile</dt><dd><?= e(show_phone($tenant['phone'])) ?></dd>
                <dt>Email</dt><dd><?= e($tenant['email'] ?? '—') ?></dd>
                <dt>School / work</dt><dd><?= e($tenant['occupation'] ?? '—') ?></dd>
                <dt>Address</dt><dd><?= e($tenant['home_address'] ?? '—') ?></dd>
                <dt>Username</dt><dd><?= e($login['username'] ?? 'None') ?><?= $login && !$login['is_active'] ? ' (disabled)' : '' ?></dd>
            </dl>
            <form method="post" class="mt-3" data-confirm="Create a new temporary password? The old one will stop working.">
                <?= csrf_field() ?><input type="hidden" name="action" value="new_password">
                <button class="btn btn-sm btn-light"><i data-lucide="key-round"></i><?= $login ? 'Reset password' : 'Create login' ?></button>
            </form>
        </section>
    </div>
    <div class="col-lg-4">
        <section class="panel h-100 mb-0">
            <div class="panel-head">
                <h2>Bed and rent</h2>
                <?php if ($isActive): ?>
                    <button class="btn btn-sm btn-light" data-bs-toggle="modal" data-bs-target="#termsModal">Change</button>
                <?php endif; ?>
            </div>
            <dl class="details">
                <?php if ($isActive): ?>
                    <dt>Bed</dt><dd><a href="room.php?id=<?= e($tenant['room_id']) ?>"><?= e($tenant['bed_id']) ?></a></dd>
                    <dt>Moved in</dt><dd><?= show_date($tenant['moved_in_on']) ?></dd>
                    <dt>Monthly rent</dt><dd><?= peso($tenant['monthly_rent']) ?></dd>
                    <dt>Due day</dt><dd>Day <?= $tenant['due_day'] ?> of every month</dd>
                <?php else: ?>
                    <dt>Bed</dt><dd>None</dd>
                <?php endif; ?>
                <dt>Balance</dt><dd><strong><?= peso($balance) ?></strong></dd>
            </dl>
        </section>
    </div>
    <div class="col-lg-4">
        <section class="panel h-100 mb-0">
            <div class="panel-head">
                <h2>Emergency contacts</h2>
                <button class="btn btn-sm btn-light" data-bs-toggle="modal" data-bs-target="#contactModal" data-fill-contact_id="">Add</button>
            </div>
            <?php foreach ($contacts as $contact): ?>
                <div class="d-flex align-items-start gap-1 mb-3">
                    <div class="me-auto"><strong><?= e($contact['full_name']) ?></strong> (<?= e($contact['relationship']) ?>)<br><?= e(show_phone($contact['phone'])) ?></div>
                    <button class="btn btn-sm btn-light" aria-label="Edit contact" data-bs-toggle="modal" data-bs-target="#contactModal"
                            data-fill-contact_id="<?= $contact['contact_id'] ?>" data-fill-full_name="<?= e($contact['full_name']) ?>"
                            data-fill-relationship="<?= e($contact['relationship']) ?>" data-fill-phone="<?= e($contact['phone']) ?>"><i data-lucide="pencil"></i></button>
                    <?php if (count($contacts) > 1): ?>
                        <form method="post" data-confirm="Remove this emergency contact?">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="delete_contact">
                            <input type="hidden" name="contact_id" value="<?= $contact['contact_id'] ?>">
                            <button class="btn btn-sm btn-light" aria-label="Remove contact"><i data-lucide="trash-2"></i></button>
                        </form>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </section>
    </div>
</div>

<section class="panel">
    <h2 class="mb-3">Monthly bills</h2>
    <table class="table data-table">
        <thead><tr><th>Month</th><th>Bed</th><th>Due date</th><th class="num">Rent</th><th class="num">Balance</th><th>Status</th><th class="no-sort">Action</th></tr></thead>
        <tbody>
        <?php foreach ($bills as $bill): ?>
            <tr>
                <td class="nowrap" data-order="<?= $bill['billing_month'] ?>"><?= show_month($bill['billing_month']) ?></td>
                <td class="nowrap"><?= e($bill['bed_id']) ?></td>
                <td class="nowrap" data-order="<?= $bill['due_date'] ?>"><?= show_date($bill['due_date']) ?></td>
                <td class="num"><?= peso($bill['amount']) ?></td>
                <td class="num"><?= peso($bill['balance']) ?></td>
                <td><?= bill_badge($bill) ?></td>
                <td><?php if ($bill['balance'] > 0): ?>
                    <button class="btn btn-sm btn-outline-primary text-nowrap" data-bs-toggle="modal" data-bs-target="#paymentModal"
                            data-fill-bill_id="<?= $bill['bill_id'] ?>" data-fill-amount="<?= $bill['balance'] ?>"
                            data-fill-label="<?= e($tenant['full_name'] . ' – ' . show_month($bill['billing_month'])) ?>">Record payment</button>
                <?php endif; ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</section>

<section class="panel">
    <h2 class="mb-3">Payment history</h2>
    <table class="table data-table" data-empty="No payments recorded yet.">
        <thead><tr><th>Date</th><th>Cash Invoice No.</th><th>For</th><th class="num">Amount</th><th>Method</th><th>Recorded by</th><th class="no-sort">Receipt</th></tr></thead>
        <tbody>
        <?php foreach ($payments as $payment): ?>
            <tr class="<?= $payment['voided_at'] ? 'voided' : '' ?>">
                <td class="nowrap" data-order="<?= $payment['payment_date'] ?>"><?= show_date($payment['payment_date']) ?></td>
                <td><?= e($payment['cash_invoice_no']) ?></td>
                <td class="nowrap"><?= show_month($payment['billing_month']) ?></td>
                <td class="num"><?= peso($payment['amount']) ?></td>
                <td><?= e($payment['method']) ?></td>
                <td><?= e($payment['recorded_by_name']) ?></td>
                <td class="keep"><?php if ($payment['voided_at']): ?>Voided
                    <?php elseif ($payment['receipt_id']): ?><a href="receipt_file.php?id=<?= $payment['receipt_id'] ?>" target="_blank">View</a>
                    <?php else: ?><button class="btn btn-sm btn-light" data-bs-toggle="modal" data-bs-target="#receiptModal"
                        data-fill-payment_id="<?= $payment['payment_id'] ?>"
                        data-fill-label="<?= e($tenant['full_name'] . ' – ' . peso($payment['amount'])) ?>">Upload</button><?php endif; ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</section>

<section class="panel">
    <h2 class="mb-3">Stay history</h2>
    <div class="table-responsive">
        <table class="table">
            <thead><tr><th>Bed</th><th>From</th><th>To</th><th class="num">Monthly rent</th></tr></thead>
            <tbody>
            <?php foreach ($stays as $stay): ?>
                <tr><td class="nowrap"><?= e($stay['bed_id']) ?></td><td class="nowrap"><?= show_date($stay['start_date']) ?></td>
                    <td class="nowrap"><?= $stay['end_date'] ? show_date($stay['end_date']) : 'Present' ?></td>
                    <td class="num"><?= peso($stay['monthly_rent']) ?></td></tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<?php
/** Opening and closing parts of this page's small windows. */
function modal_start(string $id, string $title, string $action): void
{
    echo '<div class="modal fade" id="' . $id . '" tabindex="-1" aria-labelledby="' . $id . 'Title" aria-hidden="true">
          <div class="modal-dialog"><form class="modal-content" method="post">
          <div class="modal-header"><h2 id="' . $id . 'Title">' . $title . '</h2>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
          <div class="modal-body">' . csrf_field() . '<input type="hidden" name="action" value="' . $action . '">';
}
function modal_end(string $button, string $class = 'btn-primary'): void
{
    echo '</div><div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn ' . $class . '">' . $button . '</button></div></form></div></div>';
}

modal_start('contactModal', 'Emergency contact', 'save_contact'); ?>
    <input type="hidden" name="contact_id">
    <label class="form-label" for="cName">Full name</label>
    <input class="form-control mb-3" id="cName" name="full_name" maxlength="120" required>
    <label class="form-label" for="cRelation">Relationship</label>
    <input class="form-control mb-3" id="cRelation" name="relationship" maxlength="40" required>
    <label class="form-label" for="cPhone">Phone</label>
    <input class="form-control" id="cPhone" name="phone" type="tel" maxlength="20" required>
<?php modal_end('Save contact');

if ($isActive) {
    modal_start('termsModal', 'Change rent terms', 'change_terms'); ?>
        <label class="form-label" for="tRent">Monthly rent (₱)</label>
        <input class="form-control mb-3" id="tRent" name="monthly_rent" type="number" min="0" step="0.01" value="<?= $tenant['monthly_rent'] ?>" required>
        <label class="form-label" for="tDue">Rent due every (day)</label>
        <input class="form-control" id="tDue" name="due_day" type="number" min="1" max="31" value="<?= $tenant['due_day'] ?>" required>
        <div class="form-text">Applies to the next bills. Bills that already exist are not changed.</div>
    <?php modal_end('Save terms');

    modal_start('transferModal', 'Transfer to another bed', 'transfer'); ?>
        <p>Current bed: <strong><?= e($tenant['bed_id']) ?></strong>. The transfer takes effect today.</p>
        <label class="form-label">New bed</label><?= bed_select() ?>
        <label class="form-label mt-3" for="trRent">Monthly rent (₱)</label>
        <input class="form-control" id="trRent" name="monthly_rent" type="number" min="0" step="0.01" value="<?= $tenant['monthly_rent'] ?>" required>
    <?php modal_end('Transfer tenant');

    modal_start('moveOutModal', 'Move out tenant', 'move_out'); ?>
        <p>Bed <strong><?= e($tenant['bed_id']) ?></strong> will become available. The tenant's records are kept.</p>
        <?php if ($balance > 0): ?>
            <div class="alert alert-warning">This tenant still has a balance of <?= peso($balance) ?>.</div>
        <?php endif; ?>
        <label class="form-label" for="endDate">Move-out date</label>
        <input class="form-control" id="endDate" name="end_date" type="date" min="<?= $tenant['start_date'] ?>"
               max="<?= date('Y-m-d') ?>" value="<?= date('Y-m-d') ?>" required>
        <div class="form-check mt-3">
            <input class="form-check-input" type="checkbox" id="disableLogin" name="disable_login" value="1" checked>
            <label class="form-check-label" for="disableLogin">Disable the tenant's login. Its records are kept.</label>
        </div>
    <?php modal_end('Move out tenant', 'btn-danger');
} else {
    modal_start('assignModal', 'Assign bed', 'assign_bed');
    echo stay_fields();
    modal_end('Assign bed');
}
require 'includes/credentials_modal.php';
require 'includes/payment_modal.php';
require 'includes/receipt_modal.php';
require 'includes/footer.php';
