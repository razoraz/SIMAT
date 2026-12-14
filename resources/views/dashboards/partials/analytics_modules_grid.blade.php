@php
    $user = Auth::user();
    $stats = $modulStats ?? [];

    $belanjaStat = $stats['belanja_barang'] ?? ['count' => 0, 'valuasi' => 'Rp 0'];
    $hibahStat = $stats['hibah'] ?? ['count' => 0, 'masuk' => 0, 'keluar' => 0, 'valuasi' => 'Rp 0'];
    $kemitraanStat = $stats['kemitraan'] ?? ['count' => 0, 'aktif' => 0, 'segera_berakhir' => 0, 'berakhir' => 0, 'valuasi' => 'Rp 0'];
    $mutasiStat = $stats['mutasi'] ?? ['internal' => 0, 'internal_selesai' => 0, 'eksternal' => 0, 'eksternal_masuk' => 0, 'eksternal_keluar' => 0, 'eksternal_valuasi' => 'Rp 0'];
    $reklasStat = $stats['reklas'] ?? ['count' => 0, 'valuasi' => 'Rp 0'];
    $bastStat = $stats['bast_tutup_buku'] ?? ['bast_total' => 0, 'bast_signed' => 0, 'locked_count' => 0, 'latest_locked' => 'Belum Dikunci'];

    $canMutasiInternal = $user?->canAccess('mutasi_internal') ?? false;
    $canMutasiEksternal = $user?->canAccess('mutasi_eksternal') ?? false;
    $mutasiRoute = $canMutasiInternal
        ? route('mutasi.index')
        : ($canMutasiEksternal ? route('mutasi.eksternal') : null);

    $kemitraanBadgeAlert = ($kemitraanStat['berakhir'] ?? 0) > 0
        ? ($kemitraanStat['berakhir'] . ' Berakhir')
        : (($kemitraanStat['segera_berakhir'] ?? 0) > 0 ? ($kemitraanStat['segera_berakhir'] . ' Segera Habis') : null);

    $featureMonitors = [
        [
            'icon'      => '🛒',
            'title'     => 'Belanja Barang (5.1.02)',
            'value'     => $belanjaStat['valuasi'],
            'sub'       => number_format((int) $belanjaStat['count'], 0, ',', '.') . ' Faktur Pembelian Aktif',
            'badge'     => $belanjaStat['count'] . ' Faktur',
            'alert'     => null,
            'color'     => 'amber',
            'href'      => ($user?->canAccess('belanja_barang') ?? false) ? route('master.belanja_barang') : null,
        ],
        [
            'icon'      => '🎁',
            'title'     => 'Hibah Masuk & Keluar',
            'value'     => $hibahStat['valuasi'],
            'sub'       => ($hibahStat['masuk'] ?? 0) . ' Masuk • ' . ($hibahStat['keluar'] ?? 0) . ' Keluar',
            'badge'     => $hibahStat['count'] . ' Naskah',
            'alert'     => null,
            'color'     => 'emerald',
            'href'      => ($user?->canAccess('hibah') ?? false) ? route('master.hibah') : null,
        ],
        [
            'icon'      => '🤝',
            'title'     => 'Kemitraan & Konsesi PKS',
            'value'     => $kemitraanStat['valuasi'],
            'sub'       => ($kemitraanStat['aktif'] ?? 0) . ' PKS Aktif dari ' . ($kemitraanStat['count'] ?? 0) . ' Kontrak',
            'badge'     => ($kemitraanStat['aktif'] ?? 0) . ' Aktif',
            'alert'     => $kemitraanBadgeAlert,
            'color'     => 'cyan',
            'href'      => ($user?->canAccess('kemitraan') ?? false) ? route('master.kemitraan') : null,
        ],
        [
            'icon'      => '🔄',
            'title'     => 'Mutasi Internal & Antar-OPD',
            'value'     => number_format((int) (($mutasiStat['internal'] ?? 0) + ($mutasiStat['eksternal'] ?? 0)), 0, ',', '.') . ' Mutasi',
            'sub'       => ($mutasiStat['internal'] ?? 0) . ' Internal • ' . ($mutasiStat['eksternal'] ?? 0) . ' Eksternal (' . ($mutasiStat['eksternal_valuasi'] ?? 'Rp 0') . ')',
            'badge'     => ($mutasiStat['internal_selesai'] ?? 0) . ' Sah',
            'alert'     => null,
            'color'     => 'indigo',
            'href'      => $mutasiRoute,
        ],
        [
            'icon'      => '📑',
            'title'     => 'Reklasifikasi & Koreksi 108',
            'value'     => $reklasStat['valuasi'],
            'sub'       => 'Reklasifikasi KIB, Hibah, & Koreksi LHP',
            'badge'     => $reklasStat['count'] . ' Riwayat',
            'alert'     => null,
            'color'     => 'purple',
            'href'      => ($user?->canAccess('reklas') ?? false) ? route('master.reklasifikasi') : null,
        ],
        [
            'icon'      => '📜',
            'title'     => 'BAST Triwulan & Tutup Buku',
            'value'     => $bastStat['latest_locked'],
            'sub'       => ($bastStat['bast_signed'] ?? 0) . '/' . ($bastStat['bast_total'] ?? 0) . ' BAST TTE • ' . ($bastStat['locked_count'] ?? 0) . ' Periode Terkunci',
            'badge'     => ($bastStat['bast_signed'] ?? 0) . ' TTE',
            'alert'     => null,
            'color'     => 'teal',
            'href'      => ($user?->canAccess('bast') ?? false) ? route('bast.index') : null,
        ],
    ];
