<!-- ========================================================================= -->
<!-- KONTEN TAB 5: BAST PEMANFAATAN & PENAMBAHAN KEMITRAAN (AKUN 1.5.2)       -->
<!-- DIPISAH: 1. Aset yang Dimanfaatkan Mitra | 2. Aset Ditambahkan Mitra     -->
<!-- ========================================================================= -->
<div x-show="activeTab === 'kemitraan'" class="space-y-6" x-cloak>

    <!-- Sub-nav Switcher Scope Kemitraan: Aset yang Dimanfaatkan vs Aset Ditambahkan Mitra -->
    <div class="no-print bg-slate-900/90 border border-slate-800 rounded-3xl p-3 shadow-xl ba-subbar flex flex-col lg:flex-row items-center justify-between gap-4">
        <div class="ba-subbar-pills flex items-center gap-2 bg-slate-950/80 p-1.5 rounded-2xl border border-slate-800/80 w-full lg:w-auto">
            <!-- Scope 1: Aset yang Dimanfaatkan -->
            <button type="button" @click="kemitraanScope = 'dimanfaatkan'"
                class="flex-1 sm:flex-initial py-2.5 px-4 sm:px-6 rounded-xl text-xs font-bold transition-all flex items-center justify-center space-x-2 cursor-pointer active:scale-95 whitespace-nowrap shrink-0"
                :class="kemitraanScope === 'dimanfaatkan' ? 'bg-cyan-500 text-slate-950 shadow-md shadow-cyan-500/30' : 'text-slate-400 hover:text-white'">
                <span class="whitespace-nowrap">🏛️ Aset yang Dimanfaatkan (RSUD ➔ Mitra)</span>
                <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold shrink-0"
                    :class="kemitraanScope === 'dimanfaatkan' ? 'bg-slate-950 text-cyan-300' : 'bg-slate-800 text-slate-300'"
                    x-text="kemitraanDimanfaatkanList.length"></span>
            </button>

            <!-- Scope 2: Aset Ditambahkan Mitra -->
            <button type="button" @click="kemitraanScope = 'ditambahkan'"
                class="flex-1 sm:flex-initial py-2.5 px-4 sm:px-6 rounded-xl text-xs font-bold transition-all flex items-center justify-center space-x-2 cursor-pointer active:scale-95 whitespace-nowrap shrink-0"
                :class="kemitraanScope === 'ditambahkan' ? 'bg-emerald-500 text-slate-950 shadow-md shadow-emerald-500/30' : 'text-slate-400 hover:text-white'">
                <span class="whitespace-nowrap">📦 Aset Ditambahkan Mitra (Mitra ➔ RSUD)</span>
                <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold shrink-0"
                    :class="kemitraanScope === 'ditambahkan' ? 'bg-slate-950 text-emerald-300' : 'bg-slate-800 text-slate-300'"
                    x-text="kemitraanDitambahkanList.length"></span>
            </button>
        </div>

        <div class="ba-subbar-info text-xs text-slate-400 flex items-center space-x-2 w-full lg:w-auto justify-end">
            <span class="inline-block w-2 h-2 rounded-full" :class="kemitraanScope === 'dimanfaatkan' ? 'bg-cyan-400 animate-pulse' : 'bg-emerald-400 animate-pulse'"></span>
            <span class="text-[11px] font-medium" x-text="kemitraanScope === 'dimanfaatkan' ? 'BAST Pemanfaatan BMD milik RSUD kepada Mitra Kerja Sama' : 'BAST Pengadaan & Penambahan Aset Mitra untuk Operasional RSUD'"></span>
        </div>
    </div>

    <!-- Toolbar & Filter Kemitraan (4 Skema Resmi Kemitraan) -->
    <div class="no-print bg-slate-900/90 border border-slate-800 rounded-3xl p-5 sm:p-6 shadow-xl">
        <div class="ba-toolbar-wrap flex flex-col lg:flex-row items-center justify-between gap-4">

            <div class="ba-toolbar-actions flex flex-wrap items-center gap-3 w-full lg:w-auto">
                <div class="relative flex-1 min-w-0 sm:w-80">
                    <input type="text" x-model="kemitraanSearch" placeholder="Cari nomor PKS / BAST / mitra / objek..."
                        class="w-full bg-slate-950 border border-slate-800 rounded-2xl px-4 py-2.5 pl-10 text-xs text-white placeholder-slate-500 focus:outline-none focus:border-amber-500">
                    <svg class="w-4 h-4 text-amber-400 absolute left-3.5 top-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                </div>

                <!-- Filter Skema Kemitraan (Hanya 4 Skema Standar Kemitraan) -->
                <select x-model="kemitraanTipeFilter" class="bg-slate-950 border border-slate-800 rounded-2xl px-3 py-2.5 text-xs text-amber-300 font-bold focus:outline-none focus:border-amber-500 cursor-pointer">
                    <option value="all">🤝 Semua Skema Kemitraan</option>
                    <option value="Sewa">Sewa BMD</option>
                    <option value="KSP">KSP / KSO (Kerja Sama Pemanfaatan / Operasional)</option>
                    <option value="BGS/BSG">BGS / BSG (Bangun Guna / Serah Guna)</option>
                    <option value="KSPI">KSPI (Kerja Sama Penyediaan Infrastruktur)</option>
                </select>

                <!-- Filter Status TTD -->
                <select x-model="kemitraanStatusFilter" class="bg-slate-950 border border-slate-800 rounded-2xl px-3 py-2.5 text-xs text-slate-300 focus:outline-none focus:border-amber-500 cursor-pointer">
                    <option value="all">🔍 Semua Status TTD</option>
                    <option value="signed">✍️ Telah Ditandatangani BSrE</option>
                    <option value="unsigned">⏳ Belum Ditandatangani</option>
                </select>
            </div>

            <div class="text-xs text-slate-400 font-medium text-center lg:text-right">
                Menampilkan: <span class="font-bold text-amber-400 font-mono" x-text="filteredKemitraanList.length"></span>
                <span x-text="kemitraanScope === 'dimanfaatkan' ? 'BAST Pemanfaatan BMD' : 'BAST Penambahan Aset Mitra'"></span>
            </div>
        </div>
    </div>

    <!-- Tabel Daftar BAST Kemitraan (Terpisah per Scope) -->
    <div class="no-print bg-slate-900/90 border border-slate-800 rounded-3xl shadow-xl p-6">
        <div class="swipe-hint-ba hidden items-center justify-center gap-1.5 py-2 px-4 text-[10px] font-bold uppercase tracking-wider text-amber-300/90 bg-slate-950/60 border border-b-0 border-slate-800/80 rounded-t-2xl">
            <svg class="w-3.5 h-3.5 animate-pulse" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4" /></svg>
            <span>Geser tabel ke samping untuk melihat seluruh kolom</span>
        </div>
        <div class="rounded-2xl border border-slate-800/80 custom-scrollbar" style="max-height: 440px; overflow-y: auto; overflow-x: auto;">
            <table class="w-full text-left text-xs text-slate-300 relative border-collapse">
                <thead class="text-slate-400 font-bold uppercase tracking-wider border-b border-slate-800" style="position: sticky; top: 0; z-index: 20; background-color: #020617;">
                    <tr>
                        <th class="px-4 py-3.5 text-center w-12">No</th>
                        <th class="px-4 py-3.5 text-left">Nomor PKS &amp; BAST</th>
                        <th class="px-4 py-3.5 text-center">Skema &amp; Alur</th>
                        <th class="px-4 py-3.5 text-left">Nama Mitra / Rekanan</th>
                        <th class="px-4 py-3.5 text-left" x-text="kemitraanScope === 'dimanfaatkan' ? 'Objek BMD Dimanfaatkan' : 'Aset Ditambahkan Mitra'"></th>
                        <th class="px-4 py-3.5 text-center">Masa Konsesi PKS</th>
                        <th class="px-4 py-3.5 text-right" x-text="kemitraanScope === 'dimanfaatkan' ? 'Taksiran Nilai (Rp)' : 'Nilai Pengadaan (Rp)'"></th>
                        <th class="px-4 py-3.5 text-center">Status TTD BSrE</th>
                        <th class="px-4 py-3.5 text-center whitespace-nowrap">Aksi BAST</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-800/80">
                    <template x-for="(item, index) in filteredKemitraanList" :key="item.id">
                        <tr class="hover:bg-slate-800/30 transition-colors">
                            <td class="px-4 py-4 text-center font-bold text-slate-400" x-text="index + 1"></td>
                            <td class="px-4 py-4">
                                <div class="font-mono font-bold text-amber-400" x-text="item.nomor_pks"></div>
                                <div class="text-[10px] text-slate-400 font-mono" x-text="item.nomor_bast"></div>
                                <div class="text-[10px] text-slate-500" x-text="item.tgl_bast_format"></div>
                            </td>
                            <td class="px-4 py-4 text-center">
                                <span class="px-2.5 py-1 rounded-xl text-[10px] font-extrabold uppercase border shadow-sm block"
                                    :class="item.tipe_kemitraan === 'dimanfaatkan' ? 'bg-cyan-500/15 text-cyan-300 border-cyan-500/30' : 'bg-emerald-500/15 text-emerald-300 border-emerald-500/30'"
                                    x-text="item.tipe_label">
                                </span>
                                <span class="text-[9.5px] text-slate-400 block mt-1" x-text="item.alur_label"></span>
                                <template x-if="item.nomor_ba_terminasi">
                                    <span class="text-[9px] font-mono text-emerald-300 block mt-0.5" x-text="'BA Terminasi: ' + item.nomor_ba_terminasi"></span>
                                </template>
                            </td>
                            <td class="px-4 py-4">
                                <div class="font-bold text-white" x-text="item.mitra_nama"></div>
                                <div class="text-[10px] text-slate-400" x-text="item.mitra_pimpinan"></div>
                            </td>
                            <td class="px-4 py-4">
                                <div class="font-bold text-slate-200" x-text="item.objek_nama"></div>
                                <div class="text-[10px] text-slate-400 font-mono" x-text="item.objek_kode + (item.objek_nibar && item.objek_nibar !== '-' ? ' • ' + item.objek_nibar : '')"></div>
                                <div class="text-[10px] text-slate-500" x-text="item.objek_lokasi + (item.objek_luas !== '-' ? ' (' + item.objek_luas + ')' : '')"></div>
                            </td>
                            <td class="px-4 py-4 text-center">
                                <div class="font-mono text-slate-300 text-[11px]" x-text="item.tanggal_mulai + ' s/d ' + item.tanggal_selesai"></div>
                                <span class="px-2 py-0.5 rounded text-[9px] font-bold bg-slate-800 text-slate-400 border border-slate-700" x-text="item.status_pks"></span>
                            </td>
                            <td class="px-4 py-4 text-right font-mono font-bold text-amber-300 whitespace-nowrap" x-text="item.nilai_aset_format"></td>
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
                                <button type="button" @click="toggleSignKemitraan(item)"
                                    :class="item.signed ? 'bg-rose-500/20 hover:bg-rose-500/30 text-rose-300 border border-rose-500/40' : 'bg-amber-500 hover:bg-amber-400 text-slate-950 font-extrabold shadow-sm'"
                                    class="px-2.5 py-1.5 rounded-xl font-bold text-xs transition-all inline-flex items-center space-x-1 active:scale-95 cursor-pointer"
                                    :title="item.signed ? 'Batalkan Tanda Tangan Digital BSrE' : 'Tanda Tangan Digital BSrE'">
                                    <span x-text="item.signed ? '↩️ Batal TTD' : '✍️ TTD BSrE'"></span>
                                </button>
                                @endif

                                <!-- Tombol Cetak / Live Edit -->
                                <button type="button" @click="openPrintKemitraan(item)"
                                    class="px-3 py-1.5 rounded-xl bg-purple-500/20 hover:bg-purple-500/30 text-purple-300 border border-purple-500/40 font-bold text-xs transition-all inline-flex items-center space-x-1 shadow-sm active:scale-95 cursor-pointer">
                                    <span>🖨️ Cetak / Edit</span>
                                </button>
                            </td>
                        </tr>
                    </template>
                    <template x-if="filteredKemitraanList.length === 0">
                        <tr>
                            <td colspan="9" class="px-4 py-12 text-center text-slate-500 text-xs">
                                <div class="text-3xl mb-2" x-text="kemitraanScope === 'dimanfaatkan' ? '🏛️' : '📦'"></div>
                                <span x-text="kemitraanScope === 'dimanfaatkan' ? 'Belum ada data BAST Aset yang Dimanfaatkan Mitra sesuai filter.' : 'Belum ada data BAST Aset Ditambahkan Mitra sesuai filter.'"></span>
                            </td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>
    </div>
</div>
