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
                    backgroundColor: '#2563EB',
                    borderRadius: 6
                },
                {
                    label: 'Purchases (₹)',
                    data: series.purchases || [],
                    backgroundColor: '#0D9488',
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
