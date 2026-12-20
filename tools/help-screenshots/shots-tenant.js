/**
 * Screenshots of the tenant manual. Targets are in the same order as the notes
 * in includes/help/tenant_topics.php.
 */
const field = id => [`label[for="${id}"]`, '#' + id];
const info = (...names) => names.flatMap(name => [`dt:text-is("${name}")`, `dt:text-is("${name}") + dd`]);

module.exports = async function ({ page, shot, go, submit, login, query, files, staff, drawOn }) {
    // The office prepares a temporary password and a reminder first
    const newLogin = await staff(async office => {
        await office.go('tenant.php?id=3');
        await office.submit('button:has-text("Reset password")');
        await office.page.waitForSelector('#credentialsModal.show');
        const details = await office.page.$$eval('#new-username, #new-password', list => list.map(item => item.textContent));
        await office.go('due.php');
        await office.submit('tr:has-text("Maria Isabel Dela Cruz") button:has-text("Remind")');
        return details;
    });

    // ------------------------------------------------------------ First login (sample tenant Alyssa)
    await go('login.php');
    await page.fill('#username', newLogin[0]);
    await page.fill('#password', newLogin[1]);
    await shot('account/login', { clip: '.login-card', modal: true, targets: [field('username'), field('password'), 'button:text-is("Log in")', '.login-card p'] });
    await submit('button:text-is("Log in")');
    await page.fill('#current', newLogin[1]);
    for (const id of ['new', 'confirm']) await page.fill('#' + id, 'My-own-password-1');
    await shot('account/first-password', { clip: '.content .panel', targets: [field('current'), [field('new'), field('confirm')].flat(), 'button:text-is("Change password")'] });
    await submit('button:text-is("Change password")');
    await shot('account/first-result', { clip: { full: 470 }, targets: ['.alert-success', '.sidebar nav:not(.help-nav)'] });

    // ------------------------------------------------------------ Dashboard (sample tenant Maria)
    await login('mdelacruz1000', 'Tenant@123');
    await go('my_home.php');
    const card = name => `.stat:has-text("${name}")`;
    await shot('dashboard/overview', { clip: ['.content > div >> nth=0', '.stats'], targets: ['.alert-danger', card('My bed'), card('Balance'), card('Next due date')] });
    await shot('dashboard/reminders', { clip: { main: 640 }, printWidth: 1240, targets: ['.bell', 'button:text-is("Mark as read")', '#reminders .d-flex.py-2'] });

    // ------------------------------------------------------------ Bills and payments
    await go('my_payments.php');
    const bill = n => `.panel >> nth=0 >> tbody tr:nth-child(1) td:nth-child(${n})`;
    await shot('rental-history/bills', { clip: '.panel >> nth=0', targets: [2, 3, 4, 5].map(bill).concat('.panel >> nth=0 >> tbody tr:nth-child(1) .status-badge') });
    const paid = n => `.panel >> nth=1 >> tbody tr:nth-child(1) td:nth-child(${n})`;
    await shot('rental-history/payments', { size: [1440, 1300], clip: '.panel >> nth=1', targets: [paid(1), paid(2), paid(3), '.panel >> nth=1 >> tbody tr:nth-child(1) a'] });

    // ------------------------------------------------------------ Receipts
    await go('my_receipts.php');
    await shot('receipts/list', { clip: '.panel', printWidth: 1300, targets: ['tbody tr:nth-child(1) td:nth-child(1)', 'tbody tr:nth-child(1) a:text-is("View")', 'tbody tr:nth-child(1) a:text-is("Download")'] });
    const receipt = await page.getAttribute('tbody tr:nth-child(1) a', 'href');
    // The receipt is a picture, so the places to mark are given as numbers (in a 900 x 640 drawing)
    await go(receipt, { picture: true });
    await drawOn('receipts/file', [[570, 84, 288, 28], [288, 148, 322, 70], [284, 320, 342, 28], [700, 432, 156, 38]],
        [[44, 46, 442, 64], [668, 46, 190, 32], [44, 148, 200, 244], [284, 234, 256, 30], [284, 278, 132, 28], [284, 364, 60, 28], [44, 438, 176, 64], [690, 474, 168, 28], [44, 552, 362, 48], [546, 534, 310, 54]],
        [[290, 178, 564, 0], [290, 221, 564, 0], [290, 264, 564, 0], [290, 307, 564, 0], [290, 350, 564, 0], [290, 393, 564, 0], [48, 126, 806, 0], [48, 421, 806, 0]]);

    // ------------------------------------------------------------ My account
    await go('account.php');
    await shot('account/information', { clip: '.panel:has-text("My information")', targets: [info('Full name', 'Tenant ID'), info('Username'), info('Mobile number', 'Email address'), info('Floor', 'Room', 'Bed'), info('Emergency')] });
    const photo = '.panel:has(#photo-preview)';
    await page.setInputFiles('[name=photo]', files.photo);
    await page.waitForFunction(() => document.querySelector('#photo-preview').src.startsWith('blob:') && document.querySelector('#photo-preview').complete);
    await shot('account/profile-picture', { clip: photo, targets: ['[name=photo]', '#photo-preview', 'button:has-text("Save picture")'] });
    await submit('button:has-text("Save picture")');
    await shot('account/profile-picture-result', { clip: ['.alert', photo], keepWidth: photo, targets: ['.alert', '#photo-preview', 'button:text-is("Remove picture")'] });

    const button = name => `.panel-head .btn:has-text("${name}")`;
    await shot('dormitory-id/buttons', { size: [1440, 1100], clip: '.panel:has(h2:text-is("Dormitory ID"))', targets: ['Preview ID', 'Download as PDF', 'Download as JPG', 'Print ID'].map(button) });
    await page.click(button('Preview ID'));
    await page.waitForSelector('#idModal.show');
    await page.waitForFunction(() => { const image = document.querySelector('.id-preview'); return image.complete && image.naturalWidth > 0; });
    await shot('dormitory-id/preview', { clip: '.modal.show .modal-content', modal: true, inside: '.id-preview',
        words: [[0.045, 0.06, 0.92, 0.13], [0, 0.235, 1, 0.125], [0, 0.955, 1, 0.045], [0.047, 0.415, 0.248, 0.482], [0.333, 0.415, 0.625, 0.5]],
        targets: [{ part: '.id-preview', area: [0.047, 0.415, 0.248, 0.482] }, { part: '.id-preview', area: [0.333, 0.415, 0.625, 0.5] }, '.modal.show .btn-close'] });

    await go('account.php');
    for (const id of ['current', 'new', 'confirm']) await page.fill('#' + id, 'sample-password');
    await shot('account/change-password', { size: [1440, 1300], clip: '.panel:has(#current)', targets: [field('current'), field('new'), field('confirm'), 'button:text-is("Change password")'] });
    await page.click('.user-menu button');
    await page.waitForSelector('.user-menu .dropdown-menu.show');
    await shot('account/log-out', { clip: { within: ['.user-menu', '.dropdown-menu.show', '.help-nav a'], width: 269, keepHeight: true }, targets: ['.user-menu > button', '.dropdown-menu.show button:text-is("Log out")'] });

    // ------------------------------------------------------------ Statuses (sample tenant Katrina paid in part)
    await login('kbautista1052', 'Tenant@123');
    await go('my_payments.php');
    const badge = name => `.status-badge:text-is("${name}") >> nth=0`;
    await shot('rental-history/statuses', { clip: '.panel >> nth=0', targets: [badge('Overdue'), badge('Partially paid'), badge('Paid')] });
};
