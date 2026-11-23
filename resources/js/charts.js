import { BarController, BarElement, CategoryScale, Chart, Legend, LinearScale, Tooltip } from 'chart.js';

Chart.register(BarController, BarElement, CategoryScale, LinearScale, Legend, Tooltip);

Chart.defaults.font.family = "'DM Sans Variable', sans-serif";
const ink = '#5b6676';
const compact = new Intl.NumberFormat('fr-FR', { notation: 'compact' });
const full = new Intl.NumberFormat('fr-FR', { minimumFractionDigits: 3, maximumFractionDigits: 3 });

document.querySelectorAll('canvas[data-chart]').forEach((canvas) => {
    const { labels, series } = JSON.parse(canvas.dataset.chart);

    const chart = new Chart(canvas, {
        type: 'bar',
        data: {
            // "Janv. 2026" on two lines: the year appears on the first month and in January.
            labels: labels.map((label, i) => {
                const [month, year] = label.split(' ');
                return i === 0 || /^janv/i.test(month) ? [month, year] : [month];
            }),
            datasets: series.map(({ label, color, values }) => ({
                label,
                data: values.map(Number),
                backgroundColor: color,
                borderRadius: 4,
                maxBarThickness: 20,
                categoryPercentage: 0.7,
                barPercentage: 0.9,
            })),
        },
        options: {
            maintainAspectRatio: false,
            animation: matchMedia('(prefers-reduced-motion: reduce)').matches ? false : { duration: 300 },
            interaction: { mode: 'index', intersect: false },
            scales: {
                x: { grid: { display: false }, border: { color: '#dcd8cb' }, ticks: { color: ink, maxRotation: 0, autoSkipPadding: 6 } },
                y: { beginAtZero: true, suggestedMax: 10, grid: { color: '#efece2' }, border: { display: false }, ticks: { color: ink, maxTicksLimit: 6, callback: (v) => (Math.abs(v) < 10000 ? v.toLocaleString('fr-FR') : compact.format(v)) } },
            },
            plugins: {
                legend: { position: 'bottom', align: 'start', labels: { color: ink, usePointStyle: true, pointStyle: 'rectRounded', boxWidth: 10, boxHeight: 10 } },
                tooltip: { callbacks: { title: (items) => labels[items[0].dataIndex], label: (item) => ` ${item.dataset.label} : ${full.format(item.raw)} DT` } },
            },
        },
    });

    // Drawn at once, then again with the web font: a canvas does not redraw when it arrives.
    document.fonts.ready.then(() => chart.update('none'));
});
