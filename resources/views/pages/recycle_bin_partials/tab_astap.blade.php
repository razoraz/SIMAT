<!-- TAB: SK PENGHAPUSAN RESMI BMD -->
<template x-if="activeModule === 'sk_penghapusan'">
    <div class="rb-card-panel bg-slate-900/90 border border-slate-800 rounded-3xl shadow-xl">
        <div class="rounded-2xl border border-rose-500/25 overflow-hidden bg-slate-950/50">
            {{-- Indikator Geser Tabel pada Layar Mobile/Medium (< 1024px) --}}
            <div class="swipe-hint-rb items-center justify-between px-4 py-2 text-[10.5px] text-slate-400 bg-slate-950/60 border-b border-rose-500/20">
                <span class="flex items-center gap-1.5">
                    <span class="text-rose-400">👉</span>
                    <span>Geser tabel ke kanan untuk melihat detail &amp; kolom aksi</span>
                </span>
                <span class="font-mono text-slate-500 shrink-0">Tabel Responsif</span>
            </div>
            <div class="overflow-x-auto custom-scrollbar">
                <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b border-slate-800 bg-slate-950/90 text-[10px] font-mono font-bold uppercase tracking-wider text-slate-400">
                        <th class="px-4 py-3.5 whitespace-nowrap">NOMOR &amp; TANGGAL SK</th>
                        <th class="px-4 py-3.5">DAFTAR BARANG / ASET</th>
                        <th class="px-4 py-3.5">ALASAN PENGHAPUSAN</th>
                        <th class="px-4 py-3.5 text-center whitespace-nowrap">JUMLAH UNIT</th>
                        <th class="px-4 py-3.5 text-right whitespace-nowrap">TOTAL NILAI PENGHAPUSAN</th>
                        <th class="px-4 py-3.5 whitespace-nowrap">DIHAPUS OLEH</th>
                        <th class="px-4 py-3.5 text-center rb-sticky-aksi">AKSI</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-800/70 text-xs">
                    <template x-for="sk in filteredItems" :key="sk.id">
                        <tr class="hover:bg-rose-950/15 transition-colors">
                            <td class="px-4 py-4 align-top whitespace-nowrap">
                                <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-md text-[10px] font-mono font-bold bg-rose-500/15 text-rose-300 border border-rose-500/30 mb-1">
                                    📋 SK PENGHAPUSAN
                                </span>
                                <span class="font-mono font-bold text-white block text-xs" x-text="sk.nomor_sk"></span>
                                <span class="text-[11px] text-slate-400 block mt-0.5" x-text="'Tanggal SK: ' + (sk.tanggal_sk || '-')"></span>
                            </td>
                            <td class="px-4 py-4 align-top min-w-[200px] max-w-xs">
                                <span class="px-2 py-0.5 rounded text-[10px] font-mono font-bold bg-cyan-500/15 text-cyan-300 border border-cyan-500/30 inline-block mb-1"
                                      x-text="(sk.total_barang || 0) + ' Jenis Barang'"></span>
                                <p class="font-bold text-slate-200 text-xs leading-snug" x-text="sk.barang_ringkasan"></p>
                            </td>
                            <td class="px-4 py-4 align-top min-w-[180px] max-w-xs">
                                <p class="text-xs text-amber-200/90 leading-relaxed line-clamp-2" :title="sk.alasan_sk" x-text="sk.alasan_sk || '-'"></p>
                            </td>
                            <td class="px-4 py-4 align-top text-center whitespace-nowrap">
                                <span class="px-2.5 py-1 rounded-xl bg-slate-900 border border-slate-800 font-mono font-bold text-white text-xs inline-block"
                                      x-text="(sk.total_unit || 0) + ' Unit'"></span>
                            </td>
                            <td class="px-4 py-4 align-top text-right whitespace-nowrap">
                                <span class="font-mono font-extrabold text-amber-300 text-xs block" x-text="sk.total_nilai"></span>
                                <span class="text-[10px] text-slate-500 block mt-0.5">Masuk Kolom 11 RMB</span>
                            </td>
                            <td class="px-4 py-4 align-top whitespace-nowrap">
                                <span class="font-bold text-rose-300 block text-xs" x-text="sk.deleted_by || 'Administrator'"></span>
                                <span class="text-[10px] text-slate-500 block mt-0.5" x-text="sk.deleted_at || '-'"></span>
                            </td>
                            <td class="rb-sticky-aksi px-4 py-4 text-center whitespace-nowrap border-l border-slate-800/80 shrink-0 align-top">
                                <div class="flex items-center justify-center gap-1.5">
                                    <button type="button" @click="openDetail(sk)" title="Lihat Detail & Cetak SK Penghapusan"
                                        class="px-2.5 py-1.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-300 border border-slate-700 font-bold text-xs transition-all inline-flex items-center space-x-1 shadow-sm active:scale-95 cursor-pointer">
                                        <span>👁️ Detail</span>
                                    </button>
                                    <button type="button" @click="restoreSkPenghapusan(sk)" title="Pulihkan Seluruh Aset dalam SK Ini"
                                        class="px-2.5 py-1.5 rounded-xl bg-emerald-500/15 hover:bg-emerald-500/25 text-emerald-300 border border-emerald-500/30 font-bold text-xs transition-all inline-flex items-center space-x-1 shadow-sm active:scale-95 cursor-pointer">
                                        <svg class="w-3.5 h-3.5 text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                                        <span>Pulihkan</span>
                                    </button>
                                    <button type="button" @click="forceDeleteSkPenghapusan(sk)" title="Hapus Permanen SK Penghapusan dari Database"
                                        class="px-2.5 py-1.5 rounded-xl bg-rose-500/10 hover:bg-rose-500/20 text-rose-300 border border-rose-500/30 font-bold text-xs transition-all inline-flex items-center space-x-1 shadow-sm active:scale-95 cursor-pointer">
                                        <svg class="w-3.5 h-3.5 text-rose-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                        <span>Hapus</span>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    </template>
                    <template x-if="filteredItems.length === 0">
                        <tr>
                            <td colspan="7" class="py-14 text-center">
                                <div class="flex flex-col items-center justify-center space-y-2">
                                    <div class="w-14 h-14 rounded-2xl bg-slate-900 border border-slate-800 flex items-center justify-center text-2xl text-rose-400 shadow-inner">📋</div>
                                    <p class="text-sm font-bold text-slate-200">Belum Ada Data SK Penghapusan</p>
                                    <p class="text-xs text-slate-500 max-w-sm">Aset yang dihapuskan melalui tombol SK Penghapusan di Data ASTAP akan muncul di tabel khusus ini.</p>
                                </div>
                            </td>
                        </tr>
                    </template>
                </tbody>
            </table>
            </div>
        </div>
    </div>
</template>
