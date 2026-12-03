<!-- ========================================================================= -->
<!-- KONTEN TAB 7: BA REKLASIFIKASI, KOREKSI NILAI & SK PENGHAPUSAN BMD        -->
<!-- ========================================================================= -->
<div x-show="activeTab === 'reklasifikasi'" class="space-y-6" x-cloak>

    <!-- Sub-nav Switcher Scope: BA Reklasifikasi & Koreksi vs SK Penghapusan Resmi -->
    <div class="no-print bg-slate-900/90 border border-slate-800 rounded-3xl p-3 shadow-xl ba-subbar flex flex-col lg:flex-row items-center justify-between gap-4">
        <div class="ba-subbar-pills flex items-center gap-2 bg-slate-950/80 p-1.5 rounded-2xl border border-slate-800/80 w-full lg:w-auto">
            <!-- Scope 1: BA Reklasifikasi & Koreksi Nilai -->
            <button type="button" @click="reklasScope = 'reklas'"
                class="flex-1 sm:flex-initial py-2.5 px-4 sm:px-6 rounded-xl text-xs font-bold transition-all flex items-center justify-center space-x-2 cursor-pointer active:scale-95 whitespace-nowrap shrink-0"
                :class="reklasScope === 'reklas' ? 'bg-rose-500 text-slate-950 shadow-md shadow-rose-500/30' : 'text-slate-400 hover:text-white'">
                <span class="whitespace-nowrap">🔀 BA Reklas &amp; Koreksi Nilai</span>
                <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold shrink-0"
                    :class="reklasScope === 'reklas' ? 'bg-slate-950 text-rose-300' : 'bg-slate-800 text-slate-300'"
                    x-text="reklasList.length"></span>
            </button>

            <!-- Scope 2: SK Penghapusan Resmi BMD -->
            <button type="button" @click="reklasScope = 'sk_penghapusan'"
                class="flex-1 sm:flex-initial py-2.5 px-4 sm:px-6 rounded-xl text-xs font-bold transition-all flex items-center justify-center space-x-2 cursor-pointer active:scale-95 whitespace-nowrap shrink-0"
                :class="reklasScope === 'sk_penghapusan' ? 'bg-amber-500 text-slate-950 shadow-md shadow-amber-500/30' : 'text-slate-400 hover:text-white'">
                <span class="whitespace-nowrap">📋 SK Penghapusan Resmi</span>
                <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold shrink-0"
                    :class="reklasScope === 'sk_penghapusan' ? 'bg-slate-950 text-amber-300' : 'bg-slate-800 text-slate-300'"
                    x-text="skPenghapusanList.length"></span>
            </button>
        </div>

        <div class="ba-subbar-info text-xs text-slate-400 flex items-center space-x-2 w-full lg:w-auto justify-end">
            <span class="inline-block w-2 h-2 rounded-full" :class="reklasScope === 'reklas' ? 'bg-rose-400 animate-pulse' : 'bg-amber-400 animate-pulse'"></span>
            <span class="text-[11px] font-medium" x-text="reklasScope === 'reklas' ? 'Berita Acara Reklasifikasi Akun 108, ATB/1.5.4 & Audit Koreksi Nilai' : 'Arsip Keputusan Direktur Penghapusan BMD (Kolom 11 RMB)'"></span>
        </div>
    </div>

    <!-- ===================================================================== -->
    <!-- SCOPE 1: TABEL BA REKLASIFIKASI & KOREKSI NILAI                       -->
    <!-- ===================================================================== -->
    <div x-show="reklasScope === 'reklas'" class="space-y-6">
        <div class="no-print bg-slate-900/90 border border-slate-800 rounded-3xl p-5 sm:p-6 shadow-xl">
            <div class="ba-toolbar-wrap flex flex-col lg:flex-row items-center justify-between gap-4">
                <div class="ba-toolbar-actions flex flex-wrap items-center gap-3 w-full lg:w-auto">
                    <div class="relative flex-1 min-w-0 sm:w-80">
                        <input type="text" x-model="reklasSearch" placeholder="Cari nomor BA / nama barang / NIBAR / kode 108..."
                            class="w-full bg-slate-950 border border-slate-800 rounded-2xl px-4 py-2.5 pl-10 text-xs text-white placeholder-slate-500 focus:outline-none focus:border-rose-500">
                        <svg class="w-4 h-4 text-rose-400 absolute left-3.5 top-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                    </div>

                    <select x-model="reklasJenisFilter" class="bg-slate-950 border border-slate-800 rounded-2xl px-3 py-2.5 text-xs text-rose-300 font-bold focus:outline-none focus:border-rose-500">
                        <option value="all">🔀 Semua Jenis Reklasifikasi</option>
                        <option value="KOREKSI_REKENING">Koreksi Rekening / Pindah KIB</option>
                        <option value="KDP_TO_DEFINITIF">KDP Selesai ➔ Definitif</option>
                        <option value="KAPITALISASI_INTRAKOM">Kapitalisasi Intrakomptabel</option>
                        <option value="EKSTRAKOMPTABEL">Ekstrakomptabel</option>
                        <option value="KOREKSI_LAIN">Audit Koreksi Nilai (Biasa/LKD/Manset)</option>
                        <option value="MUTASI_EKSTERNAL">Mutasi Eksternal OPD</option>
                        <option value="HIBAH_KELUAR">Hibah Keluar</option>
                        <option value="ASET_LAIN_LAIN">Aset Lain-Lain (1.5.4)</option>
                        <option value="ASET_HILANG">Aset Hilang</option>
                    </select>
                </div>

                <div class="text-xs text-slate-400 font-medium text-center lg:text-right">
                    Total Data: <span class="font-bold text-rose-400 font-mono" x-text="filteredReklasList.length"></span> Dokumen BA
                </div>
            </div>
        </div>

        <div class="no-print bg-slate-900/90 border border-slate-800 rounded-3xl shadow-xl p-6">
            <div class="swipe-hint-ba hidden items-center justify-center gap-1.5 py-2 px-4 text-[10px] font-bold uppercase tracking-wider text-rose-300/90 bg-slate-950/60 border border-b-0 border-slate-800/80 rounded-t-2xl">
                <svg class="w-3.5 h-3.5 animate-pulse" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4" /></svg>
                <span>Geser tabel ke samping untuk melihat seluruh kolom</span>
            </div>
            <div class="rounded-2xl border border-slate-800/80 custom-scrollbar" style="max-height: 400px; overflow-y: auto; overflow-x: auto;">
                <table class="w-full text-left text-xs text-slate-300 relative border-collapse">
                    <thead class="text-slate-400 font-bold uppercase tracking-wider border-b border-slate-800" style="position: sticky; top: 0; z-index: 20; background-color: #020617;">
                        <tr>
                            <th class="px-4 py-3.5 text-center w-12">No</th>
                            <th class="px-4 py-3.5 text-left">Nomor BA &amp; Tanggal</th>
                            <th class="px-4 py-3.5 text-center">Jenis Perlakuan</th>
                            <th class="px-4 py-3.5 text-left">Nama Barang &amp; NIBAR</th>
                            <th class="px-4 py-3.5 text-left">Klasifikasi Asal ➔ Tujuan</th>
                            <th class="px-4 py-3.5 text-right">Nilai (Rp)</th>
                            <th class="px-4 py-3.5 text-center whitespace-nowrap">Aksi BA</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-800/80">
                        <template x-for="(item, index) in filteredReklasList" :key="item.id">
                            <tr class="hover:bg-slate-800/30 transition-colors">
                                <td class="px-4 py-4 text-center font-bold text-slate-400" x-text="index + 1"></td>
                                <td class="px-4 py-4">
                                    <div class="font-mono font-bold text-rose-400" x-text="item.nomor_ba"></div>
                                    <div class="text-[10px] text-slate-400" x-text="item.tgl_ba_format + ' (' + item.triwulan + ')'"></div>
                                </td>
                                <td class="px-4 py-4 text-center">
                                    <span class="px-2.5 py-1 rounded-xl text-[10px] font-extrabold uppercase border shadow-sm bg-rose-500/15 text-rose-300 border-rose-500/30"
                                        x-text="item.jenis_label">
                                    </span>
                                </td>
                                <td class="px-4 py-4">
                                    <div class="font-bold text-white" x-text="item.nama_barang"></div>
                                    <div class="text-[10px] text-slate-400 font-mono" x-text="item.nibar && item.nibar !== '-' ? ('NIBAR: ' + item.nibar) : '-'"></div>
                                </td>
                                <td class="px-4 py-4">
                                    <div class="text-[11px] text-slate-300 font-mono" x-text="(item.asal_kib || '-') + ' (' + (item.asal_kode || '-') + ')'"></div>
                                    <div class="text-[11px] text-emerald-300 font-mono font-semibold" x-text="'➔ ' + (item.tujuan_kib || '-') + ' (' + (item.tujuan_kode || '-') + ')'"></div>
                                </td>
                                <td class="px-4 py-4 text-right font-mono font-bold text-emerald-300" x-text="item.nilai_format"></td>
                                <td class="px-4 py-4 text-center space-x-1.5 whitespace-nowrap">
                                    <template x-if="item.dokumen_url">
                                        <a :href="item.dokumen_url" target="_blank"
                                           class="px-2.5 py-1.5 rounded-xl bg-indigo-500/15 hover:bg-indigo-500/25 text-indigo-300 border border-indigo-500/30 font-bold text-xs transition-all inline-flex items-center space-x-1">
                                            <span>📄 Lampiran</span>
                                        </a>
                                    </template>
                                    <button type="button" @click="openPrintReklas(item)"
                                        class="px-3 py-1.5 rounded-xl bg-rose-500/20 hover:bg-rose-500/30 text-rose-300 border border-rose-500/40 font-bold text-xs transition-all inline-flex items-center space-x-1 shadow-sm active:scale-95 cursor-pointer">
                                        <span>🖨️ Cetak BA</span>
                                    </button>
                                </td>
                            </tr>
                        </template>
                        <template x-if="filteredReklasList.length === 0">
                            <tr>
                                <td colspan="7" class="text-center py-12 text-slate-500">
                                    <div class="flex flex-col items-center justify-center space-y-1.5">
                                        <span class="text-2xl">🔀</span>
                                        <p class="font-semibold text-slate-300 text-xs">Tidak ada data Berita Acara Reklasifikasi / Koreksi Nilai yang ditemukan.</p>
                                    </div>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- ===================================================================== -->
    <!-- SCOPE 2: ARSIP RESMI SK PENGHAPUSAN BMD                               -->
    <!-- ===================================================================== -->
    <div x-show="reklasScope === 'sk_penghapusan'" class="space-y-6">
        <div class="no-print bg-slate-900/90 border border-slate-800 rounded-3xl p-5 sm:p-6 shadow-xl">
            <div class="ba-toolbar-wrap flex flex-col lg:flex-row items-center justify-between gap-4">
                <div class="ba-toolbar-actions flex flex-wrap items-center gap-3 w-full lg:w-auto">
                    <div class="relative flex-1 min-w-0 sm:w-80">
                        <input type="text" x-model="skSearch" placeholder="Cari nomor SK / nama barang / alasan penghapusan..."
                            class="w-full bg-slate-950 border border-slate-800 rounded-2xl px-4 py-2.5 pl-10 text-xs text-white placeholder-slate-500 focus:outline-none focus:border-amber-500">
                        <svg class="w-4 h-4 text-amber-400 absolute left-3.5 top-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                    </div>
                </div>
                <div class="text-xs text-slate-400 font-medium text-center lg:text-right">
                    Total Dokumen: <span class="font-bold text-amber-400 font-mono" x-text="filteredSkPenghapusanList.length"></span> SK Penghapusan
                </div>
            </div>
        </div>

        <div class="no-print bg-slate-900/90 border border-slate-800 rounded-3xl shadow-xl p-6">
            <div class="rounded-2xl border border-slate-800/80 custom-scrollbar" style="max-height: 400px; overflow-y: auto; overflow-x: auto;">
                <table class="w-full text-left text-xs text-slate-300 relative border-collapse">
                    <thead class="text-slate-400 font-bold uppercase tracking-wider border-b border-slate-800" style="position: sticky; top: 0; z-index: 20; background-color: #020617;">
                        <tr>
                            <th class="px-4 py-3.5 text-center w-12">No</th>
                            <th class="px-4 py-3.5 text-left">Nomor &amp; Tanggal SK</th>
                            <th class="px-4 py-3.5 text-left">Ringkasan Barang &amp; Alasan</th>
                            <th class="px-4 py-3.5 text-center">Jumlah</th>
                            <th class="px-4 py-3.5 text-right">Total Nilai (Rp)</th>
                            <th class="px-4 py-3.5 text-center whitespace-nowrap">Aksi Dokumen</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-800/80">
                        <template x-for="(sk, index) in filteredSkPenghapusanList" :key="sk.nomor_sk">
                            <tr class="hover:bg-slate-800/30 transition-colors">
                                <td class="px-4 py-4 text-center font-bold text-slate-400" x-text="index + 1"></td>
                                <td class="px-4 py-4">
                                    <div class="font-mono font-bold text-amber-400" x-text="sk.nomor_sk"></div>
                                    <div class="text-[10px] text-slate-400" x-text="'Tgl SK: ' + sk.tanggal_sk"></div>
                                </td>
                                <td class="px-4 py-4">
                                    <div class="font-bold text-white" x-text="sk.first_barang"></div>
                                    <div class="text-[10px] text-slate-400" x-text="sk.alasan_sk"></div>
                                </td>
                                <td class="px-4 py-4 text-center font-mono">
                                    <span class="px-2 py-0.5 rounded bg-slate-800 text-slate-200 font-bold" x-text="sk.total_barang + ' jenis / ' + sk.total_unit + ' unit'"></span>
                                </td>
                                <td class="px-4 py-4 text-right font-mono font-bold text-rose-300" x-text="sk.total_nilai_format"></td>
                                <td class="px-4 py-4 text-center whitespace-nowrap">
                                    <a :href="sk.cetak_url" target="_blank"
                                       class="px-3 py-1.5 rounded-xl bg-amber-500/20 hover:bg-amber-500/30 text-amber-300 border border-amber-500/40 font-bold text-xs transition-all inline-flex items-center space-x-1 shadow-sm active:scale-95">
                                        <span>🖨️ Cetak SK Resmi</span>
                                    </a>
                                </td>
                            </tr>
                        </template>
                        <template x-if="filteredSkPenghapusanList.length === 0">
                            <tr>
                                <td colspan="6" class="text-center py-12 text-slate-500">
                                    <div class="flex flex-col items-center justify-center space-y-1.5">
                                        <span class="text-2xl">📋</span>
                                        <p class="font-semibold text-slate-300 text-xs">Belum ada dokumen SK Penghapusan Resmi BMD yang diterbitkan.</p>
                                        <p class="text-[11px] text-slate-500">SK Penghapusan dapat dibuat melalui menu <span class="text-rose-400 font-semibold">Data ASTAP &rarr; SK Penghapusan BMD</span>.</p>
                                    </div>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

</div>
