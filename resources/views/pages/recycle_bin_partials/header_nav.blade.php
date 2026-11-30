@php
    $modulesList = [
        ['id' => 'sk_penghapusan', 'name' => 'SK Penghapusan', 'icon' => '📋', 'desc' => 'Penghapusan Resmi BMD & Register NIBAR (Kolom 11 RMB)'],
        ['id' => 'unit', 'name' => 'Unit & Paviliun', 'icon' => '🏥', 'desc' => 'Ruangan, Paviliun & Lokasi Penempatan RSUD'],
        ['id' => 'distribusi', 'name' => 'Distribusi Aset', 'icon' => '🚚', 'desc' => 'Pengajuan & Dokumen BAST Distribusi Antar-Ruang'],
        ['id' => 'mutasi', 'name' => 'Mutasi Aset', 'icon' => '🔄', 'desc' => 'Mutasi Internal (Ruangan) & Eksternal (OPD)'],
        ['id' => 'belanja_modal', 'name' => 'Belanja Modal', 'icon' => '🏛️', 'desc' => 'Paket Pengadaan Belanja Modal APBD/BLUD & NIBAR'],
        ['id' => 'hibah', 'name' => 'Hibah Aset', 'icon' => '🎁', 'desc' => 'Arsip BAST Hibah Masuk & Hibah Keluar'],
        ['id' => 'kemitraan', 'name' => 'Kemitraan Aset', 'icon' => '🤝', 'desc' => 'Kerja Sama Operasi (KSO) & PKS Akun 1.5.2'],
        ['id' => 'belanja_barang', 'name' => 'Belanja Barang', 'icon' => '🛒', 'desc' => 'Faktur Belanja & Perbekalan Akun 5.1.02'],
        ['id' => 'reklas', 'name' => 'Reklasifikasi Aset', 'icon' => '⚖️', 'desc' => 'Arsip Transaksi Reklasifikasi & Koreksi 108'],
        ['id' => 'users', 'name' => 'Akun Pengguna', 'icon' => '👥', 'desc' => 'Akun Staf, Pegawai, & Otorisasi Sistem'],
    ];
@endphp

