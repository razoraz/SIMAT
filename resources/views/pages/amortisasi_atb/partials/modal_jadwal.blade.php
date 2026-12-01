<template x-teleport="body">
    <div x-show="showJadwalModal" x-cloak
         class="fixed inset-0 z-[99999] flex items-center justify-center p-3 sm:p-4 overflow-y-auto"
         style="background-color: rgba(2, 6, 23, 0.85); backdrop-filter: blur(16px); -webkit-backdrop-filter: blur(16px);"
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0">

        <div @click.away="showJadwalModal = false" x-show="showJadwalModal"
             class="bg-slate-900 border border-indigo-500/40 rounded-3xl max-w-2xl w-full p-5 sm:p-7 shadow-2xl space-y-5 relative overflow-hidden my-auto">
            <div class="absolute top-0 inset-x-0 h-1 bg-gradient-to-r from-indigo-500 via-cyan-500 to-emerald-500"></div>

            <template x-if="selectedRow">
                <div class="space-y-4">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-mono font-bold bg-indigo-500/15 text-indigo-300 border border-indigo-500/30">
                                JADWAL AMORTISASI GARIS LURUS ({{ $masaManfaat }} TAHUN)
                            </span>
                            <h3 class="text-base sm:text-lg font-black text-white mt-1.5" x-text="selectedRow.nama_barang"></h3>
                            <p class="text-xs font-mono text-cyan-300 mt-0.5" x-text="selectedRow.kode_108 + ' • Perolehan T.A. ' + selectedRow.tahun_perolehan + ' • ' + formatRp(selectedRow.nilai_perolehan)"></p>
                        </div>
                        <button type="button" @click="showJadwalModal = false"
                                class="p-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-400 hover:text-white cursor-pointer">✕</button>
                    </div>

                    <div class="overflow-x-auto rounded-2xl border border-slate-800 bg-slate-950/80">
                        <table class="w-full text-left border-collapse text-xs">
                            <thead>
                                <tr class="border-b border-slate-800 bg-slate-950 text-[10px] font-mono uppercase text-slate-400">
                                    <th class="px-3.5 py-2.5 text-center">Tahun Ke-</th>
                                    <th class="px-3.5 py-2.5 text-center">Tahun Anggaran</th>
                                    <th class="px-3.5 py-2.5 text-right">Beban Amortisasi</th>
                                    <th class="px-3.5 py-2.5 text-right">Akumulasi</th>
                                    <th class="px-3.5 py-2.5 text-right">Nilai Buku Akhir</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-800/70">
                                <template x-for="j in (selectedRow.jadwal || [])" :key="j.tahun_ke">
                                    <tr :class="j.is_current ? 'bg-indigo-500/15 font-bold' : ''">
                                        <td class="px-3.5 py-2.5 text-center font-mono text-slate-300" x-text="'Tahun ' + j.tahun_ke"></td>
                                        <td class="px-3.5 py-2.5 text-center font-mono text-white">
                                            <span x-text="j.tahun"></span>
                                            <span x-show="j.is_current" class="ml-1 px-1.5 py-0.2 rounded text-[9px] bg-indigo-500 text-white">Berjalan</span>
                                        </td>
                                        <td class="px-3.5 py-2.5 text-right font-mono text-indigo-300" x-text="formatRp(j.beban)"></td>
                                        <td class="px-3.5 py-2.5 text-right font-mono text-amber-300" x-text="formatRp(j.akumulasi)"></td>
                                        <td class="px-3.5 py-2.5 text-right font-mono text-emerald-300" x-text="formatRp(j.nilai_buku)"></td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                    </div>

                    <div class="flex justify-end pt-2 border-t border-slate-800">
                        <button type="button" @click="showJadwalModal = false"
                                class="px-5 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-200 font-bold text-xs border border-slate-700 cursor-pointer">
                            Tutup
                        </button>
                    </div>
                </div>
            </template>
        </div>
    </div>
</template>
