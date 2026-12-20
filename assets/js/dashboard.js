// Draws the dashboard, then refreshes the numbers every 15 seconds.

const rentalColors = { 'Paid': '#00965f', 'Due soon': '#efbd35', 'Overdue': '#dc3f3f', 'Upcoming': '#b8c3d6' };

const rentalChart = new Chart(document.getElementById('rental-chart'), {
    type: 'doughnut',
    data: {
        labels: Object.keys(rentalColors),
        datasets: [{ data: [], backgroundColor: Object.values(rentalColors), borderWidth: 2 }]
    },
    options: { cutout: '62%', plugins: { legend: { display: false } } }
});

// Make text safe to place inside HTML
function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

function showDashboard(data) {
    // Simple numbers: the element ID matches the data name
    ['active_tenants', 'total_beds', 'available_beds', 'overdue_tenants', 'total_rooms', 'occupied_beds',
     'occupancy_rate', 'paid_tenants', 'due_soon_tenants', 'collections', 'billed', 'collected']
        .forEach(name => document.getElementById(name).textContent = data[name]);

    // Occupancy by floor
    document.getElementById('floors').innerHTML = data.floors.map(function (floor) {
        const percent = floor.occupied / floor.total * 100;
        return `<div class="floor-row">
                    <span>${escapeHtml(floor.floor_name)}</span>
                    <div class="floor-bar"><div style="width:${percent}%"></div></div>
                    <span>${floor.occupied} / ${floor.total}</span>
                </div>`;
    }).join('');

    // Rental status chart and legend
    const counts = Object.values(data.rental);
    rentalChart.data.datasets[0].data = counts;
    rentalChart.update();
    document.getElementById('rental-total').textContent = counts.reduce((sum, count) => sum + count, 0);
    document.getElementById('rental-legend').innerHTML = Object.entries(data.rental)
        .filter(([status, count]) => status !== 'Upcoming' || count > 0)
        .map(([status, count]) => `<li><i style="background:${rentalColors[status]}"></i>${status}<b>${count}</b></li>`)
        .join('');

    // Due and overdue table
    document.getElementById('due-rows').innerHTML = data.due.map(bill => `
        <tr>
            <td><a href="tenant.php?id=${bill.tenant_id}">${escapeHtml(bill.tenant_name)}</a></td>
            <td>${escapeHtml(bill.room_id)}</td>
            <td class="nowrap">${bill.due_date}</td>
            <td class="num">${bill.balance}</td>
            <td><span class="status-badge badge-${bill.status.toLowerCase().replace(' ', '-')}">${bill.status}</span></td>
            <td>
                <form method="post" action="remind.php">
                    <input type="hidden" name="csrf" value="${csrfToken}">
                    <input type="hidden" name="back" value="dashboard.php">
                    <input type="hidden" name="bill_id" value="${bill.bill_id}">
                    <button class="btn btn-sm btn-outline-primary"><i data-lucide="message-circle"></i>Remind</button>
                </form>
            </td>
        </tr>`).join('') || '<tr><td colspan="6" class="text-center muted py-4">No due or overdue tenants.</td></tr>';

    lucide.createIcons();
}

showDashboard(dashboard);

let lastData = JSON.stringify(dashboard);
setInterval(async function () {
    try {
        const response = await fetch('dashboard_live.php?month=' + dashboardMonth);
        if (response.redirected) return location.reload(); // the login has ended
        const text = JSON.stringify(await response.json());
        if (text !== lastData) {
            lastData = text;
            showDashboard(JSON.parse(text));
        }
    } catch (error) {
        console.warn('Dashboard refresh failed. Trying again in 15 seconds.');
    }
}, 15000);
