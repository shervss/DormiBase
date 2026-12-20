/**
 * Adds numbered markers to a screenshot.
 *
 * The page tells us where every word, button, and field is (the "obstacles").
 * Each line then looks for the shortest way from its target to an empty space,
 * going around all obstacles, other lines, and other markers. If there is no
 * empty space in the screenshot, the marker goes to a white margin outside it.
 * Finally, the result is measured again and an error is thrown if anything touches.
 */
const COLOR = '#00875a';    // DormiBase green
const RADIUS = 14;          // marker size
const CELL = 4;             // size of one step of a line
const MARGIN = 60;          // largest white margin
const MIN_LINE = 12;        // visible length of a line

/** Runs inside the web page. Finds everything that must stay readable. */
function findObstacles(clip) {
    const obstacles = [], borders = [];
    const add = (list, r) => {
        const x1 = Math.max(r.left, clip.x), y1 = Math.max(r.top, clip.y);
        const x2 = Math.min(r.right, clip.x + clip.width), y2 = Math.min(r.bottom, clip.y + clip.height);
        if (x2 - x1 > 1 && y2 - y1 > 1) list.push({ x: x1 - clip.x, y: y1 - clip.y, w: x2 - x1, h: y2 - y1 });
    };
    const modal = document.querySelector('.modal.show');
    const root = modal || document.body;
    const visible = element => element.checkVisibility({ opacityProperty: true, visibilityProperty: true });

    const walker = document.createTreeWalker(root, NodeFilter.SHOW_TEXT);
    while (walker.nextNode()) {
        const node = walker.currentNode;
        if (!node.data.trim() || !visible(node.parentElement) || node.parentElement.closest('.visually-hidden, option, script, style')) continue;
        const range = document.createRange();
        range.selectNodeContents(node);
        for (const rect of range.getClientRects()) add(obstacles, rect);
    }
    for (const element of root.querySelectorAll('input:not([type=hidden]), select, textarea, button, .btn, img, svg, canvas, .status-badge, .bed-dot, .floor-bar, .stat-icon, .avatar, .legend i')) {
        if (visible(element)) add(obstacles, element.getBoundingClientRect());
    }
    for (const element of root.querySelectorAll('.panel, .stat, .room-card, .modal-content, .modal-header, .modal-footer, .sidebar, .topbar, .alert, thead tr, tbody tr, tfoot tr, .nav-link.active, .sidebar a.active, .user-menu, .dropdown-menu, .login-card')) {
        if (visible(element)) add(borders, element.getBoundingClientRect());
    }
    return { obstacles, borders };
}

const contains = (a, b) => b.x >= a.x - 1 && b.y >= a.y - 1 && b.x + b.w <= a.x + a.w + 1 && b.y + b.h <= a.y + a.h + 1;
const grow = (r, n) => ({ x: r.x - n, y: r.y - n, w: r.w + 2 * n, h: r.h + 2 * n });
const overlap = (a, b) => a.x < b.x + b.w && b.x < a.x + a.w && a.y < b.y + b.h && b.y < a.y + a.h;
const distance = (p, r) => Math.hypot(Math.max(r.x - p.x, 0, p.x - r.x - r.w), Math.max(r.y - p.y, 0, p.y - r.y - r.h));
const gap = (a, b) => Math.hypot(Math.max(a.x - b.x - b.w, b.x - a.x - a.w, 0), Math.max(a.y - b.y - b.h, b.y - a.y - a.h, 0));
const edges = r => [{ x: r.x, y: r.y, w: r.w, h: 0 }, { x: r.x, y: r.y + r.h, w: r.w, h: 0 }, { x: r.x, y: r.y, w: 0, h: r.h }, { x: r.x + r.w, y: r.y, w: 0, h: r.h }];
const segments = points => points.slice(1).map((p, i) => {
    const q = points[i];
    return { x: Math.min(p.x, q.x), y: Math.min(p.y, q.y), w: Math.abs(p.x - q.x), h: Math.abs(p.y - q.y) };
});

