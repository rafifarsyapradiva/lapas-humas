import {
    ArcElement,
    BarController,
    BarElement,
    CategoryScale,
    Chart,
    DoughnutController,
    Filler,
    Legend,
    LineController,
    LineElement,
    LinearScale,
    PointElement,
    Tooltip,
} from 'chart.js';

// Register only the chart controllers, elements, scales, and plugins needed by Admin Dashboard
// to keep the admin-only bundle tree-shaken and isolated from public pages.
Chart.register(
    ArcElement,
    BarController,
    BarElement,
    CategoryScale,
    DoughnutController,
    Filler,
    Legend,
    LineController,
    LineElement,
    LinearScale,
    PointElement,
    Tooltip,
);

window.Chart = Chart;

// Palet formal institusional (navy / emas / teal / slate, tanpa warna ungu/lavender).
const THEME = {
    navy: '#0F243E',
    navySoft: 'rgba(15, 36, 62, 0.09)',
    navy700: '#1E436E',
    gold: '#B89146',
    goldLight: '#C6A15B',
    teal: '#2A6F77',
    slate: '#64748B',
    ink: '#1E293B',
    grid: 'rgba(15, 36, 62, 0.09)',
    surface: '#FFFFFF',
    fontFamily: "'Plus Jakarta Sans', ui-sans-serif, system-ui, -apple-system, sans-serif",
};

const DOUGHNUT_PALETTE = [
    THEME.navy,
    THEME.gold,
    THEME.teal,
    THEME.navy700,
    THEME.slate,
    THEME.goldLight,
];

function prefersReducedMotion() {
    return window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
}

function readChartsPayload() {
    const scriptEl = document.getElementById('dashboard-charts-data');
    if (!scriptEl || !scriptEl.textContent) {
        return null;
    }

    try {
        return JSON.parse(scriptEl.textContent);
    } catch {
        return null;
    }
}

function applyToggleButtonState(buttons, activeAttr, activeValue) {
    buttons.forEach((button) => {
        const isActive = button.getAttribute(activeAttr) === String(activeValue);
        button.setAttribute('aria-pressed', isActive ? 'true' : 'false');
        button.classList.toggle('is-active', isActive);
    });
}

function buildCategoryBarConfig(data, reducedMotion) {
    return {
        type: 'bar',
        data: {
            labels: data.labels,
            datasets: [
                {
                    label: 'Total Album',
                    data: data.albums,
                    yAxisID: 'yAlbums',
                    backgroundColor: 'rgba(15, 36, 62, 0.88)',
                    hoverBackgroundColor: THEME.navy700,
                    borderRadius: 8,
                    borderSkipped: false,
                    maxBarThickness: 26,
                },
                {
                    label: 'Total Foto',
                    data: data.photos,
                    yAxisID: 'yPhotos',
                    backgroundColor: 'rgba(184, 145, 70, 0.88)',
                    hoverBackgroundColor: THEME.goldLight,
                    borderRadius: 8,
                    borderSkipped: false,
                    maxBarThickness: 26,
                },
            ],
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            animation: reducedMotion ? false : { duration: 420 },
            interaction: { mode: 'index', intersect: false },
            plugins: {
                legend: {
                    position: 'bottom',
                    labels: {
                        color: THEME.ink,
                        usePointStyle: true,
                        pointStyle: 'rectRounded',
                        padding: 16,
                        font: { family: THEME.fontFamily, size: 12, weight: '500' },
                    },
                },
                tooltip: {
                    backgroundColor: 'rgba(10, 25, 43, 0.90)',
                    titleColor: THEME.surface,
                    bodyColor: THEME.surface,
                    padding: 12,
                    cornerRadius: 12,
                    titleFont: { family: THEME.fontFamily, size: 13, weight: '600' },
                    bodyFont: { family: THEME.fontFamily, size: 12 },
                },
            },
            scales: {
                x: {
                    grid: { display: false },
                    border: { color: THEME.grid },
                    ticks: {
                        color: THEME.slate,
                        font: { family: THEME.fontFamily, size: 12 },
                    },
                },
                yAlbums: {
                    type: 'linear',
                    position: 'left',
                    beginAtZero: true,
                    grid: { color: THEME.grid },
                    border: { display: false },
                    ticks: {
                        precision: 0,
                        color: THEME.navy,
                        font: { family: THEME.fontFamily, size: 12 },
                    },
                    title: {
                        display: true,
                        text: 'Album',
                        color: THEME.navy,
                        font: { family: THEME.fontFamily, size: 11, weight: '600' },
                    },
                },
                yPhotos: {
                    type: 'linear',
                    position: 'right',
                    beginAtZero: true,
                    grid: { drawOnChartArea: false },
                    border: { display: false },
                    ticks: {
                        precision: 0,
                        color: THEME.gold,
                        font: { family: THEME.fontFamily, size: 12 },
                    },
                    title: {
                        display: true,
                        text: 'Foto',
                        color: THEME.gold,
                        font: { family: THEME.fontFamily, size: 11, weight: '600' },
                    },
                },
            },
        },
    };
}