@endphp

<!-- Baris 1: Grafik Komposisi Kategori KIB (PMDN 108) & Top Unit/Ruangan -->
<div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">
    <!-- Grafik 1: Komposisi Aset per Kategori KIB & ATB -->
    <div class="bg-slate-900/90 border border-slate-800 rounded-3xl shadow-xl p-6 flex flex-col justify-between min-w-0 backdrop-blur-md">
        <div>
            <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
                <div class="inline-flex items-center space-x-2 px-3 py-1 rounded-full bg-indigo-500/10 text-indigo-300 border border-indigo-500/30 text-xs font-bold">
                    <span class="w-2 h-2 rounded-full bg-indigo-400 animate-pulse"></span>
                    <span>KLASIFIKASI PMDN 108</span>
                </div>
                <div class="inline-flex items-center bg-slate-950/90 border border-slate-800 rounded-xl p-1 text-[11px] font-bold">
                    <button type="button" id="btnKibValuasi" onclick="window.switchKibChartMode && window.switchKibChartMode('valuasi')"
                        class="px-3 py-1 rounded-lg bg-indigo-500 text-slate-950 font-extrabold transition-all shadow-sm">
                        Valuasi (Rp)
                    </button>
                    <button type="button" id="btnKibVolume" onclick="window.switchKibChartMode && window.switchKibChartMode('volume')"
                        class="px-3 py-1 rounded-lg text-slate-400 hover:text-white transition-all">
                        Volume (Unit)
                    </button>
                </div>
            </div>
            <h3 class="text-base font-extrabold text-white">Komposisi Aset per Kategori KIB &amp; ATB</h3>
            <p class="text-xs text-slate-400 mt-0.5">Sebaran nilai perolehan &amp; kuantitas aset menurut penggolongan KIB A–F, ATB, &amp; Ekstrakomptabel</p>
        </div>

        <div class="relative w-full h-[260px] sm:h-[280px] mt-4">
            <canvas id="kibCompositionChart"></canvas>
        </div>
    </div>

    <!-- Grafik 2: Top 6 Unit / Ruangan RSUD Pemegang Aset Terbanyak -->
    <div class="bg-slate-900/90 border border-slate-800 rounded-3xl shadow-xl p-6 flex flex-col justify-between min-w-0 backdrop-blur-md">
        <div>
            <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
                <div class="inline-flex items-center space-x-2 px-3 py-1 rounded-full bg-cyan-500/10 text-cyan-300 border border-cyan-500/30 text-xs font-bold">
                    <span class="w-2 h-2 rounded-full bg-cyan-400 animate-pulse"></span>
                    <span>TOP RUANGAN / UNIT RSUD</span>
                </div>
                <span class="text-xs font-mono font-bold text-cyan-300">
                    {{ number_format($totalTerdistribusiUnit ?? 0, 0, ',', '.') }} Register Terpasang
                </span>
            </div>
            <h3 class="text-base font-extrabold text-white">Sebaran Aset Terbanyak per Unit Kerja</h3>
            <p class="text-xs text-slate-400 mt-0.5">6 unit ruangan/instalasi dengan jumlah register barang aktif terbanyak</p>
        </div>

        <div class="relative w-full h-[260px] sm:h-[280px] mt-4 flex items-center justify-center">
            @if(!empty($chartTopUnitLabels) && count($chartTopUnitLabels) > 0)
                <canvas id="topUnitsChart"></canvas>
            @else
                <div class="text-center px-6 py-8 rounded-2xl border border-dashed border-slate-800 bg-slate-950/50 w-full">
                    <div class="text-2xl mb-2">🏥</div>
                    <p class="text-xs font-bold text-slate-300">Belum ada register aset yang terdistribusi ke unit ruangan.</p>
                    <p class="text-[11px] text-slate-500 mt-1">Grafik akan otomatis muncul setelah aset didistribusikan melalui modul Distribusi.</p>
                </div>
            @endif
        </div>
    </div>