/** Outline around a target, as wide as possible without touching its neighbors. */
function outline(target, obstacles, targets, size) {
    const others = obstacles.filter(o => !contains(target, o) && !overlap(grow(o, -2), target))
        .concat(targets.filter(t => t !== target && !overlap(t, target)).map(t => grow(t, Math.min(gap(t, target) / 2, 8)))); // share the space
    const box = { left: target.x, top: target.y, right: target.x + target.w, bottom: target.y + target.h };
    const toRect = b => ({ x: b.left, y: b.top, w: b.right - b.left, h: b.bottom - b.top });
    const free = b => b.left >= 2 && b.top >= 2 && b.right <= size.width - 2 && b.bottom <= size.height - 2;
    // Each side moves outward by itself, so one close neighbor does not squeeze the others
    for (let step = 0; step < 6; step++) {
        for (const [side, move] of [['left', -1], ['right', 1], ['top', -1], ['bottom', 1]]) {
            const wider = { ...box, [side]: box[side] + move };
            // The strip that this side would move into, plus 2 pixels of space
            const strip = toRect(move < 0 ? { ...box, [side]: box[side] - 3, [side === 'left' ? 'right' : 'bottom']: box[side] }
                : { ...box, [side]: box[side] + 3, [side === 'right' ? 'left' : 'top']: box[side] });
            if (free(wider) && !others.some(o => overlap(strip, o))) box[side] = wider[side];
        }
    }
    return toRect(box);
}

/** Shortest way with few turns from the edge of a box to a place where a marker fits. */
function findWay(box, scene) {
    const { size, obstacles, boxes, placed, borders } = scene;
    const left = -MARGIN, top = -MARGIN;
    const columns = Math.ceil((size.width + 2 * MARGIN) / CELL), rows = Math.ceil((size.height + 2 * MARGIN) / CELL);
    const point = cell => ({ x: left + (cell % columns) * CELL, y: top + Math.floor(cell / columns) * CELL });
    const blocked = new Uint8Array(columns * rows);
    const block = (r, n) => {
        const a = grow(r, n);
        for (let row = Math.max(0, Math.ceil((a.y - top) / CELL)); row <= Math.min(rows - 1, (a.y + a.h - top) / CELL); row++)
            for (let column = Math.max(0, Math.ceil((a.x - left) / CELL)); column <= Math.min(columns - 1, (a.x + a.w - left) / CELL); column++)
                blocked[row * columns + column] = 1;
    };
    const otherBoxes = boxes.filter(b => b !== box);
    const others = obstacles.filter(o => !contains(grow(box, 3), o)); // its own words are inside the outline
    others.forEach(o => block(o, 4));
    otherBoxes.forEach(b => contains(b, box) ? edges(b).forEach(e => block(e, 5)) : block(b, 5));
    placed.forEach(p => { p.parts.forEach(s => block(s, 9)); block({ x: p.marker.x, y: p.marker.y, w: 0, h: 0 }, RADIUS + 8); });
    block(box, 0);

    const lines = placed.flatMap(p => p.parts);
    const allEdges = borders.flatMap(edges).concat(edges({ x: 0, y: 0, w: size.width, h: size.height }));
    const markerFits = p =>
        p.x > left + RADIUS + 4 && p.y > top + RADIUS + 4 && p.x < size.width + MARGIN - RADIUS - 4 && p.y < size.height + MARGIN - RADIUS - 4
        && distance(p, box) >= RADIUS + MIN_LINE
        && others.every(o => distance(p, o) >= RADIUS + 7)
        && otherBoxes.every(b => contains(b, box) ? edges(b).every(e => distance(p, e) >= RADIUS + 6) : distance(p, b) >= RADIUS + 6)
        && lines.every(l => distance(p, l) >= RADIUS + 7)
        && placed.every(o => Math.hypot(p.x - o.marker.x, p.y - o.marker.y) >= 2 * RADIUS + 22)
        && allEdges.every(e => distance(p, e) >= RADIUS + 3);

    const steps = [[1, 0], [0, 1], [-1, 0], [0, -1]];
    const cost = new Float32Array(columns * rows * 4).fill(Infinity), from = new Int32Array(columns * rows * 4).fill(-1);
    const heap = [];
    const push = (c, s) => { heap.push([c, s]); let i = heap.length - 1; while (i && heap[(i - 1) >> 1][0] > heap[i][0]) { [heap[i], heap[(i - 1) >> 1]] = [heap[(i - 1) >> 1], heap[i]]; i = (i - 1) >> 1; } };
    const pop = () => {
        const first = heap[0], last = heap.pop();
        if (heap.length) { heap[0] = last; let i = 0; for (;;) { let m = i; for (const c of [2 * i + 1, 2 * i + 2]) if (c < heap.length && heap[c][0] < heap[m][0]) m = c; if (m === i) break; [heap[i], heap[m]] = [heap[m], heap[i]]; i = m; } }
        return first;
    };
    // A line can start anywhere on the four sides, but the middle is preferred
    const start = (x, y, direction, offset) => {
        const cell = Math.round((y - top) / CELL) * columns + Math.round((x - left) / CELL);
        if (x < left || y < top || x > size.width + MARGIN || y > size.height + MARGIN || blocked[cell]) return;
        const state = cell * 4 + direction;
        if (offset * 0.25 < cost[state]) { cost[state] = offset * 0.25; push(cost[state], state); }
    };
    const inner = length => Math.min(8, length / 3);
    for (let x = Math.ceil((box.x + inner(box.w)) / CELL) * CELL; x <= box.x + box.w - inner(box.w); x += CELL) {
        start(x, box.y - CELL, 3, Math.abs(x - box.x - box.w / 2)); start(x, box.y + box.h + CELL, 1, Math.abs(x - box.x - box.w / 2));
    }
    for (let y = Math.ceil((box.y + inner(box.h)) / CELL) * CELL; y <= box.y + box.h - inner(box.h); y += CELL) {
        start(box.x - CELL, y, 2, Math.abs(y - box.y - box.h / 2)); start(box.x + box.w + CELL, y, 0, Math.abs(y - box.y - box.h / 2));
    }
    while (heap.length) {
        const [c, state] = pop();
        if (c > cost[state]) continue;
        const cell = state >> 2, direction = state & 3;
        if (markerFits(point(cell))) {
            const path = [];
            for (let s = state; s >= 0; s = from[s]) path.unshift({ ...point(s >> 2), d: s & 3 });
            const first = path[0]; // connect the line to the outline itself
            const edge = { 0: { x: box.x + box.w, y: first.y }, 1: { x: first.x, y: box.y + box.h }, 2: { x: box.x, y: first.y }, 3: { x: first.x, y: box.y } }[first.d];
            const points = [edge, ...path.filter((p, i) => i === path.length - 1 || path[i + 1].d !== p.d)].map(({ x, y }) => ({ x, y }));
            return { points, marker: points[points.length - 1], parts: segments(points), cost: c };
        }
        const column = cell % columns, row = Math.floor(cell / columns);
        for (let d = 0; d < 4; d++) {
            if (d === (direction + 2) % 4) continue;
            const x = column + steps[d][0], y = row + steps[d][1], next = y * columns + x;
            if (x < 0 || y < 0 || x >= columns || y >= rows || blocked[next]) continue;
            const total = c + CELL + (d === direction ? 0 : 36);
            if (total < cost[next * 4 + d]) { cost[next * 4 + d] = total; from[next * 4 + d] = state; push(total, next * 4 + d); }
        }
    }
    return null;
}

