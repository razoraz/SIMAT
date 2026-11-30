<!-- TAB: SK PENGHAPUSAN RESMI BMD -->
<template x-if="activeModule === 'sk_penghapusan'">
    <div class="rb-card-panel bg-slate-900/90 border border-slate-800 rounded-3xl shadow-xl">
        <div class="flex items-center justify-between flex-wrap gap-2 pb-4 mb-4 border-b border-slate-800/80">
            <div class="flex items-center gap-2 flex-wrap">
                <span class="px-2.5 py-1 rounded-full text-[10px] font-mono font-black uppercase tracking-wider bg-rose-500/15 text-rose-300 border border-rose-500/35">
                    📋 SK PENGHAPUSAN RESMI BMD
                </span>
                <span class="text-xs text-slate-400">Dikelompokkan per Nomor SK • Tercatat di Kolom 11 RMB</span>
            </div>
            <span class="text-xs text-slate-400">Menampilkan <strong class="text-white" x-text="filteredItems.length"></strong> SK</span>
        </div>

        <div class="overflow-x-auto rounded-2xl border border-rose-500/25 bg-slate-950/50">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b border-slate-800 bg-slate-950/90 text-[10px] font-mono font-bold uppercase tracking-wider text-slate-400">
                        <th class="px-4 py-3.5">NOMOR &amp; TANGGAL SK</th>
                        <th class="px-4 py-3.5">DAFTAR BARANG / ASET</th>
                        <th class="px-4 py-3.5 text-center">JUMLAH UNIT</th>
                        <th class="px-4 py-3.5 text-right">TOTAL NILAI PENGHAPUSAN</th>
                        <th class="px-4 py-3.5">DIHAPUS OLEH</th>
                        <th class="px-4 py-3.5 text-center rb-sticky-aksi">AKSI</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-800/70 text-xs">
                    <template x-for="sk in filteredItems" :key="sk.id">
                        <tr class="hover:bg-rose-950/15 transition-colors">
                            <td class="px-4 py-4 align-top">
                                <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-md text-[10px] font-mono font-bold bg-rose-500/15 text-rose-300 border border-rose-500/30 mb-1">
                                    📋 SK PENGHAPUSAN
                                </span>
                                <span class="font-mono font-bold text-white block text-xs" x-text="sk.nomor_sk"></span>
                                <span class="text-[11px] text-slate-400 block mt-0.5" x-text="'Tanggal SK: ' + (sk.tanggal_sk || '-')"></span>
                            </td>
                            <td class="px-4 py-4 align-top max-w-xs">
                                <span class="px-2 py-0.5 rounded text-[10px] font-mono font-bold bg-cyan-500/15 text-cyan-300 border border-cyan-500/30 inline-block mb-1"
                                      x-text="(sk.total_barang || 0) + ' Jenis Barang'"></span>
                                <p class="font-bold text-slate-200 text-xs leading-snug" x-text="sk.barang_ringkasan"></p>
                            </td>
                            <td class="px-4 py-4 align-top text-center">
                                <span class="px-2.5 py-1 rounded-xl bg-slate-900 border border-slate-800 font-mono font-bold text-white text-xs inline-block"
                                      x-text="(sk.total_unit || 0) + ' Unit'"></span>
                            </td>
                            <td class="px-4 py-4 align-top text-right">
                                <span class="font-mono font-extrabold text-amber-300 text-xs block" x-text="sk.total_nilai"></span>
                                <span class="text-[10px] text-slate-500 block mt-0.5">Masuk Kolom 11 RMB</span>
                            </td>
                            <td class="px-4 py-4 align-top">
                                <span class="font-bold text-rose-300 block text-xs" x-text="sk.deleted_by || 'Administrator'"></span>
                                <span class="text-[10px] text-slate-500 block mt-0.5" x-text="sk.deleted_at || '-'"></span>
                            </td>
                            <td class="px-4 py-4 align-top rb-sticky-aksi">
                                <div class="flex items-center justify-center gap-1.5 flex-wrap">
                                    <button type="button" @click="openDetail(sk)"
                                        class="px-3 py-1.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-200 hover:text-white text-[11px] font-bold border border-slate-700 transition-all flex items-center gap-1 cursor-pointer active:scale-95">
                                        <span>👁️</span>
                                        <span>Detail</span>
                                    </button>
                                    <button type="button" @click="restoreSkPenghapusan(sk)"
                                        class="px-3 py-1.5 rounded-xl bg-emerald-600/20 hover:bg-emerald-600/35 text-emerald-300 hover:text-emerald-200 text-[11px] font-bold border border-emerald-500/40 transition-all flex items-center gap-1 cursor-pointer active:scale-95">
                                        <span>♻️</span>
                                        <span>Pulihkan</span>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    </template>
                    <template x-if="filteredItems.length === 0">
                        <tr>
                            <td colspan="6" class="py-14 text-center">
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
</template>
