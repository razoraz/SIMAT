<style>
    @media (max-width: 639px) {
        .simat-imp-banner {
            text-align: center !important;
        }
        .simat-info-popover,
        .simat-notif-popover {
            position: fixed !important;
            left: 0.75rem !important;
            right: 0.75rem !important;
            top: 4.25rem !important;
            width: auto !important;
            max-width: none !important;
            margin-top: 0 !important;
            max-height: calc(100vh - 5rem) !important;
            overflow-y: auto !important;
        }
    }
    @media (min-width: 640px) {
        .simat-imp-banner {
            text-align: left !important;
        }
        .simat-info-popover {
            position: absolute !important;
            left: auto !important;
            right: 0 !important;
            top: 100% !important;
            width: 20rem !important;
            max-width: calc(100vw - 2rem) !important;
            margin-top: 0.5rem !important;
        }
        .simat-notif-popover {
            position: absolute !important;
            left: auto !important;
            right: 0 !important;
            top: 100% !important;
            width: 440px !important;
            max-width: calc(100vw - 2rem) !important;
            margin-top: 0.5rem !important;
        }
    }
</style>

@if(session()->has('impersonator_id'))
    <!-- Impersonation Floating Dock Banner -->
    <div class="simat-imp-banner bg-gradient-to-r from-amber-600 via-rose-600 to-amber-700 text-white px-4 py-2 flex flex-col sm:flex-row items-center justify-between gap-2 text-center text-xs font-bold shadow-2xl z-[9999] sticky top-0 border-b border-rose-400/40">
        <div class="flex items-center justify-center sm:justify-start space-x-2.5 min-w-0">
            <span class="text-base animate-pulse shrink-0">👁️</span>
            <div class="min-w-0">
                <span>Mode Impersonasi: Sedang mengakses SIMAT-RK sebagai <strong>{{ Auth::user()->name }}</strong> ({{ strtoupper(str_replace('_', ' ', Auth::user()->role)) }})</span>
                @if(Auth::user()->unit)
                    <span class="text-amber-200 text-[11px] font-normal"> • Unit: {{ Auth::user()->unit }}</span>
                @endif
            </div>
        </div>
        <form action="{{ route('impersonate.leave') }}" method="POST" class="m-0 shrink-0">
            @csrf
            <button type="submit" class="px-3 py-1 rounded-xl bg-slate-950/80 hover:bg-black text-amber-300 hover:text-white border border-amber-400/40 text-xs font-extrabold transition-all active:scale-95 flex items-center space-x-1.5 shadow-md">
                <span>⬅</span>
                <span>Kembali ke Master Admin</span>
            </button>
        </form>
    </div>
@endif