/** Places all markers. Tries several orders and keeps the one with the shortest lines. */
function placeMarkers(targets, obstacles, borders, size) {
    const boxes = targets.map(target => outline(target, obstacles, targets, size));
    const count = boxes.length, orders = [];
    const base = [...boxes.keys()];
    for (let i = 0; i < count; i++) orders.push([...base.slice(i), ...base.slice(0, i)], [...base.slice(i), ...base.slice(0, i)].reverse());
    let best = null;
    for (const [attempt, order] of orders.entries()) {
        if (best && attempt >= 4) break; // good enough; the rest are for crowded pictures
        const placed = [], result = [];
        let total = 0;
        for (const i of order) {
            const way = findWay(boxes[i], { size, obstacles, boxes, placed, borders });
            if (!way) { total = Infinity; break; }
            placed.push(way); result[i] = way; total += way.cost;
        }
        if (total < (best?.total ?? Infinity)) best = { total, result };
    }
    if (!best) throw new Error('No free space for the markers. Use a larger area or fewer targets.');
    return { boxes, ways: best.result };
}

/** Measures the finished drawing. Returns a list of problems (empty when it is right). */
function inspect(boxes, ways, obstacles) {
    const problems = [];
    ways.forEach((way, i) => {
        const line = way.parts.map(s => grow(s, 1.25));
        const circle = way.marker;
        if (line.some(s => obstacles.some(o => overlap(s, o) && !contains(grow(boxes[i], 3), o)))) problems.push(`line ${i + 1} covers something`);
        if (obstacles.some(o => distance(circle, o) < RADIUS + 3)) problems.push(`marker ${i + 1} covers something`);
        if (boxes.some((b, j) => j > i && overlap(grow(boxes[i], 1), grow(b, 1)) )) problems.push(`box ${i + 1} touches another box`);
        if (edges(boxes[i]).some(e => obstacles.some(o => overlap(grow(o, -3), e) && !contains(grow(boxes[i], 3), o)))) problems.push(`box ${i + 1} cuts through ${JSON.stringify(obstacles.find(o => edges(boxes[i]).some(e => overlap(grow(o, -3), e)) && !contains(grow(boxes[i], 3), o)))}`);
        ways.forEach((other, j) => {
            if (i === j) return;
            if (j > i && line.some(s => other.parts.some(o => overlap(s, grow(o, 3))))) problems.push(`lines ${i + 1} and ${j + 1} touch`);
            if (way.parts.some(s => distance(other.marker, s) < RADIUS + 3)) problems.push(`line ${i + 1} touches marker ${j + 1}`);
            if (distance(circle, boxes[j]) < RADIUS + 2 && !contains(boxes[j], boxes[i])) problems.push(`marker ${i + 1} touches box ${j + 1}`);
            if (line.some(s => edges(boxes[j]).some(e => overlap(s, grow(e, 1))))) problems.push(`line ${i + 1} crosses box ${j + 1}`);
        });
    });
    return problems;
}