function buildCategoryDoughnutConfig(data, reducedMotion) {
    const colors = data.labels.map((_, idx) => DOUGHNUT_PALETTE[idx % DOUGHNUT_PALETTE.length]);

    return {
        type: 'doughnut',
        data: {
            labels: data.labels,
            datasets: [
                {
                    label: 'Total Album',
                    data: data.albums,
                    backgroundColor: colors,
                    borderColor: THEME.surface,
                    borderWidth: 2,
                    hoverOffset: 6,
                },
            ],
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            cutout: '62%',
            animation: reducedMotion ? false : { duration: 420 },
            plugins: {
                legend: {
                    position: 'bottom',
                    labels: {
                        color: THEME.ink,
                        usePointStyle: true,
                        pointStyle: 'circle',
                        padding: 14,
                        font: { family: THEME.fontFamily, size: 12, weight: '500' },
                    },
                },
                tooltip: {
                    backgroundColor: 'rgba(10, 25, 43, 0.90)',
                    titleColor: THEME.surface,
                    bodyColor: THEME.surface,
                    padding: 10,
                    cornerRadius: 12,
                    callbacks: {
                        label(ctx) {
                            const index = ctx.dataIndex;
                            const albumCount = data.albums[index] ?? 0;
                            const photoCount = data.photos[index] ?? 0;

                            return ` ${ctx.label}: ${albumCount} album (${photoCount} foto)`;
                        },
                    },
                },
            },
        },
    };
}

