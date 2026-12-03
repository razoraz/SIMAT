<template x-teleport="body">
    <div x-show="showTarifModal" x-cloak
         @keydown.escape.window="if (showTarifModal && !showStandarModal) closeTarifModal()"
         class="fixed inset-0 z-[99999] flex items-center justify-center p-3 sm:p-4 overflow-y-auto"
         style="background-color: rgba(2, 6, 23, 0.85); backdrop-filter: blur(16px); -webkit-backdrop-filter: blur(16px);"
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0">

        <div @click.away="if (!showStandarModal) closeTarifModal()" x-show="showTarifModal"
             class="bg-slate-900 border border-cyan-500/40 rounded-3xl max-w-4xl w-full shadow-2xl relative overflow-hidden my-auto max-h-[92vh] flex flex-col">
            <div class="absolute top-0 inset-x-0 h-1 bg-gradient-to-r from-cyan-500 via-indigo-500 to-emerald-500"></div>

            <!-- Pinned Header -->
            <div class="px-5 py-4 sm:px-6 border-b border-slate-800/80 flex items-start justify-between gap-3 shrink-0">
                <div class="space-y-1 min-w-0">
                    <h3 class="text-base sm:text-lg font-black text-white leading-snug">
                        ⚙️ Atur Tarif &amp; Rekap Akumulasi
                    </h3>
                    <p class="text-[11px] text-slate-400">
                        Sesuaikan persentase penyusutan/amortisasi per tahun (<code class="text-cyan-300 font-mono">%</code>) untuk Aset Tetap, ATB, Kemitraan, dan Aset Lain-lain, lalu klik <strong class="text-emerald-300">Simpan Tarif</strong>.
                    </p>
                </div>
                <button type="button" @click="closeTarifModal()"
                        class="p-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-400 hover:text-white cursor-pointer shrink-0">✕</button>
            </div>

            <!-- Scrollable Body -->
            <div class="px-5 py-4 sm:px-6 overflow-y-auto flex-1 space-y-3.5 custom-scrollbar">
                <!-- Tab Pemisah Aset Tetap (1.3.7) vs ATB (1.5.5) -->
                <div class="flex flex-wrap items-center justify-between gap-2.5">
                    <div class="inline-flex rounded-2xl bg-slate-950 border border-slate-800 p-1">
                        <button type="button" @click="tarifTab = 'tetap'"
                                :class="tarifTab === 'tetap' ? 'bg-cyan-500/20 text-cyan-300 border border-cyan-500/40 shadow-sm' : 'text-slate-400 hover:text-white border border-transparent'"
                                class="px-3.5 py-1.5 rounded-xl text-xs font-extrabold transition-all cursor-pointer flex items-center gap-1.5">
                            <span>🏥</span>
                            <span>Aset Tetap</span>
                            <span class="px-1.5 py-0.5 rounded-md text-[10px] font-mono bg-slate-900/80 text-slate-300" x-text="rekapPerJenis.filter(r => r.group_kind === 'tetap').length"></span>
                        </button>
                        <button type="button" @click="tarifTab = 'atb'"
                                :class="tarifTab === 'atb' ? 'bg-indigo-500/20 text-indigo-300 border border-indigo-500/40 shadow-sm' : 'text-slate-400 hover:text-white border border-transparent'"
                                class="px-3.5 py-1.5 rounded-xl text-xs font-extrabold transition-all cursor-pointer flex items-center gap-1.5">
                            <span>💾</span>
                            <span>ATB</span>
                            <span class="px-1.5 py-0.5 rounded-md text-[10px] font-mono bg-slate-900/80 text-slate-300">8</span>
                        </button>
                        <button type="button" @click="tarifTab = 'lainnya'"
                                :class="tarifTab === 'lainnya' ? 'bg-emerald-500/20 text-emerald-300 border border-emerald-500/40 shadow-sm' : 'text-slate-400 hover:text-white border border-transparent'"
                                class="px-3.5 py-1.5 rounded-xl text-xs font-extrabold transition-all cursor-pointer flex items-center gap-1.5">
                            <span>🤝</span>
                            <span>Aset Lainnya</span>
                            <span class="px-1.5 py-0.5 rounded-md text-[10px] font-mono bg-slate-900/80 text-slate-300">7</span>
                        </button>
                    </div>
                </div>

                <!-- Pencarian & Filter KIB / Aset Lainnya -->
                <div class="space-y-2 bg-slate-950/60 border border-slate-800 rounded-2xl p-2.5">
                    <div class="flex flex-wrap items-center gap-2">
                        <select x-show="tarifTab === 'tetap'" x-model="tarifKibFilter"
                                class="bg-slate-950 border border-slate-800 rounded-xl px-3 py-1.5 text-xs font-bold text-cyan-300 focus:outline-none focus:border-cyan-500 cursor-pointer">
                            <option value="all" class="bg-slate-900 text-slate-200">Semua KIB</option>
                            <option value="1.3.7.01" class="bg-slate-900 text-cyan-300">KIB B • Alat &amp; Mesin</option>
                            <option value="1.3.7.02" class="bg-slate-900 text-cyan-300">KIB C • Gedung</option>
                            <option value="1.3.7.03" class="bg-slate-900 text-cyan-300">KIB D • Jalan/Irigasi</option>
                            <option value="1.3.7.04" class="bg-slate-900 text-cyan-300">KIB E • Aset Lainnya</option>
                        </select>

                        <select x-show="tarifTab === 'lainnya'" x-model="tarifLainnyaFilter"
                                class="bg-slate-950 border border-slate-800 rounded-xl px-3 py-1.5 text-xs font-bold text-emerald-300 focus:outline-none focus:border-emerald-500 cursor-pointer">
                            <option value="all" class="bg-slate-900 text-slate-200">Semua Jenis (Kemitraan &amp; Aset Lain-lain)</option>
                            <option value="kemitraan" class="bg-slate-900 text-emerald-300">Kemitraan Pihak Ketiga</option>
                            <option value="aset_lain" class="bg-slate-900 text-amber-300">Aset Lain-lain</option>
                        </select>

                        <div class="relative flex-1 min-w-[200px]">
                            <input type="text" x-model="tarifSearch" placeholder="Cari sub-rincian, sub-sub rincian, atau kode..."
                                   class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3 py-1.5 pl-8 pr-8 text-xs text-white placeholder-slate-500 focus:outline-none focus:border-cyan-500">
                            <svg class="w-3.5 h-3.5 text-cyan-400 absolute left-2.5 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                            </svg>
                            <button type="button" x-show="tarifSearch" @click="tarifSearch = ''"
                                    class="absolute right-2.5 top-1/2 -translate-y-1/2 text-slate-400 hover:text-white cursor-pointer p-0.5">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/>
                                </svg>
                            </button>
                        </div>

                        <button type="button" @click.stop="openStandarModal()"
                                class="px-3 py-1.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-cyan-300 hover:text-white border border-cyan-500/30 text-[11px] font-bold transition-all cursor-pointer active:scale-95 whitespace-nowrap">
                            Reset Tarif Standar
                        </button>
                    </div>
                    <div class="flex items-center justify-between text-[10.5px] text-slate-500 px-1">
                        <span x-show="tarifTab === 'tetap'">
                            <strong class="text-cyan-300" x-text="groupedTetapModal.length"></strong> Sub-Rincian • <strong class="text-slate-300" x-text="filteredRekapModal.length"></strong> Sub-Sub Rincian
                        </span>
                        <span x-show="tarifTab !== 'tetap'">
                            Menampilkan <strong class="text-cyan-300" x-text="filteredRekapModal.length"></strong> kelompok akun
                        </span>
                        <span class="whitespace-nowrap">Isi <strong class="text-slate-300">0%</strong> jika tidak disusutkan</span>
                    </div>
                </div>

                <!-- Alert Status Simpan -->
                <template x-if="rateSaveMsg">
                    <div class="px-3.5 py-2.5 rounded-xl text-xs font-bold border flex items-center justify-between gap-2"
                         :class="rateSaveOk ? 'bg-emerald-500/15 text-emerald-300 border-emerald-500/35' : 'bg-rose-500/15 text-rose-300 border-rose-500/35'">
                        <span x-text="rateSaveMsg"></span>
                        <button type="button" @click="rateSaveMsg = ''" class="text-xs font-bold opacity-70 hover:opacity-100 cursor-pointer">&times;</button>
                    </div>
                </template>

                <!-- Tabel 8 Jenis Akun Akumulasi 1.5.5 -->
                <div class="rounded-2xl border border-slate-800 bg-slate-950/60 overflow-x-auto custom-scrollbar">
                    <table class="w-full text-left border-collapse text-xs">
                        <thead>
                            <tr class="border-b border-slate-800 bg-slate-950 text-[10px] font-mono font-bold uppercase tracking-wider text-slate-400">
                                <th class="px-3.5 py-3 whitespace-nowrap">KODE AKUMULASI</th>
                                <th class="px-3.5 py-3 min-w-[210px]">KELOMPOK / JENIS AKUMULASI</th>
                                <th class="px-3.5 py-3 text-center whitespace-nowrap">ITEM</th>
                                <th class="px-3.5 py-3 text-center whitespace-nowrap text-cyan-300">TARIF (%/THN)</th>
                                <th class="px-3.5 py-3 text-center whitespace-nowrap text-emerald-300">AKSI</th>
                            </tr>
                        </thead>
                        <template x-if="tarifTab === 'tetap'">
                            <template x-for="grp in groupedTetapModal" :key="grp.kode">
                                <tbody class="divide-y divide-slate-800/60">
                                    <!-- Level 1: Sub-Rincian Accordion Row -->
                                    <tr @click="toggleSubRincian(grp.kode)"
                                        class="bg-slate-900/90 hover:bg-slate-800/80 transition-colors cursor-pointer select-none">
                                        <td class="px-3.5 py-2.5 whitespace-nowrap">
                                            <div class="flex items-center gap-2">
                                                <span class="text-[11px] font-mono transition-transform duration-150"
                                                      :class="isSubRincianExpanded(grp.kode) ? 'text-emerald-400' : 'text-slate-400'"
                                                      x-text="isSubRincianExpanded(grp.kode) ? '▼' : '▶'"></span>
                                                <span class="px-2 py-0.5 rounded-md font-mono text-[10.5px] font-extrabold bg-indigo-500/15 text-indigo-300 border border-indigo-500/35"
                                                      x-text="grp.kode"></span>
                                            </div>
                                        </td>
                                        <td class="px-3.5 py-2.5">
                                            <div class="flex flex-wrap items-center gap-2">
                                                <span class="font-extrabold text-white" x-text="grp.nama"></span>
                                                <span class="px-2 py-0.5 rounded-md text-[10px] font-bold bg-slate-800 text-slate-300 border border-slate-700 whitespace-nowrap"
                                                      x-text="grp.children.length + ' Akun'"></span>
                                            </div>
                                        </td>
                                        <td class="px-3.5 py-2.5 text-center font-mono">
                                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold border"
                                                  :class="grp.total_items > 0 ? 'bg-indigo-500/15 text-indigo-300 border-indigo-500/30' : 'bg-slate-950 text-slate-500 border-slate-800'"
                                                  x-text="grp.total_items"></span>
                                        </td>
                                        <td class="px-3.5 py-2.5 text-center whitespace-nowrap" @click.stop>
                                            <div class="inline-flex items-center gap-1 bg-slate-950 border border-indigo-500/40 focus-within:border-cyan-400 rounded-xl px-2.5 py-1" title="Atur tarif seluruh sub-sub rincian dalam sub-rincian ini">
                                                <input type="number"
                                                       step="0.01"
                                                       min="0"
                                                       max="100"
                                                       placeholder="Campur"
                                                       :value="getSubRincianRate(grp)"
                                                       @input="setSubRincianRate(grp, $event.target.value)"
                                                       class="w-14 bg-transparent text-right font-mono font-bold text-indigo-300 placeholder-slate-500 text-xs focus:outline-none">
                                                <span class="text-[10px] font-mono text-slate-400">%</span>
                                            </div>
                                        </td>
                                        <td class="px-3.5 py-2.5 text-center whitespace-nowrap" @click.stop>
                                            <button type="button" @click="applyGroupRate(grp)" :disabled="isSavingRates"
                                                    class="px-3 py-1.5 rounded-xl bg-emerald-500/15 hover:bg-emerald-500/25 disabled:opacity-50 text-emerald-300 border border-emerald-500/40 text-[11px] font-bold transition-all cursor-pointer active:scale-95 whitespace-nowrap">
                                                ✓ Terapkan ke Semua
                                            </button>
                                        </td>
                                    </tr>

                                    <!-- Level 2: Sub-Sub Rincian Rows -->
                                    <template x-for="rk in (isSubRincianExpanded(grp.kode) ? grp.children : [])" :key="rk.kode_akumulasi">
                                        <tr class="bg-slate-950/70 hover:bg-slate-900/70 transition-colors">
                                            <td class="px-3.5 py-2.5 pl-8 whitespace-nowrap">
                                                <span class="px-2 py-0.5 rounded-md font-mono text-[10.5px] font-bold bg-cyan-500/10 text-cyan-300 border border-cyan-500/30"
                                                      x-text="rk.kode_akumulasi"></span>
                                            </td>
                                            <td class="px-3.5 py-2.5">
                                                <span class="font-bold text-slate-100 block" x-text="rk.nama_jenis"></span>
                                                <span class="text-[10px] font-mono text-slate-500" x-text="'Pasangan Aset: ' + rk.kode_aset_prefix + '.*'"></span>
                                            </td>
                                            <td class="px-3.5 py-2.5 text-center font-mono">
                                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold border"
                                                      :class="rk.jumlah_item > 0 ? 'bg-indigo-500/15 text-indigo-300 border-indigo-500/30' : 'bg-slate-900 text-slate-500 border-slate-800'"
                                                      x-text="rk.jumlah_item"></span>
                                            </td>
                                            <td class="px-3.5 py-2.5 text-center whitespace-nowrap">
                                                <div class="inline-flex items-center gap-1 bg-slate-950 border border-slate-700 focus-within:border-cyan-400 rounded-xl px-2.5 py-1">
                                                    <input type="number"
                                                           step="0.01"
                                                           min="0"
                                                           max="100"
                                                           x-model.number="rateInputs[rk.kode_akumulasi]"
                                                           class="w-14 bg-transparent text-right font-mono font-bold text-cyan-300 text-xs focus:outline-none">
                                                    <span class="text-[10px] font-mono text-slate-400">%</span>
                                                </div>
                                            </td>
                                            <td class="px-3.5 py-2.5 text-center text-[11px] font-mono text-slate-600 whitespace-nowrap">—</td>
                                        </tr>
                                    </template>
                                </tbody>
                            </template>
                        </template>

                        <tbody class="divide-y divide-slate-800/70" x-show="tarifTab !== 'tetap'">
                            <template x-for="rk in filteredRekapModal" :key="rk.kode_akumulasi">
                                <tr class="hover:bg-slate-900/70 transition-colors">
                                    <td class="px-3.5 py-2.5 whitespace-nowrap">
                                        <span class="px-2 py-0.5 rounded-md font-mono text-[10.5px] font-bold bg-cyan-500/10 text-cyan-300 border border-cyan-500/30"
                                              x-text="rk.kode_akumulasi"></span>
                                    </td>
                                    <td class="px-3.5 py-2.5">
                                        <span class="font-bold text-slate-100 block" x-text="rk.nama_jenis"></span>
                                        <span class="text-[10px] font-mono text-slate-500" x-text="'Pasangan Aset: ' + rk.kode_aset_prefix + '.*'"></span>
                                    </td>
                                    <td class="px-3.5 py-2.5 text-center font-mono">
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold border"
                                              :class="rk.jumlah_item > 0 ? 'bg-indigo-500/15 text-indigo-300 border-indigo-500/30' : 'bg-slate-900 text-slate-500 border-slate-800'"
                                              x-text="rk.jumlah_item"></span>
                                    </td>
                                    <td class="px-3.5 py-2.5 text-center whitespace-nowrap">
                                        <div class="inline-flex items-center gap-1 bg-slate-950 border border-slate-700 focus-within:border-cyan-400 rounded-xl px-2.5 py-1">
                                            <input type="number"
                                                   step="0.01"
                                                   min="0"
                                                   max="100"
                                                   x-model.number="rateInputs[rk.kode_akumulasi]"
                                                   class="w-14 bg-transparent text-right font-mono font-bold text-cyan-300 text-xs focus:outline-none">
                                            <span class="text-[10px] font-mono text-slate-400">%</span>
                                        </div>
                                    </td>
                                    <td class="px-3.5 py-2.5 text-center text-[11px] font-mono text-slate-600 whitespace-nowrap">—</td>
                                </tr>
                            </template>
                        </tbody>
                        <tbody class="divide-y divide-slate-800/70" x-show="filteredRekapModal.length === 0">
                            <tr>
                                <td colspan="5" class="px-4 py-10 text-center">
                                    <div class="flex flex-col items-center justify-center space-y-2">
                                        <span class="text-2xl">🔍</span>
                                        <p class="text-xs font-bold text-slate-200">Tidak Ada Kelompok atau Sub-Rincian yang Cocok</p>
                                        <p class="text-[11px] text-slate-500">
                                            Pencarian <strong class="text-cyan-300" x-text="tarifSearch ? '&quot;' + tarifSearch + '&quot;' : ''"></strong> tidak ditemukan pada filter yang dipilih.
                                        </p>
                                        <button type="button" x-show="tarifSearch" @click="tarifSearch = ''"
                                                class="mt-1 px-3 py-1 rounded-lg bg-slate-800 hover:bg-slate-700 text-cyan-300 text-[11px] font-bold border border-slate-700 cursor-pointer">
                                            Reset Pencarian
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Pinned Footer -->
            <div class="px-5 py-4 sm:px-6 border-t border-slate-800 flex flex-col sm:flex-row items-center justify-end gap-2.5 shrink-0">
                <button type="button" @click="closeTarifModal()"
                        class="w-full sm:w-auto px-5 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-200 font-bold text-xs border border-slate-700 cursor-pointer">
                    Batal
                </button>
                <button type="button" @click="saveRates()" :disabled="isSavingRates"
                        class="w-full sm:w-auto px-5 py-2 rounded-xl bg-emerald-500 hover:bg-emerald-400 disabled:opacity-60 text-slate-950 font-extrabold text-xs shadow-lg shadow-emerald-500/20 transition-all cursor-pointer active:scale-95">
                    <span x-show="!isSavingRates">💾 Simpan Tarif</span>
                    <span x-show="isSavingRates" x-cloak>Menyimpan...</span>
                </button>
            </div>
        </div>

        <!-- Sub-Modal Kecil: Reset & Ubah Tarif Standar -->
        <div x-show="showStandarModal" x-cloak
             @click.self.stop="showStandarModal = false"
             @click.stop
             @keydown.escape.window="if (showStandarModal) showStandarModal = false"
             class="fixed inset-0 z-50 flex items-center justify-center p-3 sm:p-4 overflow-y-auto"
             style="background-color: rgba(2, 6, 23, 0.80); backdrop-filter: blur(8px); -webkit-backdrop-filter: blur(8px);"
             x-transition:enter="transition ease-out duration-150"
             x-transition:enter-start="opacity-0"
             x-transition:enter-end="opacity-100">
            <div x-show="showStandarModal" @click.stop
                 class="bg-slate-900 border border-cyan-500/40 rounded-3xl max-w-md w-full shadow-2xl relative overflow-hidden my-auto">
            <div class="absolute top-0 inset-x-0 h-1 bg-gradient-to-r from-cyan-500 to-emerald-500"></div>

            <div class="px-5 py-4 border-b border-slate-800 flex items-start justify-between gap-3">
                <div>
                    <h4 class="text-sm sm:text-base font-black text-white">⚡ Atur &amp; Reset Tarif Standar</h4>
                    <p class="text-[11px] text-slate-400 mt-0.5">
                        Sesuaikan persentase standar tiap kategori, lalu klik <strong class="text-emerald-300">Reset &amp; Terapkan Standar</strong>. Nilai standar ini akan diingat dan diterapkan ke seluruh akun terkait.
                    </p>
                </div>
                <button type="button" @click="showStandarModal = false"
                        class="p-1.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-400 hover:text-white cursor-pointer shrink-0">✕</button>
            </div>

            <div class="p-5 space-y-2.5 text-xs">
                <div class="flex items-center justify-between gap-3 px-3 py-2 rounded-xl bg-slate-950/70 border border-slate-800">
                    <span class="font-bold text-slate-200">KIB B — Peralatan &amp; Mesin</span>
                    <div class="inline-flex items-center gap-1 bg-slate-900 border border-slate-700 rounded-lg px-2 py-1">
                        <input type="number" step="0.01" min="0" max="100" x-model.number="standarRates.kib_b"
                               class="w-14 bg-transparent text-right font-mono font-bold text-cyan-300 focus:outline-none">
                        <span class="text-[10px] font-mono text-slate-400">%</span>
                    </div>
                </div>
                <div class="flex items-center justify-between gap-3 px-3 py-2 rounded-xl bg-slate-950/70 border border-slate-800">
                    <span class="font-bold text-slate-200">KIB C — Gedung &amp; Bangunan</span>
                    <div class="inline-flex items-center gap-1 bg-slate-900 border border-slate-700 rounded-lg px-2 py-1">
                        <input type="number" step="0.01" min="0" max="100" x-model.number="standarRates.kib_c"
                               class="w-14 bg-transparent text-right font-mono font-bold text-cyan-300 focus:outline-none">
                        <span class="text-[10px] font-mono text-slate-400">%</span>
                    </div>
                </div>
                <div class="flex items-center justify-between gap-3 px-3 py-2 rounded-xl bg-slate-950/70 border border-slate-800">
                    <span class="font-bold text-slate-200">KIB D — Jalan, Irigasi &amp; Jaringan</span>
                    <div class="inline-flex items-center gap-1 bg-slate-900 border border-slate-700 rounded-lg px-2 py-1">
                        <input type="number" step="0.01" min="0" max="100" x-model.number="standarRates.kib_d"
                               class="w-14 bg-transparent text-right font-mono font-bold text-cyan-300 focus:outline-none">
                        <span class="text-[10px] font-mono text-slate-400">%</span>
                    </div>
                </div>
                <div class="flex items-center justify-between gap-3 px-3 py-2 rounded-xl bg-slate-950/70 border border-slate-800">
                    <span class="font-bold text-slate-200">KIB E — Aset Tetap Lainnya</span>
                    <div class="inline-flex items-center gap-1 bg-slate-900 border border-slate-700 rounded-lg px-2 py-1">
                        <input type="number" step="0.01" min="0" max="100" x-model.number="standarRates.kib_e"
                               class="w-14 bg-transparent text-right font-mono font-bold text-cyan-300 focus:outline-none">
                        <span class="text-[10px] font-mono text-slate-400">%</span>
                    </div>
                </div>
                <div class="flex items-center justify-between gap-3 px-3 py-2 rounded-xl bg-slate-950/70 border border-slate-800">
                    <span class="font-bold text-slate-200">ATB — Aset Tidak Berwujud</span>
                    <div class="inline-flex items-center gap-1 bg-slate-900 border border-slate-700 rounded-lg px-2 py-1">
                        <input type="number" step="0.01" min="0" max="100" x-model.number="standarRates.atb"
                               class="w-14 bg-transparent text-right font-mono font-bold text-indigo-300 focus:outline-none">
                        <span class="text-[10px] font-mono text-slate-400">%</span>
                    </div>
                </div>
                <div class="flex items-center justify-between gap-3 px-3 py-2 rounded-xl bg-slate-950/70 border border-slate-800">
                    <span class="font-bold text-slate-200">Kemitraan Pihak Ketiga</span>
                    <div class="inline-flex items-center gap-1 bg-slate-900 border border-slate-700 rounded-lg px-2 py-1">
                        <input type="number" step="0.01" min="0" max="100" x-model.number="standarRates.kemitraan"
                               class="w-14 bg-transparent text-right font-mono font-bold text-emerald-300 focus:outline-none">
                        <span class="text-[10px] font-mono text-slate-400">%</span>
                    </div>
                </div>
                <div class="flex items-center justify-between gap-3 px-3 py-2 rounded-xl bg-slate-950/70 border border-slate-800">
                    <span class="font-bold text-slate-200">Aset Lain-lain</span>
                    <div class="inline-flex items-center gap-1 bg-slate-900 border border-slate-700 rounded-lg px-2 py-1">
                        <input type="number" step="0.01" min="0" max="100" x-model.number="standarRates.aset_lain"
                               class="w-14 bg-transparent text-right font-mono font-bold text-amber-300 focus:outline-none">
                        <span class="text-[10px] font-mono text-slate-400">%</span>
                    </div>
                </div>
            </div>

            <div class="px-5 py-3.5 border-t border-slate-800 flex items-center justify-end gap-2">
                <button type="button" @click="showStandarModal = false"
                        class="px-4 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-200 font-bold text-xs border border-slate-700 cursor-pointer">
                    Batal
                </button>
                <button type="button" @click="saveStandarRates()" :disabled="isSavingStandar"
                        class="px-4 py-2 rounded-xl bg-emerald-500 hover:bg-emerald-400 disabled:opacity-60 text-slate-950 font-extrabold text-xs shadow-lg shadow-emerald-500/20 cursor-pointer active:scale-95">
                    <span x-show="!isSavingStandar">🔄 Reset &amp; Terapkan Standar</span>
                    <span x-show="isSavingStandar" x-cloak>Mereset...</span>
                </button>
            </div>
        </div>
        </div>
    </div>
</template>
