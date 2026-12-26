/**
 * ══════════════════════════════════════════════════════════════════════════
 * REKAPITULASI & LAPORAN PENJUALAN - CHARTS, SMART LIVE SEARCH & TABS
 * PT Mirasa Food Industry
 * ══════════════════════════════════════════════════════════════════════════
 */

function bootLaporanPenjualanPage() {
    initLaporanCharts();

    const form = document.getElementById('lapFilterForm');
    if (form && form.dataset.lapBound === '1') return;
    if (form) form.dataset.lapBound = '1';
    const searchInput = document.getElementById('lapSearchInput');
    const presetSelect = document.getElementById('filterPreset');
    const customDateWrap = document.getElementById('customDateWrap');
    const startDateInput = document.getElementById('lapStartDate');
    const endDateInput = document.getElementById('lapEndDate');
    const channelSelect = document.getElementById('filterChannel');
    const kategoriSelect = document.getElementById('filterKategori');
    const klasifikasiSelect = document.getElementById('filterKlasifikasi');
    const paymentStatusSelect = document.getElementById('filterPaymentStatus');
    const tableContainer = document.getElementById('lapTableContainer');

    if (!form) return;

    let debounceTimer = null;
    let activeController = null;

    function buildTargetUrl() {
        const params = new URLSearchParams();
        const currentPerPage = new URLSearchParams(window.location.search).get('per_page');
        if (currentPerPage) params.set('per_page', currentPerPage);

        const tabInput = document.getElementById('lapActiveTabInput');
        if (tabInput && tabInput.value) params.set('tab', tabInput.value);
        if (presetSelect && presetSelect.value) params.set('preset', presetSelect.value);
        if (presetSelect && presetSelect.value === 'custom') {
            if (startDateInput && startDateInput.value) params.set('start_date', startDateInput.value);
            if (endDateInput && endDateInput.value) params.set('end_date', endDateInput.value);
        }
        if (channelSelect && channelSelect.value && channelSelect.value !== 'ALL') {
            params.set('channel', channelSelect.value);
        }
        if (kategoriSelect && kategoriSelect.value) {
            params.set('kategori', kategoriSelect.value);
        }
        if (klasifikasiSelect && klasifikasiSelect.value) {
            params.set('klasifikasi', klasifikasiSelect.value);
        }
        if (paymentStatusSelect && paymentStatusSelect.value) {
            params.set('payment_status', paymentStatusSelect.value);
        }
        if (searchInput && searchInput.value.trim() !== '') {
            params.set('search', searchInput.value.trim());
        }

        const baseUrl = form.getAttribute('action') || window.location.pathname;
        return params.toString() ? `${baseUrl}?${params.toString()}` : baseUrl;
    }

    function syncResetBtnVisibility() {
        const btn = document.getElementById('btnResetLapTableFilter');
        if (!btn) return;
        const active = Boolean(
            (searchInput && searchInput.value.trim() !== '') ||
            (kategoriSelect && kategoriSelect.value !== '') ||
            (klasifikasiSelect && klasifikasiSelect.value !== '') ||
            (paymentStatusSelect && paymentStatusSelect.value !== '')
        );
        if (btn.classList.contains('exl-btn-ghost')) {
            btn.style.display = active ? 'inline-flex' : 'none';
        }
    }

    function runLiveSearch() {
        syncResetBtnVisibility();
        if (!tableContainer) {
            window.location.href = buildTargetUrl();
            return;
        }

        if (activeController) activeController.abort();
        activeController = new AbortController();

        const targetUrl = buildTargetUrl();
        tableContainer.style.opacity = '0.55';
        tableContainer.style.transition = 'opacity 0.15s ease';

        fetch(targetUrl, {
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            signal: activeController.signal
        })
            .then(res => res.text())
            .then(html => {
                const doc = new DOMParser().parseFromString(html, 'text/html');
                const newTable = doc.getElementById('lapTableContainer');
                if (newTable) tableContainer.innerHTML = newTable.innerHTML;

                const newTotal = doc.getElementById('lapTotalCountValue');
                const curTotal = document.getElementById('lapTotalCountValue');
                if (newTotal && curTotal) curTotal.textContent = newTotal.textContent;

                const newBadges = doc.querySelectorAll('.lap-switcher-badge');
                const curBadges = document.querySelectorAll('.lap-switcher-badge');
                newBadges.forEach((b, i) => {
                    if (curBadges[i]) curBadges[i].textContent = b.textContent;
                });

                window.history.replaceState({}, '', targetUrl);
            })
            .catch(err => {
                if (err.name !== 'AbortError') console.error('Laporan live search error:', err);
            })
            .finally(() => {
                tableContainer.style.opacity = '1';
            });
    }

    form.addEventListener('submit', function (e) {
        e.preventDefault();
        runLiveSearch();
    });

    if (searchInput) {
        searchInput.addEventListener('input', function () {
            clearTimeout(debounceTimer);
            debounceTimer = setTimeout(runLiveSearch, 260);
        });
    }

    if (presetSelect) {
        presetSelect.addEventListener('change', function () {
            if (this.value === 'custom') {
                if (startDateInput) startDateInput.focus();
            } else {
                window.location.href = buildTargetUrl();
            }
        });
    }

    [startDateInput, endDateInput].forEach(el => {
        if (el) {
            el.addEventListener('change', function () {
                if (presetSelect) presetSelect.value = 'custom';
                window.location.href = buildTargetUrl();
            });
        }
    });

    if (channelSelect) {
        channelSelect.addEventListener('change', function () {
            window.location.href = buildTargetUrl();
        });
    }

    [kategoriSelect, klasifikasiSelect, paymentStatusSelect].forEach(el => {
        if (el) {
            el.addEventListener('change', function () {
                clearTimeout(debounceTimer);
                runLiveSearch();
            });
        }
    });

    const resetTableBtn = document.getElementById('btnResetLapTableFilter');
    if (resetTableBtn) {
        resetTableBtn.addEventListener('click', function () {
            if (searchInput) searchInput.value = '';
            if (kategoriSelect) kategoriSelect.value = '';
            if (klasifikasiSelect) klasifikasiSelect.value = '';
            if (paymentStatusSelect) paymentStatusSelect.value = '';
            clearTimeout(debounceTimer);
            runLiveSearch();
        });
    }
}

