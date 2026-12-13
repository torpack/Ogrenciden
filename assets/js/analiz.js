// ---------- Yönetim › Analiz: Chart.js grafikleri ----------
// Veriyi admin-analiz.php sayfaya <script id="analiz-veri"> içinde JSON olarak koyar.
(function () {
    const kaynak = document.getElementById('analiz-veri');
    if (!kaynak || !window.Chart) return;
    const V = JSON.parse(kaynak.textContent);

    // Renkler: tek seri için kategorik 1. renk; metin ve ızgara sitenin mürekkep tonlarında
    const SERI = '#257de0', SERI_ODAK = '#1c64b8';
    const YAZI = '#111111', SOLUK = '#8a8883', IZGARA = 'rgba(17,17,17,.06)', TABAN = 'rgba(17,17,17,.14)', ZEMIN = '#ffffff';

    Chart.defaults.font.family = getComputedStyle(document.body).fontFamily;
    Chart.defaults.font.size = 11;
    Chart.defaults.color = SOLUK;
    Chart.defaults.maintainAspectRatio = false;
    Chart.defaults.animation = matchMedia('(prefers-reduced-motion: reduce)').matches ? false : { duration: 500 };
    Object.assign(Chart.defaults.plugins.tooltip, {
        backgroundColor: '#16161a', titleColor: '#fff', bodyColor: '#e6e6e6', padding: 9, cornerRadius: 8,
        displayColors: false, titleFont: { weight: '600' }, caretSize: 5,
    });
    Chart.defaults.plugins.legend.display = false;

    const sayi = (v) => Number.isInteger(v) ? String(v) : v.toLocaleString('tr-TR', { maximumFractionDigits: 1 });

    // Yatay çubuğun ucuna değerini yazar (az çubuk olduğu için her değer okunur kalır)
    const degerEtiketi = {
        id: 'degerEtiketi',
        afterDatasetsDraw(grafik) {
            const { ctx } = grafik;
            ctx.save();
            ctx.font = '600 11px ' + Chart.defaults.font.family;
            ctx.fillStyle = YAZI;
            ctx.textBaseline = 'middle';
            grafik.getDatasetMeta(0).data.forEach((cubuk, i) => {
                ctx.fillText(sayi(grafik.data.datasets[0].data[i]), cubuk.x + 6, cubuk.y);
            });
            ctx.restore();
        },
    };

    const ciz = (id, ayar) => {
        const tuval = document.getElementById('grafik-' + id);
        if (tuval) new Chart(tuval, ayar);
    };

    // Günlük sütunlar: tek seri, üstte 4px yuvarlak uç; üzerine gelinen gün bütün yüksekliğiyle seçilir
    function gunluk(id, d) {
        ciz(id, {
            type: 'bar',
            data: { labels: d.etiketler, datasets: [{
                data: d.veri, backgroundColor: SERI, hoverBackgroundColor: SERI_ODAK,
                borderRadius: { topLeft: 4, topRight: 4 }, borderSkipped: 'start',
                maxBarThickness: 24, categoryPercentage: 0.8, barPercentage: 0.85,
            }] },
            options: {
                interaction: { mode: 'index', intersect: false },
                plugins: { tooltip: { callbacks: {
                    title: (o) => d.tam[o[0].dataIndex],
                    label: (o) => o.parsed.y + ' ' + d.birim,
                } } },
                scales: {
                    x: { grid: { display: false }, border: { color: TABAN }, ticks: { maxRotation: 0, autoSkip: true, maxTicksLimit: 8 } },
                    y: { beginAtZero: true, suggestedMax: 1, grid: { color: IZGARA }, border: { display: false }, ticks: { precision: 0, maxTicksLimit: 4 } },
                },
            },
        });
    }

    // Yatay çubuklar: etiket solda, değer çubuğun ucunda
    function yatay(id, d) {
        ciz(id, {
            type: 'bar',
            data: { labels: d.etiketler, datasets: [{
                data: d.veri, backgroundColor: SERI, hoverBackgroundColor: SERI_ODAK,
                borderRadius: { topRight: 4, bottomRight: 4 }, borderSkipped: 'start',
                maxBarThickness: 14, categoryPercentage: 0.9, barPercentage: 0.8,
            }] },
            options: {
                indexAxis: 'y',
                layout: { padding: { right: 30 } },
                interaction: { mode: 'index', intersect: false, axis: 'y' },
                plugins: { tooltip: { callbacks: { label: (o) => sayi(o.parsed.x) + ' ' + d.birim } } },
                scales: {
                    x: { display: false, beginAtZero: true, max: d.max ?? undefined, suggestedMax: 1 },
                    y: { grid: { display: false }, border: { display: false }, ticks: { color: YAZI, font: { size: 12 }, autoSkip: false } },
                },
            },
            plugins: [degerEtiketi],
        });
    }

    // Parçalı tek çubuk: bir bütünün parçaları (ilan durumları); lejant + parçalar arasında 2px zemin boşluğu
    function parca(id, d) {
        const toplam = d.veri.reduce((a, b) => a + b, 0) || 1;
        ciz(id, {
            type: 'bar',
            data: {
                labels: [''],
                datasets: d.etiketler.map((ad, i) => ({
                    label: ad, data: [d.veri[i]], backgroundColor: d.renkler[i],
                    borderColor: ZEMIN, borderWidth: { right: 2 }, borderSkipped: false, borderRadius: 4, barThickness: 28,
                })),
            },
            options: {
                indexAxis: 'y',
                plugins: {
                    legend: { display: true, position: 'bottom', align: 'start', labels: {
                        color: YAZI, usePointStyle: true, pointStyle: 'rectRounded', boxWidth: 10, boxHeight: 10, padding: 14,
                        generateLabels: (g) => g.data.datasets.map((ds, i) => ({
                            text: ds.label + '  ' + d.veri[i] + ' · %' + Math.round(d.veri[i] / toplam * 100),
                            fillStyle: ds.backgroundColor, strokeStyle: ds.backgroundColor, lineWidth: 0,
                            hidden: !g.isDatasetVisible(i), datasetIndex: i, fontColor: YAZI,
                        })),
                    } },
                    tooltip: { callbacks: {
                        title: () => '',
                        label: (o) => o.dataset.label + ': ' + o.parsed.x + ' ' + d.birim + ' (%' + Math.round(o.parsed.x / toplam * 100) + ')',
                    } },
                },
                scales: { x: { display: false, stacked: true, max: toplam }, y: { display: false, stacked: true } },
            },
        });
    }

    const CIZICILER = { gunluk, yatay, parca };
    Object.entries(V).forEach(([id, d]) => CIZICILER[d.tur]?.(id, d));
})();