function buildMonthlyTrendConfig(data, rangeMonths, reducedMotion) {
    const totalPoints = Array.isArray(data.labels) ? data.labels.length : 0;
    const startIndex = Math.max(0, totalPoints - rangeMonths);

    const labels = data.labels.slice(startIndex);
    const fullLabels = data.fullLabels.slice(startIndex);
    const albums = data.albums.slice(startIndex);
    const instagram = data.instagram.slice(startIndex);
    const videos = data.videos.slice(startIndex);

    return {
        type: 'line',
        data: {
            labels,
            datasets: [
                {
                    label: 'Album',
                    data: albums,
                    borderColor: THEME.navy,
                    backgroundColor(context) {
                        const { ctx, chartArea } = context.chart;
                        if (!chartArea) {
                            return THEME.navySoft;
                        }
                        const gradient = ctx.createLinearGradient(0, chartArea.top, 0, chartArea.bottom);
                        gradient.addColorStop(0, 'rgba(15, 36, 62, 0.16)');
                        gradient.addColorStop(1, 'rgba(15, 36, 62, 0.01)');
                        return gradient;
                    },
                    pointBackgroundColor: THEME.navy,
                    pointBorderColor: THEME.surface,
                    pointBorderWidth: 2,
                    pointRadius: 4,
                    pointHoverRadius: 6,
                    borderWidth: 2.25,
                    tension: 0.34,
                    fill: true,
                },
                {
                    label: 'Instagram',
                    data: instagram,
                    borderColor: THEME.gold,
                    backgroundColor: 'transparent',
                    pointBackgroundColor: THEME.gold,
                    pointBorderColor: THEME.surface,
                    pointBorderWidth: 2,
                    pointRadius: 3.5,
                    pointHoverRadius: 5.5,
                    borderWidth: 2,
                    tension: 0.3,
                    fill: false,
                },
                {
                    label: 'Video',
                    data: videos,
                    borderColor: THEME.teal,
                    backgroundColor: 'transparent',
                    pointBackgroundColor: THEME.teal,
                    pointBorderColor: THEME.surface,
                    pointBorderWidth: 2,
                    pointRadius: 3.5,
                    pointHoverRadius: 5.5,
                    borderWidth: 2,
                    tension: 0.3,
                    fill: false,
                },
            ],
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            animation: reducedMotion ? false : { duration: 420 },
            interaction: { mode: 'index', intersect: false },
            plugins: {
                legend: {
                    position: 'bottom',
                    labels: {
                        color: THEME.ink,
                        usePointStyle: true,
                        pointStyle: 'circle',
                        padding: 16,
                        font: { family: THEME.fontFamily, size: 12, weight: '500' },
                    },
                },
                tooltip: {
                    backgroundColor: 'rgba(10, 25, 43, 0.90)',
                    titleColor: THEME.surface,
                    bodyColor: THEME.surface,
                    padding: 10,
                    cornerRadius: 12,
                    titleFont: { family: THEME.fontFamily, size: 13, weight: '600' },
                    bodyFont: { family: THEME.fontFamily, size: 12 },
                    callbacks: {
                        title(items) {
                            const idx = items[0]?.dataIndex ?? 0;

                            return fullLabels[idx] || items[0]?.label || '';
                        },
                    },
                },
            },
            scales: {
                x: {
                    grid: { display: false },
                    border: { color: THEME.grid },
                    ticks: {
                        color: THEME.slate,
                        font: { family: THEME.fontFamily, size: 12 },
                    },
                },
                y: {
                    beginAtZero: true,
                    suggestedMax: 3,
                    grid: { color: THEME.grid },
                    border: { display: false },
                    ticks: {
                        precision: 0,
                        color: THEME.slate,
                        font: { family: THEME.fontFamily, size: 12 },
                    },
                },
            },
        },
    };
}

function resolveEngagementColor(type, hover = false) {
    if (type === 'ig_profile') {
        return hover ? '#1F5A61' : THEME.teal;
    }

    if (type === 'ig_highlights') {
        return hover ? THEME.goldLight : THEME.gold;
    }

    return hover ? THEME.navy700 : THEME.navy;
}

function buildEngagementBarConfig(data, mode, reducedMotion) {
    const viewData = mode === 'instagram' && data.hasInstagramClicks
        ? data.instagram
        : data.comparison;

    const labels = Array.isArray(viewData?.labels) ? viewData.labels : [];
    const fullLabels = Array.isArray(viewData?.fullLabels) ? viewData.fullLabels : labels;
    const values = Array.isArray(viewData?.values) ? viewData.values : [];
    const types = Array.isArray(viewData?.types) ? viewData.types : [];

    return {
        type: 'bar',
        data: {
            labels,
            datasets: [
                {
                    label: mode === 'instagram' ? 'Klik Menuju Instagram' : 'Kunjungan / Klik',
                    data: values,
                    backgroundColor: types.map((t) => resolveEngagementColor(t, false)),
                    hoverBackgroundColor: types.map((t) => resolveEngagementColor(t, true)),
                    borderRadius: 6,
                    maxBarThickness: 24,
                },
            ],
        },
        options: {
            indexAxis: 'y',
            responsive: true,
            maintainAspectRatio: false,
            animation: reducedMotion ? false : { duration: 420 },
            plugins: {
                legend: { display: false },
                tooltip: {
                    backgroundColor: 'rgba(10, 25, 43, 0.90)',
                    titleColor: THEME.surface,
                    bodyColor: THEME.surface,
                    padding: 10,
                    cornerRadius: 12,
                    titleFont: { family: THEME.fontFamily, size: 13, weight: '600' },
                    bodyFont: { family: THEME.fontFamily, size: 12 },
                    callbacks: {
                        title(items) {
                            const idx = items[0]?.dataIndex ?? 0;

                            return fullLabels[idx] || items[0]?.label || '';
                        },
                        label(ctx) {
                            const idx = ctx.dataIndex;
                            const unit = types[idx] === 'album' ? 'kunjungan' : 'klik';
                            const count = Number(ctx.parsed?.x ?? 0).toLocaleString('id-ID');

                            return ` ${count} ${unit}`;
                        },
                    },
                },
            },
            scales: {
                x: {
                    beginAtZero: true,
                    suggestedMax: 5,
                    grid: { color: THEME.grid },
                    border: { display: false },
                    ticks: {
                        precision: 0,
                        color: THEME.slate,
                        font: { family: THEME.fontFamily, size: 12 },
                    },
                },
                y: {
                    grid: { display: false },
                    border: { color: THEME.grid },
                    ticks: {
                        color: THEME.ink,
                        font: { family: THEME.fontFamily, size: 12, weight: '500' },
                    },
                },
            },
        },
    };
}

