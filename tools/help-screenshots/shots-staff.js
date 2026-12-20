/**
 * Screenshots of the administrator and caretaker manuals. Targets are in the
 * same order as the notes in includes/help/staff_topics.php.
 */
const field = id => [`label[for="${id}"]`, '#' + id];
const bedField = scope => [`${scope} label:text-is("Bed")`, `${scope} [name=bed_id]`];
const menu = name => `.sidebar nav a:has-text("${name}")`;
const modalShot = targets => ({ clip: '.modal.show .modal-content', modal: true, targets });
const month = new Date().toLocaleDateString('en-CA').slice(0, 7);

module.exports = async function ({ role, page, shot, go, submit, openModal, login, query, files }) {
    const isAdmin = role === 'admin';
    const row = name => `tbody tr:has-text("${name}")`;
    const tenant = id => go('tenant.php?id=' + id);

    // ------------------------------------------------------------ Getting started
    await go('login.php');
    await page.fill('#username', role);
    await page.fill('#password', 'sample-password');
    await shot('dashboard/login', { clip: '.login-card', modal: true, targets: [field('username'), field('password'), 'button:text-is("Log in")'] });
    await login(role, isAdmin ? 'Admin@123' : 'Caretaker@123');
    await go('dashboard.php');
    await shot('dashboard/menu', { size: [1440, 778], clip: { full: 778, keepHeight: true }, targets: ['.sidebar nav:not(.help-nav)', '.topbar select', '.bell', '.help-nav a', '.user-menu button'] });
    const card = id => `.stat:has(#${id})`;
    await shot('dashboard/main-numbers', { printWidth: 1260, clip: '.stats:not(.stats-small)', targets: ['active_tenants', 'total_beds', 'available_beds', 'overdue_tenants'].map(card) });
    await shot('dashboard/small-numbers', { printWidth: 1260, clip: '.stats-small', targets: ['occupancy_rate', 'paid_tenants', 'due_soon_tenants', 'collections'].map(card) });
    await shot('dashboard/charts', { clip: { all: '.row:has(#floors) .panel' }, targets: ['.floor-row:nth-child(1) .floor-bar', { all: '.floor-row span:last-child' }, '.donut', '#rental-legend', 'p:has(#collected)'] });
    await shot('dashboard/due-list', { size: [1440, 1300], clip: '.panel:has(#due-rows)', targets: ['#due-rows tr:nth-child(1) a', '#due-rows tr:nth-child(1) .status-badge', '#due-rows tr:nth-child(1) button', 'a:text-is("View all")'] });

    // ------------------------------------------------------------ Register a tenant
    await go('tenants.php');
    await shot('tenants/list', { clip: { full: 560 }, targets: [menu('Tenants'), '.btn:has-text("Add tenant")', '.dt-search input', 'tbody tr:nth-child(2) .btn'] });
    await go('tenant_form.php');
    const values = { first_name: 'Bianca', middle_name: 'Torres', last_name: 'Alonzo', phone: '0900 555 0142', email: 'bianca.alonzo@example.com', occupation: 'Sample University', home_address: 'Sample address 239',
        contact_name: 'Ramon Alonzo', contact_relationship: 'Father', contact_phone: '0900 555 0143' };
    for (const [name, value] of Object.entries(values)) await page.fill('#' + name, value);
    const freeBed = query("SELECT bed_id FROM v_beds WHERE status='Available' ORDER BY bed_id LIMIT 1");
    await page.selectOption('[name=bed_id]', freeBed);
    await page.locator('h1').click();
    await shot('tenants/add-information', { size: [1440, 1100], clip: '.panel:has(#first_name)', targets: [[field('first_name'), field('middle_name'), field('last_name')].flat(), field('phone'), field('email'), [field('occupation'), field('home_address')].flat()] });
    await shot('tenants/add-bed-rent', { size: [1440, 1100], clip: ['.panel:has(#contact_name)', '.panel:has(#start_date)', 'button:text-is("Add tenant")'],
        targets: [[field('contact_name'), field('contact_phone')].flat(), bedField('.panel'), field('monthly_rent'), [field('start_date'), field('billing_start')].flat(), 'button:text-is("Add tenant")'] });
    await submit('button:text-is("Add tenant")');
    await page.waitForSelector('#credentialsModal.show');
    await shot('tenants/login-details', modalShot(['#new-username', '#new-password', '[data-copy]', '.modal-footer button:text-is("Done")']));
    await page.click('.modal.show button:text-is("Done")');
    await page.waitForSelector('#credentialsModal', { state: 'hidden' });

    // ------------------------------------------------------------ Tenant record
    const cards = { all: '.row > .col-lg-4 > .panel' };
    await tenant(5);
    await shot('tenants/reset-password', { clip: '.col-lg-4:nth-child(1) .panel', targets: ['.photo + div', ['dt:text-is("Username")', 'dt:text-is("Username") + dd'], 'button:has-text("Reset password")'] });
    await shot('tenants/record', { printWidth: 1320, clip: ['.content > .actions', cards], targets: ['a:has-text("All tenants")', 'a:has-text("Edit information")', '.col-lg-4:nth-child(1) .panel', '.col-lg-4:nth-child(2) .panel', '.col-lg-4:nth-child(3) .panel'] });
    await openModal('button:text-is("Change")');
    await shot('tenants/rent-terms', modalShot([field('tRent'), field('tDue'), 'button:text-is("Save terms")']));
    await go('tenant_form.php?id=5');
    await shot('tenants/edit', { clip: 'form:has(#first_name)', targets: [[field('first_name'), field('last_name'), field('home_address')].flat(), 'button:text-is("Save changes")', 'a:text-is("Cancel")'] });

    // ------------------------------------------------------------ Transfer
    await tenant(26);
    const bedRow = ['dt:text-is("Bed")', 'dt:text-is("Bed") + dd'];
    await shot('tenants/transfer-button', { printWidth: 1320, clip: ['.content > .actions', cards], targets: ['button:has-text("Transfer bed")', bedRow] });
    await openModal('button:has-text("Transfer bed")');
    const beds = query("SELECT bed_id FROM v_beds WHERE status='Available' AND floor_code='B' ORDER BY bed_id").split(/\s+/);
    await page.selectOption('.modal.show [name=bed_id]', beds[0]);
    await shot('tenants/transfer-form', modalShot([['.modal.show label:text-is("New bed")', '.modal.show [name=bed_id]'], field('trRent'), 'button:text-is("Transfer tenant")']));
    await submit('button:text-is("Transfer tenant")');
    await shot('tenants/transfer-result', { printWidth: 1320, clip: ['.alert', cards], targets: ['.alert', bedRow] });

    // ------------------------------------------------------------ Move out and return
    await tenant(31);
    await shot('tenants/move-out-button', { printWidth: 1320, clip: ['.content > .actions', cards], targets: [['dt:text-is("Balance")', 'dt:text-is("Balance") + dd'], 'button:has-text("Move out")'] });
    await openModal('button:has-text("Move out")');
    await shot('tenants/move-out-form', modalShot(['.modal.show .alert', field('endDate'), '.modal.show .form-check', 'button:text-is("Move out tenant")']));
    await submit('button:text-is("Move out tenant")');
    await go('tenants.php?show=moved-out');
    await shot('tenants/moved-out-list', { clip: '.panel', targets: ['.nav-link:text-is("Moved out")', 'tbody .btn'] });
    await tenant(31);
    await openModal('button:has-text("Assign bed")');
    await page.selectOption('.modal.show [name=bed_id]', beds[1]);
    await shot('tenants/assign-bed', modalShot([[...bedField('.modal.show'), field('monthly_rent')].flat(), [field('start_date'), field('due_day'), field('billing_start')].flat(), 'button:text-is("Assign bed"):not([data-bs-toggle])']));

    // ------------------------------------------------------------ Rooms
    await go('rooms.php');
    await shot('rooms/list', { clip: { main: 560 }, targets: ['.nav-link:text-is("With available beds")', { all: '.key' }, '.panel-head .muted', '.room-card:nth-child(2)'] });
    const partRoom = query("SELECT room_id FROM v_beds GROUP BY room_id HAVING SUM(status='Available') BETWEEN 1 AND 2 AND COUNT(*) = 4 ORDER BY room_id LIMIT 1");
    await go('room.php?id=' + partRoom);
    await shot('rooms/room', { size: [1440, 1100], clip: ['.panel >> nth=0', '.panel >> nth=1'], targets: [{ all: '.panel:nth-of-type(1) .status-badge' }, '.panel:nth-of-type(1) tbody a:not(.btn)', 'a:text-is("Add tenant")', 'h2:text-is("Room logbook")'] });
    if (isAdmin) {
        await shot('rooms/manage-room', { clip: '.panel >> nth=0', targets: ['form:has([name=monthly_rate])', 'button:has-text("Add bed")', 'button:text-is("Remove room")', 'button:text-is("Set maintenance")', 'button:text-is("Remove")'] });
        await go('rooms.php');
        await openModal('button:has-text("Add room")');
        await shot('rooms/add-room', modalShot([field('floor'), field('bedCount'), field('roomRate'), 'button[type=submit]:text-is("Add room")']));
    }

    // ------------------------------------------------------------ Payments
    await go('payments.php');
    await shot('payments/bills', { clip: { main: 520 }, targets: ['.nav-link:text-is("Monthly bills")', 'form:has([name=q])', 'select[name=month]', 'tbody tr:nth-child(1) button'] });
    const pay = async (name, amount, invoice, receipt) => {
        await openModal(`${row(name)} button:text-is("Record payment")`);
        if (amount) await page.fill('#payAmount', amount);
        await page.fill('#payInvoice', invoice);
        if (receipt) await page.setInputFiles('#payReceipt', receipt);
        await page.locator('.modal.show h2').click();
    };
    const nextInvoice = n => String(Number(query('SELECT MAX(cash_invoice_no) FROM payments')) + n).padStart(7, '0');
    const save = 'button:text-is("Save payment")';
    const unpaid = 'Maria Isabel Dela Cruz';
    await go('payments.php?q=Maria+Isabel+Dela+Cruz&month=' + month);
    await pay(unpaid, '', nextInvoice(1), files.receipt);
    await shot('payments/record-form', modalShot([field('payAmount'), field('payDate'), field('payMethod'), field('payInvoice'), field('payReceipt'), save]));
    await submit(save);
    const result = `${row(unpaid)}:has-text("${monthShort()}")`;
    await shot('payments/record-result', { clip: ['.alert', '.panel'], targets: ['.alert', `${result} td:nth-child(5)`, [`${result} td:nth-child(6)`, `${result} td:nth-child(7)`]] });
    await go('payments.php?q=Paulo+Hernandez&month=' + month);
    await pay('Paulo Hernandez', '2000', nextInvoice(1));
    await shot('payments/partial-form', modalShot(['.modal.show .muted >> nth=0', field('payAmount'), field('payInvoice'), save]));
    await submit(save);
    const part = `${row('Paulo Hernandez')}:has-text("Partially paid")`;
    await shot('payments/partial-result', { clip: '.panel', targets: [`${part} td:nth-child(5)`, `${part} td:nth-child(6)`, `${part} .status-badge:text-is("Partially paid")`, `${part} button:text-is("Record payment")`] });
    await pay('Paulo Hernandez', '1000', '0000616');
    await submit(save);
    await shot('payments/duplicate-invoice', { clip: ['.alert', '.panel'], targets: ['.alert'] });
    await go('payments.php?tab=history&q=0000616');
    await shot('payments/history-search', { clip: '.panel', targets: ['.nav-link:text-is("Payment history")', 'form:has([name=q])', 'a:text-is("Clear search")', 'tbody tr:nth-child(1) td:nth-child(2)', 'tbody a:text-is("View")'] });
    if (isAdmin) {
        await openModal('tbody button:text-is("Void")');
        await page.fill('#voidReason', 'Wrong amount entered');
        await shot('payments/void', modalShot(['.modal.show p strong', field('voidReason'), 'button:text-is("Void payment")']));
        await go('payments.php?q=Alyssa+Mae+Reyes');
        await openModal(`${row('Alyssa Mae Reyes')} button:text-is("Adjust")`);
        await page.fill('#newAmount', '2500');
        await page.fill('#adjustReason', 'Half-month stay');
        await shot('payments/adjust', modalShot([field('newAmount'), field('adjustReason'), 'button:text-is("Save amount")']));
    }

    // ------------------------------------------------------------ Receipts
    await go('receipts.php?tab=missing');
    await shot('receipts/missing', { clip: '.panel', targets: ['.nav-link:text-is("Payments without a receipt")', 'tbody tr:nth-child(1) button'] });
    await openModal('tbody tr:nth-child(1) button');
    await page.setInputFiles('#receiptFile', files.receipt);
    await shot('receipts/upload', modalShot(['.modal.show p strong', field('receiptFile'), 'button:text-is("Upload receipt")']));
    await go('receipts.php');
    const r = n => `tbody tr:nth-child(${n}) `; // one button per row, so the lines stay apart
    await shot('receipts/list', { clip: { main: 800 }, printWidth: 1420, targets: ['.dt-search input', [r(2) + 'a:text-is("View")', r(2) + 'a:text-is("Download")'], r(3) + 'button:text-is("Replace")', ...(isAdmin ? [r(4) + 'button:text-is("Delete")'] : [])] });

    // ------------------------------------------------------------ Due and reminders
    await go('due.php');
    await shot('due/list', { clip: { main: 620 }, targets: ['.stat:has-text("Overdue")', '.stat:has-text("Due soon")', 'tbody tr:nth-child(1) td:nth-child(4)', 'tbody tr:nth-child(2) td:nth-child(6) .status-badge >> nth=0', 'tbody tr:nth-child(2) button:text-is("Record payment")'] });
    await shot('due/remind', { clip: { within: '.panel', height: 420 }, targets: ['button:has-text("Remind all")', 'th:has-text("Last reminder")', 'tbody tr:nth-child(2) button:has-text("Remind")'] });
    await submit('tbody tr:nth-child(1) button:has-text("Remind")');
    await shot('due/remind-result', { clip: { within: ['.alert', '.panel'], height: 560 }, targets: ['.alert', 'tbody tr:nth-child(1) td:nth-child(7)'] });

    // ------------------------------------------------------------ Reports
    await go('reports.php?report=collection');
    await shot('reports/filters', { clip: ['.report-tabs', '#report-filters'], targets: ['.report-tabs', [field('f-month'), field('f-to')].flat(), [field('f-floor'), field('f-tenant')].flat(), field('f-status'), ['button:has-text("Apply")', 'a:text-is("Clear")']] });
    await shot('reports/summary', { printWidth: 1260, size: [1440, 1000], clip: ['#export', '.panel:has(canvas)'], targets: ['.panel-head:has(#export) > div', '#export', 'button:has-text("Print")', '.stats', '.panel:has(canvas)'] });
    await go('reports.php?report=outstanding');
    await shot('reports/table', { size: [1440, 1700], clip: '.panel:has(table)', targets: ['tbody tr:nth-child(1) a', 'tfoot tr', '.panel:has(table) > p'] });

    // ------------------------------------------------------------ Accounts
    if (isAdmin) {
        await go('users.php');
        const u = 'tbody tr:nth-child(3) ';
        await shot('accounts/list', { clip: { main: 480 }, targets: ['button:has-text("Add staff account")', '.dt-search input', u + 'button:text-is("Reset password")', u + 'button:text-is("Change username")', u + 'button:text-is("Disable")'] });
        await openModal('button:has-text("Add staff account")');
        await page.fill('#fullName', 'Lorna Sample');
        await page.fill('#newUsername', 'lorna');
        await shot('accounts/add-staff', modalShot([field('role'), field('fullName'), field('newUsername'), 'button:text-is("Create account")']));
        await go('users.php');
        await openModal(u + 'button:text-is("Change username")');
        await shot('accounts/change-username', modalShot(['.modal.show p strong', field('changeUsername'), 'button:text-is("Save username")']));
    }
    await go('account.php');
    for (const id of ['current', 'new', 'confirm']) await page.fill('#' + id, 'sample-password');
    await shot('account/change-password', { clip: '.content .panel', targets: ['.panel .details', field('current'), [field('new'), field('confirm')].flat(), 'button:text-is("Change password")'] });
    await page.click('.user-menu button');
    await page.waitForSelector('.user-menu .dropdown-menu.show');
    await shot('account/log-out', { clip: { within: ['.user-menu', '.dropdown-menu.show', '.help-nav a'], width: 269, keepHeight: true }, targets: ['.user-menu > button', '.dropdown-menu.show button:text-is("Log out")'] });
};

/** Short due date month as the table shows it, such as "Dec". */
function monthShort() {
    return new Date().toLocaleString('en-US', { month: 'short' }) + ' ';
}