window.bootLaporanPenjualanPage = bootLaporanPenjualanPage;

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', bootLaporanPenjualanPage);
} else {
    bootLaporanPenjualanPage();
}

function formatRupiahShort(val) {
    const abs = Math.abs(val);
    if (abs >= 1e9) return 'Rp ' + (val / 1e9).toFixed(1).replace('.', ',') + ' M';
    if (abs >= 1e6) return 'Rp ' + (val / 1e6).toFixed(1).replace('.', ',') + ' Jt';
    if (abs >= 1e3) return 'Rp ' + Math.round(val / 1e3) + ' Rb';
    return 'Rp ' + Math.round(val).toLocaleString('id-ID');
}

function initLaporanCharts() {
    if (typeof Chart === 'undefined' || !window.lapChartData) return;

    const isExecutivePalette = Boolean(window.lapChartData.palette);
    const pal = window.lapChartData.palette || {
        po: '#0f172a',
        direct: '#3b82f6',
        bp: '#93c5fd'
    };

    const hexToRgba = (hex, alpha) => {
        const clean = hex.replace('#', '');
        const r = parseInt(clean.substring(0, 2), 16);
        const g = parseInt(clean.substring(2, 4), 16);
        const b = parseInt(clean.substring(4, 6), 16);
        return `rgba(${r}, ${g}, ${b}, ${alpha})`;
    };

    const trendEl = document.getElementById('lapTrendChart');
    const trendData = window.lapChartData.trend;
    if (trendEl && trendData && Array.isArray(trendData.labels) && trendData.labels.length > 0) {
        Chart.getChart(trendEl)?.destroy();

        if (isExecutivePalette && Array.isArray(trendData.total)) {
            const ctx = trendEl.getContext('2d');
            const lineColor = pal.direct || '#3b82f6';
            const grad = ctx.createLinearGradient(0, 0, 0, 220);
            grad.addColorStop(0, hexToRgba(lineColor, 0.18));
            grad.addColorStop(1, hexToRgba(lineColor, 0.0));

            new Chart(ctx, {
                type: 'line',
                data: {
                    labels: trendData.labels,
                    datasets: [{
                        label: 'Total Omzet',
                        data: trendData.total,
                        borderColor: lineColor,
                        backgroundColor: grad,
                        fill: true,
                        cubicInterpolationMode: 'monotone',
                        tension: 0.36,
                        borderWidth: 2.4,
                        pointRadius: 4.5,
                        pointHoverRadius: 6.5,
                        pointBackgroundColor: '#ffffff',
                        pointBorderColor: lineColor,
                        pointBorderWidth: 2.2
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    animation: { duration: 600, easing: 'easeOutQuart' },
                    interaction: { mode: 'index', intersect: false },
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            backgroundColor: '#0f172a',
                            titleColor: '#ffffff',
                            bodyColor: '#e2e8f0',
                            padding: 11,
                            cornerRadius: 9,
                            callbacks: {
                                label: function (c) {
                                    const idx = c.dataIndex;
                                    const lines = [` Total Omzet: Rp ${Math.round(c.parsed.y || 0).toLocaleString('id-ID')}`];
                                    const poVal = trendData.po?.[idx] || 0;
                                    const dirVal = trendData.direct?.[idx] || 0;
                                    const bpVal = trendData.bp?.[idx] || 0;
                                    if (poVal > 0) lines.push(` • PO Langganan: Rp ${Math.round(poVal).toLocaleString('id-ID')}`);
                                    if (dirVal > 0) lines.push(` • Penjualan Langsung: Rp ${Math.round(dirVal).toLocaleString('id-ID')}`);
                                    if (bpVal > 0) lines.push(` • Bahan Penolong: Rp ${Math.round(bpVal).toLocaleString('id-ID')}`);
                                    return lines;
                                }
                            }
                        }
                    },
                    scales: {
                        x: {
                            grid: { display: false },
                            border: { display: false },
                            ticks: { color: '#64748b', font: { size: 11 } }
                        },
                        y: {
                            beginAtZero: true,
                            grace: '15%',
                            grid: { color: '#f1f5f9' },
                            border: { display: false },
                            ticks: {
                                color: '#64748b',
                                font: { size: 11 },
                                maxTicksLimit: 5,
                                callback: function (value) { return formatRupiahShort(value); }
                            }
                        }
                    }
                }
            });
        } else {
            new Chart(trendEl, {
                type: 'bar',
                data: {
                    labels: trendData.labels,
                    datasets: [
                        { label: 'PO Langganan', data: trendData.po, backgroundColor: pal.po, borderRadius: 5, maxBarThickness: 36 },
                        { label: 'Penjualan Langsung', data: trendData.direct, backgroundColor: pal.direct, borderRadius: 5, maxBarThickness: 36 },
                        { label: 'Bahan Penolong & Bumbu', data: trendData.bp, backgroundColor: pal.bp, borderRadius: 5, maxBarThickness: 36 }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    interaction: { mode: 'index', intersect: false },
                    plugins: {
                        legend: {
                            position: 'bottom',
                            labels: { boxWidth: 10, boxHeight: 10, usePointStyle: true, pointStyle: 'circle', font: { size: 11 }, color: '#475569' }
                        },
                        tooltip: {
                            backgroundColor: '#0f172a',
                            padding: 10,
                            cornerRadius: 8,
                            callbacks: {
                                label: function (ctx) {
                                    const val = ctx.parsed.y || 0;
                                    if (val === 0) return null;
                                    return ` ${ctx.dataset.label}: Rp ${Math.round(val).toLocaleString('id-ID')}`;
                                }
                            }
                        }
                    },
                    scales: {
                        x: { stacked: true, grid: { display: false }, border: { display: false }, ticks: { color: '#64748b', font: { size: 11 } } },
                        y: {
                            stacked: true,
                            beginAtZero: true,
                            grace: '15%',
                            grid: { color: '#f1f5f9' },
                            border: { display: false },
                            ticks: { color: '#64748b', font: { size: 11 }, maxTicksLimit: 5, callback: function (value) { return formatRupiahShort(value); } }
                        }
                    }
                }
            });
        }
    }

    const donutEl = document.getElementById('lapChannelChart');
    const ch = window.lapChartData.channels;
    if (donutEl && ch && (ch.po + ch.direct + ch.bp) > 0) {
        Chart.getChart(donutEl)?.destroy();
        new Chart(donutEl, {
            type: 'doughnut',
            data: {
                labels: ['PO Langganan', 'Penjualan Langsung', 'Bahan Penolong & Bumbu'],
                datasets: [{
                    data: [ch.po, ch.direct, ch.bp],
                    backgroundColor: [pal.po, pal.direct, pal.bp],
                    borderWidth: 3,
                    borderColor: '#ffffff',
                    borderRadius: 4,
                    hoverOffset: 4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '72%',
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        callbacks: {
                            label: function (ctx) {
                                const val = ctx.parsed || 0;
                                return ` ${ctx.label}: Rp ${Math.round(val).toLocaleString('id-ID')}`;
                            }
                        }
                    }
                }
            }
        });
    }
}

window.switchLaporanTab = function (tabName) {
    const url = new URL(window.location.href);
    url.searchParams.set('tab', tabName);
    url.searchParams.delete('page');
    url.searchParams.delete('kategori');
    url.searchParams.delete('klasifikasi');
    url.searchParams.delete('payment_status');
    window.location.href = url.toString();
};
