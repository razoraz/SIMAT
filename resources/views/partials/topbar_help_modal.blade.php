{{-- ========================================================================= --}}
{{-- MODAL BANTUAN KONTEKSTUAL HALAMAN & HAK AKSES (TOMBOL INFO TOPBAR)        --}}
{{-- ========================================================================= --}}
<template x-teleport="body">
    <div x-show="helpModalOpen"
         x-cloak
         @keydown.escape.window="if (helpModalOpen) closeHelpModal()"
         class="fixed inset-0 z-[9990] flex items-center justify-center p-3 sm:p-5 overflow-y-auto"
         style="z-index: 9990;">

        {{-- Backdrop Blur --}}
        <div x-show="helpModalOpen"
             x-transition:enter="ease-out duration-200"
             x-transition:enter-start="opacity-0"
             x-transition:enter-end="opacity-100"
             x-transition:leave="ease-in duration-150"
             x-transition:leave-start="opacity-100"
             x-transition:leave-end="opacity-0"
             @click="closeHelpModal()"
             class="fixed inset-0 bg-slate-950/80 backdrop-blur-md"></div>

        {{-- Kontainer Modal --}}
        <div x-show="helpModalOpen"
             x-transition:enter="ease-out duration-200"
             x-transition:enter-start="opacity-0 scale-95 translate-y-2"
             x-transition:enter-end="opacity-100 scale-100 translate-y-0"
             x-transition:leave="ease-in duration-150"
             x-transition:leave-start="opacity-100 scale-100 translate-y-0"
             x-transition:leave-end="opacity-0 scale-95 translate-y-2"
             @click.stop
             class="relative w-full max-w-3xl bg-slate-900/95 border border-slate-800 rounded-3xl shadow-2xl shadow-cyan-950/40 overflow-hidden flex flex-col max-h-[88vh]">

            {{-- Header Gradient Kontekstual --}}
            <div class="px-5 py-4 sm:px-6 sm:py-5 border-b border-slate-800/90 bg-gradient-to-r from-cyan-950/50 via-slate-900 to-indigo-950/50 flex items-start justify-between gap-3 shrink-0">
                <div class="flex items-start gap-3.5 min-w-0">
                    <div class="w-11 h-11 rounded-2xl bg-cyan-500/15 border border-cyan-500/30 text-2xl flex items-center justify-center shrink-0 shadow-inner">
                        <span x-text="guide.icon || '🧭'"></span>
                    </div>
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2 mb-1">
                            <span class="px-2 py-0.5 rounded-md text-[10px] font-extrabold uppercase tracking-wider bg-cyan-500/15 text-cyan-300 border border-cyan-500/30"
                                  x-text="guide.badge || 'Panduan SIMAT-RK'"></span>
                            <span class="px-2 py-0.5 rounded-md text-[10px] font-bold border {{ $roleInfo['badgeBg'] }}">
                                {{ $roleInfo['title'] }}
                            </span>
                        </div>
                        <h3 class="text-base sm:text-lg font-extrabold text-white leading-snug break-words" x-text="guide.title || 'Pusat Bantuan SIMAT-RK'"></h3>
                        <p class="text-[11px] text-slate-400 mt-0.5">Panduan kegunaan halaman, arti tombol aksi, alur kerja &amp; hak akses pengguna</p>
                    </div>
                </div>

                <button type="button"
                        @click="closeHelpModal()"
                        class="p-2 rounded-xl bg-slate-800/70 hover:bg-slate-800 text-slate-400 hover:text-white border border-slate-700/70 transition-all shrink-0 cursor-pointer"
                        title="Tutup Bantuan (Esc)">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>

            {{-- Navigasi 3 Tab + Search Bar --}}
            <div class="px-4 sm:px-5 py-3 border-b border-slate-800/80 bg-slate-950/50 flex flex-col md:flex-row md:items-center justify-between gap-2.5 shrink-0">
                <div class="flex flex-wrap items-center justify-center sm:justify-start gap-1.5">
                    <button type="button"
                            @click="activeTab = 'page'; helpSearch = ''"
                            class="px-3 py-1.5 rounded-xl text-xs font-bold border transition-all whitespace-nowrap flex items-center gap-1.5 cursor-pointer"
                            :class="activeTab === 'page'
                                ? 'bg-cyan-500/20 text-cyan-300 border-cyan-500/40 shadow-sm shadow-cyan-500/10'
                                : 'bg-slate-900/70 text-slate-400 border-slate-800 hover:text-slate-200'">
                        <span>📖</span>
                        <span>Panduan Halaman Ini</span>
                    </button>
                    <button type="button"
                            @click="activeTab = 'role'; helpSearch = ''"
                            class="px-3 py-1.5 rounded-xl text-xs font-bold border transition-all whitespace-nowrap flex items-center gap-1.5 cursor-pointer"
                            :class="activeTab === 'role'
                                ? 'bg-amber-500/20 text-amber-300 border-amber-500/40 shadow-sm shadow-amber-500/10'
                                : 'bg-slate-900/70 text-slate-400 border-slate-800 hover:text-slate-200'">
                        <span>🛡️</span>
                        <span>Hak Akses Role</span>
                    </button>
                    <button type="button"
                            @click="activeTab = 'map'; helpSearch = ''"
                            class="px-3 py-1.5 rounded-xl text-xs font-bold border transition-all whitespace-nowrap flex items-center gap-1.5 cursor-pointer"
                            :class="activeTab === 'map'
                                ? 'bg-emerald-500/20 text-emerald-300 border-emerald-500/40 shadow-sm shadow-emerald-500/10'
                                : 'bg-slate-900/70 text-slate-400 border-slate-800 hover:text-slate-200'">
                        <span>🗺️</span>
                        <span>Peta Cepat Halaman</span>
                    </button>
                </div>

                {{-- Kotak Pencarian Cepat (Halaman / Tombol) --}}
                <div x-show="activeTab === 'page' || activeTab === 'map'" class="relative w-full sm:w-56 shrink-0">
                    <svg class="w-3.5 h-3.5 text-slate-500 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                    <input type="text"
                           x-model="helpSearch"
                           :placeholder="activeTab === 'page' ? 'Cari fungsi tombol...' : 'Cari halaman / modul...'"
                           class="w-full bg-slate-900 border border-slate-700/80 rounded-xl pl-8 pr-7 py-1.5 text-xs text-slate-200 placeholder-slate-500 focus:outline-none focus:border-cyan-500">
                    <button type="button"
                            x-show="helpSearch"
                            @click="helpSearch = ''"
                            class="absolute right-2.5 top-1/2 -translate-y-1/2 text-slate-500 hover:text-white text-xs font-bold cursor-pointer">&times;</button>
                </div>
            </div>

            {{-- Body Konten Scrollable --}}
            <div class="p-5 sm:p-6 overflow-y-auto space-y-5 custom-scrollbar">

                {{-- ========================================================= --}}
                {{-- TAB 1: PANDUAN HALAMAN SAAT INI                           --}}
                {{-- ========================================================= --}}
                <div x-show="activeTab === 'page'" class="space-y-5">

                    {{-- 1. Penjelasan Kegunaan Halaman --}}
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3.5">
                        <div class="rounded-2xl bg-slate-950/70 border border-cyan-500/25 p-4 space-y-1.5">
                            <div class="flex items-center gap-2 text-[10px] font-extrabold uppercase tracking-wider text-cyan-400">
                                <span>💡</span>
                                <span>Halaman Ini Untuk Apa?</span>
                            </div>
                            <p class="text-xs text-slate-200 leading-relaxed" x-text="guide.purpose"></p>
                        </div>

                        <div class="rounded-2xl bg-slate-950/70 border border-indigo-500/25 p-4 space-y-1.5">
                            <div class="flex items-center gap-2 text-[10px] font-extrabold uppercase tracking-wider text-indigo-400">
                                <span>🕒</span>
                                <span>Kapan Digunakan?</span>
                            </div>
                            <p class="text-xs text-slate-300 leading-relaxed" x-text="guide.when_to_use"></p>
                        </div>
                    </div>

                    {{-- 2. Daftar Fungsi Tombol & Elemen Aksi --}}
                    <div class="space-y-2.5">
                        <div class="flex items-center justify-between gap-2 flex-wrap">
                            <h4 class="text-[11px] font-extrabold uppercase tracking-wider text-slate-300 flex items-center gap-1.5">
                                <span>🎛️</span>
                                <span>Fungsi Tombol &amp; Fitur di Halaman Ini</span>
                            </h4>
                            <span class="text-[10px] font-mono text-slate-500" x-text="filteredButtons.length + ' tombol / fitur'"></span>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                            <template x-for="(btn, idx) in filteredButtons" :key="idx">
                                <div class="rounded-2xl bg-slate-950/60 border border-slate-800/90 hover:border-slate-700 p-3.5 transition-all space-y-1.5">
                                    <div class="flex items-center gap-2">
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-[11px] font-extrabold border"
                                              :class="buttonBadgeClass(btn.color)">
                                            <span x-text="btn.icon || '🔘'"></span>
                                            <span x-text="btn.label"></span>
                                        </span>
                                    </div>
                                    <p class="text-xs text-slate-300 leading-relaxed" x-text="btn.desc"></p>
                                    <template x-if="btn.note">
                                        <div class="text-[10.5px] text-amber-300/90 bg-amber-500/10 border border-amber-500/20 rounded-lg px-2.5 py-1 flex items-start gap-1.5">
                                            <span class="shrink-0">⚠️</span>
                                            <span x-text="btn.note"></span>
                                        </div>
                                    </template>
                                </div>
                            </template>
                        </div>

                        <template x-if="filteredButtons.length === 0">
                            <div class="rounded-2xl bg-slate-950/60 border border-slate-800 p-5 text-center text-xs text-slate-400">
                                Tidak ada tombol yang cocok dengan pencarian "<span class="text-white font-semibold" x-text="helpSearch"></span>".
                            </div>
                        </template>
                    </div>

                    {{-- 3. Alur Langkah Cepat & Catatan Penting --}}
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3.5">
                        <template x-if="Array.isArray(guide.steps) && guide.steps.length > 0">
                            <div class="rounded-2xl bg-slate-950/60 border border-emerald-500/20 p-4 space-y-2.5">
                                <h4 class="text-[11px] font-extrabold uppercase tracking-wider text-emerald-400 flex items-center gap-1.5">
                                    <span>🪜</span>
                                    <span>Langkah Cepat Penggunaan</span>
                                </h4>
                                <ol class="space-y-2">
                                    <template x-for="(step, sIdx) in guide.steps" :key="sIdx">
                                        <li class="flex items-start gap-2.5 text-xs text-slate-300">
                                            <span class="w-5 h-5 rounded-full bg-emerald-500/15 border border-emerald-500/30 text-emerald-300 text-[10px] font-extrabold flex items-center justify-center shrink-0 mt-0.5"
                                                  x-text="sIdx + 1"></span>
                                            <span class="leading-relaxed" x-text="step"></span>
                                        </li>
                                    </template>
                                </ol>
                            </div>
                        </template>

                        <template x-if="guide.tips">
                            <div class="rounded-2xl bg-gradient-to-br from-amber-950/30 to-slate-950/80 border border-amber-500/25 p-4 space-y-2">
                                <h4 class="text-[11px] font-extrabold uppercase tracking-wider text-amber-400 flex items-center gap-1.5">
                                    <span>📌</span>
                                    <span>Tips &amp; Keterkaitan Modul</span>
                                </h4>
                                <p class="text-xs text-slate-300 leading-relaxed" x-text="guide.tips"></p>
                            </div>
                        </template>
                    </div>
                </div>

                {{-- ========================================================= --}}
                {{-- TAB 2: HAK AKSES ROLE PENGGUNA                           --}}
                {{-- ========================================================= --}}
                <div x-show="activeTab === 'role'" class="space-y-4">
                    <div class="rounded-2xl bg-slate-950/70 border border-slate-800 p-4 space-y-2">
                        <div class="flex items-center justify-between gap-2 flex-wrap">
                            <div>
                                <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Peran Akun Aktif Anda</p>
                                <h4 class="text-sm font-extrabold text-white mt-0.5">{{ $roleInfo['title'] }}</h4>
                            </div>
                            <span class="px-2.5 py-1 rounded-lg text-[11px] font-mono font-bold border {{ $roleInfo['badgeBg'] }}">
                                ROLE: {{ strtoupper($role) }}
                            </span>
                        </div>
                        <p class="text-xs text-slate-300 leading-relaxed pt-1">
                            {{ $roleInfo['desc'] }}
                        </p>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                        <div class="rounded-2xl bg-emerald-950/15 border border-emerald-500/25 p-4 space-y-2">
                            <h5 class="text-[11px] font-extrabold uppercase tracking-wider text-emerald-400 flex items-center gap-1.5">
                                <span>✅</span>
                                <span>Yang Dapat Anda Lakukan</span>
                            </h5>
                            <ul class="space-y-1.5">
                                @foreach(($roleInfo['allowed'] ?? []) as $item)
                                    <li class="text-xs text-slate-300 flex items-start gap-2 leading-relaxed">
                                        <span class="text-emerald-400 shrink-0 mt-0.5">•</span>
                                        <span>{{ $item }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        </div>

                        <div class="rounded-2xl bg-rose-950/15 border border-rose-500/25 p-4 space-y-2">
                            <h5 class="text-[11px] font-extrabold uppercase tracking-wider text-rose-400 flex items-center gap-1.5">
                                <span>🔒</span>
                                <span>Batasan &amp; Catatan Kontrol</span>
                            </h5>
                            <ul class="space-y-1.5">
                                @foreach(($roleInfo['restricted'] ?? []) as $item)
                                    <li class="text-xs text-slate-300 flex items-start gap-2 leading-relaxed">
                                        <span class="text-rose-400 shrink-0 mt-0.5">•</span>
                                        <span>{{ $item }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    </div>
                </div>

                {{-- ========================================================= --}}
                {{-- TAB 3: PETA CEPAT SEMUA HALAMAN SIMAT-RK                  --}}
                {{-- ========================================================= --}}
                <div x-show="activeTab === 'map'" class="space-y-3">
                    <p class="text-xs text-slate-400">
                        Klik salah satu modul di bawah untuk langsung menuju halaman terkait sesuai hak akses akun Anda:
                    </p>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                        <template x-for="pg in filteredQuickMap" :key="pg.key">
                            <a :href="pg.url"
                               @click="closeHelpModal()"
                               class="rounded-2xl border p-3.5 transition-all flex items-start gap-3 group"
                               :class="pg.is_current
                                   ? 'bg-cyan-500/15 border-cyan-500/45 shadow-md shadow-cyan-950/30'
                                   : 'bg-slate-950/60 border-slate-800 hover:border-cyan-500/40 hover:bg-slate-900'">
                                <div class="w-9 h-9 rounded-xl bg-slate-900 border border-slate-800 flex items-center justify-center text-base shrink-0"
                                     x-text="pg.icon"></div>
                                <div class="min-w-0 flex-1">
                                    <div class="flex items-center justify-between gap-2">
                                        <p class="text-xs font-extrabold text-white group-hover:text-cyan-300 transition-colors truncate" x-text="pg.title"></p>
                                        <template x-if="pg.is_current">
                                            <span class="px-1.5 py-0.5 rounded bg-cyan-500/20 text-cyan-300 text-[9px] font-bold shrink-0">Aktif</span>
                                        </template>
                                    </div>
                                    <p class="text-[11px] text-slate-400 mt-0.5 leading-snug" x-text="pg.summary"></p>
                                </div>
                            </a>
                        </template>
                    </div>
                </div>
            </div>

            {{-- Footer Modal --}}
            <style>
                @media (min-width: 640px) {
                    .help-modal-footer {
                        text-align: left !important;
                    }
                }
            </style>
            <div class="help-modal-footer px-4 sm:px-5 py-3 border-t border-slate-800/80 bg-slate-950/60 flex flex-col-reverse sm:flex-row items-center justify-between gap-2.5 text-[11px] text-slate-500 shrink-0 text-center">
                <span>A-SIMAT RSUD Dr. H. Koesnandi Bondowoso</span>
                <button type="button"
                        @click="closeHelpModal()"
                        class="w-full sm:w-auto px-3.5 py-1.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-200 font-bold text-xs border border-slate-700 transition-all cursor-pointer">
                    Mengerti, Tutup
                </button>
            </div>
        </div>
    </div>
</template>
