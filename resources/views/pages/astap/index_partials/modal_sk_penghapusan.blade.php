<!-- ========================================================================= -->
<!-- MODAL SK PENGHAPUSAN ASET TETAP (MULTI-BARANG -> RECYCLE BIN SK)         -->
<!-- ========================================================================= -->
<template x-teleport="body">
    <div x-show="showSkPenghapusanModal" x-cloak
         class="fixed inset-0 z-[99999] flex items-center justify-center p-3 sm:p-4 overflow-y-auto"
         style="background-color: rgba(2, 6, 23, 0.85); backdrop-filter: blur(16px); -webkit-backdrop-filter: blur(16px); z-index: 99999;"
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0">

        <div @click.away="if (!isSubmittingSkPenghapusan) showSkPenghapusanModal = false"
             x-show="showSkPenghapusanModal"
             x-transition:enter="transition ease-out duration-200 transform opacity-0 scale-95"
             x-transition:enter-start="opacity-0 scale-95"
             x-transition:enter-end="opacity-100 scale-100"
             x-transition:leave="transition ease-in duration-150 transform opacity-100 scale-100"
             x-transition:leave-start="opacity-100 scale-100"
             x-transition:leave-end="opacity-0 scale-95"
             class="bg-slate-900 border border-rose-500/40 rounded-3xl max-w-3xl w-full p-5 sm:p-7 shadow-2xl shadow-rose-950/40 space-y-5 relative overflow-hidden my-auto max-h-[92vh] flex flex-col">

            <!-- Top Accent Strip -->
            <div class="absolute top-0 inset-x-0 h-1 bg-gradient-to-r from-rose-500 via-amber-500 to-rose-600"></div>

            <style>
                .sk-asset-info {
                    min-width: 12rem;
                }
                @media (min-width: 640px) {
                    .sk-modal-footer {
                        text-align: left !important;
                    }
                }
            </style>

            <!-- Header -->
            <div class="flex items-start justify-between gap-3 pt-1 shrink-0">
                <div class="flex items-start gap-3.5 min-w-0">
                    <div class="w-12 h-12 rounded-2xl flex items-center justify-center shrink-0 border border-rose-500/30 bg-rose-500/15 text-rose-400 shadow-inner">
                        <span class="text-xl">📋</span>
                    </div>
                    <div class="space-y-1 min-w-0">
                        <div class="flex items-center gap-2 flex-wrap">
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-mono font-bold uppercase tracking-wider bg-rose-500/15 text-rose-300 border border-rose-500/30">
                                PENGHAPUSAN RESMI BMD
                            </span>
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-mono font-semibold bg-slate-800 text-slate-300 border border-slate-700">
                                Multi-Barang • Kolom 11 RMB
                            </span>
                        </div>
                        <h3 class="text-base sm:text-lg font-black text-white leading-snug tracking-tight">SK Penghapusan Aset Tetap</h3>
                        <p class="text-xs text-slate-400 leading-relaxed">
                            Pilih <strong class="text-slate-200">1 atau lebih barang/aset</strong> yang akan dihapuskan dalam satu SK. Data akan masuk ke <strong class="text-slate-200">Tab SK Penghapusan di Recycle Bin</strong> dan Kolom 11 RMB.
                        </p>
                    </div>
                </div>
                <button type="button" @click="if (!isSubmittingSkPenghapusan) showSkPenghapusanModal = false"
                    class="p-2 rounded-xl bg-slate-800/80 hover:bg-slate-700 text-slate-400 hover:text-white transition-all cursor-pointer shrink-0">
                    ✕
                </button>
            </div>

            <!-- Body Scrollable -->
            <div class="space-y-4 overflow-y-auto pr-1 custom-scrollbar flex-1">
                <!-- 1. Pilih 1 atau Lebih Aset Tetap -->
                <div class="space-y-2">
                    <div class="flex items-center justify-between gap-2 flex-wrap">
                        <label class="block text-[10px] font-mono font-bold uppercase tracking-wider text-slate-400">
                            1. Cari &amp; Centang Aset Tetap (Bisa 2 Barang atau Lebih) <span class="text-rose-400">*</span>
                        </label>
                        <span class="text-[10px] font-mono font-bold text-rose-300"
                              x-text="skSelectedItems.length + ' barang terpilih'"></span>
                    </div>
                    <div class="relative">
                        <input type="text" x-model="skSearchQuery"
                            placeholder="Ketik nama barang, kode 108, KIB, atau tahun perolehan..."
                            class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3.5 py-2.5 pl-9 text-xs text-white placeholder-slate-500 focus:outline-none focus:border-rose-500 transition-all">
                        <svg class="w-4 h-4 text-rose-400 absolute left-3 top-2.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                        </svg>
                    </div>

                    <div class="max-h-44 overflow-y-auto rounded-2xl bg-slate-950/90 border border-slate-800 divide-y divide-slate-800/70">
                        <template x-if="skFilteredAssets.length === 0">
                            <div class="p-4 text-center text-xs text-slate-500">
                                Tidak ada aset aktif yang cocok dengan pencarian.
                            </div>
                        </template>
                        <template x-for="asset in skFilteredAssets" :key="asset.id">
                            <button type="button" @click="toggleSkAsset(asset)"
                                class="w-full text-left px-3.5 py-2.5 transition-all flex flex-wrap sm:flex-nowrap items-center justify-between gap-2.5 cursor-pointer"
                                :class="isSkAssetSelected(asset.id)
                                    ? 'bg-rose-500/15 border-l-4 border-l-rose-500'
                                    : 'hover:bg-slate-900/90'">
                                <div class="sk-asset-info flex items-center gap-2.5 min-w-0 flex-1">
                                    <span class="w-4 h-4 rounded flex items-center justify-center text-[10px] font-bold shrink-0 border"
                                        :class="isSkAssetSelected(asset.id) ? 'bg-rose-500 border-rose-400 text-white' : 'bg-slate-900 border-slate-700 text-transparent'">✓</span>
                                    <div class="min-w-0 flex-1">
                                        <div class="flex items-center gap-2 flex-wrap">
                                            <span class="px-1.5 py-0.5 rounded text-[9.5px] font-mono font-bold bg-slate-800 text-cyan-300 border border-slate-700"
                                                x-text="asset.category || 'ASTAP'"></span>
                                            <span class="text-[10px] font-mono text-slate-400" x-text="asset.kode_barang || asset.kode_108 || '-'"></span>
                                            <span class="text-[10px] text-slate-500" x-text="'• T.A. ' + (asset.tahun_perolehan || '-')"></span>
                                        </div>
                                        <p class="text-xs font-bold text-white break-words mt-0.5" x-text="asset.nama_barang || 'Aset Tetap'"></p>
                                    </div>
                                </div>
                                <div class="text-right shrink-0 ml-auto">
                                    <span class="block text-[11px] font-mono font-bold text-emerald-400" x-text="asset.total_realisasi || 'Rp 0'"></span>
                                    <span class="block text-[10px] text-slate-400" x-text="(asset.jumlah_volume || 1) + ' ' + (asset.satuan || 'Unit')"></span>
                                </div>
                            </button>
                        </template>
                    </div>
                </div>

                <!-- 2. Daftar Barang Terpilih & Pilihan Register NIBAR Per Barang -->
                <template x-if="skSelectedItems.length > 0">
                    <div class="space-y-2.5">
                        <div class="flex items-center justify-between gap-2 flex-wrap">
                            <span class="text-[10px] font-mono font-bold uppercase tracking-wider text-slate-400">
                                2. Rincian Barang &amp; Register NIBAR Terpilih (<span class="text-rose-300" x-text="skSelectedItems.length"></span> Barang)
                            </span>
                            <span class="text-[11px] font-mono font-bold text-emerald-400" x-text="'Estimasi Total: ' + skTotalNilaiFormatted"></span>
                        </div>

                        <div class="space-y-2.5 max-h-56 overflow-y-auto pr-1">
                            <template x-for="(entry, idx) in skSelectedItems" :key="entry.asset.id">
                                <div class="p-3 rounded-2xl bg-slate-950/85 border border-slate-800 space-y-2">
                                    <div class="flex items-start justify-between gap-2">
                                        <div class="min-w-0 flex-1">
                                            <div class="flex items-center gap-2 flex-wrap">
                                                <span class="px-1.5 py-0.5 rounded text-[9.5px] font-mono font-bold bg-rose-500/15 text-rose-300 border border-rose-500/30"
                                                      x-text="'#' + (idx + 1) + ' • ' + (entry.asset.category || 'ASTAP')"></span>
                                                <span class="text-[10px] font-mono text-slate-400" x-text="entry.asset.kode_barang || entry.asset.kode_108 || '-'"></span>
                                            </div>
                                            <p class="text-xs font-bold text-white truncate mt-0.5" x-text="entry.asset.nama_barang || 'Aset Tetap'"></p>
                                        </div>
                                        <button type="button" @click="removeSkItem(entry.asset.id)"
                                            class="px-2 py-1 rounded-lg bg-slate-800 hover:bg-rose-500/20 text-slate-400 hover:text-rose-300 text-[10px] font-bold border border-slate-700 transition-all cursor-pointer shrink-0">
                                            Hapus
                                        </button>
                                    </div>

                                    <template x-if="!entry.asset.registers || entry.asset.registers.length === 0">
                                        <p class="text-[11px] text-amber-300/90">Tidak memiliki register terpisah; seluruh aset ini akan dihapuskan.</p>
                                    </template>

                                    <template x-if="entry.asset.registers && entry.asset.registers.length > 0">
                                        <div class="space-y-1.5">
                                            <div class="flex items-center justify-between text-[10px]">
                                                <span class="text-slate-400">
                                                    Unit NIBAR: <strong class="text-rose-300" x-text="entry.registerIds.length"></strong> / <span x-text="entry.asset.registers.length"></span>
                                                </span>
                                                <div class="flex items-center gap-2" x-show="entry.asset.registers.length > 1">
                                                    <button type="button" @click="toggleItemSkRegisters(entry.asset.id, true)"
                                                        class="font-bold text-cyan-400 hover:text-cyan-300 cursor-pointer">Semua</button>
                                                    <span class="text-slate-700">|</span>
                                                    <button type="button" @click="toggleItemSkRegisters(entry.asset.id, false)"
                                                        class="font-bold text-slate-400 hover:text-slate-300 cursor-pointer">Kosongkan</button>
                                                </div>
                                            </div>
                                            <div class="max-h-28 overflow-y-auto space-y-1 pr-1">
                                                <template x-for="reg in entry.asset.registers" :key="reg.id">
                                                    <label class="flex items-center justify-between gap-2 px-2.5 py-1.5 rounded-xl bg-slate-900/80 border border-slate-800/80 hover:border-rose-500/40 cursor-pointer transition-all">
                                                        <div class="flex items-center gap-2 min-w-0">
                                                            <input type="checkbox" :value="reg.id" x-model="entry.registerIds"
                                                                class="rounded border-slate-700 bg-slate-950 text-rose-500 focus:ring-rose-500/40 cursor-pointer">
                                                            <span class="text-[11px] font-mono font-bold text-cyan-300 truncate" x-text="reg.nibar || reg.no_register || ('REG-' + reg.id)"></span>
                                                            <span class="text-[10px] text-slate-400 truncate" x-text="'• ' + (reg.ruang_pemegang || 'Belum ditempatkan')"></span>
                                                        </div>
                                                        <span class="px-1.5 py-0.5 rounded text-[9px] font-bold bg-slate-800 text-slate-300 border border-slate-700 shrink-0"
                                                            x-text="reg.kondisi || 'Baik'"></span>
                                                    </label>
                                                </template>
                                            </div>
                                        </div>
                                    </template>
                                </div>
                            </template>
                        </div>
                    </div>
                </template>

                <!-- 3. Detail Dokumen SK Penghapusan -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div class="space-y-1.5">
                        <label class="block text-[10px] font-mono font-bold uppercase tracking-wider text-slate-400">
                            Nomor SK Penghapusan <span class="text-rose-400">*</span>
                        </label>
                        <input type="text" x-model="skNomor"
                            placeholder="Contoh: 188.45/123/430.1/2026"
                            class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3.5 py-2.5 text-xs font-mono text-white placeholder-slate-500 focus:outline-none focus:border-rose-500 transition-all">
                    </div>
                    <div class="space-y-1.5">
                        <label class="block text-[10px] font-mono font-bold uppercase tracking-wider text-slate-400">
                            Tanggal SK Penghapusan <span class="text-rose-400">*</span>
                        </label>
                        <input type="date" x-model="skTanggal" :max="skMaxDateWib"
                            class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3.5 py-2.5 text-xs font-mono text-white focus:outline-none focus:border-rose-500 transition-all">
                    </div>
                </div>

                <!-- 4. Alasan Penghapusan -->
                <div class="space-y-2">
                    <label class="block text-[10px] font-mono font-bold uppercase tracking-wider text-slate-400">
                        Alasan Penghapusan Aset <span class="text-rose-400">*</span>
                    </label>
                    <div class="flex flex-wrap gap-1.5">
                        <template x-for="preset in ['Rusak Berat / Tidak Layak Pakai', 'Tidak Ekonomis untuk Diperbaiki', 'Usang / Ketinggalan Teknologi', 'Hilang / Tidak Ditemukan']" :key="preset">
                            <button type="button" @click="skAlasan = preset"
                                class="px-2.5 py-1 rounded-lg text-[10px] font-semibold border transition-all cursor-pointer"
                                :class="skAlasan === preset
                                    ? 'bg-rose-500/20 border-rose-500 text-rose-200'
                                    : 'bg-slate-950 border-slate-800 text-slate-400 hover:text-slate-200 hover:border-slate-700'"
                                x-text="preset"></button>
                        </template>
                    </div>
                    <textarea x-model="skAlasan" rows="2"
                        placeholder="Tuliskan alasan resmi penghapusan aset berdasarkan SK (contoh: Barang dalam kondisi rusak berat dan tidak ekonomis untuk diperbaiki)..."
                        class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3.5 py-2.5 text-xs text-white placeholder-slate-500 focus:outline-none focus:border-rose-500 transition-all"></textarea>
                </div>
            </div>

            <!-- Footer -->
            <div class="sk-modal-footer pt-3 border-t border-slate-800/90 flex flex-col sm:flex-row items-center justify-between gap-2.5 shrink-0 text-center">
                <div class="text-[11px] text-slate-400">
                    <span x-show="skSelectedItems.length > 0">
                        Siap proses <strong class="text-white" x-text="skSelectedItems.length"></strong> barang
                        (<strong class="text-rose-300" x-text="skTotalUnitsSelected"></strong> unit)
                    </span>
                    <span x-show="skSelectedItems.length === 0">Pilih minimal 1 barang untuk melanjutkan</span>
                </div>
                <div class="flex items-center gap-2.5 w-full sm:w-auto">
                    <button type="button" @click="showSkPenghapusanModal = false" :disabled="isSubmittingSkPenghapusan"
                        class="flex-1 sm:flex-none justify-center px-5 py-2.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-200 hover:text-white font-bold text-xs sm:text-sm border border-slate-700 transition-all active:scale-95 cursor-pointer disabled:opacity-50">
                        Batal
                    </button>
                    <button type="button" @click="submitSkPenghapusan()" :disabled="isSubmittingSkPenghapusan || skSelectedItems.length === 0 || !skNomor.trim() || !skTanggal || !skAlasan.trim()"
                        class="flex-1 sm:flex-none justify-center px-5 py-2.5 rounded-xl font-bold text-xs sm:text-sm shadow-lg shadow-rose-600/30 transition-all active:scale-95 cursor-pointer flex items-center gap-2 bg-rose-600 hover:bg-rose-500 text-white border border-rose-500/30 disabled:opacity-50 disabled:cursor-not-allowed">
                        <svg x-show="isSubmittingSkPenghapusan" class="animate-spin h-4 w-4 text-white" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                        </svg>
                        <span x-show="!isSubmittingSkPenghapusan">📋 Proses SK Penghapusan</span>
                        <span x-show="isSubmittingSkPenghapusan">Memproses...</span>
                    </button>
                </div>
            </div>
        </div>
    </div>
</template>
