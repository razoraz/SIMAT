<div class="rounded-3xl bg-slate-900/90 border border-slate-800 shadow-xl p-4 sm:p-5 space-y-4">
    <style>
        /* Layar Medium ke Bawah (< 1024px): Filter Rata Tengah + Tabel Swipeable tanpa Kolom Sticky Menumpuk */
        @media (max-width: 1023px) {
            .swipe-hint-atb {
                display: flex;
            }
            .atb-toolbar {
                flex-direction: column !important;
                align-items: center !important;
            }
            .atb-search-wrap {
                width: 100% !important;
                max-width: 100% !important;
            }
            .atb-filter-pills {
                width: 100% !important;
                justify-content: center !important;
            }
            .atb-sticky-aksi {
                position: static !important;
                right: auto !important;
                z-index: auto !important;
                box-shadow: none !important;
            }
            th.atb-sticky-aksi,
            td.atb-sticky-aksi {
                background-color: transparent !important;
            }
        }
        /* Desktop Luas (>= 1024px): Toolbar Kiri-Kanan + Sticky Kolom Jadwal */
        @media (min-width: 1024px) {
            .swipe-hint-atb {
                display: none !important;
            }
            .atb-toolbar {
                flex-direction: row !important;
                align-items: center !important;
                justify-content: space-between !important;
            }
            .atb-search-wrap {
                max-width: 28rem !important;
            }
            .atb-filter-pills {
                width: auto !important;
                justify-content: flex-end !important;
            }
            .atb-sticky-aksi {
                position: sticky !important;
                right: 0 !important;
                box-shadow: -6px 0 12px rgba(0, 0, 0, 0.55) !important;
            }
            thead th.atb-sticky-aksi {
                z-index: 20 !important;
                background-color: #020617 !important;
            }
            tbody td.atb-sticky-aksi {
                z-index: 2 !important;
                background-color: #0f172a !important;
            }
            tbody tr:hover td.atb-sticky-aksi {
                background-color: #1e293b !important;
            }
            tfoot td.atb-sticky-aksi {
                z-index: 10 !important;
                background-color: #0f172a !important;
            }
        }
    </style>

    <!-- Toolbar Pencarian & Filter Status -->
    <div class="atb-toolbar flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3 pb-4 border-b border-slate-800/80">
        <div class="atb-search-wrap relative flex-1 w-full">
            <input type="text" x-model="searchQuery" placeholder="Cari nama aset, kode 108, akun 1.3.7/1.5.5, atau tahun..."
                   class="w-full bg-slate-950 border border-slate-800 rounded-xl px-4 py-2.5 pl-10 pr-8 text-xs text-white placeholder-slate-500 focus:outline-none focus:border-indigo-500 transition-all">
            <svg class="w-4 h-4 text-indigo-400 absolute left-3.5 top-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
            </svg>
            <button type="button" x-show="searchQuery" @click="searchQuery = ''"
                    class="absolute right-3 top-2.5 text-slate-500 hover:text-white text-xs font-bold cursor-pointer">&times;</button>
        </div>

        <div class="atb-filter-pills flex items-center gap-1.5 flex-wrap">
            <button type="button" @click="openTarifModal()"
                    class="px-3.5 py-1.5 rounded-xl bg-cyan-500/15 hover:bg-cyan-500/25 text-cyan-300 border border-cyan-500/40 text-xs font-extrabold transition-all flex items-center gap-1.5 shadow-sm cursor-pointer active:scale-95">
                <span>⚙️</span>
                <span>Atur Tarif (1.3.7 &amp; 1.5.5)</span>
            </button>
            <div class="inline-flex rounded-xl bg-slate-950 border border-slate-800 p-0.5">
                <button type="button" @click="groupFilter = 'all'; jenisFilter = 'all'"
                        :class="groupFilter === 'all' ? 'bg-slate-800 text-white shadow-sm' : 'text-slate-400 hover:text-white'"
                        class="px-2.5 py-1 rounded-lg text-[11px] font-bold transition-all cursor-pointer">
                    Semua
                </button>
                <button type="button" @click="groupFilter = 'tetap'; if (!jenisFilter.startsWith('1.3.7')) jenisFilter = 'all'"
                        :class="groupFilter === 'tetap' ? 'bg-cyan-500/20 text-cyan-300 border border-cyan-500/30' : 'text-slate-400 hover:text-cyan-300'"
                        class="px-2.5 py-1 rounded-lg text-[11px] font-bold transition-all cursor-pointer">
                    Aset Tetap 1.3.7
                </button>
                <button type="button" @click="groupFilter = 'atb'; if (!jenisFilter.startsWith('1.5.5')) jenisFilter = 'all'"
                        :class="groupFilter === 'atb' ? 'bg-indigo-500/20 text-indigo-300 border border-indigo-500/30' : 'text-slate-400 hover:text-indigo-300'"
                        class="px-2.5 py-1 rounded-lg text-[11px] font-bold transition-all cursor-pointer">
                    ATB 1.5.5
                </button>
            </div>
            <select x-model="jenisFilter"
                    class="bg-slate-950 border border-slate-800 rounded-xl px-3 py-1.5 text-xs font-bold text-cyan-300 focus:outline-none focus:border-cyan-500 cursor-pointer max-w-[230px]">
                <option value="all" class="bg-slate-900 text-slate-200">Semua Kelompok (1.3.7 &amp; 1.5.5)</option>
                <template x-for="rk in rekapPerJenis.filter(x => groupFilter === 'all' || x.group_kind === groupFilter)" :key="rk.kode_akumulasi">
                    <option :value="rk.kode_akumulasi" class="bg-slate-900 text-slate-200" x-text="rk.kode_akumulasi + ' • ' + rk.nama_jenis.replace('Akumulasi Penyusutan ', '').replace('Akumulasi Amortisasi ', '')"></option>
                </template>
            </select>
            <button type="button" @click="statusFilter = 'all'"
                    :class="statusFilter === 'all' ? 'bg-indigo-500/20 border-indigo-500 text-indigo-300' : 'bg-slate-950 border-slate-800 text-slate-400 hover:text-white'"
                    class="px-3 py-1.5 rounded-xl border text-xs font-bold transition-all cursor-pointer">
                Status: Semua (<span x-text="rows.length"></span>)
            </button>
            <button type="button" @click="statusFilter = 'aktif'"
                    :class="statusFilter === 'aktif' ? 'bg-emerald-500/20 border-emerald-500 text-emerald-300' : 'bg-slate-950 border-slate-800 text-slate-400 hover:text-white'"
                    class="px-3 py-1.5 rounded-xl border text-xs font-bold transition-all cursor-pointer">
                Aktif
            </button>
            <button type="button" @click="statusFilter = 'habis'"
                    :class="statusFilter === 'habis' ? 'bg-amber-500/20 border-amber-500 text-amber-300' : 'bg-slate-950 border-slate-800 text-slate-400 hover:text-white'"
                    class="px-3 py-1.5 rounded-xl border text-xs font-bold transition-all cursor-pointer">
                Habis
            </button>
        </div>
    </div>

    <!-- Tabel Kertas Kerja Amortisasi -->
    <div class="rounded-2xl border border-slate-800 bg-slate-950/50 overflow-hidden">
        {{-- Indikator Geser Tabel pada Layar Mobile/Tablet (< 1024px) --}}
        <div class="swipe-hint-atb items-center justify-between px-4 py-2 text-[10.5px] text-slate-400 bg-slate-950/80 border-b border-slate-800/80">
            <span class="flex items-center gap-1.5">
                <span class="text-indigo-400">👉</span>
                <span>Geser tabel ke kanan untuk melihat rincian &amp; jadwal 5 tahun</span>
            </span>
            <span class="font-mono text-slate-500 shrink-0">Tabel Responsif</span>
        </div>

        <div class="overflow-x-auto custom-scrollbar">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b border-slate-800 bg-slate-950/90 text-[10px] font-mono font-bold uppercase tracking-wider text-slate-400">
                        <th class="px-4 py-3.5 text-center w-12">NO</th>
                        <th class="px-4 py-3.5">URAIAN ASET &amp; KODE 108</th>
                        <th class="px-4 py-3.5 text-center whitespace-nowrap">THN / SUMBER</th>
                        <th class="px-4 py-3.5 text-right whitespace-nowrap">NILAI PEROLEHAN</th>
                        <th class="px-4 py-3.5 text-right whitespace-nowrap">AKUM. PER 31 DES {{ $calcYear - 1 }}</th>
                        <th class="px-4 py-3.5 text-right whitespace-nowrap text-indigo-300">BEBAN {{ $calcYear }}</th>
                        <th class="px-4 py-3.5 text-right whitespace-nowrap text-amber-300">AKUM. S.D {{ $calcYear }}</th>
                        <th class="px-4 py-3.5 text-right whitespace-nowrap text-emerald-300">NILAI BUKU</th>
                        <th class="px-4 py-3.5 text-center whitespace-nowrap">MASA MANFAAT</th>
                        <th class="px-4 py-3.5 text-center whitespace-nowrap atb-sticky-aksi border-l border-slate-800/80">JADWAL</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-800/70 text-xs">
                    <template x-for="(row, idx) in filteredRows" :key="row.id">
                        <tr class="hover:bg-slate-900/80 transition-colors">
                            <td class="px-4 py-3.5 text-center font-mono text-slate-400" x-text="idx + 1"></td>
                            <td class="px-4 py-3.5 min-w-[220px]">
                                <span class="font-bold text-white block text-xs" x-text="row.nama_barang"></span>
                                <div class="flex items-center gap-1.5 mt-1 flex-wrap">
                                    <span class="px-1.5 py-0.5 rounded text-[9.5px] font-mono font-extrabold border"
                                          :class="row.group_kind === 'tetap' ? 'bg-cyan-500/15 text-cyan-300 border-cyan-500/35' : 'bg-indigo-500/15 text-indigo-300 border-indigo-500/35'"
                                          x-text="row.kib_label"></span>
                                    <span class="px-2 py-0.5 rounded text-[10px] font-mono font-semibold bg-slate-800 text-slate-200 border border-slate-700" x-text="row.kode_108" title="Kode Aset / NIBAR Tetap"></span>
                                    <span class="px-2 py-0.5 rounded text-[10px] font-mono font-semibold bg-amber-500/10 text-amber-300 border border-amber-500/30" x-text="'Akum: ' + row.detail_kode_akum" title="Pasangan Akun Akumulasi (1.3.7 / 1.5.5)"></span>
                                    <span class="text-[10px] text-slate-400" x-text="row.jumlah_volume + ' ' + row.satuan"></span>
                                </div>
                            </td>
                            <td class="px-4 py-3.5 text-center whitespace-nowrap">
                                <span class="font-mono font-bold text-slate-200 block" x-text="row.tahun_perolehan + ' (' + row.triwulan + ')'"></span>
                                <span class="text-[10px] text-slate-400" x-text="row.sumber_dana"></span>
                            </td>
                            <td class="px-4 py-3.5 text-right font-mono font-bold text-white whitespace-nowrap" x-text="formatRp(row.nilai_akhir)"></td>
                            <td class="px-4 py-3.5 text-right font-mono text-slate-300 whitespace-nowrap" x-text="formatRp(row.akum_awal)"></td>
                            <td class="px-4 py-3.5 text-right font-mono font-bold text-indigo-300 whitespace-nowrap" x-text="formatRp(row.beban_tahun_ini)"></td>
                            <td class="px-4 py-3.5 text-right font-mono font-bold text-amber-300 whitespace-nowrap" x-text="formatRp(row.akum_akhir)"></td>
                            <td class="px-4 py-3.5 text-right font-mono font-extrabold text-emerald-300 whitespace-nowrap" x-text="formatRp(row.nilai_buku)"></td>
                            <td class="px-4 py-3.5 text-center whitespace-nowrap min-w-[140px]">
                                <div class="flex items-center justify-between text-[10px] font-mono mb-1 gap-2">
                                    <span class="px-1.5 py-0.5 rounded font-bold"
                                          :class="row.status_key === 'aktif' ? 'bg-emerald-500/15 text-emerald-300' : (row.status_key === 'habis' ? 'bg-amber-500/15 text-amber-300' : (row.status_key === 'non_amortisasi' ? 'bg-slate-800 text-slate-300' : 'bg-rose-500/15 text-rose-300'))"
                                          x-text="row.status_key === 'aktif' ? ('Thn ' + row.tahun_ke + '/' + row.masa_manfaat_tahun + ' (' + row.persen_tahunan + '%)') : (row.status_key === 'habis' ? ('Habis (' + row.masa_manfaat_tahun + '/' + row.masa_manfaat_tahun + ')') : (row.status_key === 'non_amortisasi' ? '0% (Non-Amor)' : 'Dihapus'))"></span>
                                    <span class="text-slate-400" x-text="row.persen_teramortisasi + '%'"></span>
                                </div>
                                <div class="w-full h-1.5 rounded-full bg-slate-800 overflow-hidden">
                                    <div class="h-full rounded-full transition-all"
                                         :class="row.status_key === 'aktif' ? 'bg-indigo-400' : (row.status_key === 'habis' ? 'bg-amber-400' : 'bg-rose-500')"
                                         :style="'width: ' + row.persen_teramortisasi + '%'"></div>
                                </div>
                            </td>
                            <td class="px-4 py-3.5 text-center whitespace-nowrap atb-sticky-aksi border-l border-slate-800/80">
                                <button type="button" @click="openJadwalModal(row)"
                                        class="px-3 py-1.5 rounded-xl bg-indigo-500/15 hover:bg-indigo-500/30 text-indigo-300 border border-indigo-500/35 text-[11px] font-bold transition-all cursor-pointer active:scale-95">
                                    <span x-text="row.masa_manfaat_tahun > 0 ? ('📅 ' + row.masa_manfaat_tahun + ' Thn') : '📅 Detail'"></span>
                                </button>
                            </td>
                        </tr>
                    </template>
                    <template x-if="filteredRows.length === 0">
                        <tr>
                            <td colspan="10" class="py-14 text-center">
                                <div class="flex flex-col items-center justify-center space-y-2 px-4">
                                    <span class="text-3xl">💾</span>
                                    <p class="text-sm font-bold text-slate-200">Tidak Ada Data Aset Tidak Berwujud (ATB)</p>
                                    <p class="text-xs text-slate-500">Belum ada aset berkode 1.5.3 yang sesuai dengan filter periode atau pencarian.</p>
                                </div>
                            </td>
                        </tr>
                    </template>
                </tbody>
                <tfoot x-show="filteredRows.length > 0">
                    <tr class="border-t-2 border-slate-700 bg-slate-900 font-bold text-xs">
                        <td colspan="3" class="px-4 py-3.5 text-center uppercase tracking-wider text-slate-300">JUMLAH TOTAL</td>
                        <td class="px-4 py-3.5 text-right font-mono text-white whitespace-nowrap" x-text="formatRp(filteredTotals.nilai_akhir)"></td>
                        <td class="px-4 py-3.5 text-right font-mono text-slate-300 whitespace-nowrap" x-text="formatRp(filteredTotals.akum_awal)"></td>
                        <td class="px-4 py-3.5 text-right font-mono text-indigo-300 whitespace-nowrap" x-text="formatRp(filteredTotals.beban_tahun_ini)"></td>
                        <td class="px-4 py-3.5 text-right font-mono text-amber-300 whitespace-nowrap" x-text="formatRp(filteredTotals.akum_akhir)"></td>
                        <td class="px-4 py-3.5 text-right font-mono text-emerald-300 whitespace-nowrap" x-text="formatRp(filteredTotals.nilai_buku)"></td>
                        <td class="px-4 py-3.5"></td>
                        <td class="px-4 py-3.5 atb-sticky-aksi border-l border-slate-800/80"></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
</div>
