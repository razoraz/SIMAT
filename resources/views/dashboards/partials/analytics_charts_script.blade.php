<script>
function initDashboardExtendedCharts() {
    if (typeof Chart === 'undefined') {
        setTimeout(initDashboardExtendedCharts, 150);
        return;
    }

    const kibLabels = {{ Js::from($chartKibLabels ?? []) }};
    const kibValuasiJuta = {{ Js::from($chartKibValuasiJuta ?? []) }};
    const kibVolume = {{ Js::from($chartKibVolume ?? []) }};

    const topUnitLabels = {{ Js::from($chartTopUnitLabels ?? []) }};
    const topUnitData = {{ Js::from($chartTopUnitData ?? []) }};

    const modulLabels = {{ Js::from($chartModulTambahanLabels ?? []) }};
    const modulCounts = {{ Js::from($chartModulTambahanCounts ?? []) }};
    const modulValuasiJuta = {{ Js::from($chartModulTambahanValuasiJuta ?? []) }};

    const formatJtTooltip = (val) => {
        const num = Number(val) || 0;
        if (num >= 1000) {
            return `Rp ${(num / 1000).toFixed(2).replace('.', ',')} Miliar (${num.toLocaleString('id-ID')} Juta)`;
        }
        return `Rp ${num.toLocaleString('id-ID')} Juta`;
    };

    // 1. Komposisi KIB A-F & ATB (Bar Chart Interaktif)
    const kibCanvas = document.getElementById('kibCompositionChart');
    if (kibCanvas) {
        if (window.kibCompositionChart instanceof Chart) {
            window.kibCompositionChart.destroy();
        }
        window.kibCompositionChart = new Chart(kibCanvas.getContext('2d'), {
            type: 'bar',
            data: {
                labels: kibLabels,
                datasets: [{
                    label: 'Valuasi Aset (Rp Juta)',
                    data: kibValuasiJuta,
                    backgroundColor: [
                        'rgba(16, 185, 129, 0.75)',
                        'rgba(6, 182, 212, 0.75)',
                        'rgba(99, 102, 241, 0.75)',
                        'rgba(20, 184, 166, 0.75)',
                        'rgba(168, 85, 247, 0.75)',
                        'rgba(245, 158, 11, 0.75)',
                        'rgba(59, 130, 246, 0.75)',
                        'rgba(244, 63, 94, 0.75)',
                        'rgba(148, 163, 184, 0.75)'
                    ],
                    borderColor: '#020617',
                    borderWidth: 1.5,
                    borderRadius: 8,
                    maxBarThickness: 38
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        backgroundColor: '#0f172a',
                        titleColor: '#f8fafc',
                        bodyColor: '#cbd5e1',
                        borderColor: '#334155',
                        borderWidth: 1,
                        padding: 10,
                        callbacks: {
                            label: (ctx) => {
                                const isVol = window.__kibChartMode === 'volume';
                                return isVol
                                    ? ` Volume: ${Number(ctx.raw || 0).toLocaleString('id-ID')} Unit`
                                    : ` Valuasi: ${formatJtTooltip(ctx.raw)}`;
                            }
                        }
                    }
                },
                scales: {
                    x: {
                        grid: { display: false },
                        ticks: { color: '#94a3b8', font: { size: 10, weight: '600' } }
                    },
                    y: {
                        beginAtZero: true,
                        grid: { color: 'rgba(51, 65, 85, 0.35)' },
                        ticks: {
                            color: '#94a3b8',
                            font: { size: 10, weight: '600' },
                            callback: (val) => {
                                if (window.__kibChartMode === 'volume') {
                                    return val + ' Unit';
                                }
                                return val >= 1000 ? 'Rp ' + (val / 1000).toFixed(1) + ' M' : 'Rp ' + val + ' Jt';
                            }
                        }
                    }
                }
            }
        });
    }

    window.__kibChartMode = 'valuasi';
    window.switchKibChartMode = function (mode) {
        const btnVal = document.getElementById('btnKibValuasi');
        const btnVol = document.getElementById('btnKibVolume');
        if (!btnVal || !btnVol || !(window.kibCompositionChart instanceof Chart)) return;

        window.__kibChartMode = mode;
        if (mode === 'volume') {
            btnVol.className = 'px-3 py-1 rounded-lg bg-cyan-500 text-slate-950 font-extrabold transition-all shadow-sm';
            btnVal.className = 'px-3 py-1 rounded-lg text-slate-400 hover:text-white transition-all';
            window.kibCompositionChart.data.datasets[0].label = 'Kuantitas Volume (Unit)';
            window.kibCompositionChart.data.datasets[0].data = kibVolume;
        } else {
            btnVal.className = 'px-3 py-1 rounded-lg bg-indigo-500 text-slate-950 font-extrabold transition-all shadow-sm';
            btnVol.className = 'px-3 py-1 rounded-lg text-slate-400 hover:text-white transition-all';
            window.kibCompositionChart.data.datasets[0].label = 'Valuasi Aset (Rp Juta)';
            window.kibCompositionChart.data.datasets[0].data = kibValuasiJuta;
        }
        window.kibCompositionChart.update();
    };

    // 2. Top 6 Ruangan / Unit Pemegang Aset (Horizontal Bar)
    const topUnitsCanvas = document.getElementById('topUnitsChart');
    if (topUnitsCanvas && Array.isArray(topUnitLabels) && topUnitLabels.length > 0) {
        if (window.topUnitsChartInstance instanceof Chart) {
            window.topUnitsChartInstance.destroy();
        }
        window.topUnitsChartInstance = new Chart(topUnitsCanvas.getContext('2d'), {
            type: 'bar',
            data: {
                labels: topUnitLabels,
                datasets: [{
                    label: 'Jumlah Register Aset',
                    data: topUnitData,
                    backgroundColor: 'rgba(6, 182, 212, 0.78)',
                    borderColor: '#22d3ee',
                    borderWidth: 1,
                    borderRadius: 6,
                    barThickness: 22
                }]
            },
            options: {
                indexAxis: 'y',
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        backgroundColor: '#0f172a',
                        titleColor: '#f8fafc',
                        bodyColor: '#cbd5e1',
                        borderColor: '#334155',
                        borderWidth: 1,
                        padding: 10,
                        callbacks: {
                            label: (ctx) => ` ${Number(ctx.raw || 0).toLocaleString('id-ID')} Register Aset`
                        }
                    }
                },
                scales: {
                    x: {
                        beginAtZero: true,
                        grid: { color: 'rgba(51, 65, 85, 0.35)' },
                        ticks: { color: '#94a3b8', precision: 0, font: { size: 10, weight: '600' } }
                    },
                    y: {
                        grid: { display: false },
                        ticks: { color: '#cbd5e1', font: { size: 10, weight: '700' } }
                    }
                }
            }
        });
    }

    // 3. Statistik Modul Tambahan (Horizontal Bar Toggleable: Transaksi vs Valuasi)
    const modulCanvas = document.getElementById('moduleActivityChart');
    if (modulCanvas) {
        if (window.moduleActivityChartInstance instanceof Chart) {
            window.moduleActivityChartInstance.destroy();
        }
        window.moduleActivityChartInstance = new Chart(modulCanvas.getContext('2d'), {
            type: 'bar',
            data: {
                labels: modulLabels,
                datasets: [{
                    label: 'Jumlah Transaksi / Naskah',
                    data: modulCounts,
                    backgroundColor: [
                        'rgba(245, 158, 11, 0.8)',  // Belanja Barang
                        'rgba(16, 185, 129, 0.8)',  // Hibah
                        'rgba(6, 182, 212, 0.8)',   // Kemitraan
                        'rgba(99, 102, 241, 0.8)',  // Mutasi Internal
                        'rgba(59, 130, 246, 0.8)',  // Mutasi Eksternal
                        'rgba(168, 85, 247, 0.8)'   // Reklasifikasi
                    ],
                    borderColor: '#020617',
                    borderWidth: 1.5,
                    borderRadius: 6,
                    barThickness: 22
                }]
            },
            options: {
                indexAxis: 'y',
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        backgroundColor: '#0f172a',
                        titleColor: '#f8fafc',
                        bodyColor: '#cbd5e1',
                        borderColor: '#334155',
                        borderWidth: 1,
                        padding: 10,
                        callbacks: {
                            label: (ctx) => {
                                if (window.__modulChartMode === 'valuasi') {
                                    if (ctx.dataIndex === 3) {
                                        return ' Mutasi internal memindah lokasi (tanpa ubah valuasi total)';
                                    }
                                    return ` Valuasi: ${formatJtTooltip(ctx.raw)}`;
                                }
                                return ` Total: ${Number(ctx.raw || 0).toLocaleString('id-ID')} Dokumen / Transaksi`;
                            }
                        }
                    }
                },
                scales: {
                    x: {
                        beginAtZero: true,
                        grid: { color: 'rgba(51, 65, 85, 0.35)' },
                        ticks: {
                            color: '#94a3b8',
                            precision: 0,
                            font: { size: 10, weight: '600' },
                            callback: (val) => {
                                if (window.__modulChartMode === 'valuasi') {
                                    return val >= 1000 ? 'Rp ' + (val / 1000).toFixed(1) + ' M' : 'Rp ' + val + ' Jt';
                                }
                                return val;
                            }
                        }
                    },
                    y: {
                        grid: { display: false },
                        ticks: { color: '#cbd5e1', font: { size: 10, weight: '700' } }
                    }
                }
            }
        });
    }

    window.__modulChartMode = 'count';
    window.switchModulChartMode = function (mode) {
        const btnCount = document.getElementById('btnModulCount');
        const btnVal = document.getElementById('btnModulValuasi');
        if (!btnCount || !btnVal || !(window.moduleActivityChartInstance instanceof Chart)) return;

        window.__modulChartMode = mode;
        if (mode === 'valuasi') {
            btnVal.className = 'px-3 py-1 rounded-lg bg-cyan-500 text-slate-950 font-extrabold transition-all shadow-sm';
            btnCount.className = 'px-3 py-1 rounded-lg text-slate-400 hover:text-white transition-all';
            window.moduleActivityChartInstance.data.datasets[0].label = 'Valuasi (Rp Juta)';
            window.moduleActivityChartInstance.data.datasets[0].data = modulValuasiJuta;
        } else {
            btnCount.className = 'px-3 py-1 rounded-lg bg-emerald-500 text-slate-950 font-extrabold transition-all shadow-sm';
            btnVal.className = 'px-3 py-1 rounded-lg text-slate-400 hover:text-white transition-all';
            window.moduleActivityChartInstance.data.datasets[0].label = 'Jumlah Transaksi / Naskah';
            window.moduleActivityChartInstance.data.datasets[0].data = modulCounts;
        }
        window.moduleActivityChartInstance.update();
    };
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initDashboardExtendedCharts);
} else {
    initDashboardExtendedCharts();
}
</script>