/** Draws the outlines, lines, and markers over the untouched screenshot and returns a PNG. */
async function annotate(page, { png, size, targets, obstacles, borders, rounded }) {
    const { boxes, ways } = placeMarkers(targets, obstacles, borders, size);
    const problems = inspect(boxes, ways, obstacles);
    if (problems.length) throw new Error(problems.join('; ') + ' ' + JSON.stringify(boxes.map(b => [b.x, b.y, b.w, b.h].map(Math.round))));

    // Keep only the white margins that are used
    const side = outside => { const most = Math.max(...ways.flatMap(w => w.points.map(outside))); return most > 0 ? Math.ceil(most + RADIUS + 9) : 1; };
    const m = { left: side(p => -p.x), top: side(p => -p.y), right: side(p => p.x - size.width), bottom: side(p => p.y - size.height) };
    const width = Math.ceil(m.left + size.width + m.right), height = Math.ceil(m.top + size.height + m.bottom);
    const path = way => way.points.map(p => `${p.x},${p.y}`).join(' ');
    const svg = boxes.map((b, i) => `
        <rect x="${b.x}" y="${b.y}" width="${b.w}" height="${b.h}" rx="7" fill="none" stroke="${COLOR}" stroke-width="2.5"/>
        <polyline points="${path(ways[i])}" fill="none" stroke="${COLOR}" stroke-width="2.5" stroke-linejoin="round"/>`).join('')
        + ways.map((w, i) => `<circle cx="${w.marker.x}" cy="${w.marker.y}" r="${RADIUS}" fill="${COLOR}" stroke="#fff" stroke-width="2"/>
        <text x="${w.marker.x}" y="${w.marker.y + 5.5}" text-anchor="middle" font-family="Segoe UI, Arial" font-size="16" font-weight="700" fill="#fff">${i + 1}</text>`).join('');
    await page.setViewportSize({ width, height });
    await page.setContent(`<style>*{margin:0} body{background:#fff;width:${width}px;height:${height}px;position:relative;overflow:hidden}
        img,svg{position:absolute;left:${m.left}px;top:${m.top}px;width:${size.width}px;height:${size.height}px}
        img{border-radius:${rounded ? 8 : 0}px;outline:1px solid #d9dfeb} svg{overflow:visible}</style>
        <img src="data:image/png;base64,${png.toString('base64')}"><svg viewBox="0 0 ${size.width} ${size.height}">${svg}</svg>`);
    await page.evaluate(() => document.querySelector('img').decode());
    return page.screenshot({ type: 'png' });
}

module.exports = { annotate, findObstacles };
