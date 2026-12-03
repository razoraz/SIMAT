<!-- ========================================================================= -->
<!-- KONTEN TAB 4: BAST HIBAH ASET BMD (MASUK & KELUAR TERPISAH)               -->
<!-- DIPISAH: 1. Hibah Masuk ke RSUD | 2. Hibah Keluar RSUD                    -->
<!-- ========================================================================= -->
<div x-show="activeTab === 'hibah'" class="space-y-6" x-cloak>

    <!-- Sub-nav Switcher Scope Hibah: Masuk vs Keluar -->
    <div class="no-print bg-slate-900/90 border border-slate-800 rounded-3xl p-3 shadow-xl ba-subbar flex flex-col lg:flex-row items-center justify-between gap-4">
        <div class="ba-subbar-pills flex items-center gap-2 bg-slate-950/80 p-1.5 rounded-2xl border border-slate-800/80 w-full lg:w-auto">
            <!-- Scope 1: Hibah Masuk -->
            <button type="button" @click="hibahScope = 'masuk'"
                class="flex-1 sm:flex-initial py-2.5 px-4 sm:px-6 rounded-xl text-xs font-bold transition-all flex items-center justify-center space-x-2 cursor-pointer active:scale-95 whitespace-nowrap shrink-0"
                :class="hibahScope === 'masuk' ? 'bg-emerald-500 text-slate-950 shadow-md shadow-emerald-500/30' : 'text-slate-400 hover:text-white'">
                <span class="whitespace-nowrap">📥 Hibah Masuk (Pihak Lain ➔ RSUD)</span>
                <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold shrink-0"
                    :class="hibahScope === 'masuk' ? 'bg-slate-950 text-emerald-300' : 'bg-slate-800 text-slate-300'"
                    x-text="hibahMasukList.length"></span>
            </button>

            <!-- Scope 2: Hibah Keluar -->
            <button type="button" @click="hibahScope = 'keluar'"
                class="flex-1 sm:flex-initial py-2.5 px-4 sm:px-6 rounded-xl text-xs font-bold transition-all flex items-center justify-center space-x-2 cursor-pointer active:scale-95 whitespace-nowrap shrink-0"
                :class="hibahScope === 'keluar' ? 'bg-rose-500 text-slate-950 shadow-md shadow-rose-500/30' : 'text-slate-400 hover:text-white'">
                <span class="whitespace-nowrap">📤 Hibah Keluar (RSUD ➔ Pihak Lain)</span>
                <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold shrink-0"
                    :class="hibahScope === 'keluar' ? 'bg-slate-950 text-rose-300' : 'bg-slate-800 text-slate-300'"
                    x-text="hibahKeluarList.length"></span>
            </button>
        </div>

        <div class="ba-subbar-info text-xs text-slate-400 flex items-center space-x-2 w-full lg:w-auto justify-end">
            <span class="inline-block w-2 h-2 rounded-full" :class="hibahScope === 'masuk' ? 'bg-emerald-400 animate-pulse' : 'bg-rose-400 animate-pulse'"></span>
            <span class="text-[11px] font-medium" x-text="hibahScope === 'masuk' ? 'Penerimaan Aset Hibah dari Kementerian / Lembaga / Pihak Ketiga ke RSUD' : 'Penyerahan / Pengurangan Hibah BMD dari RSUD kepada Penerima Luar'"></span>
        </div>
    </div>

    <!-- Toolbar & Filter Hibah -->
    <div class="no-print bg-slate-900/90 border border-slate-800 rounded-3xl p-5 sm:p-6 shadow-xl">
        <div class="ba-toolbar-wrap flex flex-col lg:flex-row items-center justify-between gap-4">

            <div class="ba-toolbar-actions flex flex-wrap items-center gap-3 w-full lg:w-auto">
                <div class="relative flex-1 min-w-0 sm:w-80">
                    <input type="text" x-model="hibahSearch" placeholder="Cari nomor BAST / pihak hibah / nama barang..."
                        class="w-full bg-slate-950 border border-slate-800 rounded-2xl px-4 py-2.5 pl-10 text-xs text-white placeholder-slate-500 focus:outline-none focus:border-emerald-500">
                    <svg class="w-4 h-4 text-emerald-400 absolute left-3.5 top-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                </div>

                <!-- Filter Status TTD -->
                <select x-model="hibahStatusFilter" class="bg-slate-950 border border-slate-800 rounded-2xl px-3 py-2.5 text-xs text-slate-300 focus:outline-none focus:border-emerald-500 cursor-pointer">
                    <option value="all">🔍 Semua Status TTD</option>
                    <option value="signed">✍️ Telah Ditandatangani BSrE</option>
                    <option value="unsigned">⏳ Belum Ditandatangani</option>
                </select>
            </div>

            <div class="text-xs text-slate-400 font-medium text-center lg:text-right">
                Menampilkan: <span class="font-bold text-emerald-400 font-mono" x-text="filteredHibahList.length"></span>
                <span x-text="hibahScope === 'masuk' ? 'Dokumen BAST Hibah Masuk' : 'Dokumen BAST Hibah Keluar'"></span>
            </div>
        </div>
    </div>

    <!-- Tabel Daftar BAST Hibah Aset (Terpisah per Scope) -->
    <div class="no-print bg-slate-900/90 border border-slate-800 rounded-3xl shadow-xl p-6">
        <div class="swipe-hint-ba hidden items-center justify-center gap-1.5 py-2 px-4 text-[10px] font-bold uppercase tracking-wider text-emerald-300/90 bg-slate-950/60 border border-b-0 border-slate-800/80 rounded-t-2xl">
            <svg class="w-3.5 h-3.5 animate-pulse" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4" /></svg>
            <span>Geser tabel ke samping untuk melihat seluruh kolom</span>
        </div>
        <div class="rounded-2xl border border-slate-800/80 custom-scrollbar" style="max-height: 440px; overflow-y: auto; overflow-x: auto;">
            <table class="w-full text-left text-xs text-slate-300 relative border-collapse">
                <thead class="text-slate-400 font-bold uppercase tracking-wider border-b border-slate-800" style="position: sticky; top: 0; z-index: 20; background-color: #020617;">
                    <tr>
                        <th class="px-4 py-3.5 text-center w-12">No</th>
                        <th class="px-4 py-3.5 text-left">Nomor BAST Hibah</th>
                        <th class="px-4 py-3.5 text-center">Alur Hibah</th>
                        <th class="px-4 py-3.5 text-left" x-text="hibahScope === 'masuk' ? 'Pemberi Hibah (Pihak I)' : 'Penyerah Hibah (Pihak I)'"></th>
                        <th class="px-4 py-3.5 text-left" x-text="hibahScope === 'masuk' ? 'Penerima RSUD (Pihak II)' : 'Penerima Hibah (Pihak II)'"></th>
                        <th class="px-4 py-3.5 text-left">Barang &amp; Volume</th>
                        <th class="px-4 py-3.5 text-right">Nilai Aset (Rp)</th>
                        <th class="px-4 py-3.5 text-center">Status TTD BSrE</th>
                        <th class="px-4 py-3.5 text-center whitespace-nowrap">Aksi BAST</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-800/80">
                    <template x-for="(item, index) in filteredHibahList" :key="item.id">
                        <tr class="hover:bg-slate-800/30 transition-colors">
                            <td class="px-4 py-4 text-center font-bold text-slate-400" x-text="index + 1"></td>
                            <td class="px-4 py-4">
                                <div class="font-mono font-bold text-emerald-400" x-text="item.nomor_bast"></div>
                                <div class="text-[10px] text-slate-400" x-text="item.tgl_bast_format"></div>
                            </td>
                            <td class="px-4 py-4 text-center whitespace-nowrap">
                                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-xl text-[10px] font-extrabold uppercase tracking-wide whitespace-nowrap border shadow-sm"
                                    :class="item.tipe_hibah === 'masuk' ? 'bg-emerald-500/15 text-emerald-300 border-emerald-500/30' : 'bg-rose-500/15 text-rose-300 border-rose-500/30'">
                                    <span class="shrink-0" x-text="item.tipe_hibah === 'masuk' ? '📥' : '📤'"></span>
                                    <span x-text="item.tipe_hibah === 'masuk' ? 'Hibah Masuk' : 'Hibah Keluar'"></span>
                                </span>
                                <span class="text-[9.5px] text-slate-400 block mt-1 whitespace-nowrap"
                                    x-text="item.tipe_hibah === 'masuk' ? 'Pihak Lain ➔ RSUD' : 'RSUD ➔ Pihak Lain'"></span>
                            </td>
                            <td class="px-4 py-4">
                                <div class="font-bold text-white" x-text="item.pihak_1_instansi"></div>
                                <div class="text-[10px] text-slate-400" x-text="item.pihak_1_nama"></div>
                            </td>
                            <td class="px-4 py-4">
                                <div class="font-semibold text-emerald-400" x-text="item.pihak_2_nama"></div>
                                <div class="text-[10px] text-slate-300" x-text="item.pihak_2_instansi"></div>
                                <div class="text-[10px] text-slate-400 font-mono" x-text="item.pihak_2_nip && item.pihak_2_nip !== '-' ? ('NIP. ' + item.pihak_2_nip) : item.pihak_2_jabatan"></div>
                            </td>
                            <td class="px-4 py-4">
                                <div class="font-bold text-slate-200" x-text="item.nama_barang"></div>
                                <div class="text-[10px] text-slate-400 font-mono" x-text="item.jumlah_volume + ' ' + (item.satuan || 'Unit')"></div>
                            </td>
                            <td class="px-4 py-4 text-right font-mono font-bold text-emerald-300 whitespace-nowrap" x-text="item.nilai_aset_format"></td>
                            <td class="px-4 py-4 text-center whitespace-nowrap">
                                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-xl text-xs font-bold whitespace-nowrap border shadow-sm"
                                      :class="item.signed ? 'bg-emerald-500/15 text-emerald-300 border-emerald-500/30' : 'bg-amber-500/15 text-amber-300 border-amber-500/30'">
                                    <template x-if="item.signed">
                                        <svg class="w-3.5 h-3.5 text-emerald-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                                    </template>
                                    <template x-if="!item.signed">
                                        <svg class="w-3.5 h-3.5 text-amber-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                    </template>
                                    <span x-text="item.signed ? 'Sudah TTD BSrE' : 'Belum TTD'"></span>
                                </span>
                            </td>
                            <td class="px-4 py-4 text-center space-x-1.5 whitespace-nowrap">
                                <!-- Tombol Toggle TTD BSrE -->
                                @if(Auth::user()?->role === 'master_admin' || Auth::user()?->canDo('bast', 'tte'))
                                <button type="button" @click="toggleSignHibah(item)"
                                    :class="item.signed ? 'bg-rose-500/20 hover:bg-rose-500/30 text-rose-300 border border-rose-500/40' : 'bg-emerald-500 hover:bg-emerald-400 text-slate-950 font-extrabold shadow-sm'"
                                    class="px-2.5 py-1.5 rounded-xl font-bold text-xs transition-all inline-flex items-center space-x-1 active:scale-95 cursor-pointer"
                                    :title="item.signed ? 'Batalkan Tanda Tangan Digital BSrE' : 'Tanda Tangan Digital BSrE'">
                                    <span x-text="item.signed ? '↩️ Batal TTD' : '✍️ TTD BSrE'"></span>
                                </button>
                                @endif

                                <!-- Tombol Cetak / Live Edit -->
                                <button type="button" @click="openPrintHibah(item)"
                                    class="px-3 py-1.5 rounded-xl bg-emerald-500/20 hover:bg-emerald-500/30 text-emerald-300 border border-emerald-500/40 font-bold text-xs transition-all inline-flex items-center space-x-1 shadow-sm active:scale-95 cursor-pointer">
                                    <span>🖨️ Cetak BAST</span>
                                </button>
                            </td>
                        </tr>
                    </template>

                    <!-- Empty State -->
                    <template x-if="filteredHibahList.length === 0">
                        <tr>
                            <td colspan="9" class="px-4 py-12 text-center text-slate-500 text-xs">
                                <div class="text-3xl mb-2" x-text="hibahScope === 'masuk' ? '📥' : '📤'"></div>
                                <span x-text="hibahScope === 'masuk' ? 'Belum ada data BAST Hibah Masuk sesuai filter.' : 'Belum ada data BAST Hibah Keluar sesuai filter.'"></span>
                            </td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>
    </div>
</div>