<!-- EXECUTIVE AUDIT HEADER & STREAMLINED SUMMARY -->
<div class="relative overflow-hidden rounded-3xl bg-gradient-to-r from-slate-900 via-slate-900/95 to-slate-950 border border-slate-800 p-4 sm:p-5 md:p-6 shadow-2xl">
    <style>
        /* Mode Layar Medium ke Bawah (< 1024px): Rata Tengah Simetris */
        @media (max-width: 1023px) {
            .rb-header-wrap {
                flex-direction: column !important;
                align-items: center !important;
                text-align: center !important;
                gap: 1.25rem !important;
            }
            .rb-header-text {
                display: flex !important;
                flex-direction: column !important;
                align-items: center !important;
                text-align: center !important;
                width: 100% !important;
            }
            .rb-badge,
            .rb-title,
            .rb-desc {
                margin-left: auto !important;
                margin-right: auto !important;
                justify-content: center !important;
                text-align: center !important;
            }
            .rb-stats-dock {
                justify-content: center !important;
                width: 100% !important;
            }
            .rb-stats-card {
                text-align: center !important;
            }
            .rb-stats-val {
                justify-content: center !important;
            }
            .rb-time-pills {
                justify-content: center !important;
                flex-wrap: wrap !important;
                width: 100% !important;
            }
            .rb-toolbar-footer {
                flex-direction: column !important;
                align-items: center !important;
                text-align: center !important;
                gap: 0.375rem !important;
            }
            .rb-mod-popover {
                max-width: calc(100vw - 2.5rem) !important;
            }
        }
        /* Mode Desktop Luas (>= 1024px): Rata Kiri Standar */
        @media (min-width: 1024px) {
            .rb-header-wrap {
                flex-direction: row !important;
                align-items: center !important;
                justify-content: space-between !important;
            }
            .rb-header-text {
                display: flex !important;
                flex-direction: column !important;
                align-items: flex-start !important;
                text-align: left !important;
            }
            .rb-badge,
            .rb-title,
            .rb-desc {
                margin-left: 0 !important;
                margin-right: 0 !important;
                justify-content: flex-start !important;
                text-align: left !important;
            }
            .rb-stats-dock {
                justify-content: flex-end !important;
                width: auto !important;
            }
            .rb-stats-card {
                text-align: left !important;
            }
            .rb-stats-val {
                justify-content: flex-start !important;
            }
            .rb-time-pills {
                justify-content: flex-start !important;
                width: auto !important;
            }
            .rb-toolbar-footer {
                flex-direction: row !important;
                align-items: center !important;
                justify-content: space-between !important;
                text-align: left !important;
            }
        }
    </style>

    <div class="absolute -right-12 -top-12 w-64 h-64 bg-red-500/10 rounded-full blur-3xl pointer-events-none"></div>
    <div class="absolute right-40 -bottom-10 w-48 h-48 bg-emerald-500/10 rounded-full blur-2xl pointer-events-none"></div>

    <div class="rb-header-wrap relative z-10 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
        <div class="rb-header-text min-w-0">
            <div class="rb-badge inline-flex items-center space-x-2 px-3 py-1 rounded-full bg-red-500/15 border border-red-500/30 text-red-300 text-xs font-bold mb-2 shadow-sm max-w-full">
                <span>♻️ Audit Trail & Central Recycle Bin</span>
            </div>
            <h1 class="rb-title text-xl md:text-2xl font-black text-white tracking-tight flex flex-wrap items-center gap-2.5">
                <span>Pusat Data Terhapus</span>
                <span class="text-xs px-2.5 py-0.5 rounded-full bg-slate-800 text-slate-300 border border-slate-700/80 font-normal">SIMAT-RK</span>
            </h1>
            <p class="rb-desc text-slate-400 text-xs mt-1 max-w-xl leading-relaxed">
                Arsip terpusat seluruh inventaris dan dokumen transaksi yang dinonaktifkan sementara. Pulihkan data ke katalog aktif atau musnahkan secara permanen.
            </p>
        </div>

        <!-- EXECUTIVE AUDIT SUMMARY (COMPACT DOCK) -->
        <div class="rb-stats-dock flex items-center gap-2.5 sm:gap-3 shrink-0 flex-wrap">
            <div class="rb-stats-card px-4 py-2.5 rounded-2xl bg-slate-950/80 border border-slate-800 text-left shadow-inner min-w-[120px]">
                <span class="text-[9.5px] uppercase tracking-wider font-bold text-slate-400 block">Total Terhapus</span>
                <div class="rb-stats-val flex items-baseline gap-1 mt-0.5">
                    <span class="text-xl font-black text-white font-mono" x-text="totalCount">{{ $totalAllDeleted ?? 0 }}</span>
                    <span class="text-[10px] text-slate-400">item</span>
                </div>
            </div>
            <div class="rb-stats-card px-4 py-2.5 rounded-2xl bg-slate-950/80 border border-slate-800 text-left shadow-inner min-w-[130px]">
                <span class="text-[9.5px] uppercase tracking-wider font-bold text-slate-400 block">Aktivitas 30 Hari</span>
                <div class="rb-stats-val flex items-baseline gap-1 mt-0.5">
                    <span class="text-xl font-black text-amber-400 font-mono" x-text="totalThisMonth">{{ $totalThisMonth ?? 0 }}</span>
                    <span class="text-[10px] text-amber-500/80">arsip</span>
                </div>
            </div>
            <div class="px-3.5 py-2.5 rounded-2xl bg-emerald-500/10 border border-emerald-500/25 flex items-center gap-2 text-left">
                <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse shrink-0"></span>
                <div>
                    <span class="text-[10px] uppercase font-bold text-emerald-300 block leading-tight">Audit Log</span>
                    <span class="text-[10px] text-slate-400 block leading-tight">Terlindungi</span>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- UNIFIED CONTROL TOOLBAR: MODULE DROPDOWN + SEARCH + QUICK TIME FILTERS -->
