/**
 * Makes the PDF manuals from the Help & User Manual.
 *
 *   node make-pdf.js             all four manuals
 *   node make-pdf.js tenant      one manual (admin, caretaker, tenant, or complete)
 *
 * The words come from includes/help/ and the pictures from docs/manuals/images/
 * or assets/help/, so the PDFs always say the same as the website.
 */
const { execFileSync } = require('child_process');
const fs = require('fs'), path = require('path'), os = require('os');
const { pathToFileURL } = require('url');
const { chromium } = require('../help-screenshots/node_modules/playwright');

const PHP = process.env.DORM_PHP || 'C:/xampp/php/php.exe';
const OUTPUT = path.resolve(__dirname, '../../docs/manuals');
const MANUALS = {
    admin: { file: 'DormiBase_Administrator_User_Manual.pdf', roles: ['admin'] },
    caretaker: { file: 'DormiBase_Caretaker_User_Manual.pdf', roles: ['caretaker'] },
    tenant: { file: 'DormiBase_Tenant_User_Manual.pdf', roles: ['tenant'] },
    complete: { file: 'DormiBase_Complete_User_Manual.pdf', roles: ['admin', 'caretaker', 'tenant'] },
};

(async () => {
    const chosen = process.argv[2] ? [process.argv[2]] : Object.keys(MANUALS);
    const folder = fs.mkdtempSync(path.join(os.tmpdir(), 'dormibase-pdf-'));
    const browser = await chromium.launch().catch(() => chromium.launch({ channel: 'chrome' }));
    let failed = false;
    fs.mkdirSync(OUTPUT, { recursive: true });
    try {
        for (const name of chosen) {
            const { file, roles } = MANUALS[name];
            const html = path.join(folder, name + '.html');
            fs.writeFileSync(html, execFileSync(PHP, [path.join(__dirname, 'manual.php'), ...roles], { maxBuffer: 1e8 }));
            const page = await browser.newPage();
            await page.goto(pathToFileURL(html).href);
            const report = await page.evaluate(() => window.ready);
            report.problems.forEach(problem => console.log('   PROBLEM ' + problem));
            failed ||= report.problems.length > 0;
            await page.pdf({ path: path.join(OUTPUT, file), preferCSSPageSize: true, printBackground: true, outline: true, tagged: true });
            await page.close();
            console.log(`${file}: ${report.pages} pages, ${(fs.statSync(path.join(OUTPUT, file)).size / 1e6).toFixed(1)} MB`);
        }
    } finally {
        await browser.close();
        fs.rmSync(folder, { recursive: true });
    }
    process.exit(failed ? 1 : 0);
})();
