// Chart.js (~200 kB) is loaded on demand, so pages without charts never download it.
let loading = null;
const loadChart = () =>
    (loading ??= import('chart.js').then(({ BarController, BarElement, CategoryScale, Chart, Filler, LinearScale, LineController, LineElement, PointElement, Tooltip }) => {
        Chart.register(BarController, BarElement, CategoryScale, Filler, LinearScale, LineController, LineElement, PointElement, Tooltip);
        return Chart;
    }));

const css = (name) => getComputedStyle(document.documentElement).getPropertyValue(name).trim();

/** Alpine wrapper: x-data="chart({type, labels, datasets, name?})" with a <canvas x-ref="canvas">. */
export default (config) => ({
    instance: null,
    async init() {
        const Chart = await loadChart();
        const primary = css('--map-on') || '#FF5A1F';
        const muted = css('--app-muted');
        const line = css('--app-line');
        Chart.defaults.font.family = "'Barlow Condensed', Barlow, system-ui, sans-serif";
        Chart.defaults.font.size = 12;
        Chart.defaults.color = muted;

        const palette = [primary, css('--app-gold'), css('--app-muted'), css('--app-danger')];
        const datasets = config.datasets.map((d, i) => {
            const color = d.color || palette[i % palette.length];
            return {
                borderColor: color,
                backgroundColor: config.type === 'bar' ? color : color + '1A',
                pointBackgroundColor: color,
                borderWidth: 2,
                pointRadius: config.labels.length > 20 ? 0 : 3,
                tension: 0.3,
                fill: config.type === 'line' && i === 0,
                borderRadius: 8,
                maxBarThickness: 28,
                segment: d.dashedFrom !== undefined ? { borderDash: (ctx) => (ctx.p0DataIndex >= d.dashedFrom ? [6, 6] : undefined) } : undefined,
                ...d,
            };
        });

        // Alpine proxies break Chart.js internals; keep the instance off the reactive object.
        const instance = new Chart(this.$refs.canvas, {
            type: config.type,
            data: { labels: config.labels, datasets },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: { intersect: false, mode: 'index' },
                plugins: { legend: { display: false }, tooltip: { padding: 8, cornerRadius: 8, displayColors: false } },
                scales: {
                    x: { grid: { display: false }, ticks: { maxRotation: 0, autoSkipPadding: 12 } },
                    y: { grid: { color: line }, border: { display: false }, beginAtZero: config.type === 'bar', ticks: { maxTicksLimit: 5 } },
                },
            },
        });
        this.instance = () => instance;
        // Updates arrive as window events addressed by config.name.
        addEventListener('chart-update', (e) => {
            if (!config.name || e.detail.name !== config.name) return;
            instance.data.labels = e.detail.labels;
            e.detail.datasets.forEach((d, i) => Object.assign(instance.data.datasets[i], d));
            instance.update();
        });
    },
    destroy() {
        this.instance?.().destroy();
    },
});
