<template x-teleport="body">
    <div x-show="showTarifModal" x-cloak
         @keydown.escape.window="if (showTarifModal) closeTarifModal()"
         class="fixed inset-0 z-[99999] flex items-center justify-center p-3 sm:p-4 overflow-y-auto"
         style="background-color: rgba(2, 6, 23, 0.85); backdrop-filter: blur(16px); -webkit-backdrop-filter: blur(16px);"
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0">

        <div @click.away="closeTarifModal()" x-show="showTarifModal"
             class="bg-slate-900 border border-cyan-500/40 rounded-3xl max-w-4xl w-full shadow-2xl relative overflow-hidden my-auto max-h-[92vh] flex flex-col">
            <div class="absolute top-0 inset-x-0 h-1 bg-gradient-to-r from-cyan-500 via-indigo-500 to-emerald-500"></div>

            <!-- Pinned Header -->
            <div class="px-5 py-4 sm:px-6 border-b border-slate-800/80 flex items-start justify-between gap-3 shrink-0">
                <div class="space-y-1 min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="px-2.5 py-0.5 rounded-lg text-[10px] font-mono font-extrabold uppercase tracking-wider bg-cyan-500/15 text-cyan-300 border border-cyan-500/30">
                            AKUN AKUMULASI 1.3.7 &amp; 1.5.5
                        </span>
                        <span class="px-2.5 py-0.5 rounded-lg text-[10px] font-bold bg-slate-800 text-slate-300 border border-slate-700">
                            NIBAR Aset Tetap 1.3.2–1.3.5 &amp; 1.5.3
                        </span>
                    </div>
                    <h3 class="text-base sm:text-lg font-black text-white leading-snug">
                        ⚙️ Atur Tarif &amp; Rekap Akumulasi (1.3.7 &amp; 1.5.5)
                    </h3>
                    <p class="text-[11px] text-slate-400">
                        Sesuaikan persentase penyusutan/amortisasi per tahun (<code class="text-cyan-300 font-mono">%</code>) untuk kelompok <code class="text-cyan-300 font-mono">1.3.7</code> (KIB B–E) dan <code class="text-indigo-300 font-mono">1.5.5</code> (ATB), lalu klik <strong class="text-emerald-300">Simpan Tarif</strong>.
                    </p>
                </div>
                <button type="button" @click="closeTarifModal()"
                        class="p-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-400 hover:text-white cursor-pointer shrink-0">✕</button>
            </div>

            <!-- Scrollable Body -->
            <div class="px-5 py-4 sm:px-6 overflow-y-auto flex-1 space-y-3.5 custom-scrollbar">
                <!-- Quick Preset Bar -->
                <div class="flex flex-wrap items-center justify-between gap-2 bg-slate-950/60 border border-slate-800 rounded-2xl p-3">
                    <span class="text-[11px] text-slate-400">
                        Isi <strong class="text-white">0%</strong> jika kelompok tidak disusutkan (misal Goodwill).
                    </span>
                    <div class="flex items-center gap-2">
                        <button type="button" @click="setDefaultStandardRates()"
                                class="px-3 py-1.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-cyan-300 hover:text-white border border-cyan-500/30 text-[11px] font-bold transition-all cursor-pointer active:scale-95">
                            Reset Tarif Standar
                        </button>
                        <button type="button" @click="setAllRates(5)"
                                class="px-3 py-1.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-slate-300 hover:text-white border border-slate-700 text-[11px] font-bold transition-all cursor-pointer active:scale-95">
                            Set Semua 5%
                        </button>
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
                                <th class="px-3.5 py-3 text-right whitespace-nowrap text-amber-300">AKUM. {{ $calcYear }}</th>
                                <th class="px-3.5 py-3 text-right whitespace-nowrap text-emerald-300">NILAI BUKU</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-800/70">
                            <template x-for="rk in rekapPerJenis" :key="rk.kode_akumulasi">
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
                                    <td class="px-3.5 py-2.5 text-right font-mono font-bold text-amber-300 whitespace-nowrap" x-text="formatRp(rk.akum_akhir)"></td>
                                    <td class="px-3.5 py-2.5 text-right font-mono font-extrabold text-emerald-300 whitespace-nowrap" x-text="formatRp(rk.nilai_buku)"></td>
                                </tr>
                            </template>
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
    </div>
</template>
