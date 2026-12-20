// Scripts used on every page.

lucide.createIcons();

// Any <table class="data-table"> becomes searchable, sortable, and paged.
// The icons are drawn first (above), so rows on later pages have them too.
document.querySelectorAll('table.data-table').forEach(function (table) {
    const isShort = table.tBodies[0].rows.length <= 10;
    const dataTable = new DataTable(table, {
        // Short tables do not need the search box and page numbers
        paging: !isShort,
        searching: !isShort && !('noSearch' in table.dataset),
        info: !isShort,
        layout: isShort ? { topStart: null, topEnd: null, bottomStart: null, bottomEnd: null } : {},
        pageLength: 10,
        order: [], // keep the order that came from the database
        columnDefs: [{ targets: 'no-sort', orderable: false, searchable: false }],
        language: {
            search: '',
            searchPlaceholder: 'Search…',
            lengthMenu: '_MENU_ per page',
            emptyTable: table.dataset.empty || 'No records yet.'
        }
    });
    // Wide tables scroll sideways on small screens
    const scroller = document.createElement('div');
    scroller.className = 'table-responsive';
    table.parentNode.insertBefore(scroller, table);
    scroller.appendChild(table);
    // Print every row, not only the page on the screen
    window.addEventListener('beforeprint', () => dataTable.page.len(-1).draw(false));
    window.addEventListener('afterprint', () => dataTable.page.len(10).draw(false));
});

// Modal forms: a button with data-fill-amount="500" puts 500 in the modal's
// field named "amount", or in an element marked data-show="amount".
document.querySelectorAll('.modal').forEach(function (modal) {
    modal.addEventListener('show.bs.modal', function (event) {
        const button = event.relatedTarget;
        if (!button) return;
        const form = modal.querySelector('form');
        if (form) form.reset();
        for (const attribute of button.attributes) {
            if (!attribute.name.startsWith('data-fill-')) continue;
            const name = attribute.name.replace('data-fill-', '');
            modal.querySelectorAll('[name="' + name + '"]').forEach(function (input) {
                input.value = attribute.value;
                if (input.dataset.max === name) input.max = attribute.value;
            });
            modal.querySelectorAll('[data-show="' + name + '"]').forEach(function (element) {
                element.textContent = attribute.value;
            });
        }
    });
});

// Ask before important actions: <form data-confirm="Are you sure?">
// Also stops a form from being sent twice by a double click.
document.addEventListener('submit', function (event) {
    const form = event.target;
    if (form.dataset.confirm && !confirm(form.dataset.confirm)) {
        event.preventDefault();
        return;
    }
    if (form.method === 'post') {
        if (form.dataset.sent) {
            event.preventDefault();
            return;
        }
        form.dataset.sent = 'yes';
    }
});
// Allow the form again if the user returns with the Back button
window.addEventListener('pageshow', function () {
    document.querySelectorAll('form[data-sent]').forEach(form => delete form.dataset.sent);
});

// Drop-downs that reload the page as soon as they change
document.querySelectorAll('select[data-auto-submit]').forEach(function (select) {
    select.addEventListener('change', () => select.form.submit());
});

// Windows that open by themselves, such as new login details
document.querySelectorAll('.modal[data-open-now]').forEach(modal => new bootstrap.Modal(modal).show());

// Copy button: <button data-copy="text to copy">
document.querySelectorAll('[data-copy]').forEach(function (button) {
    button.addEventListener('click', async function () {
        const label = button.querySelector('span');
        try {
            await navigator.clipboard.writeText(button.dataset.copy);
            label.textContent = 'Copied';
        } catch (error) {
            label.textContent = 'Copy failed. Please write it down.';
        }
    });
});

// Show a chosen picture before it is uploaded, and stop files that are too large
document.querySelectorAll('input[data-preview]').forEach(function (input) {
    const image = document.getElementById(input.dataset.preview);
    const original = image.src;
    input.addEventListener('change', function () {
        const file = input.files[0];
        let problem = '';
        if (file && !['image/jpeg', 'image/png'].includes(file.type)) problem = 'Choose a JPG or PNG picture.';
        if (file && file.size > input.dataset.maxSize) problem = 'The picture is larger than 2 MB.';
        input.setCustomValidity(problem);
        if (problem) input.reportValidity();
        image.src = file && !problem ? URL.createObjectURL(file) : original;
    });
});

// Choosing a bed fills in that room's default rent
document.querySelectorAll('select[data-bed-rate]').forEach(function (select) {
    select.addEventListener('change', function () {
        const rate = select.selectedOptions[0].dataset.rate;
        if (rate) select.form.querySelector('[name="monthly_rent"]').value = rate;
    });
});
