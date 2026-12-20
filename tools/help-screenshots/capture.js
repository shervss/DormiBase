/**
 * Takes and annotates every screenshot of the Help & User Manual.
 *
 *   npm install            (first time only)
 *   node capture.js                          all three roles
 *   node capture.js tenant                   one role
 *   node capture.js admin payments/void      one screenshot (the steps before it still run)
 *   node capture.js --print                  wide pictures again, in a narrower window, for the PDF manuals
 *
 * XAMPP's MySQL must be running. The real database is not used: see demo.js.
 */
const { chromium } = require('playwright');
const fs = require('fs'), path = require('path');
const demo = require('./demo');
const { annotate, findObstacles } = require('./annotate');

const FOLDERS = { admin: 'administrator', caretaker: 'caretaker', tenant: 'tenant' };
const PRINT = process.argv.includes('--print');
const PRINT_WIDTH = 1100;  // a narrower window keeps the words readable on A4 paper
const [onlyRole, onlyShot] = process.argv.slice(2).filter(word => word !== '--print');
const roles = onlyRole ? [onlyRole] : Object.keys(FOLDERS);

/** Uses Playwright's Chromium, or the installed Google Chrome if Windows blocks it. */
async function openBrowser() {
    try {
        return await chromium.launch();
    } catch {
        return chromium.launch({ channel: 'chrome' });
    }
}

