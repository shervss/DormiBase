/**
 * Puts the blocks of the manual on A4 pages. Runs inside the print page.
 *
 * A block (one step with its screenshot and explanations) is never split. If it
 * almost fits, the screenshots of that page become a little smaller, all by the
 * same amount. If it still does not fit, a new page starts.
 * Because we make the pages ourselves, the page numbers in the contents are exact.
 */
const SCALE = 0.8;       // normal size of a screenshot: its words are about 8 pt
const SIDE_WIDTH = 385;  // widest screenshot that has its explanations beside it
const SMALLEST = 0.55;   // screenshots never shrink below this: their words are about 6 pt
const SHRINK = 0.74;     // the most that the screenshots of one page may shrink together
const source = document.getElementById('source');
const { logo, title } = document.body.dataset;
const pages = [];
let part = '';

function addPage(type = '') {
    const page = document.createElement('div');
    page.className = 'page ' + type;
    page.innerHTML = '<div class="page-body"></div>';
    const number = pages.push(page);
    if (type !== 'cover') {
        page.insertAdjacentHTML('afterbegin', `<div class="page-header"><img src="${logo}" alt=""><span>${part || title}</span></div>`);
        page.insertAdjacentHTML('beforeend', `<div class="page-footer"><span>De La Misericordia Residences</span><span>Page ${number}</span></div>`);
    }
    document.body.append(page);
    return page.querySelector('.page-body');
}
const isFull = body => body.scrollHeight > body.clientHeight + 0.5;

/** Sets the size of all screenshots on a page: never wider than the text, never stretched. */
function setSizes(body, shrink) {
    for (const image of body.querySelectorAll('figure img')) {
        const { width, height } = image.dataset;
        const normal = image.closest('.side') ? Math.min(SCALE, SIDE_WIDTH / width) : Math.min(SCALE, body.clientWidth / width);
        const printed = width * Math.max(normal * shrink, Math.min(normal, SMALLEST));
        image.style.width = printed + 'px';
        image.style.height = printed * height / width + 'px';
    }
}

function layOut() {
    const cover = addPage('cover');
    cover.append(...document.getElementById('cover').childNodes);
    document.getElementById('cover').remove();

    // Table of contents, with the page numbers filled in later
    const headings = [...source.querySelectorAll('[data-toc]')];
    let body = addPage('toc');
    body.innerHTML = '<p class="toc-title">Table of Contents</p>';
    for (const heading of headings) {
        const row = document.createElement('a');
        row.className = 'toc-row toc-' + heading.dataset.toc;
        row.href = '#' + heading.id;
        row.innerHTML = `<span>${heading.textContent.trim().replace(/\s+/g, ' ')}</span><i></i><span data-page="${heading.id}">00</span>`;
        body.append(row);
        if (isFull(body)) {
            // A group title must not be alone at the bottom of the page
            const moved = [row];
            const level = item => Number(item.className.slice(-1));
            while (level(moved[0].previousElementSibling) < level(moved[0])) moved.unshift(moved[0].previousElementSibling);
            body = addPage('toc');
            body.append(...moved);
        }
    }

    body = addPage();
    for (const block of [...source.children]) {
        if (block.matches('.divider')) {
            part = block.dataset.part;
            if (!body.childElementCount) { pages.pop().remove(); }
            addPage('part').append(block);
            body = addPage();
            continue;
        }
        const place = () => {
            body.append(block);
            for (let shrink = 1; shrink >= SHRINK; shrink -= 0.01) {
                setSizes(body, shrink);
                if (!isFull(body)) { body.dataset.shrink = shrink; return true; }
            }
            return false;
        };
        if (!place()) {
            block.remove();
            if (!body.childElementCount) throw new Error('Too tall for one page: ' + block.textContent.trim().slice(0, 60));
            setSizes(body, Number(body.dataset.shrink)); // the finished page goes back to its own size
            body = addPage();
            if (!place()) throw new Error('Too tall for one page: ' + block.textContent.trim().slice(0, 60));
        }
    }
    if (!body.childElementCount) pages.pop().remove();
    source.remove();

    for (const place of document.querySelectorAll('[data-page]')) {
        place.textContent = pages.indexOf(document.getElementById(place.dataset.page).closest('.page')) + 1;
    }
}

/** Looks for anything outside the margins. Used by make-pdf.js. */
function findProblems() {
    const problems = [];
    pages.forEach((page, i) => {
        const body = page.querySelector('.page-body').getBoundingClientRect();
        for (const item of page.querySelectorAll('.page-body *')) {
            const r = item.getBoundingClientRect();
            if (r.left < body.left - 1 || r.right > body.right + 1 || r.top < body.top - 1 || r.bottom > body.bottom + 1) {
                problems.push(`page ${i + 1}: outside the margins: ${item.tagName} ${item.textContent.trim().slice(0, 40)}`);
            }
        }
    });
    for (const image of document.images) if (!image.naturalWidth) problems.push('picture did not load: ' + image.src);
    return problems;
}

window.ready = Promise.all([document.fonts.ready, ...[...document.images].map(image => image.decode())]).then(() => {
    if (document.querySelector('.divider')) document.body.classList.add('complete');
    layOut();
    return {
        pages: pages.length,
        problems: findProblems(),
        // Empty space at the bottom of each page (0 to 1), and the smallest screenshot scale
        empty: pages.map(page => { const b = page.querySelector('.page-body'), last = b.lastElementChild.getBoundingClientRect(), box = b.getBoundingClientRect(); return +((box.bottom - last.bottom) / box.height).toFixed(2); }),
        pictures: [...document.querySelectorAll('figure img')].map(i => [+(i.offsetWidth / i.dataset.width).toFixed(2), i.src.split('/').slice(-3).join('/')]),
    };
});
