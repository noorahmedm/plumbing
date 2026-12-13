document.addEventListener('DOMContentLoaded', () => {
    const canvas = document.getElementById('monthlySalesPurchaseChart');
    if (!canvas || typeof Chart === 'undefined') {
        return;
    }

    const chartDataRaw = canvas.getAttribute('data-series');
    if (!chartDataRaw) {
        return;
    }

    const series = JSON.parse(chartDataRaw);
    new Chart(canvas.getContext('2d'), {
        type: 'bar',
        data: {
            labels: series.labels || [],
            datasets: [
                {
                    label: 'Sales (₹)',
                    data: series.sales || [],
                    backgroundColor: 'rgba(15, 76, 129, 0.85)',
                    borderRadius: 6
                },
                {
                    label: 'Purchases (₹)',
                    data: series.purchases || [],
                    backgroundColor: 'rgba(14, 165, 233, 0.75)',
                    borderRadius: 6
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { position: 'top' }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        callback: (val) => '₹ ' + Number(val).toLocaleString('en-IN')
                    }
                }
            }
        }
    });
});