<!-- TOPBAR SIMAT-RK -->
<header class="h-16 bg-slate-900/95 backdrop-blur-md border-b border-slate-800 px-4 sm:px-6 flex items-center justify-between z-30 sticky top-0 shadow-lg shadow-black/20">
    <!-- Left Section: Hamburger & Breadcrumb -->
    <div class="flex items-center space-x-3 sm:space-x-4">
        @if(!($noSidebar ?? false))
        <button type="button" @click="sidebarOpen = !sidebarOpen"
            class="p-2 rounded-xl text-slate-400 hover:text-white hover:bg-slate-800/80 focus:outline-none transition-all"
            aria-label="Toggle Navigation">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
            </svg>
        </button>
        @else
        <a href="{{ route('astap.index') }}"
           class="inline-flex items-center space-x-1.5 px-3 py-1.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-300 hover:text-white text-xs font-bold border border-slate-700 transition-all shadow-sm">
            <span>⬅</span>
            <span>Kembali ke ASTAP</span>
        </a>
        @endif

        <div>
            <h1 class="text-sm font-bold text-white tracking-tight">@yield('page-title', 'Dashboard')</h1>
            <p class="text-[11px] text-slate-400 hidden sm:block">@yield('breadcrumb', 'Beranda Utama SIMAT-RK')</p>
        </div>
    </div>

    <!-- Right Section: Info Role, Notifikasi, User Profile -->
    <div class="flex items-center space-x-2 sm:space-x-3">

        @php
            $user = Auth::user();
            $helpContext = \App\Services\PageHelpService::getContext($user);
            $role = $helpContext['role'];
            $roleInfo = $helpContext['roleInfo'];
            $currentGuide = $helpContext['currentGuide'];
            $quickMap = $helpContext['quickMap'];
        @endphp

        <!-- Tombol Info & Bantuan Kontekstual Halaman (Hover Peek + Click Full Modal) -->
        <div x-data="systemHelpComponent()" class="relative" @mouseleave="infoOpen = false">
            <button type="button"
                @mouseenter="if (!helpModalOpen) infoOpen = true"
                @click="openHelpModal()"
                class="p-2 rounded-xl text-slate-400 hover:text-cyan-400 hover:bg-slate-800/80 focus:outline-none transition-all relative cursor-pointer"
                title="Bantuan Fungsi Halaman, Tombol Aksi & Hak Akses Role">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
            </button>

            <!-- Popover Quick Peek Saat Hover -->
            <div x-show="infoOpen && !helpModalOpen" x-cloak
                 x-transition:enter="transition ease-out duration-200 transform opacity-0 scale-95"
                 x-transition:enter-start="opacity-0 scale-95"
                 x-transition:enter-end="opacity-100 scale-100"
                 x-transition:leave="transition ease-in duration-150 transform opacity-100 scale-100"
                 x-transition:leave-start="opacity-100 scale-100"
                 x-transition:leave-end="opacity-0 scale-95"
                 class="simat-info-popover bg-slate-900/95 backdrop-blur-xl border border-slate-800 rounded-2xl shadow-2xl p-4 z-50 pointer-events-auto">
                <div class="flex items-center space-x-2.5 mb-2.5 pb-2 border-b border-slate-800">
                    <div class="w-8 h-8 rounded-xl bg-cyan-500/15 border border-cyan-500/30 text-cyan-400 flex items-center justify-center text-sm shrink-0">
                        {{ $currentGuide['icon'] ?? '🧭' }}
                    </div>
                    <div class="min-w-0">
                        <h4 class="text-xs font-bold text-white truncate">{{ $currentGuide['title'] ?? 'Panduan Halaman' }}</h4>
                        <span class="inline-block text-[10px] font-bold px-2 py-0.5 rounded-md border mt-0.5 {{ $roleInfo['badgeBg'] }}">
                            {{ $roleInfo['title'] }}
                        </span>
                    </div>
                </div>
                <p class="text-[11px] text-slate-300 leading-relaxed line-clamp-3">
                    {{ $currentGuide['purpose'] ?? $roleInfo['desc'] }}
                </p>
                <div class="mt-3 pt-2.5 border-t border-slate-800/80 flex items-center justify-between gap-2">
                    <span class="text-[10px] text-slate-500">Klik tombol <strong class="text-cyan-400">(i)</strong> untuk detail</span>
                    <button type="button"
                            @click="openHelpModal()"
                            class="px-2.5 py-1 rounded-lg bg-cyan-500/20 hover:bg-cyan-500/30 text-cyan-300 border border-cyan-500/40 text-[10.5px] font-bold transition-all cursor-pointer">
                        Lihat Fungsi Tombol →
                    </button>
                </div>
            </div>

            {{-- Modal Panduan Lengkap Kontekstual --}}
            @include('partials.topbar_help_modal')
        </div>

        <script>
            function systemHelpComponent() {
                return {
                    infoOpen: false,
                    helpModalOpen: false,
                    activeTab: 'page',
                    helpSearch: '',
                    guide: @json($currentGuide ?? []),
                    quickMap: @json($quickMap ?? []),

                    openHelpModal() {
                        this.infoOpen = false;
                        this.activeTab = 'page';
                        this.helpSearch = '';
                        this.helpModalOpen = true;
                    },

                    closeHelpModal() {
                        this.helpModalOpen = false;
                    },

                    get filteredButtons() {
                        const list = Array.isArray(this.guide?.buttons) ? this.guide.buttons : [];
                        const q = (this.helpSearch || '').toLowerCase().trim();
                        if (!q) return list;
                        return list.filter(b =>
                            (b.label || '').toLowerCase().includes(q) ||
                            (b.desc || '').toLowerCase().includes(q) ||
                            (b.note || '').toLowerCase().includes(q)
                        );
                    },

                    get filteredQuickMap() {
                        const list = Array.isArray(this.quickMap) ? this.quickMap : [];
                        const q = (this.helpSearch || '').toLowerCase().trim();
                        if (!q) return list;
                        return list.filter(pg =>
                            (pg.title || '').toLowerCase().includes(q) ||
                            (pg.badge || '').toLowerCase().includes(q) ||
                            (pg.summary || '').toLowerCase().includes(q)
                        );
                    },

                    buttonBadgeClass(color) {
                        const map = {
                            emerald: 'bg-emerald-500/15 text-emerald-300 border-emerald-500/35',
                            cyan: 'bg-cyan-500/15 text-cyan-300 border-cyan-500/35',
                            indigo: 'bg-indigo-500/15 text-indigo-300 border-indigo-500/35',
                            amber: 'bg-amber-500/15 text-amber-300 border-amber-500/35',
                            rose: 'bg-rose-500/15 text-rose-300 border-rose-500/35',
                            purple: 'bg-purple-500/15 text-purple-300 border-purple-500/35',
                            teal: 'bg-teal-500/15 text-teal-300 border-teal-500/35',
                            slate: 'bg-slate-800 text-slate-300 border-slate-700',
                        };
                        return map[color] || map.cyan;
                    },
                };
            }
        </script>

        <!-- Tombol Notifikasi Systems -->
        <div x-data="systemNotificationComponent()" class="relative">

            <!-- Bell Button (Klik untuk melihat daftar tanpa otomatis menandai terbaca semua) -->
            <button type="button" @click="notifOpen = !notifOpen"
                class="p-2 rounded-xl text-slate-400 hover:text-white hover:bg-slate-800/80 focus:outline-none transition-all relative group"
                title="Notifikasi">
                <svg class="w-5 h-5 transition-transform group-hover:scale-110" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
                </svg>

                <!-- Badge Titik Hijau Berkedip -->
                <span x-show="unreadCount > 0" x-cloak class="absolute top-1.5 right-1.5 flex h-2.5 w-2.5">
                    <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span>
                    <span class="relative inline-flex rounded-full h-2.5 w-2.5 bg-emerald-500 ring-2 ring-slate-900"></span>
                </span>
            </button>

            <!-- Dropdown Notifikasi -->
            <div x-show="notifOpen" x-cloak @click.away="notifOpen = false"
                 x-transition:enter="transition ease-out duration-200 transform opacity-0 scale-95"
                 x-transition:enter-start="opacity-0 scale-95"
                 x-transition:enter-end="opacity-100 scale-100"
                 x-transition:leave="transition ease-in duration-150 transform opacity-100 scale-100"
                 x-transition:leave-start="opacity-100 scale-100"
                 x-transition:leave-end="opacity-0 scale-95"
                 class="simat-notif-popover bg-slate-900/95 backdrop-blur-xl border border-slate-800 rounded-2xl shadow-2xl overflow-hidden z-50">
                
                <!-- Header Notifikasi -->
                <div class="px-4 py-3 border-b border-slate-800 flex items-center justify-between bg-slate-950/60">
                    <div class="flex items-center space-x-2">
                        <span class="text-xs font-bold text-white uppercase tracking-wider">Notifikasi Sistem</span>
                        <span x-show="unreadCount > 0" x-cloak
                              class="text-[10px] font-bold text-emerald-400 bg-emerald-500/10 px-2 py-0.5 rounded-full border border-emerald-500/30" 
                              x-text="unreadCount + ' Baru'"></span>
                    </div>
                    <button type="button" @click="markAllAsRead()" class="text-[11px] text-slate-400 hover:text-emerald-400 transition-colors font-medium">
                        Tandai Dibaca
                    </button>
                </div>

                <!-- Windows Desktop Notification & Sound Control Bar -->
                <template x-if="desktopPermission !== 'granted'">
                    <div class="px-3.5 py-2 bg-gradient-to-r from-emerald-950/50 via-teal-950/40 to-slate-950/60 border-b border-emerald-500/30 flex items-center justify-between gap-2">
                        <div class="flex items-center space-x-2 min-w-0">
                            <span class="text-xs">🔔</span>
                            <span class="text-[11px] text-emerald-200 font-medium truncate">Aktifkan Notifikasi Windows & Suara</span>
                        </div>
                        <button type="button" @click="requestDesktopPermission()" class="px-2.5 py-1 rounded-lg text-[10.5px] font-bold bg-emerald-500 text-slate-950 hover:bg-emerald-400 shadow-md transition-all shrink-0 flex items-center space-x-1">
                            <span>Aktifkan</span>
                        </button>
                    </div>
                </template>
                <template x-if="desktopPermission === 'granted'">
                    <div class="px-3.5 py-1.5 bg-slate-950/40 border-b border-slate-800/60 flex items-center justify-between text-[10.5px] text-slate-400">
                        <div class="flex items-center space-x-1.5 text-emerald-400 font-semibold">
                            <span class="inline-block w-2 h-2 rounded-full bg-emerald-400 shadow-sm shadow-emerald-400/50"></span>
                            <span>Windows Desktop Aktif</span>
                        </div>
                        <div class="flex items-center space-x-2.5">
                            <button type="button" @click="playChimeSound(); showDesktopToast('SIMAT-RK RSUD Dr. H. Koesnandi', 'Tes Suara & Notifikasi Windows Berhasil! 🔔', null)" 
                                    class="text-slate-300 hover:text-emerald-300 transition-colors font-semibold flex items-center space-x-1" 
                                    title="Klik untuk uji coba suara lonceng dan pop-up Windows">
                                <span>🔊 Tes Suara</span>
                            </button>
                            <span class="text-slate-700">|</span>
                            <button type="button" @click="toggleSound()" 
                                    class="transition-colors font-medium flex items-center space-x-1" 
                                    :class="soundEnabled ? 'text-cyan-400 hover:text-cyan-300' : 'text-rose-400 hover:text-rose-300 line-through'" 
                                    :title="soundEnabled ? 'Mute Suara' : 'Nyalakan Suara'">
                                <span x-text="soundEnabled ? 'Mute' : 'Muted'"></span>
                            </button>
                        </div>
                    </div>
                </template>

                <!-- Filter Cards / Chips 1 Baris Horisontal -->
                <div class="px-3 py-2 bg-slate-950/40 border-b border-slate-800/60 flex items-center gap-1.5 overflow-x-auto notif-scroll">
                    <!-- Chip: Semua -->
                    <button type="button" @click="filterType = 'all'"
                        class="flex-1 py-1.5 px-2 rounded-lg text-[10px] font-semibold transition-all border text-center flex items-center justify-center gap-1 whitespace-nowrap"
                        :class="filterType === 'all' ? 'bg-emerald-500/20 text-emerald-300 border-emerald-500/40 shadow-sm' : 'bg-slate-800/40 text-slate-400 border-slate-800 hover:text-slate-200'">
                        <span>Semua</span>
                    </button>

                    <!-- Chip: Belum Dibaca -->
                    <button type="button" @click="filterType = 'unread'"
                        class="flex-1 py-1.5 px-2 rounded-lg text-[10px] font-semibold transition-all border text-center flex items-center justify-center gap-1 whitespace-nowrap"
                        :class="filterType === 'unread' ? 'bg-rose-500/20 text-rose-300 border-rose-500/40 shadow-sm' : 'bg-slate-800/40 text-slate-400 border-slate-800 hover:text-slate-200'">
                        <span class="inline-block w-1.5 h-1.5 rounded-full bg-rose-400"></span>
                        <span>Belum Dibaca</span>
                        <span x-show="countUnreadAll > 0" x-cloak
                              class="px-1.5 py-0.2 rounded-full bg-rose-500/30 text-rose-300 text-[9px] font-bold"
                              x-text="countUnreadAll"></span>
                    </button>

                    <!-- Chip: ASTAP & Belanja Barang -->
                    <button type="button" @click="filterType = 'astap'"
                        class="shrink-0 py-1.5 px-2 rounded-lg text-[10px] font-semibold transition-all border text-center flex items-center justify-center gap-1 whitespace-nowrap"
                        :class="filterType === 'astap' ? 'bg-emerald-500/20 text-emerald-300 border-emerald-500/40 shadow-sm' : 'bg-slate-800/40 text-slate-400 border-slate-800 hover:text-slate-200'">
                        <span>📦</span> <span>ASTAP</span>
                        <span x-show="countUnreadAstap > 0" x-cloak
                              class="px-1.5 py-0.2 rounded-full bg-emerald-500/30 text-emerald-300 text-[9px] font-bold"
                              x-text="countUnreadAstap"></span>
                    </button>

                    <!-- Chip: Tutup Buku -->
                    <button type="button" @click="filterType = 'tutup_buku'"
                        class="shrink-0 py-1.5 px-2 rounded-lg text-[10px] font-semibold transition-all border text-center flex items-center justify-center gap-1 whitespace-nowrap"
                        :class="filterType === 'tutup_buku' ? 'bg-rose-500/20 text-rose-300 border-rose-500/40 shadow-sm' : 'bg-slate-800/40 text-slate-400 border-slate-800 hover:text-slate-200'">
                        <span>🔒</span> <span>Tutup Buku</span>
                        <span x-show="countUnreadTutupBuku > 0" x-cloak
                              class="px-1.5 py-0.2 rounded-full bg-rose-500/30 text-rose-300 text-[9px] font-bold"
                              x-text="countUnreadTutupBuku"></span>
                    </button>

                    <!-- Chip: Kemitraan -->
                    <button type="button" @click="filterType = 'kemitraan'"
                        class="shrink-0 py-1.5 px-2 rounded-lg text-[10px] font-semibold transition-all border text-center flex items-center justify-center gap-1 whitespace-nowrap"
                        :class="filterType === 'kemitraan' ? 'bg-cyan-500/20 text-cyan-300 border-cyan-500/40 shadow-sm' : 'bg-slate-800/40 text-slate-400 border-slate-800 hover:text-slate-200'">
                        <span>🤝</span> <span>Kemitraan</span>
                        <span x-show="countUnreadKemitraan > 0" x-cloak
                              class="px-1.5 py-0.2 rounded-full bg-cyan-500/30 text-cyan-300 text-[9px] font-bold"
                              x-text="countUnreadKemitraan"></span>
                    </button>

                    <!-- Chip: Distribusi -->
                    <button type="button" @click="filterType = 'distribusi'"
                        class="shrink-0 py-1.5 px-2 rounded-lg text-[10px] font-semibold transition-all border text-center flex items-center justify-center gap-1 whitespace-nowrap"
                        :class="filterType === 'distribusi' ? 'bg-teal-500/20 text-teal-300 border-teal-500/40 shadow-sm' : 'bg-slate-800/40 text-slate-400 border-slate-800 hover:text-slate-200'">
                        <span>🚚</span> <span>Distribusi</span>
                        <span x-show="countUnreadDistribusi > 0" x-cloak
                              class="px-1.5 py-0.2 rounded-full bg-teal-500/30 text-teal-300 text-[9px] font-bold"
                              x-text="countUnreadDistribusi"></span>
                    </button>

                    <!-- Chip: Mutasi -->
                    <button type="button" @click="filterType = 'mutasi'"
                        class="shrink-0 py-1.5 px-2 rounded-lg text-[10px] font-semibold transition-all border text-center flex items-center justify-center gap-1 whitespace-nowrap"
                        :class="filterType === 'mutasi' ? 'bg-amber-500/20 text-amber-300 border-amber-500/40 shadow-sm' : 'bg-slate-800/40 text-slate-400 border-slate-800 hover:text-slate-200'">
                        <span>🔄</span> <span>Mutasi</span>
                        <span x-show="countUnreadMutasi > 0" x-cloak
                              class="px-1.5 py-0.2 rounded-full bg-amber-500/30 text-amber-300 text-[9px] font-bold"
                              x-text="countUnreadMutasi"></span>
                    </button>
                </div>

                <!-- Daftar Notifikasi dengan Scrolling Rapi (Reaktif Alpine) -->
                <div class="divide-y divide-slate-800/60 max-h-64 overflow-y-auto notif-scroll" style="max-height: 260px; overflow-y: auto;">
                    <template x-for="notif in filteredNotifications" :key="notif.id">
                        <a :href="notif.link" 
                           @click.prevent="handleNotifClick(notif)"
                           class="block px-3.5 py-2.5 hover:bg-slate-800/60 transition-colors relative cursor-pointer"
                           :class="notif.is_unread ? 'bg-emerald-500/5 notif-item-unread' : ''">
                            <div class="flex items-center space-x-3">
                                <!-- Ikon Notifikasi Berdasarkan Kategori -->
                                <div class="shrink-0">
                                    <template x-if="notif.type === 'astap'">
                                        <div class="rounded-lg bg-emerald-500/10 text-emerald-400 border border-emerald-500/30 flex items-center justify-center text-xs shadow-sm"
                                             style="width: 28px; height: 28px; min-width: 28px; min-height: 28px;">
                                            📦
                                        </div>
                                    </template>
                                    <template x-if="notif.type === 'belanja_barang'">
                                        <div class="rounded-lg bg-cyan-500/10 text-cyan-400 border border-cyan-500/30 flex items-center justify-center text-xs shadow-sm"
                                             style="width: 28px; height: 28px; min-width: 28px; min-height: 28px;">
                                            🛒
                                        </div>
                                    </template>
                                    <template x-if="notif.type === 'tutup_buku'">
                                        <div class="rounded-lg bg-rose-500/10 text-rose-400 border border-rose-500/30 flex items-center justify-center text-xs shadow-sm"
                                             style="width: 28px; height: 28px; min-width: 28px; min-height: 28px;">
                                            🔒
                                        </div>
                                    </template>
                                    <template x-if="notif.type === 'kemitraan'">
                                        <div class="rounded-lg bg-cyan-500/10 text-cyan-400 border border-cyan-500/30 flex items-center justify-center text-xs shadow-sm"
                                             style="width: 28px; height: 28px; min-width: 28px; min-height: 28px;">
                                            🤝
                                        </div>
                                    </template>
                                    <template x-if="notif.type === 'distribusi'">
                                        <div class="rounded-lg bg-teal-500/10 text-teal-400 border border-teal-500/30 flex items-center justify-center text-xs shadow-sm"
                                             style="width: 28px; height: 28px; min-width: 28px; min-height: 28px;">
                                            🚚
                                        </div>
                                    </template>
                                    <template x-if="notif.type === 'mutasi'">
                                        <div class="rounded-lg bg-amber-500/10 text-amber-400 border border-amber-500/30 flex items-center justify-center text-xs shadow-sm"
                                             style="width: 28px; height: 28px; min-width: 28px; min-height: 28px;">
                                            🔄
                                        </div>
                                    </template>
                                    <template x-if="!['astap', 'belanja_barang', 'tutup_buku', 'kemitraan', 'distribusi', 'mutasi'].includes(notif.type)">
                                        <div class="rounded-lg bg-blue-500/10 text-blue-400 border border-blue-500/30 flex items-center justify-center text-xs shadow-sm"
                                             style="width: 28px; height: 28px; min-width: 28px; min-height: 28px;">
                                            🔔
                                        </div>
                                    </template>
                                </div>

                                <!-- Konten Notifikasi Ringkas -->
                                <div class="flex-1 min-w-0">
                                    <div class="flex items-center justify-between gap-1">
                                        <p class="text-xs font-bold text-white truncate" x-text="notif.title"></p>
                                        <span class="text-[10px] text-slate-400 font-mono shrink-0" x-text="notif.time_ago"></span>
                                    </div>
                                    <div class="flex items-center justify-between gap-2 mt-0.5">
                                        <p class="text-[11px] text-slate-400 truncate" x-text="notif.message"></p>
                                        <template x-if="notif.is_unread">
                                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 notif-unread-dot shrink-0"></span>
                                        </template>
                                    </div>
                                </div>
                            </div>
                        </a>
                    </template>

                    <template x-if="filteredNotifications.length === 0">
                        <div class="p-6 text-center text-slate-500">
                            <div class="text-2xl mb-1">📭</div>
                            <p class="text-xs font-medium" x-text="filterType === 'unread' ? 'Tidak ada notifikasi yang belum dibaca' : 'Belum ada notifikasi pada kategori ini'"></p>
                        </div>
                    </template>
                </div>

                <!-- Footer Dropdown -->
                <div class="px-4 py-2 border-t border-slate-800/80 bg-slate-950/40 text-center text-[10px] text-slate-500 font-medium">
                    A-SIMAT • Notifikasi aktif dalam 14 hari terakhir
                </div>
            </div>
        </div>

        <!-- Script Logika Notifikasi Terpusat & Windows Desktop Audio API -->
        <script>
            function systemNotificationComponent() {
                return {
                    notifOpen: false,
                    filterType: 'all',
                    unreadCount: {{ (int)($unreadNotifCount ?? 0) }},
                    notifications: @json($systemNotifications ?? []),
                    timer: null,
                    soundEnabled: localStorage.getItem('simat_sound_enabled') !== 'false',
                    desktopPermission: (typeof window !== 'undefined' && 'Notification' in window) ? Notification.permission : 'default',

                    get filteredNotifications() {
                        if (!Array.isArray(this.notifications)) return [];
                        if (this.filterType === 'all') return this.notifications;
                        if (this.filterType === 'unread') return this.notifications.filter(n => n.is_unread);
                        if (this.filterType === 'astap') return this.notifications.filter(n => n.type === 'astap' || n.type === 'belanja_barang');
                        return this.notifications.filter(n => n.type === this.filterType);
                    },

                    get countUnreadAll() {
                        if (!Array.isArray(this.notifications)) return 0;
                        return this.notifications.filter(n => n.is_unread).length;
                    },

                    get countUnreadAstap() {
                        if (!Array.isArray(this.notifications)) return 0;
                        return this.notifications.filter(n => n.is_unread && (n.type === 'astap' || n.type === 'belanja_barang')).length;
                    },

                    get countUnreadDistribusi() {
                        if (!Array.isArray(this.notifications)) return 0;
                        return this.notifications.filter(n => n.is_unread && n.type === 'distribusi').length;
                    },

                    get countUnreadMutasi() {
                        if (!Array.isArray(this.notifications)) return 0;
                        return this.notifications.filter(n => n.is_unread && n.type === 'mutasi').length;
                    },

                    get countUnreadTutupBuku() {
                        if (!Array.isArray(this.notifications)) return 0;
                        return this.notifications.filter(n => n.is_unread && n.type === 'tutup_buku').length;
                    },

                    get countUnreadKemitraan() {
                        if (!Array.isArray(this.notifications)) return 0;
                        return this.notifications.filter(n => n.is_unread && n.type === 'kemitraan').length;
                    },

                    init() {
                        if (typeof window !== 'undefined' && 'Notification' in window) {
                            this.desktopPermission = Notification.permission;
                        }

                        // Sinkronisasi baseline ID secara senyap agar tidak memicu lonceng/pop-up saat buka halaman awal / dari cache
                        if (Array.isArray(this.notifications) && this.notifications.length > 0) {
                            const maxInitialId = Math.max(...this.notifications.map(n => parseInt(n.id) || 0));
                            const storedAlertedId = parseInt(localStorage.getItem('simat_last_alerted_id') || '0', 10);
                            if (maxInitialId > storedAlertedId) {
                                localStorage.setItem('simat_last_alerted_id', String(maxInitialId));
                            }
                        } else if (!localStorage.getItem('simat_last_alerted_id')) {
                            localStorage.setItem('simat_last_alerted_id', '0');
                        }

                        // Polling berkala: hanya saat tab aktif (Page Visibility API)
                        this.timer = setInterval(() => {
                            if (document.visibilityState === 'visible') {
                                this.refreshNotif();
                            }
                        }, 15000);

                        // Trigger refresh langsung saat user kembali ke tab ini
                        document.addEventListener('visibilitychange', () => {
                            if (document.visibilityState === 'visible') {
                                this.refreshNotif();
                            }
                        });
                    },

                    playChimeSound() {
                        if (!this.soundEnabled) return;
                        try {
                            const AudioCtx = window.AudioContext || window.webkitAudioContext;
                            if (!AudioCtx) return;
                            const ctx = new AudioCtx();
                            
                            if (ctx.state === 'suspended') {
                                ctx.resume();
                            }

                            const now = ctx.currentTime;
                            
                            // Nada 1: C5 (523.25 Hz)
                            const osc1 = ctx.createOscillator();
                            const gain1 = ctx.createGain();
                            osc1.type = 'sine';
                            osc1.frequency.setValueAtTime(523.25, now);
                            gain1.gain.setValueAtTime(0.25, now);
                            gain1.gain.exponentialRampToValueAtTime(0.001, now + 0.35);
                            osc1.connect(gain1);
                            gain1.connect(ctx.destination);
                            osc1.start(now);
                            osc1.stop(now + 0.35);

                            // Nada 2: E5 (659.25 Hz) Lonceng Harmonis
                            const osc2 = ctx.createOscillator();
                            const gain2 = ctx.createGain();
                            osc2.type = 'sine';
                            osc2.frequency.setValueAtTime(659.25, now + 0.12);
                            gain2.gain.setValueAtTime(0.3, now + 0.12);
                            gain2.gain.exponentialRampToValueAtTime(0.001, now + 0.55);
                            osc2.connect(gain2);
                            gain2.connect(ctx.destination);
                            osc2.start(now + 0.12);
                            osc2.stop(now + 0.55);
                        } catch (e) {
                            console.warn('Audio chime error:', e);
                        }
                    },

                    showDesktopToast(title, message, link) {
                        if (typeof window === 'undefined' || !('Notification' in window) || Notification.permission !== 'granted') return;
                        try {
                            const iconUrl = '{{ asset('img/Logo-rsud/logo-rsud.png') }}';
                            const notif = new Notification(title, {
                                body: message,
                                icon: iconUrl,
                                badge: iconUrl,
                                tag: 'simat-notif-' + Date.now(),
                                renotify: true
                            });
                            notif.onclick = () => {
                                window.focus();
                                if (link && link !== '#') {
                                    window.location.href = link;
                                }
                                notif.close();
                            };
                        } catch (e) {
                            console.warn('Windows Desktop notification error:', e);
                        }
                    },

                    async requestDesktopPermission() {
                        if (typeof window === 'undefined' || !('Notification' in window)) {
                            alert('Browser Anda tidak mendukung Web Notification API Windows.');
                            return;
                        }
                        try {
                            const perm = await Notification.requestPermission();
                            this.desktopPermission = perm;
                            if (perm === 'granted') {
                                this.playChimeSound();
                                this.showDesktopToast('SIMAT-RK RSUD Dr. H. Koesnandi', 'Notifikasi Windows & Suara Berhasil Diaktifkan! ✅', null);
                            } else if (perm === 'denied') {
                                alert('Izin notifikasi ditolak di browser. Silakan klik ikon gembok di samping alamat URL browser Anda untuk mengizinkan notifikasi.');
                            }
                        } catch (e) {
                            console.error('Gagal meminta izin notifikasi:', e);
                        }
                    },

                    toggleSound() {
                        this.soundEnabled = !this.soundEnabled;
                        localStorage.setItem('simat_sound_enabled', this.soundEnabled ? 'true' : 'false');
                        if (this.soundEnabled) {
                            this.playChimeSound();
                        }
                    },

                    checkAndAlertNew(notifications) {
                        if (!Array.isArray(notifications) || notifications.length === 0) return;

                        const unreadItems = notifications.filter(n => n.is_unread);
                        if (unreadItems.length === 0) return;

                        const storedAlertedId = localStorage.getItem('simat_last_alerted_id');
                        const lastAlertedId = storedAlertedId !== null ? parseInt(storedAlertedId, 10) : 0;
                        
                        // Ambil item belum dibaca yang ID-nya lebih baru dari lastAlertedId
                        const newItems = unreadItems.filter(n => (parseInt(n.id) || 0) > lastAlertedId);

                        if (newItems.length > 0) {
                            const maxNewId = Math.max(...unreadItems.map(n => parseInt(n.id) || 0));
                            localStorage.setItem('simat_last_alerted_id', String(maxNewId));

                            this.playChimeSound();

                            const newest = newItems[0];
                            const notifTitle = newItems.length === 1 
                                ? newest.title 
                                : `(${newItems.length}) Notifikasi Baru SIMAT-RK`;
                            const notifMsg = newItems.length === 1
                                ? newest.message
                                : `${newest.title} dan ${newItems.length - 1} transaksi lainnya.`;

                            this.showDesktopToast(notifTitle, notifMsg, newest.link);
                        }
                    },

                    async refreshNotif() {
                        try {
                            const res = await fetch('{{ route('notifications.list') }}', {
                                headers: { 'Accept': 'application/json' }
                            });
                            const data = await res.json();
                            if (data.success) {
                                this.unreadCount = data.unread_count;
                                if (Array.isArray(data.notifications)) {
                                    this.notifications = data.notifications;
                                    this.checkAndAlertNew(data.notifications);
                                }
                            }
                        } catch (e) {}
                    },

                    async markSingleAsRead(id) {
                        const notif = this.notifications.find(n => Number(n.id) === Number(id));
                        if (notif && notif.is_unread) {
                            notif.is_unread = false;
                            this.unreadCount = Math.max(0, this.unreadCount - 1);
                        }
                        try {
                            await fetch(`/api/notifications/${id}/read`, {
                                method: 'POST',
                                keepalive: true,
                                headers: {
                                    'Content-Type': 'application/json',
                                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                                    'Accept': 'application/json'
                                }
                            });
                        } catch (e) {}
                    },

                    handleNotifClick(notif) {
                        if (!notif) return;
                        this.markSingleAsRead(notif.id);
                        this.notifOpen = false;
                        const link = notif.link;
                        if (!link || link === '#') return;

                        try {
                            const targetUrl = new URL(link, window.location.origin);
                            const currentUrl = new URL(window.location.href);
                            if (targetUrl.origin === currentUrl.origin &&
                                targetUrl.pathname === currentUrl.pathname &&
                                targetUrl.search === currentUrl.search &&
                                targetUrl.hash) {
                                const el = document.querySelector(targetUrl.hash);
                                if (el) {
                                    el.scrollIntoView({ behavior: 'smooth', block: 'start' });
                                    return;
                                }
                            }
                        } catch (e) {}

                        window.location.href = link;
                    },

                    async markAllAsRead() {
                        if (this.unreadCount === 0) return;
                        this.unreadCount = 0;
                        if (Array.isArray(this.notifications)) {
                            this.notifications.forEach(n => { n.is_unread = false; });
                        }
                        try {
                            const res = await fetch('{{ route('notifications.mark_all_read') }}', {
                                method: 'POST',
                                headers: {
                                    'Content-Type': 'application/json',
                                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                                    'Accept': 'application/json'
                                }
                            });
                            const json = await res.json();
                            if (json.success) {
                                document.querySelectorAll('.notif-unread-dot').forEach(el => el.remove());
                                document.querySelectorAll('.notif-item-unread').forEach(el => el.classList.remove('bg-emerald-500/5', 'border-emerald-500/20'));
                            }
                        } catch (e) {
                            console.error('Gagal menandai notifikasi dibaca', e);
                        }
                    }
                };
            }
        </script>

        <!-- Custom Scrollbar Styling -->
        <style>
            .notif-scroll {
                scrollbar-width: thin;
                scrollbar-color: #475569 transparent;
            }
            .notif-scroll::-webkit-scrollbar {
                width: 6px;
            }
            .notif-scroll::-webkit-scrollbar-track {
                background: rgba(15, 23, 42, 0.6);
            }
            .notif-scroll::-webkit-scrollbar-thumb {
                background: #475569;
                border-radius: 99px;
            }
            .notif-scroll::-webkit-scrollbar-thumb:hover {
                background: #10b981;
            }
        </style>

        <!-- Divider -->
        <div class="h-5 w-px bg-slate-800 my-auto"></div>

        <!-- Profil Pengguna & Logout -->
        <div x-data="{ profileOpen: false }" class="relative">
            <button type="button" @click="profileOpen = !profileOpen"
                class="flex items-center space-x-2 p-1.5 rounded-xl hover:bg-slate-800/80 focus:outline-none transition-all">
                <div class="w-8 h-8 rounded-lg bg-gradient-to-tr from-emerald-600 to-teal-500 flex items-center justify-center text-white font-bold text-xs shadow-md">
                    {{ strtoupper(substr($user->name ?? 'U', 0, 1)) }}
                </div>
                <div class="text-left hidden md:block">
                    <p class="text-xs font-bold text-white leading-tight truncate max-w-[120px]">{{ $user->name ?? 'User' }}</p>
                    <p class="text-[10px] text-emerald-400 font-medium capitalize">{{ str_replace('_', ' ', $role) }}</p>
                </div>
                <svg class="w-3.5 h-3.5 text-slate-400 hidden md:block" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                </svg>
            </button>

            <!-- Dropdown Profile -->
            <div x-show="profileOpen" x-cloak @click.away="profileOpen = false"
                 x-transition:enter="transition ease-out duration-200 transform opacity-0 scale-95"
                 x-transition:enter-start="opacity-0 scale-95"
                 x-transition:enter-end="opacity-100 scale-100"
                 x-transition:leave="transition ease-in duration-150 transform opacity-100 scale-100"
                 x-transition:leave-start="opacity-100 scale-100"
                 x-transition:leave-end="opacity-0 scale-95"
                 class="absolute right-0 mt-2 w-52 bg-slate-900 border border-slate-800 rounded-2xl shadow-2xl overflow-hidden z-50 p-1.5">
                
                <div class="px-3 py-2 border-b border-slate-800 mb-1">
                    <p class="text-xs font-bold text-white truncate">{{ $user->name ?? 'User' }}</p>
                    <p class="text-[10px] text-slate-400 truncate">{{ $user->email ?? '' }}</p>
                </div>

                @if(($role ?? '') === 'sub_admin')
                <a href="{{ route('subadmin.profile') }}"
                    class="w-full flex items-center space-x-2 px-3 py-2 rounded-xl text-xs font-semibold text-emerald-400 hover:bg-emerald-500/10 transition-colors mb-1 cursor-pointer text-left">
                    <svg class="w-4 h-4 text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                    </svg>
                    <span>Ubah Email & Password</span>
                </a>
                @endif

                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit"
                        class="w-full flex items-center space-x-2 px-3 py-2 rounded-xl text-xs font-semibold text-rose-400 hover:bg-rose-500/10 transition-colors">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
                        </svg>
                        <span>Keluar Sistem</span>
                    </button>
                </form>
            </div>
        </div>

    </div>
</header>
