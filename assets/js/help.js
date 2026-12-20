// Image viewer of the Help & User Manual: click a screenshot to enlarge it.
const viewer = document.getElementById('imageViewer');

if (viewer) {
    const modal = new bootstrap.Modal(viewer);
    const box = viewer.querySelector('.help-viewer');
    const image = box.querySelector('img');
    let width = 0; // current width on the screen

    function setWidth(newWidth) {
        // Keep the same point in the middle while zooming
        const x = (box.scrollLeft + box.clientWidth / 2) / box.scrollWidth;
        const y = (box.scrollTop + box.clientHeight / 2) / box.scrollHeight;
        width = Math.min(Math.max(newWidth, 280), image.naturalWidth * 1.5);
        image.style.width = width + 'px';
        box.scrollLeft = x * box.scrollWidth - box.clientWidth / 2;
        box.scrollTop = y * box.scrollHeight - box.clientHeight / 2;
    }

    document.querySelectorAll('[data-help-image]').forEach(function (button) {
        button.addEventListener('click', function () {
            image.src = button.dataset.helpImage;
            image.alt = button.dataset.caption;
            viewer.querySelector('#viewerTitle').textContent = button.dataset.caption;
            modal.show();
        });
    });

    viewer.addEventListener('shown.bs.modal', async function () {
        await image.decode();
        // Fill the screen, but never so small that the words cannot be read
        const normalWidth = image.naturalWidth / 2;
        setWidth(Math.max(box.clientWidth - 24, Math.min(normalWidth, 900)));
        box.scrollTo(0, 0);
    });

    viewer.querySelector('[data-zoom="in"]').addEventListener('click', () => setWidth(width * 1.35));
    viewer.querySelector('[data-zoom="out"]').addEventListener('click', () => setWidth(width / 1.35));
    image.addEventListener('dblclick', () => setWidth(width * 1.35));
}
