// Reports page: draws the chart and keeps the filters from clashing.

const canvas = document.getElementById('report-chart');
if (canvas) {
    const showValue = value => (reportChart.money ? '₱' : '') + value.toLocaleString('en-PH');
    new Chart(canvas, {
        type: 'bar',
        data: {
            labels: reportChart.labels,
            datasets: reportChart.datasets.map(bars => ({ ...bars, borderRadius: 4, maxBarThickness: 40 }))
        },
        options: {
            maintainAspectRatio: false,
            animation: false,
            scales: {
                x: { grid: { display: false } },
                y: { beginAtZero: true, ticks: { callback: showValue, precision: 0 } }
            },
            plugins: {
                legend: { position: 'top', align: 'end', labels: { boxWidth: 14 } },
                tooltip: { callbacks: { label: item => item.dataset.label + ': ' + showValue(item.raw) } }
            }
        }
    });
}

const { month, from, to, floor, room } = document.getElementById('report-filters').elements;

// Use either a month or a custom date range, not both
if (month) {
    month.addEventListener('change', function () {
        if (month.value) from.value = to.value = '';
    });
    for (const input of [from, to]) {
        input.addEventListener('change', () => month.value = '');
    }
}

// Choosing a floor shows only its rooms
if (room) {
    const showRooms = function () {
        for (const option of room.options) {
            option.hidden = floor.value !== '' && option.value !== '' && !option.value.startsWith(floor.value);
        }
        if (room.selectedOptions[0].hidden) room.value = '';
    };
    floor.addEventListener('change', showRooms);
    showRooms();
}