<div class="bg-slate-900/90 border border-slate-800 rounded-3xl p-4 shadow-xl space-y-4">
    <div class="flex flex-wrap xl:flex-nowrap items-end justify-between gap-3.5">
        
        <!-- 1. BESPOKE MODULE DROPDOWN SELECTOR (CUSTOM LUXURY POPOVER, NEVER CLIPPED) -->
        <div class="relative order-1 w-full sm:flex-1 min-w-0 sm:min-w-[220px] sm:max-w-md xl:flex-none xl:w-72 shrink-0" @click.outside="openModDropdown = false" @keydown.escape.window="openModDropdown = false">
            <div class="flex items-center justify-between mb-1.5 h-4 gap-2">
                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 flex items-center gap-1.5">
                    <span class="w-1.5 h-1.5 rounded-full bg-cyan-400 animate-pulse"></span>
                    Kategori Modul:
                </span>
                <span class="text-[10px] text-slate-500 font-mono">{{ count($modulesList) }} Kategori Tersedia</span>
            </div>

            <!-- TRIGGER BUTTON -->
            <button type="button" @click="openModDropdown = !openModDropdown"
                class="w-full bg-slate-950 border border-slate-700/80 hover:border-cyan-500/80 rounded-2xl p-2.5 px-3.5 shadow-lg transition-all flex items-center justify-between gap-3 cursor-pointer group focus:outline-none focus:ring-2 focus:ring-cyan-500/40 text-left">
                
                <div class="flex items-center gap-2.5 min-w-0">
                    <div class="w-9 h-9 rounded-xl bg-slate-900 border border-slate-800 flex items-center justify-center text-lg shrink-0 group-hover:scale-105 transition-transform shadow-inner">
                        <span x-text="activeModuleIcon">📦</span>
                    </div>
                    <div class="min-w-0">
                        <span class="text-xs font-black text-white group-hover:text-cyan-300 transition-colors block truncate" x-text="activeModuleName">Master ASTAP</span>
                        <span class="text-[10px] text-slate-400 block truncate" x-text="getModuleCount(activeModule) + ' data terhapus'">{{ ($moduleStats[$activeTab]['count'] ?? 0) }} data terhapus</span>
                    </div>
                </div>

                <div class="flex items-center gap-2 shrink-0">
                    <span class="px-2 py-0.5 rounded-lg text-[10px] font-mono font-bold"
                        :class="getModuleCount(activeModule) > 0 ? 'bg-red-500/20 text-red-300 border border-red-500/30' : 'bg-slate-800 text-slate-400'"
                        x-text="getModuleCount(activeModule)">{{ ($moduleStats[$activeTab]['count'] ?? 0) }}</span>
                    <svg class="w-4 h-4 text-cyan-400 transition-transform duration-200" :class="openModDropdown ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 9l-7 7-7-7"/>
                    </svg>
                </div>
            </button>

            <!-- FLOATING POPOVER (ABSOLUTE, Z-50, UNCLIPPED!) -->
            <div x-show="openModDropdown"
                 x-transition:enter="transition ease-out duration-150 transform"
                 x-transition:enter-start="opacity-0 translate-y-2 scale-98"
                 x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                 x-transition:leave="transition ease-in duration-100 transform"
                 x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                 x-transition:leave-end="opacity-0 translate-y-2 scale-98"
                 class="rb-mod-popover absolute left-0 top-full mt-2 w-full sm:w-[480px] z-50 bg-slate-950/98 backdrop-blur-2xl border border-slate-700 rounded-3xl p-3 shadow-2xl shadow-black ring-1 ring-white/10"
                 style="display: none;">
                
                <div class="p-2 pb-2 mb-2 border-b border-slate-800/80 flex items-center justify-between">
                    <span class="text-[10.5px] font-extrabold uppercase tracking-wider text-slate-400">Pilih Kategori Inventaris</span>
                    <span class="text-[10px] text-slate-500">{{ count($modulesList) }} Modul</span>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-1.5 max-h-[360px] overflow-y-auto">
                    @foreach($modulesList as $mod)
                        <button type="button" @click="changeTab('{{ $mod['id'] }}'); openModDropdown = false;"
                            class="p-2 rounded-xl border text-left transition-all flex items-center justify-between gap-2.5 cursor-pointer group/item"
                            :class="activeModule === '{{ $mod['id'] }}'
                                ? 'bg-slate-900 border-cyan-500/80 shadow-md shadow-cyan-500/10'
                                : 'bg-slate-900/40 hover:bg-slate-900 border-slate-800/80 hover:border-slate-700'">
                            
                            <div class="flex items-center gap-2 min-w-0">
                                <div class="w-8 h-8 rounded-lg flex items-center justify-center text-sm shrink-0"
                                    :class="activeModule === '{{ $mod['id'] }}' ? 'bg-cyan-500/20 border border-cyan-500/40' : 'bg-slate-950 border border-slate-800'">
                                    <span>{{ $mod['icon'] }}</span>
                                </div>
                                <div class="min-w-0">
                                    <div class="flex items-center gap-1">
                                        <span class="text-xs font-bold truncate"
                                            :class="activeModule === '{{ $mod['id'] }}' ? 'text-cyan-300' : 'text-slate-200 group-hover/item:text-white'">
                                            {{ $mod['name'] }}
                                        </span>
                                        <template x-if="activeModule === '{{ $mod['id'] }}'">
                                            <span class="text-cyan-400 text-[10px] font-black">✓</span>
                                        </template>
                                    </div>
                                    <span class="text-[9.5px] text-slate-400 truncate block">{{ $mod['desc'] }}</span>
                                </div>
                            </div>

                            <span class="px-1.5 py-0.5 rounded text-[10px] font-mono font-bold shrink-0"
                                :class="{
                                    'bg-red-500 text-white shadow-sm': getModuleCount('{{ $mod['id'] }}') > 0,
                                    'bg-slate-800 text-slate-500': getModuleCount('{{ $mod['id'] }}') === 0
                                }">
                                <span x-text="getModuleCount('{{ $mod['id'] }}')">0</span>
                            </span>
                        </button>
                    @endforeach
                </div>
            </div>
        </div>

        <!-- 2. QUICK TIME FILTER PRESETS (ORDER-2 DI MINIMIZE SUPAYA BERDAMPINGAN DENGAN KATEGORI MODUL) -->
        <div class="order-2 w-full sm:w-auto xl:order-3 shrink-0">
            <div class="flex items-center justify-between mb-1.5 h-4 gap-2">
                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 flex items-center gap-1.5">
                    <span class="w-1.5 h-1.5 rounded-full bg-amber-400"></span>
                    Filter Waktu:
                </span>
                <span class="text-[10px] text-slate-500 font-mono" x-text="timeFilter === 'all' ? 'Semua Waktu' : (timeFilter === '7d' ? '7 Hari Terakhir' : '30 Hari Terakhir')"></span>
            </div>
            <div class="rb-time-pills flex items-center p-1 bg-slate-950 rounded-2xl border border-slate-800/80 shadow-inner gap-1">
                <button type="button" @click="setTimeFilter('all')"
                    :class="timeFilter === 'all' 
                        ? 'bg-slate-800 text-white font-bold shadow-sm' 
                        : 'text-slate-400 hover:text-slate-200'"
                    class="px-3 py-1.5 rounded-xl text-xs transition-all cursor-pointer whitespace-nowrap">
                    Semua
                </button>
                <button type="button" @click="setTimeFilter('7d')"
                    :class="timeFilter === '7d' 
                        ? 'bg-amber-500/20 text-amber-300 font-bold border border-amber-500/40 shadow-sm' 
                        : 'text-slate-400 hover:text-slate-200 border border-transparent'"
                    class="px-3 py-1.5 rounded-xl text-xs transition-all cursor-pointer flex items-center gap-1 whitespace-nowrap">
                    <span>⚡ 7 Hari</span>
                </button>
                <button type="button" @click="setTimeFilter('30d')"
                    :class="timeFilter === '30d' 
                        ? 'bg-rose-500/20 text-rose-300 font-bold border border-rose-500/40 shadow-sm' 
                        : 'text-slate-400 hover:text-slate-200 border border-transparent'"
                    class="px-3 py-1.5 rounded-xl text-xs transition-all cursor-pointer flex items-center gap-1 whitespace-nowrap">
                    <span>📅 30 Hari</span>
                </button>
            </div>
        </div>

        <!-- 3. SEARCH INPUT (ORDER-3 DI MINIMIZE AGAR LEBAR 100% DI BARIS KE-2, ORDER-2 DI FULLSCREEN UNTUK MENGISI RUANG TENGAH) -->
        <div class="relative order-3 xl:order-2 w-full xl:w-auto xl:flex-1 min-w-0 sm:min-w-[240px]">
            <div class="flex items-center justify-between mb-1.5 h-4 gap-2">
                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 flex items-center gap-1.5 shrink-0">
                    <span class="w-1.5 h-1.5 rounded-full bg-slate-500"></span>
                    Pencarian Data:
                </span>
                <span class="text-[10px] text-slate-500 truncate" x-text="'Cari di ' + activeModuleName"></span>
            </div>
            <div class="relative">
                <input type="text" x-model="searchQuery" :placeholder="searchPlaceholder"
                    class="w-full bg-slate-950 border border-slate-800 hover:border-slate-700 rounded-2xl px-4 py-2.5 pl-11 text-xs text-white placeholder-slate-500 focus:outline-none focus:border-red-500 focus:ring-1 focus:ring-red-500/50 transition-all">
                <svg class="w-4 h-4 text-red-400 absolute left-4 top-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                <button type="button" x-show="searchQuery" @click="searchQuery = ''" class="absolute right-3.5 top-2.5 text-slate-500 hover:text-white text-xs font-bold">&times;</button>
            </div>
        </div>

    </div>

    <!-- STATUS INFO BARIS BAWAH -->
    <div class="rb-toolbar-footer pt-3 border-t border-slate-800/60 flex items-center justify-between flex-wrap gap-2 text-[11px] text-slate-400">
        <div>
            Kategori saat ini: <strong class="text-white" x-text="activeModuleName">{{ $moduleStats[$activeTab]['name'] ?? 'Master ASTAP' }}</strong>
        </div>
        <div>
            Menampilkan <span class="font-bold text-white font-mono" x-text="filteredItems.length">{{ $moduleStats[$activeTab]['count'] ?? 0 }}</span> dari <span class="font-mono text-cyan-300 font-bold" x-text="currentList.length">{{ $moduleStats[$activeTab]['count'] ?? 0 }}</span> data terhapus
        </div>
    </div>
</div>