<!-- ========================================================================= -->
<!-- TABEL KATALOG MUTASI EKSTERNAL (PELIMPAHAN SKPD) - SESUAI DATA ASTAP     -->
<!-- ========================================================================= -->
<div id="tabel-mutasi-eksternal" class="bg-slate-900/90 border border-slate-800 rounded-3xl shadow-xl p-6 scroll-mt-4">
    <style>
        /* Mobile & Medium (< 1024px): Kolom Aksi Scroll Alami (Tidak Menutupi Data) */
        .col-aksi-mutasi-masuk-sticky {
            position: static !important;
            box-shadow: none !important;
        }
        .swipe-hint-mutasi-masuk {
            display: flex;
        }
        /* Desktop (>= 1024px): Kolom Aksi Tetap Freeze / Sticky di Kanan */
        @media (min-width: 1024px) {
            .col-aksi-mutasi-masuk-sticky {
                position: sticky !important;
                right: 0 !important;
                box-shadow: -6px 0 12px rgba(0,0,0,0.6) !important;
            }
            th.col-aksi-mutasi-masuk-sticky {
                z-index: 20 !important;
                background-color: #020617 !important;
            }
            td.col-aksi-mutasi-masuk-sticky {
                z-index: 2 !important;
                background-color: #0f172a !important;
            }
            .swipe-hint-mutasi-masuk {
                display: none !important;
            }
        }
    </style>

    <!-- Petunjuk Geser Khusus Mobile & Medium (< 1024px) -->
    <div class="swipe-hint-mutasi-masuk items-center justify-between px-2 pb-2.5 text-[10.5px] text-slate-400">
        <span class="flex items-center gap-1.5">
            <span class="text-indigo-400">👉</span>
            <span>Geser tabel ke kanan untuk melihat tombol aksi</span>
        </span>
        <span class="font-mono text-slate-500">Tabel Responsif</span>
    </div>

    <div class="rounded-2xl border border-slate-800/80 bg-slate-950/40 custom-scrollbar" style="max-height: calc(100vh - 220px); overflow-y: auto; overflow-x: auto;">
        <table class="w-full text-left text-xs text-slate-300 relative border-collapse">
            <thead class="text-slate-400 font-bold uppercase tracking-wider border-b border-slate-800 shrink-0" style="position: sticky; top: 0; z-index: 5; background-color: #020617;">
                <tr>
                    <th class="px-3.5 py-3.5 text-center w-12 whitespace-nowrap bg-slate-950">No</th>
                    <th class="px-4 py-3.5 text-left min-w-[260px] bg-slate-950">Nama Barang / ASTAP</th>
                    <th class="px-3 py-3.5 text-center whitespace-nowrap w-24 bg-slate-950">Tahun Masuk</th>
                    <th class="px-3 py-3.5 text-center whitespace-nowrap w-32 bg-slate-950">Volume / Kuantitas</th>
                    <th class="px-3 py-3.5 text-center whitespace-nowrap w-36 bg-slate-950">Nilai Perolehan</th>
                    <th class="px-3 py-3.5 text-center whitespace-nowrap w-28 bg-slate-950">Kondisi</th>
                    <th class="px-3.5 py-3.5 text-center whitespace-nowrap w-36 bg-slate-950">Status</th>
                    <th class="col-aksi-mutasi-masuk-sticky px-3 py-3.5 text-center whitespace-nowrap w-[230px] min-w-[230px] bg-slate-950 border-l border-slate-800 shrink-0">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-800/80">
                <template x-for="(item, index) in filteredMutasis" :key="item.id">
                    <tr class="group hover:bg-slate-800/40 transition-colors">
                        <!-- Nomor Urut 1, 2, 3... -->
                        <td class="px-3 py-3 text-center font-bold text-slate-400 whitespace-nowrap" x-text="index + 1"></td>

                        <!-- Nama Barang / ASTAP -->
                        <td class="px-4 py-3">
                            <div class="font-bold text-white text-sm" x-text="item.nama_barang || item.nama"></div>
                            <div class="flex items-center space-x-1.5 mt-0.5 flex-wrap gap-y-0.5">
                                <span class="text-[11px] font-mono text-cyan-400/90 font-medium" x-text="'Kode: ' + (item.kode_barang || item.kode_108 || '-')"></span>
                                <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-extrabold whitespace-nowrap leading-none shrink-0"
                                    :class="{
                                        'bg-amber-500/20 text-amber-300 border border-amber-500/40': item.category === 'KIB A',
                                        'bg-cyan-500/20 text-cyan-300 border border-cyan-500/40': item.category === 'KIB B',
                                        'bg-purple-500/20 text-purple-300 border border-purple-500/40': item.category === 'KIB C',
                                        'bg-teal-500/20 text-teal-300 border border-teal-500/40': item.category === 'KIB D',
                                        'bg-orange-500/20 text-orange-300 border border-orange-500/40': item.category === 'KIB E',
                                        'bg-rose-500/20 text-rose-300 border border-rose-500/40': item.category === 'KIB F',
                                        'bg-indigo-500/20 text-indigo-300 border border-indigo-500/40': item.category === 'ATB',
                                        'bg-amber-400/20 text-amber-300 border border-amber-400/40': item.category === 'EXTRACOM'
                                    }"
                                    x-text="item.category === 'ATB' ? 'ATB' : (item.category === 'EXTRACOM' ? 'Extracom' : (item.category || 'KIB B'))"></span>
                                <span class="text-[11px] text-slate-400 truncate font-medium" x-text="item.jenis_aset_nama"></span>
                            </div>

                            <!-- Alur Mutasi Eksternal: 1 baris ringkas, rapi, dan padat -->
                            <div class="mt-1 flex items-center space-x-1.5 text-[11px] text-slate-400">
                                <span class="inline-flex items-center space-x-1 text-slate-300 truncate" :title="'Pengirim: ' + (item.opd_asal || 'SKPD Pengirim')">
                                    <span class="text-purple-400 text-xs">🏛️</span>
                                    <span class="font-medium text-purple-200 truncate" x-text="item.opd_asal || 'SKPD Pengirim'"></span>
                                </span>
                                <span class="text-slate-600 text-xs">&rarr;</span>
                                <span class="inline-flex items-center space-x-1 text-teal-300 truncate" :title="'Penempatan: ' + (item.ruangan_tujuan || 'RSUD Dr. H. Koesnadi')">
                                    <span class="text-teal-400 text-xs">📍</span>
                                    <span class="font-medium text-slate-200 truncate" x-text="item.ruangan_tujuan || 'RSUD Dr. H. Koesnadi'"></span>
                                </span>
                                <template x-if="item.kode && item.kode !== '-'">
                                    <span class="text-[10px] text-slate-400 font-mono whitespace-nowrap ml-1 shrink-0" :title="'Nomor BAST: ' + item.kode">
                                        <span class="text-slate-500">📄 BAST:</span> <span class="text-indigo-300 font-bold" x-text="item.kode"></span>
                                    </span>
                                </template>
                            </div>
                        </td>

                        <!-- Tahun Masuk / Perolehan -->
                        <td class="px-3 py-3 text-center font-mono font-bold text-slate-200 whitespace-nowrap w-24 text-sm" x-text="item.tahun_perolehan || '-'"></td>

                        <!-- Volume / Kuantitas -->
                        <td class="px-3 py-3 text-center whitespace-nowrap w-32">
                            <div class="inline-flex items-center space-x-1 px-2.5 py-1 rounded-xl bg-slate-950 border border-slate-800 text-teal-300 font-semibold font-mono text-xs whitespace-nowrap">
                                <span>📏</span>
                                <span x-text="(item.jumlah_volume || item.item_count || 1) + ' Item'"></span>
                            </div>
                        </td>

                        <!-- Nilai Perolehan -->
                        <td class="px-3 py-3 text-center font-mono font-extrabold text-emerald-400 text-sm whitespace-nowrap w-36"
                            x-text="item.nilai_perolehan_formatted || item.jumlah_realisasi || ('Rp ' + Number(item.nilai_perolehan || 0).toLocaleString('id-ID'))"></td>

                        <!-- Kondisi Aset Terkini -->
                        <td class="px-3 py-3 text-center whitespace-nowrap w-28">
                            <div x-data="{ get st() { return getKondisiStats(item); } }" class="flex items-center justify-center">
                                <template x-if="st.total <= 1 || (st.pct_baik === 100 || st.pct_kb === 100 || st.pct_rr === 100 || st.pct_rb === 100)">
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-xl text-[11px] font-bold border shadow-sm select-none"
                                          :class="st.badge_class">
                                        <span class="w-1.5 h-1.5 rounded-full mr-1.5" :class="st.dot_class"></span>
                                        <span x-text="st.kondisi_dominan"></span>
                                    </span>
                                </template>
                                <template x-if="st.total > 1 && !(st.pct_baik === 100 || st.pct_kb === 100 || st.pct_rr === 100 || st.pct_rb === 100)">
                                    <div class="min-w-[100px] max-w-[120px]">
                                        <div class="flex h-1.5 rounded-full overflow-hidden bg-slate-800 mb-1">
                                            <div x-show="st.pct_baik > 0" class="bg-emerald-400" :style="'width:' + st.pct_baik + '%'"></div>
                                            <div x-show="st.pct_kb > 0"   class="bg-amber-400"   :style="'width:' + st.pct_kb + '%'"></div>
                                            <div x-show="st.pct_rr > 0"   class="bg-orange-400"  :style="'width:' + st.pct_rr + '%'"></div>
                                            <div x-show="st.pct_rb > 0"   class="bg-rose-400"    :style="'width:' + st.pct_rb + '%'"></div>
                                        </div>
                                        <div class="flex flex-wrap gap-x-1 justify-center text-[9px] font-bold">
                                            <template x-if="st.baik > 0"><span class="text-emerald-400" x-text="st.pct_baik + '% B'"></span></template>
                                            <template x-if="st.kurang_baik > 0"><span class="text-amber-400" x-text="st.pct_kb + '% KB'"></span></template>
                                            <template x-if="st.rusak_berat > 0"><span class="text-rose-400" x-text="st.pct_rb + '% RB'"></span></template>
                                        </div>
                                    </div>
                                </template>
                            </div>
                        </td>

                        <!-- Status Mutasi -->
                        <td class="px-3 py-3 text-center whitespace-nowrap w-36">
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-xl text-[10.5px] font-extrabold border shadow-sm select-none"
                                :class="(item.status || '').toLowerCase().includes('batal') 
                                    ? 'bg-rose-500/15 text-rose-300 border-rose-500/30' 
                                    : 'bg-emerald-500/15 text-emerald-300 border-emerald-500/30'">
                                <span class="w-1.5 h-1.5 rounded-full"
                                    :class="(item.status || '').toLowerCase().includes('batal') 
                                        ? 'bg-rose-400' 
                                        : 'bg-emerald-400 animate-pulse'"></span>
                                <span x-text="(item.status || '').toLowerCase().includes('batal') ? 'Dibatalkan' : 'Disahkan (Selesai)'"></span>
                            </span>
                        </td>

                        <!-- Aksi (Detail, Reklas, Ubah, Hapus) — FREEZE HANYA DI DESKTOP (>= 1024px) -->
                        <td class="col-aksi-mutasi-masuk-sticky px-3 py-3 text-center whitespace-nowrap border-l border-slate-800/80 w-[230px] min-w-[230px] shrink-0">
                            <div class="flex items-center justify-center gap-1.5">
                                <button type="button" @click="openDetail(item)"
                                    title="Lihat Detail BAST Antar-OPD"
                                    class="group/btn inline-flex items-center space-x-1 px-2.5 py-1.5 rounded-xl bg-emerald-500/10 hover:bg-emerald-600 text-emerald-300 hover:text-white border border-emerald-500/30 hover:border-emerald-400 font-bold text-xs transition-all duration-200 shadow-sm active:scale-95 cursor-pointer leading-none">
                                    <svg class="w-3.5 h-3.5 text-emerald-400 group-hover/btn:text-white shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                    <span>Detail</span>
                                </button>
                                <template x-if="!((item.status || '').toLowerCase().includes('batal'))">
                                    <div class="flex items-center gap-1.5">
                                        <!-- Tombol Reklas: Enabled jika item.is_tutup_buku, Disabled jika !item.is_tutup_buku -->
                                        <template x-if="item.is_tutup_buku">
                                            <button type="button" @click="openReklas(item)"
                                                title="Reklasifikasi Aset"
                                                class="group/btn inline-flex items-center space-x-1 px-2.5 py-1.5 rounded-xl bg-indigo-500/10 hover:bg-indigo-600 text-indigo-300 hover:text-white border border-indigo-500/30 hover:border-indigo-400 font-bold text-xs transition-all duration-200 shadow-sm active:scale-95 cursor-pointer leading-none">
                                                <svg class="w-3.5 h-3.5 text-indigo-400 group-hover/btn:text-white shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"/></svg>
                                                <span>Reklas</span>
                                            </button>
                                        </template>
                                        <template x-if="!item.is_tutup_buku">
                                            <button type="button" @click="showBelumTutupBukuReklasWarning(item)"
                                                title="Aset belum ditutup buku. Reklasifikasi hanya dapat dilakukan setelah aset resmi ditutup buku."
                                                class="inline-flex items-center space-x-1 px-2.5 py-1.5 rounded-xl bg-slate-800/40 text-slate-500 border border-slate-700/50 font-bold text-xs cursor-not-allowed select-none leading-none">
                                                <svg class="w-3.5 h-3.5 text-slate-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                                                <span>Reklas</span>
                                            </button>
                                        </template>

                                        <!-- Tombol Ubah: Enabled jika !item.is_tutup_buku, Disabled jika item.is_tutup_buku -->
                                        <template x-if="!item.is_tutup_buku">
                                            <a :href="'/astap/' + item.id + '/edit-mutasi-eksternal?from=eksternal'"
                                                title="Ubah Data Aset Mutasi Masuk"
                                                class="group/btn inline-flex items-center space-x-1 px-2.5 py-1.5 rounded-xl bg-cyan-500/10 hover:bg-cyan-600 text-cyan-300 hover:text-white border border-cyan-500/30 hover:border-cyan-400 font-bold text-xs transition-all duration-200 shadow-sm active:scale-95 cursor-pointer leading-none">
                                                <svg class="w-3.5 h-3.5 text-cyan-400 group-hover/btn:text-white shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                                <span>Ubah</span>
                                            </a>
                                        </template>
                                        <template x-if="item.is_tutup_buku">
                                            <button type="button" @click="showSudahTutupBukuEditWarning(item)"
                                                title="Aset telah berstatus Tutup Buku. Data perolehan tidak dapat diubah lagi."
                                                class="inline-flex items-center space-x-1 px-2.5 py-1.5 rounded-xl bg-slate-800/40 text-slate-500 border border-slate-700/50 font-bold text-xs cursor-not-allowed select-none leading-none">
                                                <svg class="w-3.5 h-3.5 text-slate-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                                                <span>Ubah</span>
                                            </button>
                                        </template>

                                        <button type="button" @click="deleteMutasi(item)"
                                            title="Hapus Data Mutasi Eksternal"
                                            class="group/btn inline-flex items-center space-x-1 px-2.5 py-1.5 rounded-xl bg-rose-500/10 hover:bg-rose-600 text-rose-300 hover:text-white border border-rose-500/30 hover:border-rose-400 font-bold text-xs transition-all duration-200 shadow-sm active:scale-95 cursor-pointer leading-none">
                                            <svg class="w-3.5 h-3.5 text-rose-400 group-hover/btn:text-white shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                            <span>Hapus</span>
                                        </button>
                                    </div>
                                </template>
                                <template x-if="((item.status || '').toLowerCase().includes('batal'))">
                                    <div class="flex items-center gap-1.5">
                                        <!-- 2. Tombol Reklas (Terkunci / Disabled) -->
                                        <span title="Reklasifikasi dinonaktifkan karena transaksi mutasi telah dibatalkan."
                                              class="inline-flex items-center space-x-1 px-2.5 py-1.5 rounded-xl bg-slate-900/80 border border-slate-800 text-slate-500 font-bold text-xs select-none cursor-not-allowed opacity-75 shadow-none leading-none">
                                            <svg class="w-3.5 h-3.5 text-slate-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                                            </svg>
                                            <span>Reklas</span>
                                        </span>

                                        <!-- 3. Tombol Ubah (Terkunci / Disabled) -->
                                        <span title="Ubah data dinonaktifkan karena transaksi mutasi telah dibatalkan."
                                              class="inline-flex items-center space-x-1 px-2.5 py-1.5 rounded-xl bg-slate-900/80 border border-slate-800 text-slate-500 font-bold text-xs select-none cursor-not-allowed opacity-75 shadow-none leading-none">
                                            <svg class="w-3.5 h-3.5 text-slate-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                                            </svg>
                                            <span>Ubah</span>
                                        </span>

                                        <!-- 4. Tombol Hapus (Aktif Khusus Master Admin & Admin) -->
                                        @if(in_array(auth()->user()?->role, ['master_admin', 'admin']))
                                        <button type="button" @click="deleteMutasi(item)"
                                            title="Pindahkan Berkas Batal ini ke Pusat Data Terhapus (Recycle Bin)"
                                            class="group/btn inline-flex items-center space-x-1 px-2.5 py-1.5 rounded-xl bg-rose-500/10 hover:bg-rose-600 text-rose-300 hover:text-white border border-rose-500/30 hover:border-rose-400 font-bold text-xs transition-all duration-200 shadow-sm active:scale-95 cursor-pointer leading-none">
                                            <svg class="w-3.5 h-3.5 text-rose-400 group-hover/btn:text-white shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                            </svg>
                                            <span>Hapus</span>
                                        </button>
                                        @endif
                                    </div>
                                </template>
                            </div>
                        </td>
                    </tr>
                </template>

                <!-- 1. Empty State jika BELUM ADA DATA di database sama sekali -->
                <template x-if="countMasuk === 0">
                    <tr>
                        <td colspan="8" class="text-center py-16 text-slate-400">
                            <div class="flex flex-col items-center justify-center space-y-4 max-w-md mx-auto">
                                <div class="w-16 h-16 rounded-3xl bg-indigo-500/10 border border-indigo-500/20 flex items-center justify-center text-3xl shadow-inner text-indigo-400">
                                    📥
                                </div>
                                <div class="space-y-1">
                                    <h4 class="text-base font-bold text-white">Belum Ada Data Mutasi Eksternal Masuk</h4>
                                    <p class="text-xs text-slate-400 leading-relaxed">
                                        Data mutasi eksternal bersumber dari aset mutasi masuk antar-OPD yang didaftarkan melalui <strong class="text-purple-300 font-semibold">Form Mutasi Eksternal</strong>.
                                    </p>
                                </div>
                            </div>
                        </td>
                    </tr>
                </template>

                <!-- 2. Empty State jika ada data tetapi tidak cocok dengan filter / kata kunci pencarian -->
                <template x-if="countMasuk > 0 && filteredMutasis.length === 0">
                    <tr>
                        <td colspan="8" class="text-center align-middle py-28 text-slate-400">
                            <div class="flex flex-col items-center justify-center space-y-2 py-4">
                                <p class="text-sm font-semibold text-slate-300">Tidak ada data aset yang cocok dengan filter atau pencarian Anda.</p>
                                <p class="text-xs text-slate-500">Coba ubah kata kunci atau reset filter.</p>
                                <div class="pt-2">
                                    <button type="button" @click="resetFilters()" class="px-4 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-xs text-indigo-300 font-bold border border-slate-700 transition-all cursor-pointer">
                                        🔄 Reset Filter
                                    </button>
                                </div>
                            </div>
                        </td>
                    </tr>
                </template>
            </tbody>
        </table>
    </div>
</div>
