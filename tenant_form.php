<?php
/** Add a tenant (no id) or edit a tenant's information (?id=5). */
require 'includes/init.php';
require 'includes/stays.php';
require 'includes/accounts.php';
require_role('admin', 'caretaker');

$tenantId = (int) ($_GET['id'] ?? 0);
$isNew    = $tenantId === 0;
$tenant   = $isNew ? [] : fetch_one('SELECT * FROM tenants WHERE tenant_id = ?', [$tenantId]);
if ($tenant === null) {
    flash('danger', 'Tenant not found.');
    redirect('tenants.php');
}

$error = null;
if (form_submitted()) {
    $tenant = [
        'first_name'   => post_text('first_name', 60),
        'middle_name'  => post_text('middle_name', 60),
        'last_name'    => post_text('last_name', 60),
        'phone'        => post_text('phone', 20),
        'email'        => post_text('email', 120),
        'home_address' => post_text('home_address'),
        'occupation'   => post_text('occupation', 100),
    ];
    $contact = [post_text('contact_name', 120), post_text('contact_relationship', 40), post_text('contact_phone', 20)];
    $mobile  = clean_mobile($tenant['phone']);

    // The username is made from the letters of the name and the mobile number
    if (letters_only($tenant['first_name']) === '' || letters_only($tenant['last_name']) === '') {
        $error = 'Enter the first and last name.';
    } elseif (!$mobile) {
        $error = 'Enter a valid Philippine mobile number, such as 0917 123 4567.';
    } elseif ($tenant['email'] !== '' && !filter_var($tenant['email'], FILTER_VALIDATE_EMAIL)) {
        $error = 'Enter a valid email address, or leave it blank.';
    } elseif ($isNew && ($contact[0] === '' || $contact[1] === '' || !is_valid_phone($contact[2]))) {
        $error = 'Complete the emergency contact details.';
    } elseif ($isNew) {
        [$stay, $error] = read_stay_form();
    }

    if (!$error) {
        $tenant['phone'] = $mobile; // always saved as 09XXXXXXXXX
        $contact[2]      = clean_mobile($contact[2]) ?? $contact[2];
        // Empty optional fields are stored as NULL
        $values = array_map(fn($value) => $value === '' ? null : $value, array_values($tenant));
        try {
            if ($isNew) {
                // Tenant, contact, bed, and login are saved together, or not at all
                db()->beginTransaction();
                query('INSERT INTO tenants (first_name, middle_name, last_name, phone, email, home_address, occupation)
                       VALUES (?, ?, ?, ?, ?, ?, ?)', $values);
                $tenantId = (int) db()->lastInsertId();
                query('INSERT INTO emergency_contacts (tenant_id, full_name, relationship, phone) VALUES (?, ?, ?, ?)',
                      [$tenantId, ...$contact]);
                start_stay($tenantId, $stay);
                $userId = create_tenant_login($tenantId);
                db()->commit();
                show_login_next($userId); // tenant.php opens the Login details window
                generate_bills();
                flash('success', 'Tenant added and assigned to bed ' . $stay['bed_id'] . '.');
            } else {
                $oldName = fetch_value('SELECT complete_name FROM v_tenants WHERE tenant_id = ?', [$tenantId]);
                query('UPDATE tenants SET first_name = ?, middle_name = ?, last_name = ?, phone = ?, email = ?, home_address = ?, occupation = ?
                       WHERE tenant_id = ?', [...$values, $tenantId]);
                if ($oldName !== fetch_value('SELECT complete_name FROM v_tenants WHERE tenant_id = ?', [$tenantId])) {
                    query('UPDATE tenants SET id_issued_on = NULL WHERE tenant_id = ?', [$tenantId]); // the ID shows the name
                }
                // Keep the name on the login the same. The username never changes by itself.
                query('UPDATE users SET full_name = ? WHERE tenant_id = ?',
                      [$tenant['first_name'] . ' ' . $tenant['last_name'], $tenantId]);
                flash('success', 'Tenant information updated.');
            }
            redirect('tenant.php?id=' . $tenantId);
        } catch (PDOException $exception) {
            if (db()->inTransaction()) {
                db()->rollBack();
            }
            if ($exception->getCode() !== '23000') { // 23000 = a database rule was broken
                throw $exception;
            }
            $error = 'That bed was just taken. Please choose another one.';
        }
    }
}

/** One labelled text input, to keep the form below short. */
function text_input(string $name, string $label, ?string $value, int $max, string $attributes = ''): void
{
    echo '<label class="form-label" for="' . $name . '">' . $label . '</label>
          <input class="form-control" id="' . $name . '" name="' . $name . '" value="' . e($value) . '" maxlength="' . $max . '" ' . $attributes . '>';
}

$pageTitle  = $isNew ? 'Add tenant' : 'Edit tenant';
$activePage = 'tenants.php';
require 'includes/header.php';
?>
<form method="post" style="max-width: 860px">
    <?= csrf_field() ?>
    <?php if ($error): ?><div class="alert alert-danger" role="alert"><?= e($error) ?></div><?php endif; ?>

    <section class="panel">
        <h2 class="mb-3">Tenant information</h2>
        <div class="row g-3">
            <div class="col-md-4"><?php text_input('first_name', 'First name', $tenant['first_name'] ?? '', 60, 'required') ?></div>
            <div class="col-md-4"><?php text_input('middle_name', 'Middle name (optional)', $tenant['middle_name'] ?? '', 60) ?></div>
            <div class="col-md-4"><?php text_input('last_name', 'Last name', $tenant['last_name'] ?? '', 60, 'required') ?></div>
            <div class="col-md-6"><?php text_input('phone', 'Mobile number', show_phone($tenant['phone'] ?? ''), 20, 'type="tel" placeholder="0917 123 4567" required') ?>
                <?php if ($isNew): ?><div class="form-text">Used to create the tenant's username.</div><?php endif; ?></div>
            <div class="col-md-6"><?php text_input('email', 'Email (optional)', $tenant['email'] ?? '', 120, 'type="email"') ?></div>
            <div class="col-md-6"><?php text_input('occupation', 'School or workplace (optional)', $tenant['occupation'] ?? '', 100) ?></div>
            <div class="col-md-6"><?php text_input('home_address', 'Home address (optional)', $tenant['home_address'] ?? '', 255) ?></div>
        </div>
    </section>

    <?php if ($isNew): ?>
        <section class="panel">
            <h2 class="mb-3">Emergency contact</h2>
            <div class="row g-3">
                <div class="col-md-5"><?php text_input('contact_name', 'Full name', post_text('contact_name'), 120, 'required') ?></div>
                <div class="col-md-3"><?php text_input('contact_relationship', 'Relationship', post_text('contact_relationship'), 40, 'required') ?></div>
                <div class="col-md-4"><?php text_input('contact_phone', 'Phone', post_text('contact_phone'), 20, 'type="tel" required') ?></div>
            </div>
        </section>
        <section class="panel">
            <h2 class="mb-3">Bed and rent</h2>
            <?= stay_fields() ?>
        </section>
    <?php endif; ?>

    <div class="actions">
        <button class="btn btn-primary" type="submit"><?= $isNew ? 'Add tenant' : 'Save changes' ?></button>
        <a class="btn btn-light" href="<?= $isNew ? 'tenants.php' : 'tenant.php?id=' . $tenantId ?>">Cancel</a>
    </div>
</form>
<?php require 'includes/footer.php'; ?>
