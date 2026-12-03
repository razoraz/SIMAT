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
             class="bg-slate-900 border border-indigo-500/40 rounded-3xl max-w-2xl w-full shadow-2xl relative overflow-hidden my-auto max-h-[92vh] flex flex-col">
            <div class="absolute top-0 inset-x-0 h-1 bg-gradient-to-r from-indigo-500 via-cyan-500 to-emerald-500"></div>

            <template x-if="selectedRow">
                <div class="flex flex-col min-h-0 flex-1">
                    <!-- Pinned Header -->
                    <div class="px-5 py-4 sm:px-6 border-b border-slate-800/80 flex items-start justify-between gap-3 shrink-0">
                        <div class="min-w-0 flex-1">
                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-mono font-bold bg-indigo-500/15 text-indigo-300 border border-indigo-500/30 inline-block max-w-full"
                                  x-text="selectedRow.masa_manfaat_tahun > 0 ? ('JADWAL PENYUSUTAN (' + selectedRow.persen_tahunan + '%/THN • ' + selectedRow.masa_manfaat_tahun + ' TAHUN)') : 'TIDAK DISUSUTKAN (0%)'">
                            </span>
                            <h3 class="text-base sm:text-lg font-black text-white mt-1.5 leading-snug break-words" x-text="selectedRow.nama_barang"></h3>
                            <p class="text-xs font-mono text-cyan-300 mt-0.5 break-words" x-text="selectedRow.kode_108 + ' • Perolehan T.A. ' + selectedRow.tahun_perolehan + ' • ' + formatRp(selectedRow.nilai_perolehan)"></p>
                        </div>
                        <button type="button" @click="showJadwalModal = false"
                                class="p-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-400 hover:text-white cursor-pointer shrink-0">✕</button>
                    </div>

                    <!-- Scrollable Body -->
                    <div class="px-5 py-4 sm:px-6 overflow-y-auto flex-1 space-y-3 custom-scrollbar">
                        <template x-if="(selectedRow.jadwal || []).length === 0">
                            <div class="p-4 sm:p-5 rounded-2xl bg-amber-950/30 border border-amber-500/35 space-y-2.5 text-xs">
                                <div class="flex items-center gap-2">
                                    <span class="text-lg">ℹ️</span>
                                    <h4 class="font-extrabold text-amber-300 text-sm">Tidak Disusutkan / Diamortisasi (Tarif 0% per Tahun)</h4>
                                </div>
                                <p class="text-slate-300 leading-relaxed">
                                    Beban dan akumulasi bernilai <strong class="text-white font-mono">Rp 0</strong> karena kelompok akun
                                    <strong class="text-cyan-300" x-text="selectedRow.nama_jenis_akum"></strong>
                                    (<span class="font-mono text-slate-200" x-text="selectedRow.kode_akumulasi"></span>) saat ini memiliki tarif <strong class="text-amber-300">0%</strong>.
                                </p>
                                <p class="text-slate-400 leading-relaxed" x-show="selectedRow.group_kind === 'aset_lain'">
                                    Sesuai standar akuntansi BMD (SAP / Permendagri), aset pada pos <strong>Aset Lain-lain</strong> (seperti <em>Aset Rusak Berat/Usang</em>, <em>Tidak Digunakan Operasional</em>, maupun <em>KDP Dihentikan</em>) memang dihentikan penyusutannya sehingga Nilai Buku tetap utuh sebesar <strong class="text-emerald-300 font-mono" x-text="formatRp(selectedRow.nilai_buku)"></strong> hingga terbit SK Penghapusan.
                                </p>
                                <p class="text-slate-400 leading-relaxed" x-show="selectedRow.group_kind === 'atb'">
                                    Kelompok <strong>Aset Tidak Berwujud (ATB)</strong> ini sedang diatur dengan tarif <strong class="text-amber-300">0%</strong> (misalnya jenis ATB dengan umur manfaat tak terbatas seperti <em>Goodwill</em>), sehingga tidak dibebankan amortisasi tahunan dan Nilai Buku tetap sebesar <strong class="text-emerald-300 font-mono" x-text="formatRp(selectedRow.nilai_buku)"></strong>.
                                </p>
                                <p class="text-slate-400 leading-relaxed" x-show="selectedRow.group_kind === 'tetap' || selectedRow.group_kind === 'kemitraan'">
                                    Kelompok aset ini sedang diset tarif <strong class="text-amber-300">0%</strong> pada pengaturan tarif penyusutan (misalnya untuk aset yang dikecualikan dari penyusutan atau belum ditetapkan tarif masa manfaatnya), sehingga Nilai Buku tetap utuh sebesar <strong class="text-emerald-300 font-mono" x-text="formatRp(selectedRow.nilai_buku)"></strong>.
                                </p>
                                <div class="pt-1 text-[11px] text-slate-400 border-t border-amber-500/20">
                                    💡 <strong>Ingin menyusutkan aset ini?</strong> Buka tombol <strong class="text-cyan-300">⚙️ Atur Tarif</strong> di kanan atas, lalu ubah tarif <code class="font-mono text-amber-300">0%</code> pada kelompok akunnya.
                                </div>
                            </div>
                        </template>

                        <template x-if="(selectedRow.jadwal || []).length > 0">
                            <div class="space-y-3">
                                <div class="flex sm:hidden items-center justify-between text-[10px] text-slate-400 px-1">
                                    <span class="flex items-center gap-1"><span>👉</span><span>Geser tabel untuk melihat nilai</span></span>
                                    <span class="font-mono text-slate-500" x-text="selectedRow.masa_manfaat_tahun + ' Tahun'"></span>
                                </div>
                                <div class="overflow-x-auto rounded-2xl border border-slate-800 bg-slate-950/80">
                                    <table class="w-full text-left border-collapse text-xs">
                                        <thead>
                                            <tr class="border-b border-slate-800 bg-slate-950 text-[10px] font-mono uppercase text-slate-400">
                                                <th class="px-3.5 py-2.5 text-center whitespace-nowrap">Tahun Ke-</th>
                                                <th class="px-3.5 py-2.5 text-center whitespace-nowrap">Tahun Anggaran</th>
                                                <th class="px-3.5 py-2.5 text-right whitespace-nowrap">Beban Tahunan</th>
                                                <th class="px-3.5 py-2.5 text-right whitespace-nowrap">Akumulasi</th>
                                                <th class="px-3.5 py-2.5 text-right whitespace-nowrap">Nilai Buku Akhir</th>
                                            </tr>
                                        </thead>
                                        <tbody class="divide-y divide-slate-800/70">
                                            <template x-for="j in (selectedRow.jadwal || [])" :key="j.tahun_ke">
                                                <tr :class="j.is_current ? 'bg-indigo-500/15 font-bold' : ''">
                                                    <td class="px-3.5 py-2.5 text-center font-mono text-slate-300 whitespace-nowrap" x-text="'Tahun ' + j.tahun_ke"></td>
                                                    <td class="px-3.5 py-2.5 text-center font-mono text-white whitespace-nowrap">
                                                        <span x-text="j.tahun"></span>
                                                        <span x-show="j.is_current" class="ml-1 px-1.5 py-0.5 rounded text-[9px] bg-indigo-500 text-white">Berjalan</span>
                                                    </td>
                                                    <td class="px-3.5 py-2.5 text-right font-mono text-indigo-300 whitespace-nowrap" x-text="formatRp(j.beban)"></td>
                                                    <td class="px-3.5 py-2.5 text-right font-mono text-amber-300 whitespace-nowrap" x-text="formatRp(j.akumulasi)"></td>
                                                    <td class="px-3.5 py-2.5 text-right font-mono text-emerald-300 whitespace-nowrap" x-text="formatRp(j.nilai_buku)"></td>
                                                </tr>
                                            </template>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </template>
                    </div>

                    <!-- Pinned Footer -->
                    <div class="px-5 py-4 sm:px-6 border-t border-slate-800 flex justify-end shrink-0">
                        <button type="button" @click="showJadwalModal = false"
                                class="w-full sm:w-auto px-5 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-200 font-bold text-xs border border-slate-700 cursor-pointer">
                            Tutup
                        </button>
                    </div>
                </div>
            </template>
        </div>
    </div>
</template>