</div>

<!-- Baris 2: Ekosistem Fitur Tambahan (Grafik Aktivitas + 6 Panel Ringkasan Real-Time) -->
<div class="grid grid-cols-1 xl:grid-cols-12 gap-6 mb-8">
    <!-- Grafik 3: Aktivitas & Nilai Modul Tambahan -->
    <div class="xl:col-span-5 bg-slate-900/90 border border-slate-800 rounded-3xl shadow-xl p-6 flex flex-col justify-between min-w-0 backdrop-blur-md">
        <div>
            <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
                <div class="inline-flex items-center space-x-2 px-3 py-1 rounded-full bg-emerald-500/10 text-emerald-300 border border-emerald-500/30 text-xs font-bold">
                    <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
                    <span>SIKLUS &amp; FITUR TAMBAHAN</span>
                </div>
                <div class="inline-flex items-center bg-slate-950/90 border border-slate-800 rounded-xl p-1 text-[11px] font-bold">
                    <button type="button" id="btnModulCount" onclick="window.switchModulChartMode && window.switchModulChartMode('count')"
                        class="px-3 py-1 rounded-lg bg-emerald-500 text-slate-950 font-extrabold transition-all shadow-sm">
                        Transaksi
                    </button>
                    <button type="button" id="btnModulValuasi" onclick="window.switchModulChartMode && window.switchModulChartMode('valuasi')"
                        class="px-3 py-1 rounded-lg text-slate-400 hover:text-white transition-all">
                        Valuasi (Rp)
                    </button>
                </div>
            </div>
            <h3 class="text-base font-extrabold text-white">Statistik Modul Tambahan SIMAT-RK</h3>
            <p class="text-xs text-slate-400 mt-0.5">Perbandingan volume transaksi &amp; nilai pada Belanja Barang, Hibah, Kemitraan, Mutasi, &amp; Reklasifikasi</p>
        </div>

        <div class="relative w-full h-[270px] sm:h-[290px] mt-4">
            <canvas id="moduleActivityChart"></canvas>
        </div>
    </div>

    <!-- Panel Kanan: Radar Status Real-Time Fitur Tambahan -->
    <div class="xl:col-span-7 bg-slate-900/90 border border-slate-800 rounded-3xl shadow-xl p-6 flex flex-col justify-between min-w-0 backdrop-blur-md">
        <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
            <div>
                <h3 class="text-base font-extrabold text-white flex items-center gap-2">
                    <span class="w-2 h-2 rounded-full bg-cyan-400"></span>
                    <span>Ringkasan Operasional Modul Tambahan</span>
                </h3>
                <p class="text-xs text-slate-400 mt-0.5">Pemantauan langsung dokumen perolehan khusus, konsesi mitra, mutasi, &amp; pengesahan buku</p>
            </div>
            <span class="px-2.5 py-1 rounded-lg bg-slate-950 border border-slate-800 text-[10px] font-mono text-slate-400">
                Data Aktual Live DB
            </span>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
            @foreach($featureMonitors as $card)
                @php
                    $accentClasses = match ($card['color']) {
                        'amber'   => 'hover:border-amber-500/40 hover:shadow-amber-500/10',
                        'emerald' => 'hover:border-emerald-500/40 hover:shadow-emerald-500/10',
                        'cyan'    => 'hover:border-cyan-500/40 hover:shadow-cyan-500/10',
                        'indigo'  => 'hover:border-indigo-500/40 hover:shadow-indigo-500/10',
                        'purple'  => 'hover:border-purple-500/40 hover:shadow-purple-500/10',
                        default   => 'hover:border-teal-500/40 hover:shadow-teal-500/10',
                    };
                    $badgeClasses = match ($card['color']) {
                        'amber'   => 'bg-amber-500/10 text-amber-300 border-amber-500/30',
                        'emerald' => 'bg-emerald-500/10 text-emerald-300 border-emerald-500/30',
                        'cyan'    => 'bg-cyan-500/10 text-cyan-300 border-cyan-500/30',
                        'indigo'  => 'bg-indigo-500/10 text-indigo-300 border-indigo-500/30',
                        'purple'  => 'bg-purple-500/10 text-purple-300 border-purple-500/30',
                        default   => 'bg-teal-500/10 text-teal-300 border-teal-500/30',
                    };
                    $tag = !empty($card['href']) ? 'a' : 'div';
                @endphp

                <{{ $tag }}
                    @if(!empty($card['href'])) href="{{ $card['href'] }}" @endif
                    class="group rounded-2xl bg-slate-950/75 border border-slate-800/90 p-4 transition-all shadow-lg {{ !empty($card['href']) ? $accentClasses . ' cursor-pointer' : 'opacity-90' }}">
                    <div class="flex items-start justify-between gap-2 mb-2">
                        <div class="flex items-center space-x-2 min-w-0">
                            <span class="text-base shrink-0">{{ $card['icon'] }}</span>
                            <span class="text-[11px] font-bold uppercase tracking-wider text-slate-300 truncate">{{ $card['title'] }}</span>
                        </div>
                        <div class="flex items-center gap-1.5 shrink-0">
                            @if(!empty($card['alert']))
                                <span class="px-2 py-0.5 rounded-md text-[9px] font-extrabold bg-rose-500/15 text-rose-300 border border-rose-500/30 animate-pulse">
                                    {{ $card['alert'] }}
                                </span>
                            @endif
                            <span class="px-2 py-0.5 rounded-md text-[10px] font-bold font-mono border {{ $badgeClasses }}">
                                {{ $card['badge'] }}
                            </span>
                        </div>
                    </div>

                    <div class="flex items-baseline justify-between gap-2">
                        <p class="text-base sm:text-lg font-black text-white font-mono tracking-tight truncate">{{ $card['value'] }}</p>
                        @if(!empty($card['href']))
                            <span class="text-[11px] font-bold text-slate-500 group-hover:text-white group-hover:translate-x-0.5 transition-all shrink-0">&rarr;</span>
                        @endif
                    </div>
                    <p class="text-[11px] text-slate-400 mt-1 truncate">{{ $card['sub'] }}</p>
                </{{ $tag }}>
            @endforeach
        </div>
    </div>
</div>