function initAdminDashboardCharts() {
    const payload = readChartsPayload();
    if (!payload) {
        return;
    }

    const reducedMotion = prefersReducedMotion();

    // Grafik 1: Distribusi Album & Foto per Kategori
    const categoryCanvas = document.getElementById('chart-category-distribution');
    const categoryData = payload.categoryDistribution;

    if (categoryCanvas && categoryData?.hasData && Array.isArray(categoryData.labels)) {
        let categoryChart = new Chart(categoryCanvas, buildCategoryBarConfig(categoryData, reducedMotion));
        const modeButtons = Array.from(document.querySelectorAll('[data-category-chart-mode]'));

        modeButtons.forEach((button) => {
            button.addEventListener('click', () => {
                const mode = button.getAttribute('data-category-chart-mode') === 'doughnut' ? 'doughnut' : 'bar';
                applyToggleButtonState(modeButtons, 'data-category-chart-mode', mode);
                categoryChart.destroy();
                categoryChart = new Chart(
                    categoryCanvas,
                    mode === 'doughnut'
                        ? buildCategoryDoughnutConfig(categoryData, reducedMotion)
                        : buildCategoryBarConfig(categoryData, reducedMotion),
                );
            });
        });
    }

    // Grafik 2: Tren Publikasi Bulanan (6 / 12 bulan)
    const trendCanvas = document.getElementById('chart-monthly-trend');
    const trendData = payload.monthlyTrend;

    if (trendCanvas && trendData?.hasData && Array.isArray(trendData.labels)) {
        let trendChart = new Chart(trendCanvas, buildMonthlyTrendConfig(trendData, 12, reducedMotion));
        const rangeButtons = Array.from(document.querySelectorAll('[data-trend-range]'));

        rangeButtons.forEach((button) => {
            button.addEventListener('click', () => {
                const range = Number(button.getAttribute('data-trend-range')) === 6 ? 6 : 12;
                applyToggleButtonState(rangeButtons, 'data-trend-range', range);
                trendChart.destroy();
                trendChart = new Chart(trendCanvas, buildMonthlyTrendConfig(trendData, range, reducedMotion));
            });
        });
    }

    // Grafik 3 (Fase 2): Perbandingan Interaksi Publik (Album Terpopuler vs Klik Instagram)
    const engagementCanvas = document.getElementById('chart-engagement');
    const engagementData = payload.engagement;

    if (engagementCanvas && engagementData?.hasData && Array.isArray(engagementData.comparison?.labels)) {
        let engagementChart = new Chart(
            engagementCanvas,
            buildEngagementBarConfig(engagementData, 'comparison', reducedMotion),
        );
        const engagementButtons = Array.from(document.querySelectorAll('[data-engagement-mode]'));

        engagementButtons.forEach((button) => {
            button.addEventListener('click', () => {
                const mode = button.getAttribute('data-engagement-mode') === 'instagram' ? 'instagram' : 'comparison';
                applyToggleButtonState(engagementButtons, 'data-engagement-mode', mode);
                engagementChart.destroy();
                engagementChart = new Chart(
                    engagementCanvas,
                    buildEngagementBarConfig(engagementData, mode, reducedMotion),
                );
            });
        });
    }
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initAdminDashboardCharts, { once: true });
} else {
    initAdminDashboardCharts();
}
