        <!-- ========================================================================= -->
        <!-- AREA PEMFILTERAN & PENCARIAN (FULL WIDTH, RAPID & BERSIH)                 -->
        <!-- ========================================================================= -->
        <div class="bg-slate-900/90 border border-slate-800 rounded-3xl p-3.5 sm:p-5 shadow-xl mb-6">
            <div class="flex flex-col gap-3.5 sm:gap-4">
                
                <!-- Live Search Bar + Counter -->
                <div class="flex flex-col sm:flex-row items-center gap-2.5 sm:gap-3 w-full">
                    <div class="relative flex-1 w-full">
                        <input type="text" x-model="searchQuery" placeholder="Cari nama barang / lokasi penempatan / tahun / merk..."
                            class="w-full bg-slate-950 border border-slate-800 rounded-2xl px-4 py-2.5 sm:py-3 pl-11 text-xs text-white placeholder-slate-500 focus:outline-none focus:border-emerald-500 transition-all">
                        <svg class="w-4 h-4 text-emerald-400 absolute left-4 top-3 sm:top-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                        <button type="button" x-show="searchQuery" @click="searchQuery = ''" class="absolute right-3.5 top-2.5 sm:top-3 text-slate-500 hover:text-white text-xs font-bold">&times;</button>
                    </div>

                    <style>
                        .astap-filter-controls {
                            justify-content: center;
                        }
                        @media (min-width: 640px) {
                            .astap-filter-controls {
                                justify-content: flex-end;
                            }
                        }
                    </style>
                    <div class="astap-filter-controls flex flex-wrap items-center gap-2 w-full sm:w-auto shrink-0">
                        <span class="w-full sm:w-auto px-3 sm:px-3.5 py-1.5 sm:py-2 rounded-xl bg-slate-950 border border-slate-800 text-[10.5px] sm:text-[11px] font-semibold text-slate-300 text-center">
                            Menampilkan <span class="text-emerald-400 font-bold" x-text="filteredAstaps.length"></span> dari <span class="text-white font-bold" x-text="astaps.length"></span> Data
                        </span>
                        <button type="button" @click="resetFilters()"
                            class="px-2.5 sm:px-3 py-1.5 sm:py-2 rounded-xl bg-slate-800/80 hover:bg-slate-800 text-slate-400 hover:text-white text-xs font-semibold border border-slate-700 transition-all cursor-pointer active:scale-95 shrink-0">
                            🔄 Reset
                        </button>
                        
                        <!-- Tombol Tutup Buku BMD (Rekonsiliasi BPKAD) -->
                        <a href="{{ route('tutup_buku.index') }}"
                            title="Buka Halaman Manajemen Tutup Buku BMD (Triwulan & Tahunan)"
                            class="px-3 sm:px-3.5 py-1.5 sm:py-2 rounded-xl text-xs font-bold border transition-all flex items-center gap-1.5 sm:gap-2 shadow-sm cursor-pointer active:scale-95 bg-slate-800/80 hover:bg-slate-700/80 text-amber-300 hover:text-amber-200 border-amber-500/30 hover:border-amber-500/50 shrink-0">
                            <span class="w-2 h-2 rounded-full bg-amber-400 animate-pulse"></span>
                            <span>🔒 Tutup Buku</span>
                        </a>

                        @if(Auth::user()?->role === 'master_admin' || Auth::user()?->canDo('astap', 'delete'))
                        <!-- Tombol SK Penghapusan Resmi (Masuk Recycle Bin dengan tipe SK Penghapusan) -->
                        <button type="button" @click="openSkPenghapusanModal()"
                            title="Penghapusan Resmi Aset Tetap berdasarkan SK Penghapusan (Masuk Recycle Bin & Kolom 11 RMB)"
                            class="px-3 sm:px-3.5 py-1.5 sm:py-2 rounded-xl text-xs font-bold border transition-all flex items-center gap-1.5 sm:gap-2 shadow-sm cursor-pointer active:scale-95 bg-rose-950/60 hover:bg-rose-900/60 text-rose-300 hover:text-rose-200 border-rose-500/35 hover:border-rose-400/60 shrink-0">
                            <span class="w-2 h-2 rounded-full bg-rose-400 animate-pulse"></span>
                            <span>📋 SK Penghapusan</span>
                        </button>
                        @endif
                    </div>
                </div>

                <!-- Status Banner Periode Terkunci (Read-Only) -->
                <div x-show="isCurrentFilterLocked" x-cloak
                     class="p-3 sm:p-3.5 rounded-2xl bg-gradient-to-r from-amber-950/40 via-slate-950 to-amber-950/20 border border-amber-500/40 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3 text-xs shadow-lg shadow-amber-950/20">
                    <div class="flex items-center gap-3">
                        <span class="w-8 h-8 rounded-xl bg-amber-500/20 border border-amber-500/30 text-amber-300 flex items-center justify-center shrink-0 text-sm">
                            🔒
                        </span>
                        <div>
                            <div class="font-bold text-amber-300 flex items-center gap-2">
                                <span>PERIODE DITUTUP BUKU (READ-ONLY)</span>
                                <span class="px-2 py-0.5 rounded text-[10px] font-mono bg-amber-900/60 text-amber-200 border border-amber-700/60"
                                      x-text="'T.A. ' + (tahunFilter !== 'all' ? tahunFilter : new Date().getFullYear()) + (triwulanFilter !== 'all' ? ' TW ' + triwulanFilter : '')"></span>
                            </div>
                            <p class="text-[11px] text-slate-400 mt-0.5">
                                Periode ini telah ditutup buku resmi berdasarkan Berita Acara Rekonsiliasi (BAR) BPKAD. Penambahan, perubahan nilai, dan penghapusan aset dikunci untuk sinkronisasi saldo.
                            </p>
                        </div>
                    </div>
                    <a href="{{ route('tutup_buku.index') }}"
                            class="px-3 py-1.5 rounded-xl bg-amber-500/20 hover:bg-amber-500/30 border border-amber-500/40 text-amber-300 font-bold text-[11px] transition-all shrink-0 self-end sm:self-auto">
                        Kelola Periode ➔
                    </a>
                </div>

                <!-- Advanced Filter Collapsible Bar (6 Kolom: KIB, Tahun, Triwulan, Kondisi, Sumber Perolehan, Status Tutup Buku) -->
                <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-2.5 sm:gap-3 pt-3 border-t border-slate-800/60">
                    
                    <!-- Filter KIB -->
                    <div>
                        <label class="block text-[10px] font-bold text-slate-400 uppercase tracking-wider mb-1">Klasifikasi KIB</label>
                        <div class="relative">
                            <select x-model="categoryFilter"
                                style="background-image: none !important; -webkit-appearance: none; -moz-appearance: none; appearance: none;"
                                class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3.5 py-2.5 pr-8 text-xs font-semibold text-slate-200 focus:outline-none focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500/30 cursor-pointer hover:bg-slate-900/80 transition-all">
                                <option value="all" class="bg-slate-900 text-slate-200 py-2 font-medium">Semua</option>
                                <option value="KIB A" class="bg-slate-900 text-amber-300 py-2 font-medium">KIB A - Tanah</option>
                                <option value="KIB B" class="bg-slate-900 text-cyan-300 py-2 font-medium">KIB B - Peralatan &amp; Mesin</option>
                                <option value="KIB C" class="bg-slate-900 text-purple-300 py-2 font-medium">KIB C - Gedung &amp; Bangunan</option>
                                <option value="KIB D" class="bg-slate-900 text-teal-300 py-2 font-medium">KIB D - Jalan &amp; Jaringan</option>
                                <option value="KIB E" class="bg-slate-900 text-orange-300 py-2 font-medium">KIB E - Aset Tetap Lainnya</option>
                                <option value="KIB F" class="bg-slate-900 text-rose-300 py-2 font-medium">KIB F - Konstruksi KDP</option>
                                <option value="ATB" class="bg-slate-900 text-indigo-300 py-2 font-medium">ATB - Aset Tidak Berwujud</option>
                                <option value="EXTRACOM" class="bg-slate-900 text-amber-400 py-2 font-medium">Extracom</option>
                                <option value="ASET LAIN" class="bg-slate-900 text-violet-300 py-2 font-medium">Aset Lain-Lain (1.5.4)</option>
                            </select>
                            <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center px-2.5 text-slate-400">
                                <svg class="w-4 h-4 text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                            </div>
                        </div>
                    </div>

                    <!-- Filter Tahun -->
                    <div>
                        <label class="block text-[10px] font-bold text-slate-400 uppercase tracking-wider mb-1">Tahun Perolehan</label>
                        <div class="relative">
                            <select x-model="tahunFilter" @change="if (tahunFilter !== 'all') fetchTutupBukuStatus(parseInt(tahunFilter))"
                                style="background-image: none !important; -webkit-appearance: none; -moz-appearance: none; appearance: none;"
                                class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3.5 py-2.5 pr-8 text-xs font-semibold text-slate-200 focus:outline-none focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500/30 cursor-pointer hover:bg-slate-900/80 transition-all">
                                <option value="all" class="bg-slate-900 text-slate-200 py-2 font-medium">Semua Tahun</option>
                                <template x-for="yr in availableYears" :key="yr">
                                    <option :value="yr" class="bg-slate-900 text-cyan-300 py-2 font-medium" x-text="yr"></option>
                                </template>
                            </select>
                            <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center px-2.5 text-slate-400">
                                <svg class="w-4 h-4 text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                            </div>
                        </div>
                    </div>

                    <!-- Filter Triwulan Pengadaan -->
                    <div>
                        <label class="block text-[10px] font-bold text-cyan-400 uppercase tracking-wider mb-1">Triwulan Pengadaan</label>
                        <div class="relative">
                            <select x-model="triwulanFilter"
                                style="background-image: none !important; -webkit-appearance: none; -moz-appearance: none; appearance: none;"
                                class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3.5 py-2.5 pr-8 text-xs font-semibold text-cyan-300 focus:outline-none focus:border-cyan-500 focus:ring-1 focus:ring-cyan-500/30 cursor-pointer hover:bg-slate-900/80 transition-all">
                                <option value="all" class="bg-slate-900 text-slate-200 py-2 font-medium">Semua Triwulan</option>
                                <option value="TW I" class="bg-slate-900 text-cyan-300 py-2 font-medium">Triwulan I (TW I)</option>
                                <option value="TW II" class="bg-slate-900 text-cyan-300 py-2 font-medium">Triwulan II (TW II)</option>
                                <option value="TW III" class="bg-slate-900 text-cyan-300 py-2 font-medium">Triwulan III (TW III)</option>
                                <option value="TW IV" class="bg-slate-900 text-cyan-300 py-2 font-medium">Triwulan IV (TW IV)</option>
                            </select>
                            <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center px-2.5 text-slate-400">
                                <svg class="w-4 h-4 text-cyan-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                            </div>
                        </div>
                    </div>

                    <!-- Filter Kondisi Barang -->
                    <div>
                        <label class="block text-[10px] font-bold text-emerald-400 uppercase tracking-wider mb-1">Kondisi Barang</label>
                        <div class="relative">
                            <select x-model="kondisiFilter"
                                style="background-image: none !important; -webkit-appearance: none; -moz-appearance: none; appearance: none;"
                                class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3.5 py-2.5 pr-8 text-xs font-semibold text-slate-200 focus:outline-none focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500/30 cursor-pointer hover:bg-slate-900/80 transition-all">
                                <option value="all" class="bg-slate-900 text-slate-200 py-2 font-medium">Semua Kondisi</option>
                                <option value="Baik" class="bg-slate-900 text-emerald-400 py-2 font-medium">🟢 Baik</option>
                                <option value="Kurang Baik" class="bg-slate-900 text-amber-400 py-2 font-medium">🟡 Kurang Baik</option>
                                <option value="Rusak Berat" class="bg-slate-900 text-rose-400 py-2 font-medium">🔴 Rusak Berat</option>
                            </select>
                            <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center px-2.5 text-slate-400">
                                <svg class="w-4 h-4 text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                            </div>
                        </div>
                    </div>

                    <!-- Filter Sumber Perolehan -->
                    <div>
                        <label class="block text-[10px] font-bold text-amber-400 uppercase tracking-wider mb-1">Sumber Perolehan</label>
                        <div class="relative">
                            <select x-model="sumberDanaFilter"
                                style="background-image: none !important; -webkit-appearance: none; -moz-appearance: none; appearance: none;"
                                class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3.5 py-2.5 pr-8 text-xs font-semibold text-slate-200 focus:outline-none focus:border-amber-500 focus:ring-1 focus:ring-amber-500/30 cursor-pointer hover:bg-slate-900/80 transition-all">
                                <option value="all" class="bg-slate-900 text-slate-200 py-2 font-medium">Semua Sumber</option>
                                <option value="belanja_modal" class="bg-slate-900 text-emerald-300 py-2 font-medium">💰 Belanja Modal (APBD/BLUD)</option>
                                <option value="hibah" class="bg-slate-900 text-amber-300 py-2 font-medium">🎁 Hibah</option>
                                <option value="belanja_barang" class="bg-slate-900 text-indigo-300 py-2 font-medium">📦 Belanja Barang (Perbekalan)</option>
                                <option value="mutasi_eksternal_all" class="bg-slate-900 text-purple-300 py-2 font-medium">🔄 Mutasi</option>
                                <option value="kemitraan" class="bg-slate-900 text-teal-300 py-2 font-medium">🤝 Kemitraan</option>
                            </select>
                            <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center px-2.5 text-slate-400">
                                <svg class="w-4 h-4 text-amber-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                            </div>
                        </div>
                    </div>

                    <!-- Filter Status Tutup Buku -->
                    <div>
                        <label class="block text-[10px] font-bold text-rose-400 uppercase tracking-wider mb-1">Status Tutup Buku</label>
                        <div class="relative">
                            <select x-model="tutupBukuFilter"
                                style="background-image: none !important; -webkit-appearance: none; -moz-appearance: none; appearance: none;"
                                class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3.5 py-2.5 pr-8 text-xs font-semibold text-slate-200 focus:outline-none focus:border-rose-500 focus:ring-1 focus:ring-rose-500/30 cursor-pointer hover:bg-slate-900/80 transition-all">
                                <option value="all" class="bg-slate-900 text-slate-200 py-2 font-medium">Semua Status</option>
                                <option value="locked" class="bg-slate-900 text-amber-300 py-2 font-medium">🔒 Sudah Tutup Buku</option>
                                <option value="unlocked" class="bg-slate-900 text-emerald-400 py-2 font-medium">🔓 Belum Tutup Buku</option>
                            </select>
                            <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center px-2.5 text-slate-400">
                                <svg class="w-4 h-4 text-rose-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                            </div>
                        </div>
                    </div>
                </div>

            </div>
        </div>