async function captureRole(browser, role) {
    const base = demo.baseUrl(role);
    const drawing = await (await browser.newContext({ deviceScaleFactor: 2 })).newPage();
    const index = {};
    const problems = [];

    async function session() {
        const context = await browser.newContext({ viewport: { width: 1440, height: 900 }, deviceScaleFactor: 2, locale: 'en-US', reducedMotion: 'reduce' });
        const page = await context.newPage();
        page.setDefaultTimeout(8000);
        page.on('dialog', dialog => dialog.accept()); // "Are you sure?" questions
        page.on('response', response => response.status() >= 400 && problems.push(response.status() + ' ' + response.url()));
        page.on('pageerror', error => problems.push(error.message));
        const ready = async () => {
            await page.waitForLoadState('load');
            await page.evaluate(async () => {
                await document.fonts.ready;
                await Promise.all([...document.images].filter(image => image.loading !== 'lazy').map(image => image.decode().catch(() => {})));
            });
            if (await page.locator('canvas').count()) await page.waitForTimeout(1300); // charts finish drawing
        };
        const go = async url => { await page.goto(base + url); await ready(); };
        const submit = async button => {
            await Promise.all([page.waitForEvent('load'), page.locator(button).first().click()]);
            await ready();
        };
        const openModal = async button => {
            await page.locator(button).first().click();
            await page.waitForSelector('.modal.show');
            await page.waitForFunction(() => getComputedStyle(document.querySelector('.modal.show')).opacity === '1');
            await page.waitForTimeout(400);
        };
        const login = async (username, password) => {
            await context.clearCookies();
            await go('login.php');
            await page.fill('#username', username);
            await page.fill('#password', password);
            await submit('button:text-is("Log in")');
            if (page.url().includes('login.php')) throw new Error('Could not log in as ' + username);
        };
        return { page, go, submit, openModal, login, ready };
    }

    const main = await session();
    const { page } = main;

    /** Position of one target: a selector, a list (joined), { all } or { part, area }. */
    async function boxOf(target) {
        const join = boxes => {
            const x = Math.min(...boxes.map(b => b.x)), y = Math.min(...boxes.map(b => b.y));
            return { x, y, width: Math.max(...boxes.map(b => b.x + b.width)) - x, height: Math.max(...boxes.map(b => b.y + b.height)) - y };
        };
        if (target.part) {
            const b = await boxOf(target.part), [x, y, w, h] = target.area;
            return { x: b.x + b.width * x, y: b.y + b.height * y, width: b.width * w, height: b.height * h };
        }
        if (Array.isArray(target)) {
            const boxes = [];
            for (const part of target) boxes.push(await boxOf(part));
            return join(boxes);
        }
        const locator = target.all ? page.locator(target.all) : page.locator(target).first();
        await locator.first().waitFor({ state: 'visible' });
        // Table cells and labels are wider than their words, so measure the words
        return join(await locator.evaluateAll(list => list.map(item => {
            let area = item;
            if (['TD', 'TH', 'DT', 'DD', 'P', 'H2', 'LABEL'].includes(item.tagName) || item.matches('.floor-row span')) {
                area = document.createRange();
                area.selectNodeContents(item);
            }
            const r = area.getBoundingClientRect(), whole = item.getBoundingClientRect();
            const top = Math.max(r.top, whole.top), bottom = Math.min(r.bottom, whole.bottom);
            return { x: r.x, y: top, width: r.width, height: bottom - top };
        })));
    }

    async function clipOf(clip, modal) {
        const view = page.viewportSize();
        if (clip.full) return { x: 0, y: 0, width: view.width, height: clip.full };
        if (clip.main) { // on paper, without the empty space at both sides
            const trim = PRINT ? 18 : 0;
            return { x: 270 + trim, y: 0, width: view.width - 270 - 2 * trim, height: clip.main };
        }
        const b = await boxOf(clip.within || clip);
        if (modal) { // whole pixels inside the window, so nothing behind it shows at the edges
            const x = Math.ceil(b.x) + 1, y = Math.ceil(b.y) + 1; // without the see-through border
            return { x, y, width: Math.floor(b.x + b.width) - 1 - x, height: Math.floor(b.y + b.height) - 1 - y };
        }
        const pad = 14;
        const x = Math.max(0, b.x - pad), y = Math.max(0, b.y - pad);
        return { x, y, width: Math.min(clip.width || b.width + 2 * pad, view.width - x), height: Math.min(clip.height || b.height + 2 * pad, view.height - y) };
    }

    async function save(name, png, size, targets, obstacles, borders, rounded) {
        const [folder, title] = name.split('/');
        const file = `${folder}/${role}-${title}-annotated.png`;
        index[file] = targets.length;
        const output = path.join(demo.PROJECT, PRINT ? 'docs/manuals/images' : 'assets/help', FOLDERS[role], file);
        try {
            const result = await annotate(drawing, { png, size, targets, obstacles, borders, rounded });
            fs.mkdirSync(path.dirname(output), { recursive: true });
            fs.writeFileSync(output, result);
        } catch (error) {
            problems.push(`${name}: ${error.message}`);
        }
    }

    async function shot(name, { clip, targets, size, modal, inside: picture, words = [], printWidth = PRINT_WIDTH }) {
        if (PRINT && modal) return; // small windows already fit on paper
        let [width, height] = size || [1440, 900];
        if (PRINT) {
            width = clip.full ? 1000 : printWidth;
            if (!clip.full) height = 1900; // narrower pages are longer
            if (clip.main || clip.height) clip = { ...clip, [clip.main ? 'main' : 'height']: Math.round((clip.main || clip.height) * 1.15) };
        }
        const view = page.viewportSize();
        if (view.width !== width || view.height !== height) { await page.setViewportSize({ width, height }); await page.waitForTimeout(250); }
        if (onlyShot && name !== onlyShot) return;
        // Widen the window little by little until no table in the picture needs to scroll sideways
        const scrolls = async () => {
            const area = await clipOf(clip, modal);
            return page.evaluate(area => [...document.querySelectorAll('.table-responsive')].some(box => {
                const r = box.getBoundingClientRect();
                return r.height && r.top < area.y + area.height && r.bottom > area.y && box.scrollWidth > box.clientWidth + 1;
            }), area);
        };
        while (PRINT && width < 1440 && await scrolls()) {
            width += 20;
            await page.setViewportSize({ width, height });
            await page.waitForTimeout(120);
        }
        try {
            await page.evaluate(() => { document.activeElement?.blur(); window.scrollTo(0, 0); });
            const area = await clipOf(clip, modal);
            if (PRINT && area.width < 600) return;
            const boxes = [];
            for (const target of targets) boxes.push(await boxOf(target));
            const found = await page.evaluate(findObstacles, area);
            if (!modal && !clip.keepHeight) { // do not cut a line of text or a button in half at the bottom
                for (let tries = 0; tries < 5; tries++) {
                    const cut = found.obstacles.filter(o => o.y + o.h >= area.height - 1).map(o => o.y);
                    if (!cut.length || Math.min(...cut) < area.height - 90) break;
                    area.height = Math.min(...cut) - 6;
                    Object.assign(found, await page.evaluate(findObstacles, area));
                }
            }
            if (picture) { // a picture that contains words, such as the ID card
                const b = await boxOf(picture);
                found.obstacles = found.obstacles.filter(o => Math.abs(o.w - b.width) > 3 || Math.abs(o.h - b.height) > 3)
                    .concat(words.map(([x, y, w, h]) => ({ x: b.x - area.x + x * b.width, y: b.y - area.y + y * b.height, w: w * b.width, h: h * b.height })));
            }
            const inside = boxes.map(b => ({ x: b.x - area.x, y: b.y - area.y, w: b.width, h: b.height }));
            inside.forEach((b, i) => { if (b.x < -1 || b.y < -1 || b.x + b.w > area.width + 1 || b.y + b.h > area.height + 1) throw new Error(`target ${i + 1} is outside the picture`); });
            const png = await page.screenshot({ clip: area, animations: 'disabled' });
            await save(name, png, { width: area.width, height: area.height }, inside, found.obstacles, found.borders, modal);
        } catch (error) {
            problems.push(`${name}: ${error.message.split('\n').slice(0, 3).join(' ')}`);
            await page.screenshot({ path: path.join(require('os').tmpdir(), `help-problem-${role}-${name.replace('/', '-')}.png`) });
        }
    }

    /** For a picture file opened in the browser. The positions are measured by hand. */
    async function drawOn(name, areas, words, rules = []) {
        if (PRINT) return;
        const image = page.locator('img').first();
        const box = await image.boundingBox();
        const { width, height } = box, scale = width / 900;
        const toBox = ([x, y, w, h]) => ({ x: x * scale, y: y * scale, w: w * scale, h: h * scale });
        const png = await page.screenshot({ clip: box });
        const targets = areas.map(toBox);
        await save(name, png, { width, height }, targets, targets.concat(words.map(toBox)), rules.map(toBox));
    }

    const uploads = path.join(demo.SITE, 'uploads');
    const stored = (table, column, where) => demo.query(role, `SELECT ${column} FROM ${table} WHERE ${where} LIMIT 1`);
    const copy = (from, to) => { const target = path.join(demo.SITE, to); fs.copyFileSync(from, target); return target; };
    const photo = stored('tenants', 'photo', 'tenant_id = 5');
    const tools = {
        role, shot, drawOn, ...main,
        go: async url => { await main.go(url); },
        query: text => demo.query(role, text),
        files: {
            receipt: copy(path.join(uploads, 'receipts', stored('receipts', 'stored_name', 'receipt_id = 1')), 'cash-invoice-photo.png'),
            photo: copy(path.join(uploads, 'photos', photo), 'my-photo' + path.extname(photo)),
        },
        staff: async work => {
            const office = await session();
            await office.login('caretaker', 'Caretaker@123');
            const result = await work(office);
            await office.page.context().close();
            return result;
        },
    };
    try {
        await require(role === 'tenant' ? './shots-tenant' : './shots-staff')(tools);
    } catch (error) {
        problems.push('STOPPED: ' + error.message.split('\n').slice(0, 4).join(' '));
    }
    return { index, problems };
}

(async () => {
    const started = Date.now();
    demo.createDemo();
    await new Promise(resolve => setTimeout(resolve, 700));
    const browser = await openBrowser();
    let failed = false;
    try {
        const results = await Promise.all(roles.map(role => captureRole(browser, role)));
        results.forEach(({ index, problems }, i) => {
            console.log(`${roles[i]}: ${Object.keys(index).length} screenshots, ${problems.length} problems`);
            problems.forEach(problem => console.log('   ' + problem));
            failed ||= problems.length > 0;
            // Number of markers in each picture, used by check.js
            if (!onlyShot && !PRINT) fs.writeFileSync(path.join(__dirname, `markers-${roles[i]}.json`), JSON.stringify(index, null, 2) + '\n');
        });
    } finally {
        await browser.close();
        demo.removeDemo();
    }
    console.log(`Finished in ${Math.round((Date.now() - started) / 1000)} seconds.`);
    process.exit(failed ? 1 : 0);
})();
