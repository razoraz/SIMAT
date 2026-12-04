        <!-- ========================================================================= -->
        <!-- MODAL DIALOG: REKLASIFIKASI ASET TETAP (RSDK)                             -->
        <!-- ========================================================================= -->
        <template x-teleport="body">
            <div x-show="showReklasModal" x-cloak id="modalReklasDialog"
                 class="fixed inset-0 overflow-y-auto flex items-center justify-center p-3 sm:p-4"
                 style="background-color: rgba(2, 6, 23, 0.85); backdrop-filter: blur(12px); -webkit-backdrop-filter: blur(12px); z-index: 99999;"
                 x-transition:enter="transition ease-out duration-200"
                 x-transition:enter-start="opacity-0"
                 x-transition:enter-end="opacity-100"
                 x-transition:leave="transition ease-in duration-150"
                 x-transition:leave-start="opacity-100"
                 x-transition:leave-end="opacity-0">

            <style>
                /* Hilangkan spinner scroller angka bawaan browser agar tidak menutupi digit nominal */
                #modalReklasDialog input[type="number"]::-webkit-inner-spin-button,
                #modalReklasDialog input[type="number"]::-webkit-outer-spin-button {
                    -webkit-appearance: none !important;
                    margin: 0 !important;
                }
                #modalReklasDialog input[type="number"] {
                    -moz-appearance: textfield !important;
                    appearance: textfield !important;
                }
            </style>
            
            <div @click.away="typeof closeReklasModal === 'function' ? closeReklasModal() : (showReklasModal = false)"
                 class="bg-slate-900 border border-indigo-500/40 rounded-3xl max-w-2xl w-full shadow-2xl flex flex-col max-h-[92vh] overflow-hidden my-auto"
                 x-transition:enter="transition ease-out duration-200"
                 x-transition:enter-start="opacity-0 scale-95"
                 x-transition:enter-end="opacity-100 scale-100">
                
                <!-- 1. Modal Header (Fixed Top) -->
                <div class="shrink-0 px-6 py-4 border-b border-slate-800 flex items-start justify-between bg-slate-950/40">
                    <div class="flex items-center space-x-3">
                        <div class="p-2.5 rounded-2xl bg-indigo-500/20 text-indigo-300 border border-indigo-500/30 text-xl shadow-md shrink-0">
                            🔄
                        </div>
                        <div>
                            <div class="flex items-center space-x-2">
                                <h3 class="text-base sm:text-lg font-extrabold text-white">Reklasifikasi Aset Tetap</h3>
                                <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-indigo-500/20 text-indigo-300 border border-indigo-500/30">RSDK</span>
                            </div>
                            <p class="text-[11px] text-slate-400 mt-0.5">Penyesuaian klasifikasi, pemindahan KIB, atau pengalihan ke Ekstrakomptabel sesuai standar akuntansi RSUD dr. H. Koesnadi.</p>
                        </div>
                    </div>
                    <button type="button" @click="typeof closeReklasModal === 'function' ? closeReklasModal() : (showReklasModal = false)" class="text-slate-400 hover:text-white p-1 rounded-lg text-lg font-bold cursor-pointer transition-colors">&times;</button>
                </div>

                <!-- 2. Modal Body (Scrollable Middle) -->
                <div class="flex-1 overflow-y-auto custom-scrollbar px-6 py-5 space-y-4">

                    <!-- Info Aset yang Dipilih (Card Ringkas) -->
                    <div class="p-4 rounded-2xl bg-slate-950/80 border border-slate-800 space-y-2.5">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0 flex-1">
                                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block">Nama Barang / Aset</span>
                                <div class="text-sm font-extrabold text-white truncate" x-text="selectedAstapReklas?.nama_barang || '-'"></div>
                                <div class="text-[11px] font-mono text-cyan-400 font-medium mt-0.5" x-text="'Kode: ' + (selectedAstapReklas?.kode_barang || selectedAstapReklas?.kode_108 || selectedAstapReklas?.jenis_astap?.sub_sub_rincian_objek || '-')"></div>
                            </div>
                            <div class="text-right shrink-0">
                                <template x-if="typeof isPartialReklas === 'function' && isPartialReklas()">
                                    <div>
                                        <span class="text-[10px] font-extrabold uppercase tracking-wider text-amber-300 block">Dialihkan (Parsial)</span>
                                        <div class="text-sm font-extrabold font-mono text-cyan-300"
                                             x-text="'Rp ' + Number(getReklasSelectedNilai()).toLocaleString('id-ID')"></div>
                                        <div class="text-[10px] font-mono text-slate-400 mt-0.5"
                                             x-text="getSelectedReklasItems().length + ' ' + (selectedAstapReklas?.satuan || 'Unit') + ' dialihkan'"></div>
                                        <div class="text-[9.5px] font-mono text-emerald-400 mt-0.5 font-semibold"
                                             x-text="'Sisa di ' + (selectedAstapReklas?.category || 'KIB') + ': Rp ' + Number(getReklasRemainingNilai()).toLocaleString('id-ID')"></div>
                                    </div>
                                </template>
                                <template x-if="typeof isPartialReklas !== 'function' || !isPartialReklas()">
                                    <div>
                                        <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block" x-text="(reklasJenis === 'extracom' || reklasJenis === 'intracom') ? 'Nilai Realisasi (Disesuaikan)' : 'Nilai Realisasi'"></span>
                                        <div class="text-sm font-extrabold font-mono"
                                             :class="reklasJenis === 'extracom' ? 'text-amber-300' : (reklasJenis === 'intracom' ? 'text-emerald-300' : 'text-emerald-400')"
                                             x-text="(reklasJenis === 'extracom' || reklasJenis === 'intracom') ? ('Rp ' + Number(getReklasExtracomTotal()).toLocaleString('id-ID')) : (selectedAstapReklas?.jumlah_realisasi || ('Rp ' + Number(selectedAstapReklas?.total_realisasi_num || selectedAstapReklas?.total_realisasi || selectedAstapReklas?.nilai_aset || 0).toLocaleString('id-ID')))"></div>
                                        <div class="text-[10.5px] font-mono mt-0.5"
                                             :class="reklasJenis === 'extracom' ? 'text-amber-200/80' : (reklasJenis === 'intracom' ? 'text-emerald-200/80' : 'text-teal-300')"
                                             x-text="((reklasJenis === 'extracom' || reklasJenis === 'intracom') ? getReklasExtracomTotalVolume() : (selectedAstapReklas?.jumlah_volume || 1)) + ' ' + (selectedAstapReklas?.satuan || (selectedAstapReklas?.satuan_nama || 'Unit'))"></div>
                                    </div>
                                </template>
                            </div>
                        </div>
                        <div class="pt-2.5 border-t border-slate-800/80 space-y-2">
                            <div class="flex items-center space-x-2">
                                <span class="text-[11px] text-slate-400 shrink-0">Kategori Saat Ini:</span>
                                <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-indigo-500/20 text-indigo-300 border border-indigo-500/30 shrink-0"
                                      x-text="selectedAstapReklas?.category || '-'"></span>
                                <span class="text-[11px] text-slate-300 truncate" x-text="selectedAstapReklas?.jenis_aset_nama || selectedAstapReklas?.jenis_astap?.nama_jenis || selectedAstapReklas?.jenis_astap?.uraian_sub_rincian || ''"></span>
                            </div>
                            <div class="flex flex-wrap items-center gap-2 text-[11px]">
                                <span class="text-slate-400 shrink-0">📄 No. Bukti / BAST / SPK:</span>
                                <span class="font-mono text-cyan-300 font-semibold px-2.5 py-0.5 rounded-lg bg-slate-900 border border-slate-700/80 text-[11px]"
                                      x-text="getReklasNoBuktiDisplay()"></span>
                            </div>
                        </div>
                    </div>

                    <!-- Tanggal Reklas (Terkunci Otomatis ke Hari Ini) -->
                    <div class="space-y-1.5">
                        <div class="flex items-center justify-between gap-2">
                            <label class="text-slate-300 font-bold text-xs uppercase tracking-wider flex items-center gap-1.5 min-w-0">
                                <span class="truncate">📅 Tanggal Reklas:</span>
                            </label>
                            <span class="shrink-0 text-[10px] font-bold px-2 py-0.5 rounded-md bg-indigo-500/15 text-indigo-300 border border-indigo-500/30 flex items-center gap-1">
                                <span>🔒</span>
                                <span>Terkunci (Hari Ini)</span>
                            </span>
                        </div>
                        <div class="relative cursor-not-allowed select-none">
                            <input type="text" :value="reklasTanggal ? (reklasTanggal.includes('-') ? reklasTanggal.split('-').reverse().join('/') : reklasTanggal) : '-'" readonly tabindex="-1"
                                   class="w-full bg-slate-950/80 border border-slate-800 rounded-xl px-3.5 py-2.5 text-xs font-bold text-indigo-200 cursor-not-allowed select-none focus:outline-none pointer-events-none shadow-inner"
                                   title="Tanggal reklasifikasi terkunci otomatis pada tanggal hari ini">
                        </div>
                    </div>

                    <!-- Form Pilihan Jenis Reklasifikasi (Custom Radio Cards) -->
                    <div>
                        <label class="block text-slate-300 font-bold text-xs uppercase tracking-wider mb-2">
                            🎯 Pilih Jenis Reklasifikasi:
                        </label>
                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2.5">
                            <!-- 1. Ekstrakomptabel / Kapitalisasi Intrakomptabel -->
                            <label class="relative flex items-center p-3.5 rounded-2xl border transition-all select-none"
                                   style="gap: 12px;"
                                   :class="{
                                       'opacity-40 cursor-not-allowed bg-slate-950/30 border-slate-800': isReklasExtracomDisabled() || isKemitraanAktif(),
                                       'cursor-pointer bg-amber-500/10 border-amber-500/50 shadow-sm shadow-amber-500/10': !(isReklasExtracomDisabled() || isKemitraanAktif()) && reklasJenis === 'extracom',
                                       'cursor-pointer bg-emerald-500/10 border-emerald-500/50 shadow-sm shadow-emerald-500/10': !(isReklasExtracomDisabled() || isKemitraanAktif()) && reklasJenis === 'intracom',
                                       'cursor-pointer bg-slate-950/60 border-slate-800 hover:border-slate-700': !(isReklasExtracomDisabled() || isKemitraanAktif()) && reklasJenis !== 'extracom' && reklasJenis !== 'intracom'
                                   }">
                                <input type="radio" name="reklas_jenis" :value="isCurrentAstapExtracom() ? 'intracom' : 'extracom'" x-model="reklasJenis" @change="onReklasJenisChange()" :disabled="isReklasExtracomDisabled() || isKemitraanAktif()" class="hidden" style="display: none;">
                                <div class="flex items-center justify-center rounded-full border shrink-0 transition-all"
                                     style="width: 18px; height: 18px; min-width: 18px; margin-right: 6px;"
                                     :class="{
                                         'border-amber-400 bg-amber-500/20': reklasJenis === 'extracom' && !(isReklasExtracomDisabled() || isKemitraanAktif()),
                                         'border-emerald-400 bg-emerald-500/20': reklasJenis === 'intracom' && !(isReklasExtracomDisabled() || isKemitraanAktif()),
                                         'border-slate-700 bg-slate-900': (isReklasExtracomDisabled() || isKemitraanAktif()) || (reklasJenis !== 'extracom' && reklasJenis !== 'intracom')
                                     }">
                                    <div x-show="(reklasJenis === 'extracom' || reklasJenis === 'intracom') && !(isReklasExtracomDisabled() || isKemitraanAktif())" 
                                         class="rounded-full" :class="reklasJenis === 'intracom' ? 'bg-emerald-400' : 'bg-amber-400'" style="width: 8px; height: 8px;"></div>
                                </div>
                                <div class="flex-1 min-w-0">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <span class="font-bold text-xs" 
                                              :class="{
                                                  'text-amber-300': reklasJenis === 'extracom' && !(isReklasExtracomDisabled() || isKemitraanAktif()),
                                                  'text-emerald-300': reklasJenis === 'intracom' && !(isReklasExtracomDisabled() || isKemitraanAktif()),
                                                  'text-white': !(isReklasExtracomDisabled() || isKemitraanAktif()) && reklasJenis !== 'extracom' && reklasJenis !== 'intracom',
                                                  'text-slate-500': isReklasExtracomDisabled() || isKemitraanAktif()
                                              }"
                                              x-text="isCurrentAstapExtracom() ? 'Intrakomtable' : 'Ekstrakomtable'"></span>
                                        <template x-if="isKemitraanAktif()">
                                            <span class="text-[9px] font-bold px-1.5 py-0.5 rounded bg-cyan-500/20 text-cyan-300 border border-cyan-500/30 whitespace-nowrap shrink-0">PKS Aktif</span>
                                        </template>
                                        <template x-if="!isKemitraanAktif() && isReklasExtracomDisabled()">
                                            <span class="text-[9px] font-bold px-1.5 py-0.5 rounded bg-rose-500/20 text-rose-300 border border-rose-500/30 whitespace-nowrap shrink-0">Terkunci (SAP)</span>
                                        </template>
                                    </div>
                                    <div class="text-[10px] text-slate-400 mt-0.5" 
                                         x-text="isKemitraanAktif() ? 'Terkunci: Aset sedang dalam kemitraan aktif' : (isReklasExtracomDisabled() ? 'Tidak berlaku untuk kelompok aset ini (Wajib Intrakomtable)' : (isCurrentAstapExtracom() ? 'Pengalihan aset ke kelompok Intrakomtable' : 'Batas nilai satuan ≤ Rp 300.000 per unit'))"></div>
                                </div>
                            </label>

                            <!-- 2. Pindah KIB / Koreksi Rekening (Salah Kamar / Salah Akun 108) -->
                            <label class="relative flex items-center p-3.5 rounded-2xl border transition-all select-none"
                                   style="gap: 12px;"
                                   :class="{
                                       'cursor-pointer bg-indigo-500/10 border-indigo-500/50 shadow-sm shadow-indigo-500/10 ring-1 ring-indigo-500/20': reklasJenis === 'pindah_kib',
                                       'cursor-pointer bg-slate-950/60 border-slate-800 hover:border-slate-700': reklasJenis !== 'pindah_kib'
                                   }">
                                <input type="radio" name="reklas_jenis" value="pindah_kib" x-model="reklasJenis" @change="onReklasJenisChange()" class="hidden" style="display: none;">
                                <div class="flex items-center justify-center rounded-full border shrink-0 transition-all"
                                     style="width: 18px; height: 18px; min-width: 18px; margin-right: 6px;"
                                     :class="{
                                         'border-indigo-400 bg-indigo-500/20': reklasJenis === 'pindah_kib',
                                         'border-slate-700 bg-slate-900': reklasJenis !== 'pindah_kib'
                                     }">
                                    <div x-show="reklasJenis === 'pindah_kib'" class="rounded-full bg-indigo-400" style="width: 8px; height: 8px;"></div>
                                </div>
                                <div class="flex-1 min-w-0">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <span class="font-bold text-xs" 
                                              :class="{
                                                  'text-indigo-300': reklasJenis === 'pindah_kib',
                                                  'text-white': reklasJenis !== 'pindah_kib'
                                              }"
                                              x-text="isKemitraanAktif() ? 'Pindah Sub-Rekening 108 Kemitraan' : (isCurrentAstapKdp() ? 'Pindah ke Aset Lain-Lain (KDP Dihentikan)' : 'Pindah KIB / Koreksi Rekening')"></span>
                                        <template x-if="isKemitraanAktif()">
                                            <span class="text-[9px] font-bold px-1.5 py-0.5 rounded bg-cyan-500/20 text-cyan-300 border border-cyan-500/30 whitespace-nowrap shrink-0">1.5.2 Kemitraan</span>
                                        </template>
                                        <template x-if="!isKemitraanAktif() && isCurrentAstapKdp()">
                                            <span class="text-[9px] font-bold px-1.5 py-0.5 rounded bg-amber-500/20 text-amber-300 border border-amber-500/30 whitespace-nowrap shrink-0">KDP → 1.5.4</span>
                                        </template>
                                    </div>
                                    <div class="text-[10px] text-slate-400 mt-0.5" 
                                         x-text="isCurrentAstapKdp() ? 'Khusus KDP Dihentikan / Tidak Dilanjutkan: dialihkan ke Aset Lain-Lain (Akun 1.5.4)' : (isKemitraanAktif() ? 'Perbaikan sub-rincian 108 seputar Akun 1.5.2 Kemitraan (Sewa, KSP, BGS/BSG)' : 'Salah kamar KIB atau perbaikan sub-rincian Simda 108')"></div>
                                </div>
                            </label>

                            <!-- 3. KDP (Konstruksi Dalam Pengerjaan) - Kapitalisasi KDP Selesai -->
                            <label class="relative flex items-center p-3.5 rounded-2xl border transition-all select-none"
                                   style="gap: 12px;"
                                   :class="{
                                       'opacity-40 cursor-not-allowed bg-slate-950/30 border-slate-800': isReklasKdpDisabled() || isKemitraanAktif(),
                                       'cursor-pointer bg-rose-500/10 border-rose-500/50 shadow-sm shadow-rose-500/10': !(isReklasKdpDisabled() || isKemitraanAktif()) && reklasJenis === 'kdp',
                                       'cursor-pointer bg-slate-950/60 border-slate-800 hover:border-slate-700': !(isReklasKdpDisabled() || isKemitraanAktif()) && reklasJenis !== 'kdp'
                                   }">
                                <input type="radio" name="reklas_jenis" value="kdp" x-model="reklasJenis" @change="onReklasJenisChange()" :disabled="isReklasKdpDisabled() || isKemitraanAktif()" class="hidden" style="display: none;">
                                <div class="flex items-center justify-center rounded-full border shrink-0 transition-all"
                                     style="width: 18px; height: 18px; min-width: 18px; margin-right: 6px;"
                                     :class="{
                                         'border-rose-400 bg-rose-500/20': reklasJenis === 'kdp' && !(isReklasKdpDisabled() || isKemitraanAktif()),
                                         'border-slate-700 bg-slate-900': (isReklasKdpDisabled() || isKemitraanAktif()) || reklasJenis !== 'kdp'
                                     }">
                                    <div x-show="reklasJenis === 'kdp' && !(isReklasKdpDisabled() || isKemitraanAktif())" class="rounded-full bg-rose-400" style="width: 8px; height: 8px;"></div>
                                </div>
                                <div class="flex-1 min-w-0">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <span class="font-bold text-xs" 
                                              :class="{
                                                  'text-rose-300': reklasJenis === 'kdp' && !(isReklasKdpDisabled() || isKemitraanAktif()),
                                                  'text-white': !(isReklasKdpDisabled() || isKemitraanAktif()) && reklasJenis !== 'kdp',
                                                  'text-slate-500': isReklasKdpDisabled() || isKemitraanAktif()
                                              }">Kapitalisasi KDP Selesai</span>
                                        <template x-if="isKemitraanAktif()">
                                            <span class="text-[9px] font-bold px-1.5 py-0.5 rounded bg-cyan-500/20 text-cyan-300 border border-cyan-500/30 whitespace-nowrap shrink-0">PKS Aktif</span>
                                        </template>
                                        <template x-if="!isKemitraanAktif() && isReklasKdpDisabled()">
                                            <span class="text-[9px] font-bold px-1.5 py-0.5 rounded bg-slate-800 text-slate-400 border border-slate-700 whitespace-nowrap shrink-0">Khusus KDP (KIB F)</span>
                                        </template>
                                        <template x-if="!isKemitraanAktif() && !isReklasKdpDisabled()">
                                            <span class="text-[9px] font-bold px-1.5 py-0.5 rounded bg-emerald-500/20 text-emerald-300 border border-emerald-500/30 whitespace-nowrap shrink-0">KDP Selesai</span>
                                        </template>
                                    </div>
                                    <div class="text-[10px] text-slate-400 mt-0.5" 
                                         x-text="isKemitraanAktif() ? 'Terkunci: Tidak berlaku untuk aset kemitraan aktif' : (isReklasKdpDisabled() ? 'Hanya untuk kapitalisasi aset KDP (KIB F) yang telah selesai 100%' : 'Pekerjaan fisik 100% selesai, dialihkan ke KIB C/D Definitif')"></div>
                                </div>
                            </label>

                            <!-- 4. Koreksi Nilai / Audit BPK (Koreksi Lain-Lain) -->
                            <label class="relative flex items-center p-3.5 rounded-2xl border cursor-pointer transition-all select-none"
                                   style="gap: 12px;"
                                   :class="reklasJenis === 'koreksi_nilai' ? 'bg-cyan-500/10 border-cyan-500/50 shadow-sm shadow-cyan-500/10' : 'bg-slate-950/60 border-slate-800 hover:border-slate-700'">
                                <input type="radio" name="reklas_jenis" value="koreksi_nilai" x-model="reklasJenis" @change="onReklasJenisChange()" class="hidden" style="display: none;">
                                <div class="flex items-center justify-center rounded-full border shrink-0 transition-all"
                                     style="width: 18px; height: 18px; min-width: 18px; margin-right: 6px;"
                                     :class="reklasJenis === 'koreksi_nilai' ? 'border-cyan-400 bg-cyan-500/20' : 'border-slate-700 bg-slate-900'">
                                    <div x-show="reklasJenis === 'koreksi_nilai'" class="rounded-full bg-cyan-400" style="width: 8px; height: 8px;"></div>
                                </div>
                                <div class="flex-1 min-w-0">
                                    <div class="font-bold text-xs" :class="reklasJenis === 'koreksi_nilai' ? 'text-cyan-300' : 'text-white'">Koreksi Nilai Realisasi / BPK</div>
                                    <div class="text-[10px] text-slate-400 mt-0.5">Penyesuaian nilai wajar / taksiran konsesi hasil rekonsiliasi atau audit BPK</div>
                                </div>
                            </label>

                            <!-- 5. Hibah (Bantuan Pemerintah) -->
                            <label class="relative flex items-center p-3.5 rounded-2xl border transition-all select-none"
                                   style="gap: 12px;"
                                   :class="{
                                       'opacity-40 cursor-not-allowed bg-slate-950/30 border-slate-800': isKemitraanAktif() || isCurrentAstapKdp(),
                                       'cursor-pointer bg-purple-500/10 border-purple-500/50 shadow-sm shadow-purple-500/10': !isKemitraanAktif() && !isCurrentAstapKdp() && reklasJenis === 'hibah',
                                       'cursor-pointer bg-slate-950/60 border-slate-800 hover:border-slate-700': !isKemitraanAktif() && !isCurrentAstapKdp() && reklasJenis !== 'hibah'
                                   }">
                                <input type="radio" name="reklas_jenis" value="hibah" x-model="reklasJenis" @change="onReklasJenisChange()" :disabled="isKemitraanAktif() || isCurrentAstapKdp()" class="hidden" style="display: none;">
                                <div class="flex items-center justify-center rounded-full border shrink-0 transition-all"
                                     style="width: 18px; height: 18px; min-width: 18px; margin-right: 6px;"
                                     :class="{
                                         'border-purple-400 bg-purple-500/20': !isKemitraanAktif() && !isCurrentAstapKdp() && reklasJenis === 'hibah',
                                         'border-slate-700 bg-slate-900': isKemitraanAktif() || isCurrentAstapKdp() || reklasJenis !== 'hibah'
                                     }">
                                    <div x-show="!isKemitraanAktif() && !isCurrentAstapKdp() && reklasJenis === 'hibah'" class="rounded-full bg-purple-400" style="width: 8px; height: 8px;"></div>
                                </div>
                                <div class="flex-1 min-w-0">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <span class="font-bold text-xs" :class="(!isKemitraanAktif() && !isCurrentAstapKdp() && reklasJenis === 'hibah') ? 'text-purple-300' : ((isKemitraanAktif() || isCurrentAstapKdp()) ? 'text-slate-500' : 'text-white')">Hibah Keluar (Aset Diserahkan)</span>
                                        <template x-if="isKemitraanAktif()">
                                            <span class="text-[9px] font-bold px-1.5 py-0.5 rounded bg-cyan-500/20 text-cyan-300 border border-cyan-500/30 whitespace-nowrap shrink-0">PKS Aktif</span>
                                        </template>
                                        <template x-if="!isKemitraanAktif() && isCurrentAstapKdp()">
                                            <span class="text-[9px] font-bold px-1.5 py-0.5 rounded bg-rose-500/20 text-rose-300 border border-rose-500/30 whitespace-nowrap shrink-0">Terkunci (KDP)</span>
                                        </template>
                                    </div>
                                    <div class="text-[10px] text-slate-400 mt-0.5" x-text="isCurrentAstapKdp() ? 'Terkunci: Aset KDP (belum selesai) tidak dapat dihibahkan' : (isKemitraanAktif() ? 'Terkunci: Aset sedang dalam kemitraan aktif' : 'Penyerahan aset RSUD ke Puskesmas/Desa/Instansi lain (BAST)')"></div>
                                </div>
                            </label>

                            <!-- 6. Mutasi Eksternal (Antar-OPD) -->
                            <label class="relative flex items-center p-3.5 rounded-2xl border transition-all select-none"
                                   style="gap: 12px;"
                                   :class="{
                                       'opacity-40 cursor-not-allowed bg-slate-950/30 border-slate-800': isKemitraanAktif() || isCurrentAstapKdp() || (typeof isCurrentAstapMutasiKeluarFull === 'function' && isCurrentAstapMutasiKeluarFull()),
                                       'cursor-pointer bg-teal-500/10 border-teal-500/50 shadow-sm shadow-teal-500/10': !isKemitraanAktif() && !isCurrentAstapKdp() && !(typeof isCurrentAstapMutasiKeluarFull === 'function' && isCurrentAstapMutasiKeluarFull()) && reklasJenis === 'mutasi_eksternal',
                                       'cursor-pointer bg-slate-950/60 border-slate-800 hover:border-slate-700': !isKemitraanAktif() && !isCurrentAstapKdp() && !(typeof isCurrentAstapMutasiKeluarFull === 'function' && isCurrentAstapMutasiKeluarFull()) && reklasJenis !== 'mutasi_eksternal'
                                   }">
                                <input type="radio" name="reklas_jenis" value="mutasi_eksternal" x-model="reklasJenis" @change="onReklasJenisChange()" :disabled="isKemitraanAktif() || isCurrentAstapKdp() || (typeof isCurrentAstapMutasiKeluarFull === 'function' && isCurrentAstapMutasiKeluarFull())" class="hidden" style="display: none;">
                                <div class="flex items-center justify-center rounded-full border shrink-0 transition-all"
                                     style="width: 18px; height: 18px; min-width: 18px; margin-right: 6px;"
                                     :class="{
                                         'border-teal-400 bg-teal-500/20': !isKemitraanAktif() && !isCurrentAstapKdp() && !(typeof isCurrentAstapMutasiKeluarFull === 'function' && isCurrentAstapMutasiKeluarFull()) && reklasJenis === 'mutasi_eksternal',
                                         'border-slate-700 bg-slate-900': isKemitraanAktif() || isCurrentAstapKdp() || (typeof isCurrentAstapMutasiKeluarFull === 'function' && isCurrentAstapMutasiKeluarFull()) || reklasJenis !== 'mutasi_eksternal'
                                     }">
                                    <div x-show="!isKemitraanAktif() && !isCurrentAstapKdp() && !(typeof isCurrentAstapMutasiKeluarFull === 'function' && isCurrentAstapMutasiKeluarFull()) && reklasJenis === 'mutasi_eksternal'" class="rounded-full bg-teal-400" style="width: 8px; height: 8px;"></div>
                                </div>
                                <div class="flex-1 min-w-0">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <span class="font-bold text-xs" :class="(!isKemitraanAktif() && !isCurrentAstapKdp() && !(typeof isCurrentAstapMutasiKeluarFull === 'function' && isCurrentAstapMutasiKeluarFull()) && reklasJenis === 'mutasi_eksternal') ? 'text-teal-300' : ((isKemitraanAktif() || isCurrentAstapKdp() || (typeof isCurrentAstapMutasiKeluarFull === 'function' && isCurrentAstapMutasiKeluarFull())) ? 'text-slate-500' : 'text-white')">Mutasi Eksternal Antar-OPD</span>
                                        <template x-if="isKemitraanAktif()">
                                            <span class="text-[9px] font-bold px-1.5 py-0.5 rounded bg-cyan-500/20 text-cyan-300 border border-cyan-500/30 whitespace-nowrap shrink-0">PKS Aktif</span>
                                        </template>
                                        <template x-if="!isKemitraanAktif() && isCurrentAstapKdp()">
                                            <span class="text-[9px] font-bold px-1.5 py-0.5 rounded bg-rose-500/20 text-rose-300 border border-rose-500/30 whitespace-nowrap shrink-0">Terkunci (KDP)</span>
                                        </template>
                                        <template x-if="!isKemitraanAktif() && !isCurrentAstapKdp() && typeof isCurrentAstapMutasiKeluarFull === 'function' && isCurrentAstapMutasiKeluarFull()">
                                            <span class="text-[9px] font-bold px-1.5 py-0.5 rounded bg-cyan-500/20 text-cyan-300 border border-cyan-500/30 whitespace-nowrap shrink-0">Sudah Keluar OPD</span>
                                        </template>
                                    </div>
                                    <div class="text-[10px] text-slate-400 mt-0.5" x-text="isCurrentAstapKdp() ? 'Terkunci: Aset KDP (belum selesai) tidak dapat dimutasi keluar OPD' : (isKemitraanAktif() ? 'Terkunci: Aset sedang dalam kemitraan aktif' : ((typeof isCurrentAstapMutasiKeluarFull === 'function' && isCurrentAstapMutasiKeluarFull()) ? 'Terkunci: Aset telah dimutasi keluar ke OPD lain dan tidak dapat dimutasi lagi' : 'Pengalihan barang RSUD ke dinas/SKPD lain di lingkungan Pemkab'))">
                                        Pengalihan barang RSUD ke dinas/SKPD lain di lingkungan Pemkab
                                    </div>
                                </div>
                            </label>
                        </div>
                    </div>

                    <!-- Input Dinamis Berdasarkan Jenis Reklas -->
                    <div class="p-4 rounded-2xl bg-slate-950/80 border border-slate-800 space-y-3">
                        <!-- Jika Pindah KIB / Koreksi Rekening -->
                        <div x-show="reklasJenis === 'pindah_kib'" class="space-y-4">
                            
                            <!-- Tingkat 1: Klasifikasi / KIB Tujuan -->
                            <div class="space-y-1.5">
                                <div class="flex items-center justify-between gap-2">
                                    <label class="text-slate-300 font-bold text-xs uppercase tracking-wider flex items-center gap-1.5 min-w-0">
                                        <span class="w-4 h-4 rounded-full bg-blue-500/20 text-blue-300 border border-blue-500/40 text-[9px] font-black flex items-center justify-center shrink-0">1</span>
                                        <span class="truncate">📦 Klasifikasi / KIB Tujuan:</span>
                                    </label>
                                    <template x-if="isKemitraanAktif()">
                                        <span class="shrink-0 text-[10px] font-bold px-2 py-0.5 rounded-md bg-cyan-500/15 text-cyan-300 border border-cyan-500/30 flex items-center gap-1">
                                            <span>🔒</span>
                                            <span>Terkunci: PKS Aktif (1.5.2)</span>
                                        </span>
                                    </template>
                                    <template x-if="!isKemitraanAktif() && isCurrentAstapExtracom()">
                                        <span class="shrink-0 text-[10px] font-bold px-2 py-0.5 rounded-md bg-amber-500/15 text-amber-300 border border-amber-500/30 flex items-center gap-1 whitespace-nowrap">
                                            <span>⚠️</span>
                                            <span>Ekstrakom: Tujuan Terbatas</span>
                                        </span>
                                    </template>
                                    <template x-if="!isKemitraanAktif() && !isCurrentAstapExtracom() && reklasTujuanKib">
                                        <span class="shrink-0 text-[10px] font-bold px-2 py-0.5 rounded-md bg-blue-500/15 text-blue-300 border border-blue-500/30 whitespace-nowrap">
                                            KIB Terpilih
                                        </span>
                                    </template>
                                </div>
                                <select x-model="reklasTujuanKib" @change="onReklasTujuanKibChange()"
                                        :disabled="isKemitraanAktif() || isCurrentAstapKdp()"
                                        class="w-full bg-slate-900 border rounded-xl px-3.5 py-2.5 text-xs font-bold text-white focus:outline-none transition-all shadow-inner"
                                        :class="(isKemitraanAktif() || isCurrentAstapKdp()) ? 'border-cyan-500/50 bg-slate-950/90 text-cyan-200 cursor-not-allowed ring-1 ring-cyan-500/20' : 'border-slate-700 focus:border-blue-500 focus:ring-1 focus:ring-blue-500/40 cursor-pointer'">
                                    <option value="">-- Pilih KIB / Kelompok Tujuan --</option>
                                    <option value="KIB A" :disabled="isKemitraanAktif() || isCurrentAstapExtracom() || isCurrentAstapKdp()" x-text="isCurrentAstapExtracom() ? 'KIB A - Tanah (1.3.1) — Tidak tersedia untuk Ekstrakom' : 'KIB A - Tanah (1.3.1)'">KIB A - Tanah (1.3.1)</option>
                                    <option value="KIB B" :disabled="isKemitraanAktif() || isCurrentAstapKdp()">KIB B - Peralatan &amp; Mesin (1.3.2)</option>
                                    <option value="KIB C" :disabled="isKemitraanAktif() || isCurrentAstapExtracom() || isCurrentAstapKdp()" x-text="isCurrentAstapExtracom() ? 'KIB C - Gedung & Bangunan (1.3.3) — Tidak tersedia untuk Ekstrakom' : 'KIB C - Gedung & Bangunan (1.3.3)'">KIB C - Gedung &amp; Bangunan (1.3.3)</option>
                                    <option value="KIB D" :disabled="isKemitraanAktif() || isCurrentAstapExtracom() || isCurrentAstapKdp()" x-text="isCurrentAstapExtracom() ? 'KIB D - Jalan, Jaringan & Irigasi (1.3.4) — Tidak tersedia untuk Ekstrakom' : 'KIB D - Jalan, Jaringan & Irigasi (1.3.4)'">KIB D - Jalan, Jaringan &amp; Irigasi (1.3.4)</option>
                                    <option value="KIB E" :disabled="isKemitraanAktif() || isCurrentAstapKdp()">KIB E - Aset Tetap Lainnya (1.3.5)</option>
                                    <option value="ATB" :disabled="isKemitraanAktif() || isCurrentAstapExtracom() || isCurrentAstapKdp()" x-text="isCurrentAstapExtracom() ? 'ATB - Aset Tidak Berwujud (1.5.3) — Tidak tersedia untuk Ekstrakom' : 'ATB - Aset Tidak Berwujud (1.5.3)'">ATB - Aset Tidak Berwujud (1.5.3)</option>
                                    <option value="KEMITRAAN" :disabled="isCurrentAstapKdp()">Kemitraan Pihak Ketiga (1.5.2)</option>
                                    <option value="ASET LAIN" :disabled="isKemitraanAktif()">Aset Lain-Lain (1.5.4)</option>
                                </select>

                                <!-- Banner Penjelasan Khusus KDP Dihentikan -->
                                <template x-if="!isKemitraanAktif() && isCurrentAstapKdp()">
                                    <div class="mt-2.5 p-3 rounded-2xl bg-amber-950/50 border border-amber-500/35 text-amber-200 text-xs flex items-start gap-2.5 shadow-md">
                                        <span class="text-base shrink-0 mt-0.5">🏗️</span>
                                        <div class="space-y-1">
                                            <div class="flex items-center gap-2 flex-wrap">
                                                <span class="font-extrabold text-amber-300">Pengalihan KDP Dihentikan ke Aset Lain-Lain (1.5.4)</span>
                                                <span class="px-2 py-0.2 rounded text-[9.5px] font-bold bg-amber-500/20 text-amber-300 border border-amber-500/30">Khusus 1.5.4</span>
                                            </div>
                                            <p class="text-[11px] text-amber-100/90 leading-relaxed">
                                                Untuk aset KDP (KIB F) yang <strong>dihentikan / tidak dilanjutkan</strong>, tujuan pemindahan hanya diperbolehkan ke <strong>Aset Lain-Lain (Akun 1.5.4)</strong>. Jika konstruksi sudah selesai 100%, gunakan opsi <strong>Kapitalisasi KDP Selesai</strong>.
                                            </p>
                                        </div>
                                    </div>
                                </template>

                                <!-- Banner Penjelasan Khusus Barang Ekstrakomptabel -->
                                <template x-if="!isKemitraanAktif() && isCurrentAstapExtracom()">
                                    <div class="mt-2.5 p-3 rounded-2xl bg-amber-950/50 border border-amber-500/35 text-amber-200 text-xs flex items-start gap-2.5 shadow-md">
                                        <span class="text-base shrink-0 mt-0.5">⚠️</span>
                                        <div class="space-y-1">
                                            <div class="flex items-center gap-2 flex-wrap">
                                                <span class="font-extrabold text-amber-300">Pembatasan Pindah KIB Barang Ekstrakomptabel</span>
                                                <span class="px-2 py-0.2 rounded text-[9.5px] font-bold bg-amber-500/20 text-amber-300 border border-amber-500/30">4 Kelompok Tujuan Diizinkan</span>
                                            </div>
                                            <p class="text-[11px] text-amber-100/90 leading-relaxed">
                                                Barang berstatus Ekstrakomptabel tidak dapat dipindahkan ke Tanah (KIB A), Gedung &amp; Bangunan (KIB C), Jalan/Jaringan (KIB D), maupun ATB. Tujuan yang diperbolehkan hanya <strong>Peralatan &amp; Mesin (KIB B)</strong>, <strong>Aset Tetap Lainnya (KIB E)</strong>, <strong>Kemitraan Pihak Ketiga (1.5.2)</strong>, dan <strong>Aset Lain-Lain (1.5.4)</strong>.
                                            </p>
                                        </div>
                                    </div>
                                </template>

                                <!-- Banner Penjelasan Interaktif Khusus Kemitraan Aktif -->
                                <template x-if="isKemitraanAktif()">
                                    <div class="mt-2.5 p-3 rounded-2xl bg-cyan-950/60 border border-cyan-500/35 text-cyan-200 text-xs flex items-start gap-2.5 shadow-md">
                                        <span class="text-base shrink-0 mt-0.5">🔒</span>
                                        <div class="space-y-1">
                                            <div class="flex items-center gap-2">
                                                <span class="font-extrabold text-cyan-300">Status Kemitraan Masih Aktif</span>
                                                <span class="px-2 py-0.2 rounded text-[9.5px] font-bold bg-cyan-500/20 text-cyan-300 border border-cyan-500/30">Hanya Antar-Akun 1.5.2</span>
                                            </div>
                                            <p class="text-[11px] text-cyan-200/90 leading-relaxed">
                                                Aset sedang terikat perjanjian kerja sama pemanfaatan yang masih berjalan. Reklasifikasi hanya diperbolehkan antar sub-rekening di dalam <strong>Akun 1.5.2 (Kemitraan Pihak Ketiga)</strong> seperti koreksi jenis sewa, KSP, atau BGS/BSG. Pemindahan balik ke KIB A–F atau Aset Lain-Lain (1.5.4) hanya dapat dilakukan apabila masa konsesi PKS telah berakhir / selesai.
                                            </p>
                                        </div>
                                    </div>
                                </template>
                            </div>

                            <!-- Tingkat 2: Sub-Rincian Objek PMDN 108 -->
                            <div class="space-y-1.5 relative" @click.away="isReklasSubRincianOpen = false">
                                <div class="flex items-center justify-between gap-2">
                                    <label class="text-slate-300 font-bold text-xs uppercase tracking-wider flex items-center gap-1.5 min-w-0">
                                        <span class="w-4 h-4 rounded-full bg-emerald-500/20 text-emerald-300 border border-emerald-500/40 text-[9px] font-black flex items-center justify-center shrink-0">2</span>
                                        <span class="truncate">🏷️ Sub-Rincian Rekening 108:</span>
                                    </label>
                                    <div class="shrink-0 flex items-center gap-1.5 ml-auto">
                                        <button type="button" 
                                                x-show="reklasSubRincianKode" 
                                                @click="clearReklasSubRincian()" 
                                                class="px-2 py-0.5 rounded-md text-[10.5px] font-bold text-amber-300 bg-amber-500/10 hover:bg-amber-500/20 border border-amber-500/30 transition-all inline-flex items-center gap-1 cursor-pointer whitespace-nowrap active:scale-95 shadow-xs">
                                            <span>🗑️</span>
                                            <span>Kosongkan</span>
                                        </button>
                                        <button type="button" 
                                                x-show="reklasSubRincianKode && !isReklasSubRincianOpen" 
                                                @click="isReklasSubRincianOpen = true; searchReklasSubRincian = ''" 
                                                class="px-2 py-0.5 rounded-md text-[10.5px] font-bold text-emerald-300 bg-emerald-500/10 hover:bg-emerald-500/20 border border-emerald-500/30 transition-all inline-flex items-center gap-1 cursor-pointer whitespace-nowrap active:scale-95 shadow-xs">
                                            <span>✕</span>
                                            <span>Ganti</span>
                                        </button>
                                    </div>
                                </div>

                                <!-- State 1: Terpilih (Selected Card - Bebas Truncate, Terlihat Lengkap) -->
                                <div x-show="reklasSubRincianKode && !isReklasSubRincianOpen"
                                     @click="isReklasSubRincianOpen = true; searchReklasSubRincian = ''"
                                     class="w-full bg-slate-950/80 hover:bg-slate-900 border border-emerald-500/50 hover:border-emerald-400 rounded-xl p-2.5 transition-all shadow-md flex items-center justify-between gap-3 group cursor-pointer">
                                    <div class="min-w-0 flex-1 space-y-1">
                                        <div class="flex items-center flex-wrap gap-1.5">
                                            <span class="font-mono text-[10.5px] font-black px-2 py-0.5 rounded-md bg-emerald-500/20 text-emerald-200 border border-emerald-500/40 tracking-wider" x-text="reklasSubRincianKode"></span>
                                            <template x-if="getReklas108ItemMeta({kode: reklasSubRincianKode, nama: reklasSubRincianNama}).kibTag">
                                                <span class="text-[9px] font-extrabold px-1.5 py-0.5 rounded uppercase tracking-wider border"
                                                      :class="getReklas108ItemMeta({kode: reklasSubRincianKode, nama: reklasSubRincianNama}).badgeClass"
                                                      x-text="getReklas108ItemMeta({kode: reklasSubRincianKode, nama: reklasSubRincianNama}).kibTag"></span>
                                            </template>
                                        </div>
                                        <p class="text-xs font-bold text-white group-hover:text-emerald-200 leading-snug break-words" x-text="reklasSubRincianNama"></p>
                                    </div>
                                    <div class="shrink-0 flex items-center gap-1.5">
                                        <span class="text-[10px] font-bold text-emerald-300 bg-emerald-500/10 px-2 py-1 rounded-lg border border-emerald-500/30 group-hover:bg-emerald-500 group-hover:text-slate-950 transition-all flex items-center gap-1">
                                            <span>✏️ Ganti</span>
                                        </span>
                                    </div>
                                </div>

                                <!-- State 2: Input Pencarian (Muncul saat belum memilih atau ingin mencari/ganti) -->
                                <div x-show="!reklasSubRincianKode || isReklasSubRincianOpen" class="relative">
                                    <input type="text" 
                                           x-model="searchReklasSubRincian"
                                           @focus="isReklasSubRincianOpen = true"
                                           :placeholder="reklasSubRincianKode ? 'Ketik nama / kode rekening untuk ganti...' : (reklasTujuanKib ? 'Ketik untuk memfilter sub rincian pada ' + reklasTujuanKib + '...' : 'Pilih KIB tujuan atau ketik sub rincian 108...')" 
                                           class="w-full bg-slate-900 border border-slate-700 text-white rounded-xl px-3.5 py-2.5 pl-9 pr-9 text-xs font-bold transition-all shadow-inner focus:border-emerald-400 focus:ring-1 focus:ring-emerald-400/30">
                                    <svg class="w-4 h-4 absolute left-3 top-3 transition-colors text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>

                                    <!-- Quick clear reset icon inside input -->
                                    <button type="button" 
                                            x-show="searchReklasSubRincian || (reklasSubRincianKode && isReklasSubRincianOpen)" 
                                            @click.stop="if (searchReklasSubRincian) { searchReklasSubRincian = ''; } else { isReklasSubRincianOpen = false; }" 
                                            title="Hapus / Tutup Pencarian"
                                            class="absolute right-2.5 top-1/2 -translate-y-1/2 w-5 h-5 rounded-full flex items-center justify-center text-slate-400 hover:text-rose-400 hover:bg-slate-800 transition-all cursor-pointer">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                                    </button>
                                </div>

                                <!-- Dropdown List Sub Rincian -->
                                <div x-show="isReklasSubRincianOpen" x-transition x-cloak style="max-height: 220px !important; overflow-y: auto !important;" class="absolute z-30 mt-1.5 w-full space-y-1.5 custom-scrollbar p-2 bg-slate-900/95 border border-emerald-500/50 rounded-xl shadow-2xl backdrop-blur-xl">
                                    <template x-for="s in filteredReklasSubRincian108" :key="s.kode">
                                        <div @click="selectReklasSubRincian(s)"
                                             class="p-2.5 rounded-xl bg-slate-950 border transition-all flex items-start justify-between gap-3 group cursor-pointer"
                                             :class="s.kode === reklasSubRincianKode ? 'border-emerald-500 bg-emerald-950/40 shadow-md ring-1 ring-emerald-500/30' : 'border-slate-800 hover:border-emerald-500/50 hover:bg-slate-900/80'">
                                            <div class="min-w-0 flex-1 space-y-1">
                                                <div class="flex items-center flex-wrap gap-1.5">
                                                    <span class="font-mono text-[10px] font-black px-1.5 py-0.5 rounded bg-slate-900 border border-slate-700 text-emerald-300 tracking-wider" x-text="s.kode"></span>
                                                    <template x-if="getReklas108ItemMeta(s).kibTag">
                                                        <span class="text-[9px] font-extrabold px-1.5 py-0.5 rounded uppercase tracking-wider border"
                                                              :class="getReklas108ItemMeta(s).badgeClass"
                                                              x-text="getReklas108ItemMeta(s).kibTag"></span>
                                                    </template>
                                                </div>
                                                <h4 class="text-xs font-bold text-white group-hover:text-emerald-300 transition-colors leading-snug break-words" x-text="s.nama"></h4>
                                            </div>
                                            <button type="button" 
                                                    class="shrink-0 mt-0.5 px-2.5 py-1 rounded-lg text-[10.5px] font-bold whitespace-nowrap transition-all"
                                                    :class="s.kode === reklasSubRincianKode ? 'bg-emerald-500 text-slate-950 shadow-xs font-extrabold' : 'bg-emerald-500/20 text-emerald-300 border border-emerald-500/40 group-hover:bg-emerald-500 group-hover:text-slate-950'">
                                                <span x-text="s.kode === reklasSubRincianKode ? '✓ Terpilih' : 'Pilih →'"></span>
                                            </button>
                                        </div>
                                    </template>
                                    <template x-if="isReklasSubRincianOpen && filteredReklasSubRincian108.length === 0">
                                        <div class="p-3 text-center text-xs text-slate-400 italic">
                                            Tidak ada sub rincian 108 yang cocok.
                                        </div>
                                    </template>
                                </div>
                            </div>

                            <!-- Tingkat 3: Sub-Sub Rincian Objek PMDN 108 (Identitas Barang / Kode 108) -->
                            <div class="space-y-1.5 relative" @click.away="isReklasSubSubRincianOpen = false">
                                <div class="flex items-center justify-between gap-2">
                                    <label class="text-slate-300 font-bold text-xs uppercase tracking-wider flex items-center gap-1.5 min-w-0">
                                        <span class="w-4 h-4 rounded-full bg-purple-500/20 text-purple-300 border border-purple-500/40 text-[9px] font-black flex items-center justify-center shrink-0">3</span>
                                        <span class="truncate">🔖 Identitas Barang (Sub-Sub 108):</span>
                                    </label>
                                    <div class="shrink-0 flex items-center gap-1.5 ml-auto">
                                        <button type="button" 
                                                x-show="reklasSubSubRincianKode" 
                                                @click="clearReklasSubSubRincian()" 
                                                class="px-2 py-0.5 rounded-md text-[10.5px] font-bold text-amber-300 bg-amber-500/10 hover:bg-amber-500/20 border border-amber-500/30 transition-all inline-flex items-center gap-1 cursor-pointer whitespace-nowrap active:scale-95 shadow-xs">
                                            <span>🗑️</span>
                                            <span>Kosongkan</span>
                                        </button>
                                        <button type="button" 
                                                x-show="reklasSubSubRincianKode && !isReklasSubSubRincianOpen" 
                                                @click="isReklasSubSubRincianOpen = true; searchReklasSubSubRincian = ''" 
                                                class="px-2 py-0.5 rounded-md text-[10.5px] font-bold text-purple-300 bg-purple-500/10 hover:bg-purple-500/20 border border-purple-500/30 transition-all inline-flex items-center gap-1 cursor-pointer whitespace-nowrap active:scale-95 shadow-xs">
                                            <span>✕</span>
                                            <span>Ganti</span>
                                        </button>
                                    </div>
                                </div>

                                <!-- State 1: Terpilih (Selected Card - Bebas Truncate, Terlihat Jelas & Lengkap) -->
                                <div x-show="reklasSubSubRincianKode && !isReklasSubSubRincianOpen"
                                     @click="isReklasSubSubRincianOpen = true; searchReklasSubSubRincian = ''"
                                     class="w-full bg-slate-950/80 hover:bg-slate-900 border border-purple-500/50 hover:border-purple-400 rounded-xl p-2.5 transition-all shadow-md flex items-center justify-between gap-3 group cursor-pointer">
                                    <div class="min-w-0 flex-1 space-y-1">
                                        <div class="flex items-center flex-wrap gap-1.5">
                                            <span class="font-mono text-[10.5px] font-black px-2 py-0.5 rounded-md bg-purple-500/20 text-purple-200 border border-purple-500/40 tracking-wider" x-text="reklasSubSubRincianKode"></span>
                                            <template x-if="getReklas108ItemMeta({kode: reklasSubSubRincianKode, nama: reklasSubSubRincianNama}).kibTag">
                                                <span class="text-[9px] font-extrabold px-1.5 py-0.5 rounded uppercase tracking-wider border"
                                                      :class="getReklas108ItemMeta({kode: reklasSubSubRincianKode, nama: reklasSubSubRincianNama}).badgeClass"
                                                      x-text="getReklas108ItemMeta({kode: reklasSubSubRincianKode, nama: reklasSubSubRincianNama}).kibTag"></span>
                                            </template>
                                            <template x-if="getReklas108ItemMeta({kode: reklasSubSubRincianKode, nama: reklasSubSubRincianNama}).isOriginMatch">
                                                <span class="text-[9px] font-bold px-1.5 py-0.5 rounded bg-emerald-500/20 text-emerald-300 border border-emerald-500/40 inline-flex items-center gap-1">
                                                    <span>★</span> Sesuai Asal (<span x-text="selectedAstapReklas?.category || 'KIB'"></span>)
                                                </span>
                                            </template>
                                        </div>
                                        <p class="text-xs font-bold text-white group-hover:text-purple-200 leading-snug break-words" x-text="reklasSubSubRincianNama"></p>
                                    </div>
                                    <div class="shrink-0 flex items-center gap-1.5">
                                        <span class="text-[10px] font-bold text-purple-300 bg-purple-500/10 px-2 py-1 rounded-lg border border-purple-500/30 group-hover:bg-purple-500 group-hover:text-slate-950 transition-all flex items-center gap-1">
                                            <span>✏️ Ganti</span>
                                        </span>
                                    </div>
                                </div>

                                <!-- State 2: Input Pencarian (Muncul saat dropdown dibuka atau belum ada pilihan) -->
                                <div x-show="!reklasSubSubRincianKode || isReklasSubSubRincianOpen" class="relative">
                                    <input type="text" 
                                           x-model="searchReklasSubSubRincian"
                                           @focus="isReklasSubSubRincianOpen = true"
                                           :placeholder="reklasSubSubRincianKode ? 'Ketik nama / kode untuk ganti pilihan...' : 'Ketik nama / kode barang untuk mencari spesifik...'" 
                                           class="w-full bg-slate-900 border border-slate-700 text-white rounded-xl px-3.5 py-2.5 pl-9 pr-9 text-xs font-bold transition-all shadow-inner focus:border-purple-400 focus:ring-1 focus:ring-purple-400/30">
                                    <svg class="w-4 h-4 absolute left-3 top-3 transition-colors text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>

                                    <!-- Quick clear reset icon inside input -->
                                    <button type="button" 
                                            x-show="searchReklasSubSubRincian || (reklasSubSubRincianKode && isReklasSubSubRincianOpen)" 
                                            @click.stop="if (searchReklasSubSubRincian) { searchReklasSubSubRincian = ''; } else { isReklasSubSubRincianOpen = false; }" 
                                            title="Hapus / Tutup Pencarian"
                                            class="absolute right-2.5 top-1/2 -translate-y-1/2 w-5 h-5 rounded-full flex items-center justify-center text-slate-400 hover:text-rose-400 hover:bg-slate-800 transition-all cursor-pointer">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                                    </button>
                                </div>

                                <!-- Dropdown List Sub-Sub Rincian -->
                                <div x-show="isReklasSubSubRincianOpen" x-transition x-cloak style="max-height: 240px !important; overflow-y: auto !important;" class="absolute z-30 mt-1.5 w-full space-y-1.5 custom-scrollbar p-2 bg-slate-900/95 border border-purple-500/50 rounded-xl shadow-2xl backdrop-blur-xl">
                                    <template x-for="item in filteredReklasSubSubRincian108" :key="item.kode">
                                        <div @click="selectReklasSubSubRincian(item)"
                                             class="p-2.5 rounded-xl bg-slate-950 border transition-all flex items-start justify-between gap-3 group cursor-pointer"
                                             :class="item.kode === reklasSubSubRincianKode ? 'border-purple-500 bg-purple-950/40 shadow-md ring-1 ring-purple-500/40' : 'border-slate-800 hover:border-purple-500/50 hover:bg-slate-900/90'">
                                            <div class="min-w-0 flex-1 space-y-1">
                                                <div class="flex items-center flex-wrap gap-1.5">
                                                    <span class="font-mono text-[10px] font-black px-1.5 py-0.5 rounded bg-slate-900 border border-slate-700 text-purple-300 tracking-wider" x-text="item.kode"></span>
                                                    <template x-if="getReklas108ItemMeta(item).kibTag">
                                                        <span class="text-[9px] font-extrabold px-1.5 py-0.5 rounded uppercase tracking-wider border"
                                                              :class="getReklas108ItemMeta(item).badgeClass"
                                                              x-text="getReklas108ItemMeta(item).kibTag"></span>
                                                    </template>
                                                    <template x-if="getReklas108ItemMeta(item).isOriginMatch">
                                                        <span class="text-[9px] font-bold px-1.5 py-0.5 rounded bg-emerald-500/20 text-emerald-300 border border-emerald-500/40 inline-flex items-center gap-1">
                                                            <span>★</span> Sesuai Asal (<span x-text="selectedAstapReklas?.category || 'KIB'"></span>)
                                                        </span>
                                                    </template>
                                                </div>
                                                <h4 class="text-xs font-bold text-white group-hover:text-purple-200 transition-colors leading-snug break-words" x-text="item.nama"></h4>
                                            </div>
                                            <button type="button" 
                                                    class="shrink-0 mt-0.5 px-2.5 py-1 rounded-lg text-[10.5px] font-bold whitespace-nowrap transition-all"
                                                    :class="item.kode === reklasSubSubRincianKode ? 'bg-purple-500 text-slate-950 shadow-xs font-extrabold' : 'bg-purple-500/20 text-purple-300 border border-purple-500/40 group-hover:bg-purple-500 group-hover:text-slate-950'">
                                                <span x-text="item.kode === reklasSubSubRincianKode ? '✓ Terpilih' : 'Pilih →'"></span>
                                            </button>
                                        </div>
                                    </template>
                                    <template x-if="isReklasSubSubRincianOpen && filteredReklasSubSubRincian108.length === 0">
                                        <div class="p-3 text-center text-xs text-slate-400 italic">
                                            Tidak ada nama barang 108 yang cocok.
                                        </div>
                                    </template>
                                </div>
                            </div>

                            <!-- Placeholder Petunjuk: Tampil jika langkah 1, 2, atau 3 belum lengkap -->
                            <div x-show="!reklasTujuanKib || !reklasSubRincianKode || !reklasSubSubRincianKode" 
                                 x-transition.duration.250ms
                                 class="p-4 rounded-2xl bg-slate-950/70 border border-dashed border-slate-800 space-y-3 shadow-inner">
                                <div class="flex items-center justify-between">
                                    <div class="flex items-center gap-2 text-slate-300 text-xs font-bold">
                                        <span class="w-2 h-2 rounded-full bg-amber-400 animate-pulse"></span>
                                        <span>Lengkapi Rekening Akun 108 Terlebih Dahulu</span>
                                    </div>
                                    <span class="text-[10px] text-amber-300/80 bg-amber-500/10 px-2 py-0.5 rounded-md border border-amber-500/20 font-mono">
                                        Langkah 1, 2 &amp; 3 Wajib
                                    </span>
                                </div>
                                <p class="text-[11px] text-slate-400 leading-relaxed">
                                    Formulir spesifikasi fisik baru akan otomatis terbuka setelah Anda menyelesaikan 3 tahapan rekening kodefikasi di atas:
                                </p>
                                <div class="grid grid-cols-1 sm:grid-cols-3 gap-2 text-[10.5px]">
                                    <div class="flex items-center gap-2 px-3 py-2 rounded-xl border transition-all"
                                         :class="reklasTujuanKib ? 'bg-blue-500/15 border-blue-500/40 text-blue-300' : 'bg-slate-900 border-slate-800 text-slate-500'">
                                        <span class="font-bold text-xs" x-text="reklasTujuanKib ? '✓' : '1.'"></span>
                                        <span class="font-bold truncate" x-text="reklasTujuanKib ? ('1. ' + reklasTujuanKib) : '1. Pilih KIB Tujuan'"></span>
                                    </div>
                                    <div class="flex items-center gap-2 px-3 py-2 rounded-xl border transition-all"
                                         :class="reklasSubRincianKode ? 'bg-emerald-500/15 border-emerald-500/40 text-emerald-300' : 'bg-slate-900 border-slate-800 text-slate-500'">
                                        <span class="font-bold text-xs" x-text="reklasSubRincianKode ? '✓' : '2.'"></span>
                                        <span class="font-bold truncate" x-text="reklasSubRincianKode ? ('2. ' + reklasSubRincianKode) : '2. Sub-Rincian 108'"></span>
                                    </div>
                                    <div class="flex items-center gap-2 px-3 py-2 rounded-xl border transition-all"
                                         :class="reklasSubSubRincianKode ? 'bg-purple-500/15 border-purple-500/40 text-purple-300' : 'bg-slate-900 border-slate-800 text-slate-500'">
                                        <span class="font-bold text-xs" x-text="reklasSubSubRincianKode ? '✓' : '3.'"></span>
                                        <span class="font-bold truncate" x-text="reklasSubSubRincianKode ? ('3. ' + (reklasSubSubRincianNama || reklasSubSubRincianKode)) : '3. Identitas 108'"></span>
                                    </div>
                                </div>
                            </div>

                            <!-- Bagian Kemitraan: Dokumen Kerja Sama & Rekanan Mitra (Akun 1.5.2) - Non Multi-Choice -->
                            <div x-show="reklasTujuanKib === 'KEMITRAAN' && reklasSubRincianKode && reklasSubSubRincianKode" x-transition.duration.300ms class="p-4 rounded-2xl bg-slate-900 border border-cyan-500/30 space-y-3.5 shadow-lg">
                                <div class="flex items-center justify-between border-b border-slate-800 pb-2.5">
                                    <div class="flex items-center space-x-2">
                                        <span class="w-5 h-5 rounded-full bg-cyan-500/20 text-cyan-300 border border-cyan-500/40 text-[10px] font-black flex items-center justify-center shrink-0">4</span>
                                        <span class="text-xs font-bold text-white uppercase tracking-wider">
                                            🤝 Dokumen Kerja Sama &amp; Rekanan Mitra (Akun 1.5.2):
                                        </span>
                                    </div>
                                    <div class="text-[10px] text-cyan-300 font-mono bg-cyan-500/10 px-2.5 py-1 rounded-lg border border-cyan-500/25 flex items-center gap-1.5 shrink-0">
                                        <span>Wujud Fisik:</span>
                                        <strong class="text-white font-extrabold uppercase" x-text="getReklasKemitraanPhysicalType() === 'tanah' ? '🌾 Tanah (KIB A)' : (getReklasKemitraanPhysicalType() === 'mesin' ? '⚙️ Mesin (KIB B)' : (getReklasKemitraanPhysicalType() === 'gedung' ? '🏢 Gedung (KIB C)' : (getReklasKemitraanPhysicalType() === 'jaringan' ? '🛣️ Jaringan (KIB D)' : '📚 Aset Tetap Lain (KIB E)')))"></strong>
                                    </div>
                                </div>

                                <div class="p-2.5 rounded-xl bg-cyan-950/20 border border-cyan-500/20 text-[11px] text-cyan-200/90 leading-relaxed flex items-center gap-2">
                                    <span>💡</span>
                                    <span>Data perjanjian kerja sama (PKS/MoU) dan pihak ketiga rekanan bersifat <strong>tunggal (single contract)</strong> untuk seluruh objek aset yang dimanfaatkan bersama mitra.</span>
                                </div>

                                <!-- 1. Nama Perusahaan Mitra / Rekanan Pihak Ketiga -->
                                <div class="relative" @click.away="isReklasMitraDropdownOpen = false">
                                    <div class="flex items-center justify-between mb-1">
                                        <label class="block text-[10px] font-bold text-slate-300 uppercase tracking-wider">
                                            Nama Perusahaan Mitra / Rekanan: <span class="text-rose-400">*</span>
                                        </label>
                                        <div class="flex items-center gap-1.5">
                                            <template x-if="reklasSpekBaru.kemitraan_mitra && filteredReklasMitraList.length === 0">
                                                <span class="text-[9.5px] text-emerald-400 font-mono font-bold flex items-center gap-1 bg-emerald-500/10 px-2 py-0.5 rounded-md border border-emerald-500/20">
                                                    <span>➕</span>
                                                    <span>Mitra Baru</span>
                                                </span>
                                            </template>
                                            <template x-if="masterMitraList && masterMitraList.length > 0">
                                                <span class="text-[9.5px] text-cyan-400 font-mono font-normal flex items-center gap-1 bg-cyan-500/10 px-2 py-0.5 rounded-md border border-cyan-500/20">
                                                    <span>⚡</span>
                                                    <span>Riwayat Tersimpan</span>
                                                </span>
                                            </template>
                                        </div>
                                    </div>

                                    <!-- Input Box dengan Ikon dan Tombol Clear -->
                                    <div class="relative">
                                        <input type="text" 
                                            x-model="reklasSpekBaru.kemitraan_mitra"
                                            @focus="isReklasMitraDropdownOpen = true"
                                            @input="isReklasMitraDropdownOpen = true; onReklasMitraInput($event.target.value)"
                                            @change="onReklasMitraInput($event.target.value)"
                                            @keydown.escape="isReklasMitraDropdownOpen = false"
                                            @keydown.enter.prevent="isReklasMitraDropdownOpen = false"
                                            autocomplete="off"
                                            placeholder="Ketik atau pilih mitra rekanan (contoh: PT. Kimia Farma, PT. Roche...)"
                                            class="w-full bg-slate-950 border border-slate-700 focus:border-cyan-400 rounded-xl px-3.5 py-2.5 pl-9 pr-9 text-xs text-white placeholder-slate-500 focus:outline-none font-bold shadow-inner transition-all">

                                        <!-- Ikon Mitra Perusahaan -->
                                        <svg class="w-4 h-4 text-cyan-400 absolute left-3 top-3 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                                        </svg>

                                        <!-- Tombol Kosongkan Input (Clear Button) -->
                                        <button type="button" 
                                            x-show="reklasSpekBaru.kemitraan_mitra"
                                            @click="reklasSpekBaru.kemitraan_mitra = ''; isReklasMitraDropdownOpen = true" 
                                            title="Kosongkan nama mitra"
                                            style="position: absolute; right: 10px; top: 50%; transform: translateY(-50%); width: 20px; height: 20px; display: flex; align-items: center; justify-content: center; cursor: pointer; z-index: 10;"
                                            class="rounded-md bg-slate-800 hover:bg-rose-500/20 text-slate-400 hover:text-rose-300 text-xs transition-colors">
                                            ✕
                                        </button>
                                    </div>

                                    <!-- Floating Dropdown Saran / Filter Mitra (Hanya Tampil Jika Ada Saran yang Cocok) -->
                                    <div x-show="isReklasMitraDropdownOpen && filteredReklasMitraList.length > 0" 
                                        x-cloak
                                        x-transition:enter="transition ease-out duration-100"
                                        x-transition:enter-start="opacity-0 translate-y-1"
                                        x-transition:enter-end="opacity-100 translate-y-0"
                                        x-transition:leave="transition ease-in duration-75"
                                        x-transition:leave-start="opacity-100 translate-y-0"
                                        x-transition:leave-end="opacity-0 translate-y-1"
                                        style="max-height: 220px !important; overflow-y: auto !important;"
                                        class="absolute z-50 mt-1.5 w-full bg-slate-900 border border-cyan-500/40 rounded-2xl shadow-2xl overflow-hidden divide-y divide-slate-800 custom-scrollbar backdrop-blur-xl">
                                        
                                        <div class="px-3.5 py-1.5 bg-slate-950/90 text-[10px] font-bold text-cyan-400 uppercase tracking-wider flex items-center justify-between border-b border-slate-800">
                                            <span>Pilih Riwayat / Ketik Mitra Baru</span>
                                            <span class="font-mono text-slate-400" x-text="filteredReklasMitraList.length + ' saran'"></span>
                                        </div>

                                        <template x-for="(mitra, mIdx) in filteredReklasMitraList" :key="mIdx">
                                            <div @click="selectReklasMitra(mitra)"
                                                 class="px-3.5 py-2 hover:bg-cyan-500/15 cursor-pointer transition-colors group flex items-center justify-between gap-3 text-left"
                                                 :class="reklasSpekBaru.kemitraan_mitra === (mitra.nama || mitra) ? 'bg-cyan-500/20 text-cyan-200' : 'text-slate-200'">
                                                <div class="flex items-center gap-2.5 min-w-0">
                                                    <span class="text-xs text-cyan-400/80">🤝</span>
                                                    <div class="min-w-0">
                                                        <span class="text-xs font-bold group-hover:text-cyan-300 truncate block" x-text="mitra.nama || mitra"></span>
                                                        <template x-if="mitra.pimpinan || mitra.alamat">
                                                            <span class="text-[10px] text-slate-400 truncate block font-normal mt-0.5" x-text="(mitra.pimpinan ? 'Pimpinan: ' + mitra.pimpinan : '') + (mitra.pimpinan && mitra.alamat ? ' • ' : '') + (mitra.alamat ? 'Alamat: ' + mitra.alamat : '')"></span>
                                                        </template>
                                                    </div>
                                                </div>
                                                <span class="text-[9px] px-2 py-0.5 rounded bg-cyan-500/10 text-cyan-300 border border-cyan-500/25 font-bold shrink-0 group-hover:bg-cyan-500/25">
                                                    Pilih &amp; Auto-fill ↵
                                                </span>
                                            </div>
                                        </template>
                                    </div>
                                </div>

                                <!-- 2. Pejabat Mitra & Alamat Domisili -->
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                    <div>
                                        <label class="block text-[10px] font-bold text-slate-300 uppercase tracking-wider mb-1">
                                            Pejabat Mitra / Direktur Rekanan: <span class="text-rose-400">*</span>
                                        </label>
                                        <input type="text" x-model="reklasSpekBaru.kemitraan_pimpinan"
                                            placeholder="Nama Direktur / Penanggung Jawab Rekanan"
                                            class="w-full bg-slate-950 border border-slate-700 focus:border-cyan-400 rounded-xl px-3 py-2 text-xs text-white focus:outline-none placeholder-slate-500 shadow-inner">
                                    </div>
                                    <div>
                                        <label class="block text-[10px] font-bold text-slate-300 uppercase tracking-wider mb-1">
                                            Alamat Kantor Domisili Mitra:
                                        </label>
                                        <input type="text" x-model="reklasSpekBaru.kemitraan_alamat"
                                            placeholder="Alamat kantor / domisili rekanan mitra"
                                            class="w-full bg-slate-950 border border-slate-700 focus:border-cyan-400 rounded-xl px-3 py-2 text-xs text-white focus:outline-none placeholder-slate-500 shadow-inner">
                                    </div>
                                </div>

                                <!-- 3. Skema Pemanfaatan Kemitraan (Otomatis Terkunci dari Rekening 108) -->
                                <div>
                                    <div class="flex items-center justify-between gap-2 mb-1.5">
                                        <label class="block text-[10px] font-bold text-slate-300 uppercase tracking-wider">
                                            Bentuk Skema Pemanfaatan (Permendagri 108): <span class="text-rose-400">*</span>
                                        </label>
                                        <span class="text-[9.5px] font-mono font-bold flex items-center gap-1 text-cyan-400 bg-cyan-500/10 border border-cyan-500/25 px-2 py-0.5 rounded-md">
                                            <span>🔒</span>
                                            <span>Otomatis Sesuai Akun 108</span>
                                        </span>
                                    </div>
                                    <input type="hidden" x-model="reklasSpekBaru.kemitraan_skema">
                                    <div class="w-full bg-slate-950/90 border border-cyan-500/30 rounded-xl p-2.5 flex items-center justify-between gap-3 shadow-inner">
                                        <div class="flex items-center gap-2.5 min-w-0">
                                            <div class="w-8 h-8 rounded-lg bg-cyan-500/15 border border-cyan-500/30 flex items-center justify-center text-sm shrink-0"
                                                 x-text="reklasSpekBaru.kemitraan_skema === 'Sewa' ? '💰' : (reklasSpekBaru.kemitraan_skema === 'BGS/BSG' ? '🏗️' : (reklasSpekBaru.kemitraan_skema === 'KSPI' ? '⚡' : '🤝'))">
                                            </div>
                                            <div class="min-w-0">
                                                <div class="text-xs font-extrabold text-white truncate" 
                                                     x-text="reklasSpekBaru.kemitraan_skema || 'Sewa'"></div>
                                                <div class="text-[10px] text-cyan-300/80 font-mono truncate"
                                                     x-text="reklasSpekBaru.kemitraan_skema === 'Sewa' ? 'Akun 1.5.2.01.01.01 — Sewa BMD' : (reklasSpekBaru.kemitraan_skema === 'BGS/BSG' ? 'Akun 1.5.2.01.01.03 — Bangun Guna Serah / BSG' : (reklasSpekBaru.kemitraan_skema === 'KSPI' ? 'Akun 1.5.2.01.01.04 — KSPI' : 'Akun 1.5.2.01.01.02 — Kerja Sama Pemanfaatan (KP)'))">
                                                </div>
                                            </div>
                                        </div>
                                        <span class="shrink-0 text-[10px] font-bold text-slate-400 bg-slate-900 border border-slate-800 px-2.5 py-1 rounded-lg flex items-center gap-1">
                                            <span>✓</span>
                                            <span>Terpilih di Atas</span>
                                        </span>
                                    </div>
                                    <p class="text-[9.5px] text-slate-500 mt-1">
                                        Skema pemanfaatan otomatis disinkronkan dan terkunci dari Sub-Rincian Rekening 108 yang Anda pilih pada langkah di atas.
                                    </p>
                                </div>

                                <!-- 4. Nomor PKS & Tanggal PKS -->
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                    <div>
                                        <label class="block text-[10px] font-bold text-slate-300 uppercase tracking-wider mb-1">
                                            Nomor Dokumen Perjanjian (PKS / MoU): <span class="text-rose-400">*</span>
                                        </label>
                                        <input type="text" x-model="reklasSpekBaru.kemitraan_perjanjian_no"
                                            placeholder="Contoh: 000.2.3.2/PKS-KSO/430.10.7/2026"
                                            class="w-full bg-slate-950 border border-slate-700 focus:border-cyan-400 rounded-xl px-3 py-2 text-xs font-mono text-white focus:outline-none shadow-inner">
                                    </div>
                                    <div>
                                        <label class="block text-[10px] font-bold text-slate-300 uppercase tracking-wider mb-1">
                                            Tanggal Penandatanganan PKS: <span class="text-rose-400">*</span>
                                        </label>
                                        <input type="date" x-model="reklasSpekBaru.kemitraan_tanggal_pks"
                                            class="w-full bg-slate-950 border border-slate-700 focus:border-cyan-400 rounded-xl px-3 py-2 text-xs text-white focus:outline-none shadow-inner">
                                    </div>
                                </div>

                                <!-- 5. Masa Berlaku Kerjasama (Tanggal Mulai & Tanggal Selesai) -->
                                <div class="p-3.5 rounded-2xl bg-slate-950 border border-slate-800/90 space-y-2.5">
                                    <div class="flex items-center justify-between">
                                        <span class="text-[11px] font-bold text-cyan-300 flex items-center gap-1.5">
                                            <span>🗓️</span>
                                            <span>Masa Berlaku Kerja Sama (Konsesi Pemanfaatan)</span>
                                        </span>
                                    </div>
                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                        <div>
                                            <label class="block text-[10px] font-semibold text-slate-400 mb-1">
                                                Tanggal Mulai Berlaku: <span class="text-rose-400">*</span>
                                            </label>
                                            <input type="date" x-model="reklasSpekBaru.kemitraan_tanggal_mulai"
                                                @input="onReklasKemitraanTanggalMulaiChange()"
                                                @change="onReklasKemitraanTanggalMulaiChange()"
                                                class="w-full bg-slate-900 border border-slate-700 focus:border-cyan-400 rounded-xl px-3 py-2 text-xs text-white focus:outline-none">
                                        </div>
                                        <div>
                                            <label class="block text-[10px] font-semibold text-slate-400 mb-1">
                                                Tanggal Berakhir (Konsesi Selesai): <span class="text-rose-400">*</span>
                                            </label>
                                            <input type="date" x-model="reklasSpekBaru.kemitraan_tanggal_selesai"
                                                :min="reklasSpekBaru.kemitraan_tanggal_mulai"
                                                @input="calcReklasKemitraanDurasi()"
                                                @change="calcReklasKemitraanDurasi()"
                                                class="w-full bg-slate-900 border border-slate-700 focus:border-cyan-400 rounded-xl px-3 py-2 text-xs text-white focus:outline-none">
                                        </div>
                                    </div>
                                    <div>
                                        <div class="flex items-center justify-between mb-1">
                                            <label class="text-[10px] font-semibold text-slate-400">
                                                Estimasi Jangka Waktu / Durasi:
                                            </label>
                                            <span class="text-[9.5px] text-cyan-400 font-mono">⚡ Ketik 2 Tahun dkk, tanggal berakhir otomatis menyesuaikan</span>
                                        </div>
                                        <input type="text" x-model="reklasSpekBaru.kemitraan_jangka_waktu"
                                            @input="onReklasKemitraanDurasiInput()"
                                            @change="onReklasKemitraanDurasiInput()"
                                            placeholder="Contoh: 2 Tahun / 6 Bulan / 90 Hari"
                                            class="w-full bg-slate-900 border border-slate-700 focus:border-cyan-400 rounded-xl px-3 py-2 text-xs text-white focus:outline-none font-medium">
                                        <!-- Shortcut Preset Buttons -->
                                        <div class="flex flex-wrap items-center gap-1.5 mt-2">
                                            <span class="text-[9.5px] text-slate-500 font-medium mr-0.5">⚡ Pilihan Cepat:</span>
                                            <button type="button" @click="setReklasKemitraanDurasiQuick(6, 'bulan')"
                                                class="px-2 py-0.5 rounded-lg bg-slate-900 hover:bg-cyan-500/20 text-slate-300 hover:text-cyan-300 border border-slate-700/80 hover:border-cyan-500/40 text-[10px] font-semibold transition-all cursor-pointer active:scale-95">
                                                +6 Bulan
                                            </button>
                                            <button type="button" @click="setReklasKemitraanDurasiQuick(1, 'tahun')"
                                                class="px-2 py-0.5 rounded-lg bg-slate-900 hover:bg-cyan-500/20 text-slate-300 hover:text-cyan-300 border border-slate-700/80 hover:border-cyan-500/40 text-[10px] font-semibold transition-all cursor-pointer active:scale-95">
                                                +1 Tahun
                                            </button>
                                            <button type="button" @click="setReklasKemitraanDurasiQuick(2, 'tahun')"
                                                class="px-2 py-0.5 rounded-lg bg-slate-900 hover:bg-cyan-500/20 text-slate-300 hover:text-cyan-300 border border-slate-700/80 hover:border-cyan-500/40 text-[10px] font-semibold transition-all cursor-pointer active:scale-95">
                                                +2 Tahun
                                            </button>
                                            <button type="button" @click="setReklasKemitraanDurasiQuick(3, 'tahun')"
                                                class="px-2 py-0.5 rounded-lg bg-slate-900 hover:bg-cyan-500/20 text-slate-300 hover:text-cyan-300 border border-slate-700/80 hover:border-cyan-500/40 text-[10px] font-semibold transition-all cursor-pointer active:scale-95">
                                                +3 Tahun
                                            </button>
                                            <button type="button" @click="setReklasKemitraanDurasiQuick(5, 'tahun')"
                                                class="px-2 py-0.5 rounded-lg bg-slate-900 hover:bg-cyan-500/20 text-slate-300 hover:text-cyan-300 border border-slate-700/80 hover:border-cyan-500/40 text-[10px] font-semibold transition-all cursor-pointer active:scale-95">
                                                +5 Tahun
                                            </button>
                                        </div>
                                    </div>
                                </div>

                                <!-- 6. Tarif / Nilai Finansial Sewa & Kontribusi Pemanfaatan -->
                                <div class="p-3.5 rounded-2xl bg-gradient-to-br from-slate-950 via-slate-900 to-slate-950 border border-cyan-500/30 space-y-3 shadow-md">
                                    <div class="flex items-center justify-between border-b border-slate-800 pb-2">
                                        <span class="text-[11px] font-bold text-cyan-300 flex items-center gap-1.5">
                                            <span x-text="reklasSpekBaru.kemitraan_skema === 'Sewa' ? '💰' : '🤝'"></span>
                                            <span x-text="reklasSpekBaru.kemitraan_skema === 'Sewa' ? 'Tarif / Nilai Harga Sewa Pemanfaatan BMD' : 'Nilai Kontribusi / Kerja Sama Pemanfaatan'"></span>
                                        </span>
                                        <span class="text-[9.5px] font-mono px-2 py-0.5 rounded-md bg-cyan-500/10 text-cyan-300 border border-cyan-500/20"
                                              x-text="reklasSpekBaru.kemitraan_skema === 'Sewa' ? 'Pendapatan Sewa BMD' : 'Bagi Hasil / Kontribusi'"></span>
                                    </div>

                                    <!-- KONDISI A: JIKA SKEMA SEWA (S) -->
                                    <div x-show="reklasSpekBaru.kemitraan_skema === 'Sewa'" class="space-y-3">
                                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                            <div>
                                                <label class="block text-[10px] font-semibold text-slate-300 mb-1">
                                                    Harga / Tarif Sewa (Rp): <span class="text-rose-400">*</span>
                                                </label>
                                                <div class="relative">
                                                    <span class="absolute left-3 top-2 text-xs font-bold text-cyan-400">Rp</span>
                                                    <input type="number" min="0" step="1000" x-model="reklasSpekBaru.kemitraan_harga_sewa"
                                                        placeholder="Contoh: 50000000"
                                                        class="w-full bg-slate-950 border border-slate-700 focus:border-cyan-400 rounded-xl pl-9 pr-3 py-2 text-xs font-mono font-bold text-white focus:outline-none shadow-inner">
                                                </div>
                                                <template x-if="reklasSpekBaru.kemitraan_harga_sewa > 0">
                                                    <p class="text-[10px] text-cyan-400 font-mono font-semibold mt-1"
                                                       x-text="'Terbaca: Rp ' + Number(reklasSpekBaru.kemitraan_harga_sewa).toLocaleString('id-ID')"></p>
                                                </template>
                                            </div>
                                            <div>
                                                <label class="block text-[10px] font-semibold text-slate-300 mb-1">
                                                    Periode / Satuan Waktu Sewa: <span class="text-rose-400">*</span>
                                                </label>
                                                <select x-model="reklasSpekBaru.kemitraan_periode_sewa"
                                                    class="w-full bg-slate-950 border border-slate-700 focus:border-cyan-400 rounded-xl px-3 py-2 text-xs text-white focus:outline-none font-semibold">
                                                    <option value="Per Tahun">Per Tahun (Tahunan)</option>
                                                    <option value="Per Bulan">Per Bulan (Bulanan)</option>
                                                    <option value="Total Selama Kontrak">Total Selama Masa Kontrak</option>
                                                </select>
                                                <p class="text-[9.5px] text-slate-500 mt-1">Dasar perhitungan tagihan penerimaan sewa daerah.</p>
                                            </div>
                                        </div>

                                        <!-- Highlight Estimasi Total Penerimaan Kontrak Sewa -->
                                        <template x-if="getReklasEstimasiTotalSewa() > 0">
                                            <div class="p-2.5 rounded-xl bg-emerald-500/10 border border-emerald-500/25 flex items-center justify-between text-xs">
                                                <div class="flex items-center gap-2">
                                                    <span class="text-base">📈</span>
                                                    <div>
                                                        <span class="text-[10px] text-emerald-300 font-bold uppercase tracking-wider block">Estimasi Total Kontrak Sewa:</span>
                                                        <span class="text-slate-400 text-[10px]" x-text="'Durasi: ' + (reklasSpekBaru.kemitraan_jangka_waktu || '-') + ' • Tarif ' + (reklasSpekBaru.kemitraan_periode_sewa || 'Per Tahun')"></span>
                                                    </div>
                                                </div>
                                                <span class="font-mono font-extrabold text-sm text-emerald-300"
                                                      x-text="'Rp ' + Number(getReklasEstimasiTotalSewa()).toLocaleString('id-ID')"></span>
                                            </div>
                                        </template>
                                    </div>

                                    <!-- KONDISI B: JIKA SKEMA NON-SEWA (KP, BGS/BSG, KSPI) -->
                                    <div x-show="reklasSpekBaru.kemitraan_skema !== 'Sewa'" class="space-y-3">
                                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                            <div>
                                                <label class="block text-[10px] font-semibold text-slate-300 mb-1">
                                                    Nilai Kontribusi Tetap / Bagi Hasil (Rp):
                                                </label>
                                                <div class="relative">
                                                    <span class="absolute left-3 top-2 text-xs font-bold text-cyan-400">Rp</span>
                                                    <input type="number" min="0" step="1000" x-model="reklasSpekBaru.kemitraan_nilai_kontribusi"
                                                        placeholder="Contoh: 75000000"
                                                        class="w-full bg-slate-950 border border-slate-700 focus:border-cyan-400 rounded-xl pl-9 pr-3 py-2 text-xs font-mono font-bold text-white focus:outline-none shadow-inner">
                                                </div>
                                                <template x-if="reklasSpekBaru.kemitraan_nilai_kontribusi > 0">
                                                    <p class="text-[10px] text-cyan-400 font-mono font-semibold mt-1"
                                                       x-text="'Terbaca: Rp ' + Number(reklasSpekBaru.kemitraan_nilai_kontribusi).toLocaleString('id-ID')"></p>
                                                </template>
                                            </div>
                                            <div>
                                                <label class="block text-[10px] font-semibold text-slate-300 mb-1">
                                                    Keterangan Pola Pembagian / Kontribusi:
                                                </label>
                                                <input type="text" x-model="reklasSpekBaru.kemitraan_keterangan_kontribusi"
                                                    placeholder="Contoh: Kontribusi tetap per tahun + 15% laba operasional"
                                                    class="w-full bg-slate-950 border border-slate-700 focus:border-cyan-400 rounded-xl px-3 py-2 text-xs text-white focus:outline-none shadow-inner">
                                            </div>
                                        </div>
                                    </div>

                                    <div class="text-[9.5px] text-slate-400 bg-slate-950/60 p-2 rounded-lg border border-slate-800 flex items-center gap-1.5">
                                        <span>ℹ️</span>
                                        <span><strong>Catatan:</strong> Nilai buku aset BMD (tanah/gedung) yang direklasifikasi tetap dicatat terpisah sebesar nilai perolehan/revaluasinya. Nilai di atas adalah nilai kontrak finansial pemanfaatan.</span>
                                    </div>
                                </div>
                            </div>

                            <!-- Tingkat 4 (atau 5 jika Kemitraan): Penyesuaian Spesifikasi Fisik Baru Sesuai KIB Tujuan -->
                            <div x-show="reklasTujuanKib && reklasSubRincianKode && reklasSubSubRincianKode" x-transition.duration.300ms class="p-4 rounded-2xl bg-slate-900 border border-cyan-500/30 space-y-3.5 shadow-lg">
                                <div class="flex items-center justify-between border-b border-slate-800 pb-2.5">
                                    <div class="flex items-center space-x-2">
                                        <span class="w-5 h-5 rounded-full bg-cyan-500/20 text-cyan-300 border border-cyan-500/40 text-[10px] font-black flex items-center justify-center shrink-0"
                                              x-text="reklasTujuanKib === 'KEMITRAAN' ? '5' : '4'"></span>
                                        <span class="text-xs font-bold text-white uppercase tracking-wider">
                                            📝 Spesifikasi Fisik Baru (<span class="text-cyan-300 font-extrabold" x-text="reklasTujuanKib === 'KEMITRAAN' ? ('Fisik Objek ' + (getReklasKemitraanPhysicalType() === 'tanah' ? 'Tanah (KIB A)' : (getReklasKemitraanPhysicalType() === 'mesin' ? 'Peralatan & Mesin (KIB B)' : (getReklasKemitraanPhysicalType() === 'gedung' ? 'Gedung & Bangunan (KIB C)' : (getReklasKemitraanPhysicalType() === 'jaringan' ? 'Jalan & Jaringan (KIB D)' : 'Aset Lainnya (KIB E)'))))) : reklasTujuanKib"></span>):
                                        </span>
                                    </div>
                                    <span class="text-[10px] text-cyan-400 bg-cyan-500/10 px-2 py-0.5 rounded-md border border-cyan-500/30 font-semibold">
                                        Format Spek Dinamis
                                    </span>
                                </div>

                                <!-- Banner Umpan Balik Cerdas: Deteksi Kesamaan Kelompok Fisik -->
                                <template x-if="isReklasSamePhysicalType()">
                                    <div class="p-3.5 rounded-2xl bg-emerald-950/40 border border-emerald-500/40 text-emerald-200 text-xs leading-relaxed flex items-start gap-3 shadow-lg shadow-emerald-950/30">
                                        <div class="w-7 h-7 rounded-xl bg-emerald-500/20 border border-emerald-500/40 flex items-center justify-center shrink-0 text-emerald-300 font-extrabold text-sm mt-0.5 shadow-inner">
                                            ✓
                                        </div>
                                        <div class="space-y-1 flex-1">
                                            <div class="flex flex-wrap items-center gap-2">
                                                <span class="font-extrabold text-white text-xs uppercase tracking-wide">
                                                    Wujud Fisik Sama (<span class="text-emerald-300 font-mono" x-text="getPhysicalTypeLabel(getTargetPhysicalType()) || reklasTujuanKib"></span>)
                                                </span>
                                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black bg-emerald-500/20 text-emerald-300 border border-emerald-500/40 shadow-sm animate-pulse">
                                                    ✨ Spesifikasi Otomatis Dipertahankan (Tidak Perlu Isi Ulang)
                                                </span>
                                            </div>
                                            <p class="text-emerald-200/90 text-[11px] leading-relaxed">
                                                Aset tetap berada dalam kategori wujud fisik yang sama. Seluruh rincian spesifikasi sebelumnya (luas, nomor &amp; tanggal dokumen legalitas, jenis konstruksi, status tanah, serta lokasi) telah <strong>disalin otomatis</strong> ke formulir di bawah. Anda tidak perlu repot mengetik ulang, silakan langsung lanjutkan atau sesuaikan jika ada perubahan kecil.
                                            </p>
                                        </div>
                                    </div>
                                </template>

                                <template x-if="!isReklasSamePhysicalType()">
                                    <div class="p-3.5 rounded-2xl bg-amber-950/40 border border-amber-500/40 text-amber-200 text-xs leading-relaxed flex items-start gap-3 shadow-lg shadow-amber-950/30">
                                        <div class="w-7 h-7 rounded-xl bg-amber-500/20 border border-amber-500/40 flex items-center justify-center shrink-0 text-amber-300 font-extrabold text-sm mt-0.5 shadow-inner">
                                            ⚠️
                                        </div>
                                        <div class="space-y-1 flex-1">
                                            <div class="flex flex-wrap items-center gap-2">
                                                <span class="font-extrabold text-white text-xs uppercase tracking-wide">
                                                    Perubahan Kelompok Fisik (<span class="text-slate-300" x-text="getPhysicalTypeLabel(getSourcePhysicalType()) || 'Asal'"></span> ➔ <span class="text-amber-300 font-mono" x-text="getPhysicalTypeLabel(getTargetPhysicalType()) || reklasTujuanKib"></span>)
                                                </span>
                                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black bg-amber-500/20 text-amber-300 border border-amber-500/40 shadow-sm">
                                                    Wajib Isi Spesifikasi Baru
                                                </span>
                                            </div>
                                            <p class="text-amber-200/90 text-[11px] leading-relaxed">
                                                Aset dialihkan ke kelompok fisik yang berbeda, sehingga atribut fisik lama diarsipkan ke riwayat audit. Silakan lengkapi formulir spesifikasi teknis baru di bawah ini agar pencatatan buku inventaris &amp; KIR terbit sesuai format fisik tujuan.
                                            </p>
                                        </div>
                                    </div>
                                </template>

                                <!-- Multi-Item Navigation & Mass Actions (Tampil bila > 1 Item Rincian Barang) -->
                                <template x-if="reklasSpekBaruItems && reklasSpekBaruItems.length > 1">
                                    <div class="p-3 rounded-2xl bg-slate-950/80 border border-cyan-500/30 space-y-2.5 shadow-inner">
                                        <div class="flex items-center space-x-2">
                                            <span class="w-2 h-2 rounded-full bg-cyan-400 animate-pulse"></span>
                                            <span class="text-[11px] font-extrabold text-cyan-300 tracking-wide uppercase">
                                                Pilih Rincian Barang (<span x-text="reklasSpekBaruItems.length"></span> Item):
                                            </span>
                                            <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold"
                                                  :class="(typeof isPartialReklas === 'function' && isPartialReklas()) ? 'bg-amber-500/20 text-amber-300 border border-amber-500/40' : 'bg-cyan-500/20 text-cyan-300 border border-cyan-500/40'"
                                                  x-text="((typeof getSelectedReklasItems === 'function' && getSelectedReklasItems()) ? getSelectedReklasItems().length : 0) + ' dari ' + reklasSpekBaruItems.length + ' Item Dialihkan' + ((typeof isPartialReklas === 'function' && isPartialReklas()) ? ' (Reklas Parsial)' : ' (Penuh)')"></span>
                                        </div>

                                        <!-- Tab Pills: Full-Width (2-5 Item) & Scrollable (6+ Item) -->
                                        <div class="pb-1.5 custom-scrollbar"
                                             :class="reklasSpekBaruItems.length <= 5 
                                                ? ('grid gap-2 ' + (reklasSpekBaruItems.length === 2 ? 'grid-cols-2' : (reklasSpekBaruItems.length === 3 ? 'grid-cols-3' : (reklasSpekBaruItems.length === 4 ? 'grid-cols-4' : 'grid-cols-5')))) 
                                                : 'flex items-center gap-2 overflow-x-auto'">
                                            <template x-for="(uItem, uIdx) in reklasSpekBaruItems" :key="uIdx">
                                                <button type="button" @click="switchActiveSpekUnit(uIdx)"
                                                    class="px-3 py-2 rounded-xl border text-left transition-all text-xs flex flex-col justify-center cursor-pointer min-w-0"
                                                    :class="[
                                                        reklasSpekBaruItems.length > 5 ? 'shrink-0 min-w-[150px]' : 'w-full',
                                                        activeSpekUnitTab === uIdx 
                                                            ? 'bg-gradient-to-r from-cyan-950 to-slate-900 border-cyan-400 text-cyan-200 font-extrabold shadow-md shadow-cyan-950/60 ring-1 ring-cyan-400/50' 
                                                            : (uItem.is_selected !== false ? 'bg-slate-900/60 hover:bg-slate-900 border-slate-800 hover:border-slate-700 text-slate-300 hover:text-white' : 'bg-slate-950/80 hover:bg-slate-900 border-slate-800/60 text-slate-500 opacity-70')
                                                    ]">
                                                    <div class="flex items-center justify-between w-full">
                                                        <div class="flex items-center space-x-1.5 truncate">
                                                            <input type="checkbox"
                                                                   :checked="uItem.is_selected !== false"
                                                                   @click.stop="toggleItemReklasSelection(uIdx)"
                                                                   title="Centang untuk menyewakan/mengalihkan bidang ini"
                                                                   class="rounded bg-slate-950 border-cyan-500/50 text-cyan-500 focus:ring-0 focus:ring-offset-0 cursor-pointer w-3.5 h-3.5 mr-0.5 shrink-0">
                                                            <span class="w-4 h-4 rounded-full text-[9px] font-black flex items-center justify-center shrink-0"
                                                                  :class="activeSpekUnitTab === uIdx ? 'bg-cyan-400 text-slate-950' : (uItem.is_selected !== false ? 'bg-slate-800 text-cyan-300' : 'bg-slate-800 text-slate-500')"
                                                                  x-text="uIdx + 1"></span>
                                                            <span class="font-mono text-[11px] truncate font-bold" 
                                                                  :class="uItem.is_selected === false ? 'line-through text-slate-500' : ''"
                                                                  x-text="getUnitTabTitle(uIdx)"></span>
                                                        </div>
                                                        <span class="text-[8px] font-mono px-1.5 py-0.5 rounded font-extrabold shrink-0 ml-1 uppercase"
                                                              :class="uItem.is_selected !== false ? 'bg-emerald-500/20 text-emerald-300 border border-emerald-500/40' : 'bg-slate-800 text-slate-400 border border-slate-700'"
                                                              x-text="uItem.is_selected !== false ? 'Dialihkan' : 'Tetap'"></span>
                                                    </div>
                                                    <span class="text-[9px] text-slate-400 truncate ml-5.5 mt-0.5"
                                                          x-show="getUnitTabSubtitle(uItem)"
                                                          x-text="getUnitTabSubtitle(uItem)"></span>
                                                </button>
                                            </template>
                                        </div>

                                        <!-- Info Banner Unit Aktif & Toggle Pengalihan -->
                                        <div class="p-2.5 rounded-xl bg-slate-950/90 border border-slate-800 text-[11px] text-slate-300 space-y-2 shadow-inner">
                                            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                                                <label class="flex items-center gap-2 cursor-pointer select-none">
                                                    <input type="checkbox" 
                                                           :checked="reklasSpekBaruItems[activeSpekUnitTab]?.is_selected !== false"
                                                           @change="toggleItemReklasSelection(activeSpekUnitTab)"
                                                           class="rounded bg-slate-900 border-cyan-400 text-cyan-500 focus:ring-0 focus:ring-offset-0 cursor-pointer w-4 h-4">
                                                    <span class="font-bold text-xs" :class="reklasSpekBaruItems[activeSpekUnitTab]?.is_selected !== false ? 'text-cyan-300' : 'text-slate-400'">
                                                        <span x-text="reklasSpekBaruItems[activeSpekUnitTab]?.is_selected !== false ? '✓ Alihkan Item #' + (activeSpekUnitTab + 1) + ' ke ' + reklasTujuanKib : '✕ Item #' + (activeSpekUnitTab + 1) + ' TIDAK Dialihkan (Tetap di ' + (selectedAstapReklas?.category || 'KIB Asal') + ')'"></span>
                                                    </span>
                                                </label>
                                                <div class="flex items-center gap-2 shrink-0">
                                                    <span class="text-[10px] font-mono px-2 py-0.5 rounded bg-slate-900 text-cyan-300 border border-cyan-500/30 font-semibold"
                                                          x-text="'Estimasi: Rp ' + Number(getUnitEstimatedPrice(activeSpekUnitTab)).toLocaleString('id-ID')"></span>
                                                    <span class="text-[10px] font-mono px-2 py-0.5 rounded bg-slate-900 text-slate-300 border border-slate-700/80 font-semibold"
                                                          x-text="'Kondisi: ' + (reklasSpekBaruItems[activeSpekUnitTab]?.kondisi || 'Baik')"></span>
                                                </div>
                                            </div>

                                            <template x-if="reklasSpekBaruItems[activeSpekUnitTab]?.is_selected === false">
                                                <div class="p-2 rounded-lg bg-amber-500/10 border border-amber-500/30 text-amber-200 text-[11px] flex items-center gap-2">
                                                    <span>ℹ️</span>
                                                    <span>Bidang/unit ini <strong>TIDAK dialihkan</strong>. Data dan nilainya akan tetap berada di <strong class="text-white" x-text="selectedAstapReklas?.category || 'KIB A'"></strong> operasional RSUD.</span>
                                                </div>
                                            </template>
                                        </div>
                                    </div>
                                </template>

                                <!-- Form Spesifik: KIB A - Tanah (Termasuk Sewa/Kemitraan Fisik Tanah) -->
                                <template x-if="reklasTujuanKib === 'KIB A' || (reklasTujuanKib === 'KEMITRAAN' && getReklasKemitraanPhysicalType() === 'tanah')">
                                    <div class="space-y-3">
                                        <div class="flex items-center space-x-1.5 pb-1" x-show="reklasTujuanKib === 'KEMITRAAN'">
                                            <span class="text-xs">🌾</span>
                                            <span class="text-[11px] font-extrabold text-cyan-300 uppercase tracking-wider">Spesifikasi Fisik Objek Tanah Kemitraan:</span>
                                        </div>
                                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                            <div>
                                                <label class="block text-[10px] font-bold text-slate-300 uppercase tracking-wider mb-1">Luas Tanah (m²):</label>
                                                <input type="number" step="0.01" min="0" x-model="reklasSpekBaru.tanah_luas_m2" placeholder="Contoh: 1500"
                                                       class="w-full bg-slate-950 border border-slate-700 focus:border-cyan-400 rounded-xl px-3 py-2 text-xs font-mono text-white focus:outline-none">
                                            </div>
                                            <div>
                                                <label class="block text-[10px] font-bold text-slate-300 uppercase tracking-wider mb-1">Status Hak Tanah:</label>
                                                <select x-model="reklasSpekBaru.tanah_hak"
                                                        class="w-full bg-slate-950 border border-slate-700 focus:border-cyan-400 rounded-xl px-3 py-2 text-xs text-white focus:outline-none">
                                                    <option value="Hak Pakai">Hak Pakai</option>
                                                    <option value="Hak Milik">Hak Milik</option>
                                                    <option value="Hak Pengelolaan">Hak Pengelolaan</option>
                                                    <option value="Hak Guna Bangunan">Hak Guna Bangunan (HGB)</option>
                                                </select>
                                            </div>
                                            <div>
                                                <label class="block text-[10px] font-bold text-slate-300 uppercase tracking-wider mb-1">Nomor Sertifikat Tanah:</label>
                                                <input type="text" x-model="reklasSpekBaru.tanah_sertifikat_no" placeholder="Contoh: No. 12.04.05.001..."
                                                       class="w-full bg-slate-950 border border-slate-700 focus:border-cyan-400 rounded-xl px-3 py-2 text-xs text-white focus:outline-none">
                                            </div>
                                            <div>
                                                <label class="block text-[10px] font-bold text-slate-300 uppercase tracking-wider mb-1">Tanggal Sertifikat:</label>
                                                <input type="date" x-model="reklasSpekBaru.tanah_sertifikat_tgl"
                                                       class="w-full bg-slate-950 border border-slate-700 focus:border-cyan-400 rounded-xl px-3 py-2 text-xs text-white focus:outline-none">
                                            </div>
                                            <div class="sm:col-span-2">
                                                <label class="block text-[10px] font-bold text-slate-300 uppercase tracking-wider mb-1">Penggunaan Bidang Tanah:</label>
                                                <input type="text" x-model="reklasSpekBaru.tanah_penggunaan" placeholder="Contoh: Gedung Instalasi Farmasi & Rawat Inap RSUD"
                                                       class="w-full bg-slate-950 border border-slate-700 focus:border-cyan-400 rounded-xl px-3 py-2 text-xs text-white focus:outline-none">
                                            </div>
                                            <div class="sm:col-span-2">
                                                <label class="block text-[10px] font-bold text-slate-300 uppercase tracking-wider mb-1">Alamat / Lokasi Fisik Tanah:</label>
                                                <input type="text" x-model="reklasSpekBaru.tanah_alamat" placeholder="Contoh: Jl. Kapten Piere Tendean No. 1 Bondowoso"
                                                       class="w-full bg-slate-950 border border-slate-700 focus:border-cyan-400 rounded-xl px-3 py-2 text-xs text-white focus:outline-none">
                                            </div>
                                        </div>
                                    </div>
                                </template>

                                <!-- Form Spesifik: KIB B - Peralatan & Mesin (Termasuk Sewa/Kemitraan Fisik Mesin) -->
                                <template x-if="reklasTujuanKib === 'KIB B' || (reklasTujuanKib === 'KEMITRAAN' && getReklasKemitraanPhysicalType() === 'mesin')">
                                    <div class="space-y-4">
                                        <div class="flex items-center justify-between pb-1" x-show="reklasTujuanKib === 'KEMITRAAN'">
                                            <div class="flex items-center space-x-1.5">
                                                <span class="text-xs">⚙️</span>
                                                <span class="text-[11px] font-extrabold text-cyan-300 uppercase tracking-wider">Spesifikasi Fisik Peralatan & Mesin Kemitraan:</span>
                                            </div>
                                            <span class="text-[9.5px] px-2.5 py-0.5 rounded-md font-bold border bg-cyan-500/15 text-cyan-300 border-cyan-500/30 flex items-center gap-1">
                                                <span>🤝</span>
                                                <span>Objek Fisik Kemitraan</span>
                                            </span>
                                        </div>
                                        <!-- Grid Form Pengisian Spesifikasi Peralatan & Mesin (Single Cohesive Card) -->
                                        <div class="p-4 sm:p-5 rounded-2xl bg-slate-900/80 border border-slate-800 space-y-4 shadow-md">
                                            <div class="flex items-center justify-between border-b border-slate-800 pb-2">
                                                <span class="text-xs font-bold text-amber-400 block uppercase tracking-wider flex items-center space-x-1.5">
                                                    <span x-text="isTargetExtracom() ? '📦 SPESIFIKASI & IDENTITAS FISIK (EKSTRAKOMTABEL):' : '⚙️ Spesifikasi & Identitas Fisik Peralatan & Mesin:'"></span>
                                                </span>
                                                <span class="text-[9px] px-2 py-0.5 rounded-md font-bold border transition-all"
                                                      :class="isTargetExtracom() ? 'bg-cyan-500/10 text-cyan-300 border-cyan-500/30' : 'bg-amber-500/10 text-amber-300 border-amber-500/20'"
                                                      x-text="isTargetExtracom() ? 'Ekstrakomtabel (≤ 300rb)' : 'Identitas Fisik & Spesifikasi'">
                                                </span>
                                            </div>

                                            <!-- Nama Barang (PMDN 108) Khusus Mode Extracom -->
                                            <div x-show="isTargetExtracom()">
                                                <label class="block text-slate-400 text-[10px] mb-1 font-semibold flex items-center justify-between">
                                                    <span>Nama Barang (PMDN 108)</span>
                                                    <span class="text-[9px] text-amber-400 font-bold flex items-center space-x-1">
                                                        <span>🔒</span>
                                                        <span>Otomatis dari Langkah 2</span>
                                                    </span>
                                                </label>
                                                <div class="relative">
                                                    <input type="text" 
                                                           :value="reklasSubSubRincianNama || reklasSubRincianNama || reklasSpekBaru.item_nama || selectedAstapReklas?.nama_barang || 'Barang Ekstrakomtabel'"
                                                           readonly
                                                           class="w-full bg-slate-950/70 border border-slate-800 rounded-xl px-3 py-2 text-xs text-slate-300 font-bold cursor-not-allowed select-none focus:outline-none">
                                                </div>
                                            </div>

                                            <!-- Baris 1: Merk, Type & Ukuran (3 Kolom Seimbang) -->
                                            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-3">
                                                <div>
                                                    <label class="block text-slate-400 text-[10px] mb-1 font-semibold">
                                                        <span x-text="isTargetExtracom() ? 'Merk Barang' : 'Merk / Brand Pabrikan'"></span> <span class="text-rose-400">*</span>
                                                    </label>
                                                    <input type="text" x-model="reklasSpekBaru.mesin_merk"
                                                           :placeholder="isTargetExtracom() ? 'Contoh: Olympic / Lion / Krisbow / Kenko' : 'Contoh: Siemens / Mindray / Roche / Sysmex / Fresenius / GE'"
                                                           class="w-full bg-slate-950 border border-slate-700 rounded-xl px-3 py-2 text-xs text-white font-semibold focus:border-amber-500 focus:outline-none transition-all">
                                                </div>
                                                <div>
                                                    <label class="block text-slate-400 text-[10px] mb-1 font-semibold">Type / Model <span class="text-rose-400">*</span></label>
                                                    <input type="text" x-model="reklasSpekBaru.mesin_type"
                                                           :placeholder="isTargetExtracom() ? 'Contoh: Standard / Meja / Rak' : 'Contoh: SOMATOM go.Now / DC-70 / 4008S'"
                                                           class="w-full bg-slate-950 border border-slate-700 rounded-xl px-2.5 py-2 text-xs text-white font-mono focus:border-amber-500 focus:outline-none transition-all">
                                                </div>
                                                <div>
                                                    <label class="block text-slate-400 text-[10px] mb-1">Ukuran / Kapasitas</label>
                                                    <input type="text" x-model="reklasSpekBaru.mesin_ukuran_cc"
                                                           :placeholder="isTargetExtracom() ? 'Contoh: 120x60 cm / Sedang' : 'Contoh: 128 Slice / 300 Test/Jam'"
                                                           class="w-full bg-slate-950 border border-slate-700 rounded-xl px-2.5 py-2 text-xs text-white focus:border-amber-500 focus:outline-none transition-all">
                                                </div>
                                            </div>

                                            <!-- Baris 2: No Pabrik/SN, Bahan, Kondisi (3 Kolom Seimbang) -->
                                            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-3">
                                                <div>
                                                    <label class="block text-slate-400 text-[10px] mb-1 font-semibold">
                                                        <span x-text="isTargetExtracom() ? 'No Pabrik / SN' : 'No Pabrik / Serial Number (SN)'"></span>
                                                    </label>
                                                    <input type="text" x-model="reklasSpekBaru.mesin_no_pabrik"
                                                           :placeholder="isTargetExtracom() ? 'SN-EXT-2026-001' : 'SN-RAD-2026-88192'"
                                                           class="w-full bg-slate-950 border border-slate-700 rounded-xl px-3 py-2 text-xs text-white font-mono focus:border-cyan-500 focus:outline-none transition-all">
                                                </div>
                                                <div>
                                                    <label class="block text-slate-400 text-[10px] mb-1 font-semibold">Bahan Pembuatan</label>
                                                    <input type="text" x-model="reklasSpekBaru.mesin_bahan"
                                                           :placeholder="isTargetExtracom() ? 'Kayu / Besi / Plastik' : 'Logam & Elektronik / Stainless'"
                                                           class="w-full bg-slate-950 border border-slate-700 rounded-xl px-3 py-2 text-xs text-white focus:border-cyan-500 focus:outline-none transition-all">
                                                </div>
                                                <div>
                                                    <label class="block text-slate-400 text-[10px] mb-1 font-semibold">
                                                        <span x-text="isTargetExtracom() ? 'Kondisi Barang' : 'Kondisi Fisik Barang'"></span> <span class="text-rose-400" x-show="!isTargetExtracom()">*</span>
                                                    </label>
                                                    <select x-model="reklasSpekBaru.kondisi"
                                                            @change="if (reklasSpekBaru) { reklasSpekBaru.mesin_kondisi = reklasSpekBaru.kondisi; } syncCurrentSpekToActiveItem();"
                                                            class="w-full bg-slate-950 border border-slate-700 rounded-xl px-3 py-2 text-xs text-white font-bold focus:border-cyan-500 focus:outline-none transition-all cursor-pointer">
                                                        <option value="Baik" x-text="isTargetExtracom() ? 'Baik (B)' : '🟢 Baik (B)'"></option>
                                                        <option value="Kurang Baik" x-text="isTargetExtracom() ? 'Kurang Baik (KB)' : '🟡 Kurang Baik (KB)'"></option>
                                                        <option value="Rusak Berat" x-text="isTargetExtracom() ? 'Rusak Berat (RB)' : '🔴 Rusak Berat (RB)'"></option>
                                                    </select>
                                                </div>
                                            </div>

                                            <!-- Baris 3: Detail Kendaraan Bermotor (Khusus Ambulans / Kendaraan Operasional Non-Extracom) -->
                                            <div x-show="!isTargetExtracom()" class="p-3 rounded-xl bg-slate-950/70 border border-slate-800 space-y-2 transition-all">
                                                <div class="flex items-center justify-between border-b border-slate-800/80 pb-1">
                                                    <span class="text-[9.5px] font-bold text-slate-400 uppercase tracking-wider flex items-center gap-1.5">
                                                        <span>🚗</span>
                                                        <span>LEGALITY KENDARAAN (KHUSUS AMBULANS / KENDARAAN OPERASIONAL):</span>
                                                    </span>
                                                    <span class="text-[9px] text-slate-500 italic">Opsional jika bukan kendaraan bermotor</span>
                                                </div>
                                                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-2.5">
                                                    <div>
                                                        <label class="block text-slate-500 text-[9px] mb-1">No Rangka</label>
                                                        <input type="text" x-model="reklasSpekBaru.mesin_no_rangka" placeholder="MH1JM..."
                                                               class="w-full bg-slate-900 border border-slate-700/80 rounded-lg px-2.5 py-1.5 text-xs text-white font-mono focus:border-cyan-500 focus:outline-none">
                                                    </div>
                                                    <div>
                                                        <label class="block text-slate-500 text-[9px] mb-1">No Mesin</label>
                                                        <input type="text" x-model="reklasSpekBaru.mesin_no_mesin" placeholder="JM51E..."
                                                               class="w-full bg-slate-900 border border-slate-700/80 rounded-lg px-2.5 py-1.5 text-xs text-white font-mono focus:border-cyan-500 focus:outline-none">
                                                    </div>
                                                    <div>
                                                        <label class="block text-slate-500 text-[9px] mb-1">No BPKB</label>
                                                        <input type="text" x-model="reklasSpekBaru.mesin_no_bpkb" placeholder="BPKB-88..."
                                                               class="w-full bg-slate-900 border border-slate-700/80 rounded-lg px-2.5 py-1.5 text-xs text-white font-mono focus:border-cyan-500 focus:outline-none">
                                                    </div>
                                                    <div>
                                                        <label class="block text-slate-500 text-[9px] mb-1">No POLISI / Plat</label>
                                                        <input type="text" x-model="reklasSpekBaru.mesin_no_polisi" placeholder="P 1080 RS"
                                                               class="w-full bg-slate-900 border border-slate-700/80 rounded-lg px-2.5 py-1.5 text-xs text-amber-300 font-mono font-bold focus:border-cyan-500 focus:outline-none">
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </template>

                                <!-- Form Spesifik: KIB C - Gedung & Bangunan (Termasuk Sewa/Kemitraan Fisik Gedung) -->
                                <template x-if="reklasTujuanKib === 'KIB C' || (reklasTujuanKib === 'KEMITRAAN' && getReklasKemitraanPhysicalType() === 'gedung')">
                                    <div class="space-y-3">
                                        <div class="flex items-center space-x-1.5 pb-1" x-show="reklasTujuanKib === 'KEMITRAAN'">
                                            <span class="text-xs">🏢</span>
                                            <span class="text-[11px] font-extrabold text-cyan-300 uppercase tracking-wider">Spesifikasi Fisik Gedung & Bangunan Kemitraan:</span>
                                        </div>
                                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                            <div>
                                                <label class="block text-[10px] font-bold text-slate-300 uppercase tracking-wider mb-1">Konstruksi Bertingkat:</label>
                                                <select x-model="reklasSpekBaru.gedung_konstruksi_bertingkat"
                                                        class="w-full bg-slate-950 border border-slate-700 focus:border-cyan-400 rounded-xl px-3 py-2 text-xs text-white focus:outline-none">
                                                    <option value="Bertingkat">Bertingkat (2 Lantai atau lebih)</option>
                                                    <option value="Tidak Bertingkat">Tidak Bertingkat (1 Lantai)</option>
                                                </select>
                                            </div>
                                            <div>
                                                <label class="block text-[10px] font-bold text-slate-300 uppercase tracking-wider mb-1">Konstruksi Beton:</label>
                                                <select x-model="reklasSpekBaru.gedung_konstruksi_beton"
                                                        class="w-full bg-slate-950 border border-slate-700 focus:border-cyan-400 rounded-xl px-3 py-2 text-xs text-white focus:outline-none">
                                                    <option value="Beton">Beton</option>
                                                    <option value="Tidak">Tidak</option>
                                                </select>
                                            </div>
                                            <div>
                                                <label class="block text-[10px] font-bold text-slate-300 uppercase tracking-wider mb-1">Luas Lantai Gedung (m²):</label>
                                                <input type="number" step="0.01" min="0" x-model="reklasSpekBaru.gedung_luas_lantai_m2" placeholder="Contoh: 450.5"
                                                       class="w-full bg-slate-950 border border-slate-700 focus:border-cyan-400 rounded-xl px-3 py-2 text-xs font-mono text-white focus:outline-none">
                                            </div>
                                            <div>
                                                <label class="block text-[10px] font-bold text-slate-300 uppercase tracking-wider mb-1">Status Kepemilikan Tanah Gedung:</label>
                                                <select x-model="reklasSpekBaru.gedung_status_tanah"
                                                        class="w-full bg-slate-950 border border-slate-700 focus:border-cyan-400 rounded-xl px-3 py-2 text-xs text-white focus:outline-none">
                                                    <option value="Tanah Pemda">Tanah Milik Pemda / RSUD</option>
                                                    <option value="Hak Pakai">Hak Pakai</option>
                                                    <option value="Sewa">Sewa / Pinjam Pakai</option>
                                                </select>
                                            </div>
                                            <div>
                                                <label class="block text-[10px] font-bold text-slate-300 uppercase tracking-wider mb-1">Nomor Dokumen PBG / IMB:</label>
                                                <input type="text" x-model="reklasSpekBaru.gedung_dokumen_nomor" placeholder="Contoh: 640/IMB/DPMPTSP/2026"
                                                       class="w-full bg-slate-950 border border-slate-700 focus:border-cyan-400 rounded-xl px-3 py-2 text-xs text-white focus:outline-none">
                                            </div>
                                            <div>
                                                <label class="block text-[10px] font-bold text-slate-300 uppercase tracking-wider mb-1">Tanggal Dokumen IMB:</label>
                                                <input type="date" x-model="reklasSpekBaru.gedung_dokumen_tgl"
                                                       class="w-full bg-slate-950 border border-slate-700 focus:border-cyan-400 rounded-xl px-3 py-2 text-xs text-white focus:outline-none">
                                            </div>
                                            <div class="sm:col-span-2">
                                                <label class="block text-[10px] font-bold text-slate-300 uppercase tracking-wider mb-1">Alamat / Letak Gedung di RSUD:</label>
                                                <input type="text" x-model="reklasSpekBaru.gedung_alamat" placeholder="Contoh: Sayap Barat RSUD Dr. H. Koesnandi"
                                                       class="w-full bg-slate-950 border border-slate-700 focus:border-cyan-400 rounded-xl px-3 py-2 text-xs text-white focus:outline-none">
                                            </div>
                                        </div>
                                    </div>
                                </template>

                                <!-- Form Spesifik: KIB D - Jalan, Jaringan & Irigasi (Termasuk Sewa/Kemitraan Fisik Jaringan) Sesuai Gambar 2 -->
                                <template x-if="reklasTujuanKib === 'KIB D' || (reklasTujuanKib === 'KEMITRAAN' && getReklasKemitraanPhysicalType() === 'jaringan')">
                                    <div class="space-y-4">
                                        <div class="flex items-center space-x-1.5 pb-1" x-show="reklasTujuanKib === 'KEMITRAAN'">
                                            <span class="text-xs">🛣️</span>
                                            <span class="text-[11px] font-extrabold text-cyan-300 uppercase tracking-wider">Spesifikasi Fisik Jalan &amp; Jaringan Kemitraan:</span>
                                        </div>

                                        <!-- Stack 2 Card Vertikal (Full Width Tanpa Kanan-Kiri Agar Tidak Tergencet) -->
                                        <div class="space-y-4">

                                            <!-- 1. Kondisi & Spesifikasi Jaringan -->
                                            <div class="p-4 rounded-2xl bg-slate-900/80 border border-slate-800 space-y-3 shadow-inner">
                                                <div class="flex items-center justify-between border-b border-slate-800 pb-1.5">
                                                    <span class="text-xs font-bold text-amber-400 block uppercase tracking-wider flex items-center space-x-1.5">
                                                        <span>🏗️</span>
                                                        <span>KONDISI &amp; SPESIFIKASI:</span>
                                                    </span>
                                                </div>

                                                <div>
                                                    <label class="block text-slate-400 text-[10px] mb-1 font-semibold">Nama Jaringan / Ruas (Spesifik / Custom)</label>
                                                    <input type="text" x-model="reklasSpekBaru.jaringan_nama_barang"
                                                           placeholder="Contoh: Jaringan Pipa Gas Oksigen Sentral Medis / Ruas Jalan Paviliun"
                                                           class="w-full bg-slate-950 border border-slate-700/80 focus:border-amber-400 focus:ring-1 focus:ring-amber-400/30 rounded-xl px-3 py-2 text-xs text-white font-semibold focus:outline-none transition-all shadow-inner">
                                                </div>

                                                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                                                    <div>
                                                        <label class="block text-slate-400 text-[10px] mb-1 font-semibold">Panjang (M)</label>
                                                        <input type="number" min="0" step="any" x-model.number="reklasSpekBaru.jaringan_panjang_m"
                                                               @input="
                                                                   if (reklasSpekBaru.jaringan_panjang_m < 0) reklasSpekBaru.jaringan_panjang_m = 0;
                                                                   if (reklasSpekBaru.jaringan_panjang_m !== null && reklasSpekBaru.jaringan_panjang_m !== undefined && reklasSpekBaru.jaringan_lebar_m !== null && reklasSpekBaru.jaringan_lebar_m !== undefined) {
                                                                       reklasSpekBaru.jaringan_luas_m2 = parseFloat(((parseFloat(reklasSpekBaru.jaringan_panjang_m) || 0) * (parseFloat(reklasSpekBaru.jaringan_lebar_m) || 0)).toFixed(2));
                                                                   }
                                                               "
                                                               placeholder="0"
                                                               class="w-full bg-slate-950 border border-slate-700/80 focus:border-amber-400 focus:ring-1 focus:ring-amber-400/30 rounded-xl px-2 py-2 text-xs text-white font-mono font-bold focus:outline-none transition-all shadow-inner">
                                                    </div>

                                                    <div>
                                                        <label class="block text-slate-400 text-[10px] mb-1 font-semibold">Lebar (M)</label>
                                                        <input type="number" min="0" step="any" x-model.number="reklasSpekBaru.jaringan_lebar_m"
                                                               @input="
                                                                   if (reklasSpekBaru.jaringan_lebar_m < 0) reklasSpekBaru.jaringan_lebar_m = 0;
                                                                   if (reklasSpekBaru.jaringan_panjang_m !== null && reklasSpekBaru.jaringan_panjang_m !== undefined && reklasSpekBaru.jaringan_lebar_m !== null && reklasSpekBaru.jaringan_lebar_m !== undefined) {
                                                                       reklasSpekBaru.jaringan_luas_m2 = parseFloat(((parseFloat(reklasSpekBaru.jaringan_panjang_m) || 0) * (parseFloat(reklasSpekBaru.jaringan_lebar_m) || 0)).toFixed(2));
                                                                   }
                                                               "
                                                               placeholder="0"
                                                               class="w-full bg-slate-950 border border-slate-700/80 focus:border-amber-400 focus:ring-1 focus:ring-amber-400/30 rounded-xl px-2 py-2 text-xs text-white font-mono focus:outline-none transition-all shadow-inner">
                                                    </div>

                                                    <div>
                                                        <label class="block text-slate-400 text-[10px] mb-1 font-semibold flex items-center justify-between">
                                                            <span>Luas (M2/Lt)</span>
                                                            <span class="text-[9px] text-amber-400 font-mono">(P × L)</span>
                                                        </label>
                                                        <input type="number" min="0" step="any" x-model.number="reklasSpekBaru.jaringan_luas_m2"
                                                               @input="if (reklasSpekBaru.jaringan_luas_m2 < 0) reklasSpekBaru.jaringan_luas_m2 = 0;"
                                                               placeholder="0"
                                                               class="w-full bg-slate-950 border border-slate-700/80 focus:border-amber-400 focus:ring-1 focus:ring-amber-400/30 rounded-xl px-2 py-2 text-xs text-cyan-300 font-mono font-bold focus:outline-none transition-all shadow-inner">
                                                    </div>

                                                    <div>
                                                        <label class="block text-slate-400 text-[10px] mb-1 font-semibold">Kondisi (B/KB/RB)</label>
                                                        <select x-model="reklasSpekBaru.jaringan_kondisi"
                                                                class="w-full bg-slate-950 border border-slate-700/80 focus:border-amber-400 focus:ring-1 focus:ring-amber-400/30 rounded-xl px-2.5 py-2 text-xs text-white font-bold focus:outline-none transition-all shadow-inner cursor-pointer">
                                                            <option value="B">🟢 B (Baik)</option>
                                                            <option value="KB">🟡 KB (Kurang Baik)</option>
                                                            <option value="RB">🔴 RB (Rusak Berat)</option>
                                                        </select>
                                                    </div>
                                                </div>

                                                <div class="grid grid-cols-2 gap-2">
                                                    <div>
                                                        <label class="block text-slate-400 text-[10px] mb-1 font-semibold">Bertingkat / Tidak</label>
                                                        <select x-model="reklasSpekBaru.jaringan_bertingkat"
                                                                class="w-full bg-slate-950 border border-slate-700/80 focus:border-amber-400 focus:ring-1 focus:ring-amber-400/30 rounded-xl px-2.5 py-2 text-xs text-white font-semibold focus:outline-none transition-all shadow-inner cursor-pointer">
                                                            <option value="Bertingkat">Bertingkat</option>
                                                            <option value="Tidak">Tidak Bertingkat</option>
                                                        </select>
                                                    </div>

                                                    <div>
                                                        <label class="block text-slate-400 text-[10px] mb-1 font-semibold">Beton / Tidak</label>
                                                        <select x-model="reklasSpekBaru.jaringan_beton"
                                                                class="w-full bg-slate-950 border border-slate-700/80 focus:border-amber-400 focus:ring-1 focus:ring-amber-400/30 rounded-xl px-2.5 py-2 text-xs text-white font-semibold focus:outline-none transition-all shadow-inner cursor-pointer">
                                                            <option value="Beton">Beton</option>
                                                            <option value="Tidak">Bukan Beton</option>
                                                        </select>
                                                    </div>
                                                </div>
                                            </div>

                                            <!-- 2. Status Tanah & Kapitalisasi Jaringan -->
                                            <div class="p-4 rounded-2xl bg-slate-900/80 border border-slate-800 space-y-3 shadow-inner">
                                                <div class="flex items-center justify-between border-b border-slate-800 pb-1.5">
                                                    <span class="text-xs font-bold text-cyan-400 block uppercase tracking-wider flex items-center space-x-1.5">
                                                        <span>📜</span>
                                                        <span>STATUS TANAH &amp; KAPITALISASI:</span>
                                                    </span>
                                                </div>

                                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                                    <div>
                                                        <label class="block text-slate-400 text-[10px] mb-1 font-semibold">Status Tanah</label>
                                                        <input type="text" x-model="reklasSpekBaru.jaringan_status_tanah" placeholder="Tanah Hak Pakai RSUD"
                                                               class="w-full bg-slate-950 border border-slate-700/80 focus:border-cyan-400 focus:ring-1 focus:ring-cyan-400/30 rounded-xl px-3 py-2 text-xs text-white focus:outline-none transition-all shadow-inner">
                                                    </div>

                                                    <div>
                                                        <label class="block text-slate-400 text-[10px] mb-1 font-semibold">Kode Aset Tanah</label>
                                                        <input type="text" x-model="reklasSpekBaru.jaringan_kode_aset_tanah" placeholder="1.3.1.01.01.02.013"
                                                               class="w-full bg-slate-950 border border-slate-700/80 focus:border-cyan-400 focus:ring-1 focus:ring-cyan-400/30 rounded-xl px-3 py-2 text-xs text-emerald-400 font-mono font-semibold focus:outline-none transition-all shadow-inner">
                                                    </div>
                                                </div>

                                                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                                    <div>
                                                        <label class="block text-slate-400 text-[10px] mb-1 font-semibold">Jaringan Baru</label>
                                                        <select x-model="reklasSpekBaru.jaringan_is_baru"
                                                                @change="if (reklasSpekBaru.jaringan_is_baru === 'Baru') { reklasSpekBaru.jaringan_kapitalisasi_tahun_induk = ''; reklasSpekBaru.jaringan_kapitalisasi_nilai_induk = 0; }"
                                                                class="w-full bg-slate-950 border border-slate-700/80 focus:border-cyan-400 focus:ring-1 focus:ring-cyan-400/30 rounded-xl px-3 py-2 text-xs text-white focus:outline-none transition-all shadow-inner cursor-pointer font-medium">
                                                            <option value="Baru">Baru</option>
                                                            <option value="Lama">Lama</option>
                                                        </select>
                                                    </div>

                                                    <div>
                                                        <label class="block text-slate-400 text-[10px] mb-1 font-semibold">Tahun Induk</label>
                                                        <input type="text" x-model="reklasSpekBaru.jaringan_kapitalisasi_tahun_induk"
                                                               :disabled="reklasSpekBaru.jaringan_is_baru === 'Baru'"
                                                               :class="reklasSpekBaru.jaringan_is_baru === 'Baru' ? 'opacity-40 cursor-not-allowed bg-slate-900/60 border-slate-800 text-slate-500' : 'bg-slate-950 border-slate-700/80 focus:border-cyan-400 text-white'"
                                                               placeholder="2021"
                                                               class="w-full border rounded-xl px-3 py-2 text-xs font-mono transition-all shadow-inner">
                                                    </div>

                                                    <div>
                                                        <label class="block text-slate-400 text-[10px] mb-1 font-semibold">Nilai Induk</label>
                                                        <input type="text"
                                                               :disabled="reklasSpekBaru.jaringan_is_baru === 'Baru'"
                                                               :class="reklasSpekBaru.jaringan_is_baru === 'Baru' ? 'opacity-40 cursor-not-allowed bg-slate-900/60 border-slate-800 text-slate-500' : 'bg-slate-950 border-slate-700/80 focus:border-cyan-400 text-amber-300 font-bold'"
                                                               :value="reklasSpekBaru.jaringan_is_baru === 'Baru' ? '' : (reklasSpekBaru.jaringan_kapitalisasi_nilai_induk ? Number(reklasSpekBaru.jaringan_kapitalisasi_nilai_induk).toLocaleString('id-ID') : '')"
                                                               @input="
                                                                   let raw = $event.target.value.replace(/\D/g, '');
                                                                   reklasSpekBaru.jaringan_kapitalisasi_nilai_induk = raw ? parseInt(raw, 10) : 0;
                                                                   $event.target.value = raw ? Number(raw).toLocaleString('id-ID') : '';
                                                               "
                                                               placeholder="850.000.000"
                                                               class="w-full border rounded-xl px-3 py-2 text-xs font-mono transition-all shadow-inner">
                                                    </div>
                                                </div>
                                            </div>

                                        </div>

                                        <!-- Baris 3: Alamat / Letak Jaringan di RSUD -->
                                        <div class="space-y-1">
                                            <label class="block text-[10px] font-bold text-slate-300 uppercase tracking-wider">
                                                Alamat / Letak Ruas Jaringan di Kompleks RSUD:
                                            </label>
                                            <input type="text" x-model="reklasSpekBaru.jaringan_alamat" placeholder="Contoh: Sayap Timur Kompleks RSUD Dr. H. Koesnandi"
                                                   class="w-full bg-slate-950 border border-slate-700/80 focus:border-cyan-400 focus:ring-1 focus:ring-cyan-400/30 rounded-xl px-3.5 py-2 text-xs text-white placeholder-slate-500 focus:outline-none transition-all shadow-inner">
                                        </div>
                                    </div>
                                </template>

                                <!-- Form Spesifik: KIB E - Aset Tetap Lainnya (Termasuk Sewa/Kemitraan Fisik Lainnya) -->
                                <template x-if="reklasTujuanKib === 'KIB E' || (reklasTujuanKib === 'KEMITRAAN' && getReklasKemitraanPhysicalType() === 'lainnya')">
                                    <div class="space-y-4">
                                        <!-- Header Card KIB E -->
                                        <div class="flex items-center justify-between pb-1 border-b border-slate-800/80">
                                            <div class="flex items-center space-x-2">
                                                <span class="w-7 h-7 rounded-lg bg-purple-500/20 text-purple-300 flex items-center justify-center text-sm border border-purple-500/40">📦</span>
                                                <div>
                                                    <span class="text-[11px] font-extrabold text-purple-300 uppercase tracking-wider">
                                                        <span x-text="reklasTujuanKib === 'KEMITRAAN' ? 'Spesifikasi Fisik Aset Tetap Lainnya (Kemitraan):' : 'Spesifikasi Aset Tetap Lainnya (KIB E):'"></span>
                                                    </span>
                                                    <p class="text-[10px] text-slate-400">Buku Perpustakaan Medis, Kesenian/Budaya &amp; Ornamen, atau Hewan &amp; Tanaman RSUD.</p>
                                                </div>
                                            </div>
                                            <div class="flex items-center gap-2">
                                                <!-- Extracom vs Reguler Indicator Badge Toggle -->
                                                <button type="button" 
                                                        x-show="reklasTujuanKib !== 'KEMITRAAN'"
                                                        class="px-2.5 py-0.5 rounded-md text-[10px] font-bold border transition-all flex items-center gap-1 cursor-pointer"
                                                        :class="isTargetExtracom() ? 'bg-cyan-500/20 text-cyan-300 border-cyan-500/40 shadow-sm hover:bg-cyan-500/30' : 'bg-purple-500/20 text-purple-300 border-purple-500/40 hover:bg-purple-500/30'"
                                                        @click="if (reklasSpekBaru) { reklasSpekBaru.is_extracom = !isTargetExtracom(); syncCurrentSpekToActiveItem(); }"
                                                        title="Klik untuk beralih mode Extracom / Reguler secara manual">
                                                    <span x-text="isTargetExtracom() ? '📦 Ekstrakomtabel (≤ 300rb)' : '⚙️ Aset Tetap Reguler'"></span>
                                                    <span class="text-[9px] opacity-60">⇄ Ubah</span>
                                                </button>
                                                <span x-show="reklasTujuanKib === 'KEMITRAAN'" class="text-[9.5px] px-2.5 py-0.5 rounded-md font-bold border bg-cyan-500/15 text-cyan-300 border-cyan-500/30 flex items-center gap-1">
                                                    <span>🤝</span>
                                                    <span>Objek Fisik Kemitraan</span>
                                                </span>
                                                <span class="text-[9.5px] px-2.5 py-0.5 rounded-full bg-purple-500/20 text-purple-300 border border-purple-500/30 font-bold font-mono">
                                                    KIB E &bull; 1.3.5 / 1.5.2
                                                </span>
                                            </div>
                                        </div>

                                        <!-- KASUS A: EXTRACOM (KIB E EKSTRAKOMTABEL) -->
                                        <div x-show="isTargetExtracom()" class="space-y-4">
                                            <!-- Single Cohesive Card: Spesifikasi Fisik KIB E Extracom -->
                                            <div class="p-4 sm:p-5 rounded-2xl bg-slate-900/80 border border-slate-800 space-y-4 shadow-md">
                                                <div class="flex items-center justify-between border-b border-slate-800 pb-2">
                                                    <span class="text-xs font-bold text-amber-400 block uppercase tracking-wider flex items-center space-x-1.5">
                                                        <span>📚 SPESIFIKASI &amp; IDENTITAS FISIK (EKSTRAKOMTABEL KIB E):</span>
                                                    </span>
                                                    <span class="text-[9px] px-2 py-0.5 rounded-md bg-cyan-500/10 text-cyan-300 border border-cyan-500/20 font-bold">
                                                        Ekstrakomtabel KIB E (≤ 300rb)
                                                    </span>
                                                </div>

                                                <!-- Nama Barang (PMDN 108) Khusus Extracom KIB E -->
                                                <div>
                                                    <label class="block text-slate-400 text-[10px] mb-1 font-semibold flex items-center justify-between">
                                                        <span>Nama Barang (PMDN 108)</span>
                                                        <span class="text-[9px] text-amber-400 font-bold flex items-center space-x-1">
                                                            <span>🔒</span>
                                                            <span>Otomatis Sesuai Akun 108</span>
                                                        </span>
                                                    </label>
                                                    <input type="text" 
                                                           :value="reklasSubSubRincianNama || reklasSubRincianNama || reklasSpekBaru.item_nama || selectedAstapReklas?.nama_barang || 'Aset Tetap Lainnya'"
                                                           readonly
                                                           class="w-full bg-slate-950/70 border border-slate-800 rounded-xl px-3 py-2 text-xs text-slate-300 font-bold cursor-not-allowed select-none focus:outline-none">
                                                </div>

                                                <!-- Baris 1: Merk/Penerbit, Type/Model & Ukuran (3 Kolom Seimbang) -->
                                                <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-3">
                                                    <div>
                                                        <label class="block text-slate-400 text-[10px] mb-1 font-semibold">
                                                            Merk / Penerbit / Pengarang <span class="text-rose-400">*</span>
                                                        </label>
                                                        <input type="text" x-model="reklasSpekBaru.lainnya_pencipta"
                                                               @input="reklasSpekBaru.lainnya_judul_pencipta = (reklasSpekBaru.lainnya_judul || reklasSpekBaru.item_nama || '') + (reklasSpekBaru.lainnya_pencipta ? ' - ' + reklasSpekBaru.lainnya_pencipta : ''); syncCurrentSpekToActiveItem();"
                                                               placeholder="Contoh: Tim Komite Medik / EGC / Olympic"
                                                               class="w-full bg-slate-950 border border-slate-700 rounded-xl px-3 py-2 text-xs text-white font-semibold focus:border-amber-500 focus:outline-none transition-all">
                                                    </div>
                                                    <div>
                                                        <label class="block text-slate-400 text-[10px] mb-1 font-semibold">
                                                            Type / Model / Edisi <span class="text-rose-400">*</span>
                                                        </label>
                                                        <input type="text" x-model="reklasSpekBaru.lainnya_spesifikasi"
                                                               @input="syncCurrentSpekToActiveItem();"
                                                               placeholder="Contoh: Buku Saku / Pedoman / Revisi 2026"
                                                               class="w-full bg-slate-950 border border-slate-700 rounded-xl px-2.5 py-2 text-xs text-white font-mono focus:border-amber-500 focus:outline-none transition-all">
                                                    </div>
                                                    <div>
                                                        <label class="block text-slate-400 text-[10px] mb-1 font-semibold">Ukuran / Format</label>
                                                        <input type="text" x-model="reklasSpekBaru.lainnya_ukuran"
                                                               @input="syncCurrentSpekToActiveItem();"
                                                               placeholder="Contoh: A4 / Folio / 120x60 cm"
                                                               class="w-full bg-slate-950 border border-slate-700 rounded-xl px-2.5 py-2 text-xs text-white focus:border-amber-500 focus:outline-none transition-all">
                                                    </div>
                                                </div>

                                                <!-- Baris 2: No Pabrik/SN/ISBN, Bahan & Kondisi (3 Kolom Seimbang) -->
                                                <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-3">
                                                    <div>
                                                        <label class="block text-slate-400 text-[10px] mb-1 font-semibold">No Pabrik / Serial / ISBN</label>
                                                        <input type="text" x-model="reklasSpekBaru.lainnya_no_pabrik"
                                                               @input="syncCurrentSpekToActiveItem();"
                                                               placeholder="ISBN 978-602-xxx / SN-EXT-2026"
                                                               class="w-full bg-slate-950 border border-slate-700 rounded-xl px-3 py-2 text-xs text-white font-mono focus:border-cyan-500 focus:outline-none transition-all">
                                                    </div>
                                                    <div>
                                                        <label class="block text-slate-400 text-[10px] mb-1 font-semibold">Bahan Pembuatan</label>
                                                        <input type="text" x-model="reklasSpekBaru.lainnya_bahan"
                                                               @input="syncCurrentSpekToActiveItem();"
                                                               placeholder="Kertas / Art Paper / Kanvas / Plastik"
                                                               class="w-full bg-slate-950 border border-slate-700 rounded-xl px-3 py-2 text-xs text-white focus:border-cyan-500 focus:outline-none transition-all">
                                                    </div>
                                                    <div>
                                                        <label class="block text-slate-400 text-[10px] mb-1 font-semibold">
                                                            Kondisi Barang <span class="text-rose-400">*</span>
                                                        </label>
                                                        <select x-model="reklasSpekBaru.kondisi"
                                                                @change="if (reklasSpekBaru) { reklasSpekBaru.lainnya_kondisi = reklasSpekBaru.kondisi; } syncCurrentSpekToActiveItem();"
                                                                class="w-full bg-slate-950 border border-slate-700 rounded-xl px-3 py-2 text-xs text-white font-bold focus:border-cyan-500 focus:outline-none transition-all cursor-pointer">
                                                            <option value="Baik">🟢 Baik (B)</option>
                                                            <option value="Kurang Baik">🟡 Kurang Baik (KB)</option>
                                                            <option value="Rusak Berat">🔴 Rusak Berat (RB)</option>
                                                        </select>
                                                    </div>
                                                </div>
                                            </div>

                                            <!-- Keterangan / Catatan Khusus Extracom KIB E -->
                                            <div class="p-3.5 rounded-2xl bg-slate-900/80 border border-slate-800 space-y-1.5 shadow-md">
                                                <label class="block text-slate-300 font-bold text-[10.5px] uppercase tracking-wider">
                                                    📝 Keterangan / Catatan Khusus Barang:
                                                </label>
                                                <input type="text" x-model="reklasSpekBaru.lainnya_keterangan"
                                                       @input="syncCurrentSpekToActiveItem();"
                                                       placeholder="Contoh: Koleksi literatur medis kemitraan / Spesifikasi khusus"
                                                       class="w-full bg-slate-950 border border-slate-700 focus:border-purple-500 rounded-xl px-3 py-2 text-xs text-white focus:outline-none transition-all">
                                            </div>
                                        </div>

                                        <!-- KASUS B: REGULER (KIB E INTRAKOMTABEL) -->
                                        <div x-show="!isTargetExtracom()" class="space-y-4">
                                            <!-- Selector Sub-Kategori KIB E (Interactive Pill Buttons) -->
                                            <div class="space-y-1.5">
                                                <label class="block text-[10px] font-bold text-slate-300 uppercase tracking-wider flex items-center justify-between">
                                                    <span>PILIH SUB-KATEGORI KIB E:</span>
                                                    <span class="text-[9px] text-purple-400 font-mono" x-text="'Aktif: ' + ((reklasSpekBaru.kib_e_type === 'kesenian') ? 'Kesenian (1.3.5.02)' : ((reklasSpekBaru.kib_e_type === 'hewan_tumbuhan') ? 'Hewan/Tanaman (1.3.5.03)' : 'Buku Perpustakaan (1.3.5.01)'))"></span>
                                                </label>
                                                <div class="grid grid-cols-1 sm:grid-cols-3 gap-2">
                                                    <button type="button" @click="reklasSpekBaru.kib_e_type = 'buku'; syncCurrentSpekToActiveItem();"
                                                            :class="(reklasSpekBaru.kib_e_type || 'buku') === 'buku' ? 'border-amber-500/80 bg-amber-950/40 text-amber-200 ring-1 ring-amber-500/50 shadow-sm' : 'border-slate-800 bg-slate-950/60 text-slate-400 hover:text-slate-200'"
                                                            class="p-2.5 rounded-xl border transition-all cursor-pointer flex items-center justify-between text-left">
                                                        <div class="flex items-center space-x-2">
                                                            <span class="text-base">📚</span>
                                                            <div>
                                                                <div class="text-xs font-bold">Buku Perpustakaan</div>
                                                                <div class="text-[9px] font-mono text-slate-400">Kode 1.3.5.01</div>
                                                            </div>
                                                        </div>
                                                        <span x-show="(reklasSpekBaru.kib_e_type || 'buku') === 'buku'" class="text-amber-400 font-bold text-xs">✓</span>
                                                    </button>
                                                    <button type="button" @click="reklasSpekBaru.kib_e_type = 'kesenian'; syncCurrentSpekToActiveItem();"
                                                            :class="reklasSpekBaru.kib_e_type === 'kesenian' ? 'border-purple-500/80 bg-purple-950/40 text-purple-200 ring-1 ring-purple-500/50 shadow-sm' : 'border-slate-800 bg-slate-950/60 text-slate-400 hover:text-slate-200'"
                                                            class="p-2.5 rounded-xl border transition-all cursor-pointer flex items-center justify-between text-left">
                                                        <div class="flex items-center space-x-2">
                                                            <span class="text-base">🎨</span>
                                                            <div>
                                                                <div class="text-xs font-bold">Kesenian &amp; Budaya</div>
                                                                <div class="text-[9px] font-mono text-slate-400">Kode 1.3.5.02</div>
                                                            </div>
                                                        </div>
                                                        <span x-show="reklasSpekBaru.kib_e_type === 'kesenian'" class="text-purple-400 font-bold text-xs">✓</span>
                                                    </button>
                                                    <button type="button" @click="reklasSpekBaru.kib_e_type = 'hewan_tumbuhan'; syncCurrentSpekToActiveItem();"
                                                            :class="reklasSpekBaru.kib_e_type === 'hewan_tumbuhan' ? 'border-emerald-500/80 bg-emerald-950/40 text-emerald-200 ring-1 ring-emerald-500/50 shadow-sm' : 'border-slate-800 bg-slate-950/60 text-slate-400 hover:text-slate-200'"
                                                            class="p-2.5 rounded-xl border transition-all cursor-pointer flex items-center justify-between text-left">
                                                        <div class="flex items-center space-x-2">
                                                            <span class="text-base">🌿</span>
                                                            <div>
                                                                <div class="text-xs font-bold">Hewan &amp; Tanaman</div>
                                                                <div class="text-[9px] font-mono text-slate-400">Kode 1.3.5.03</div>
                                                            </div>
                                                        </div>
                                                        <span x-show="reklasSpekBaru.kib_e_type === 'hewan_tumbuhan'" class="text-emerald-400 font-bold text-xs">✓</span>
                                                    </button>
                                                </div>
                                            </div>

                                            <!-- 1. Form Sub-Kategori: Buku Perpustakaan / Literatur Medis -->
                                            <div x-show="(reklasSpekBaru.kib_e_type || 'buku') === 'buku'" class="p-3.5 rounded-2xl bg-slate-950/70 border border-amber-500/30 space-y-3">
                                                <div class="flex items-center justify-between border-b border-slate-800/80 pb-1.5">
                                                    <span class="text-[10.5px] font-extrabold text-amber-300 uppercase tracking-wider flex items-center gap-1.5">
                                                        <span>📚</span>
                                                        <span>Atribut Buku Perpustakaan / Literatur Medis:</span>
                                                    </span>
                                                    <span class="text-[9px] px-2 py-0.5 rounded bg-amber-500/10 text-amber-300 border border-amber-500/20 font-bold">KIB E Buku</span>
                                                </div>
                                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                                    <div class="sm:col-span-2">
                                                        <label class="block text-[10px] font-bold text-slate-300 uppercase tracking-wider mb-1">
                                                            Judul Buku / Nama Literatur <span class="text-rose-400">*</span>
                                                        </label>
                                                        <input type="text" x-model="reklasSpekBaru.lainnya_judul"
                                                               @input="reklasSpekBaru.lainnya_nama_barang = reklasSpekBaru.lainnya_judul; reklasSpekBaru.lainnya_judul_pencipta = (reklasSpekBaru.lainnya_judul || '') + (reklasSpekBaru.lainnya_pencipta ? ' - ' + reklasSpekBaru.lainnya_pencipta : ''); syncCurrentSpekToActiveItem();"
                                                               placeholder="Contoh: Pedoman Standar Pelayanan Klinis & Formularium RSUD..."
                                                               class="w-full bg-slate-900 border border-slate-700 focus:border-amber-400 rounded-xl px-3 py-2 text-xs text-white font-semibold focus:outline-none transition-all">
                                                    </div>
                                                    <div>
                                                        <label class="block text-[10px] font-bold text-slate-300 uppercase tracking-wider mb-1">Pengarang / Pencipta / Penerbit:</label>
                                                        <input type="text" x-model="reklasSpekBaru.lainnya_pencipta"
                                                               @input="reklasSpekBaru.lainnya_judul_pencipta = (reklasSpekBaru.lainnya_judul || '') + (reklasSpekBaru.lainnya_pencipta ? ' - ' + reklasSpekBaru.lainnya_pencipta : ''); syncCurrentSpekToActiveItem();"
                                                               placeholder="Contoh: Tim Komite Medik RSUD / Penerbit EGC"
                                                               class="w-full bg-slate-900 border border-slate-700 focus:border-amber-400 rounded-xl px-3 py-2 text-xs text-white focus:outline-none transition-all">
                                                    </div>
                                                    <div>
                                                        <label class="block text-[10px] font-bold text-slate-300 uppercase tracking-wider mb-1">Spesifikasi / Edisi / Cetakan:</label>
                                                        <input type="text" x-model="reklasSpekBaru.lainnya_spesifikasi"
                                                               @input="syncCurrentSpekToActiveItem();"
                                                               placeholder="Contoh: Edisi Revisi 2026 / Cetakan Lux Hardcover"
                                                               class="w-full bg-slate-900 border border-slate-700 focus:border-amber-400 rounded-xl px-3 py-2 text-xs text-white focus:outline-none transition-all">
                                                    </div>
                                                    <div>
                                                        <label class="block text-[10px] font-bold text-slate-300 uppercase tracking-wider mb-1">Bahan Pembuatan / Cover:</label>
                                                        <input type="text" x-model="reklasSpekBaru.lainnya_bahan"
                                                               @input="syncCurrentSpekToActiveItem();"
                                                               placeholder="Contoh: Kertas Art Paper / Hardcover / HVS"
                                                               class="w-full bg-slate-900 border border-slate-700 focus:border-amber-400 rounded-xl px-3 py-2 text-xs text-white focus:outline-none transition-all">
                                                    </div>
                                                    <div>
                                                        <label class="block text-[10px] font-bold text-slate-300 uppercase tracking-wider mb-1">Kondisi Fisik Buku:</label>
                                                        <select x-model="reklasSpekBaru.kondisi"
                                                                @change="if (reklasSpekBaru) { reklasSpekBaru.lainnya_kondisi = reklasSpekBaru.kondisi; } syncCurrentSpekToActiveItem();"
                                                                class="w-full bg-slate-900 border border-slate-700 focus:border-amber-400 rounded-xl px-3 py-2 text-xs text-white font-bold focus:outline-none transition-all cursor-pointer">
                                                            <option value="Baik">🟢 Baik (B)</option>
                                                            <option value="Kurang Baik">🟡 Kurang Baik (KB)</option>
                                                            <option value="Rusak Berat">🔴 Rusak Berat (RB)</option>
                                                        </select>
                                                    </div>
                                                </div>
                                            </div>

                                            <!-- 2. Form Sub-Kategori: Kesenian & Budaya / Ornamen -->
                                            <div x-show="reklasSpekBaru.kib_e_type === 'kesenian'" class="p-3.5 rounded-2xl bg-slate-950/70 border border-purple-500/30 space-y-3">
                                                <div class="flex items-center justify-between border-b border-slate-800/80 pb-1.5">
                                                    <span class="text-[10.5px] font-extrabold text-purple-300 uppercase tracking-wider flex items-center gap-1.5">
                                                        <span>🎨</span>
                                                        <span>Atribut Benda Seni, Budaya &amp; Ornamen:</span>
                                                    </span>
                                                    <span class="text-[9px] px-2 py-0.5 rounded bg-purple-500/10 text-purple-300 border border-purple-500/20 font-bold">KIB E Kesenian</span>
                                                </div>
                                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                                    <div class="sm:col-span-2">
                                                        <label class="block text-[10px] font-bold text-slate-300 uppercase tracking-wider mb-1">
                                                            Judul Karya Seni / Nama Barang <span class="text-rose-400">*</span>
                                                        </label>
                                                        <input type="text" x-model="reklasSpekBaru.lainnya_judul"
                                                               @input="reklasSpekBaru.lainnya_nama_barang = reklasSpekBaru.lainnya_judul; reklasSpekBaru.lainnya_judul_pencipta = (reklasSpekBaru.lainnya_judul || '') + (reklasSpekBaru.lainnya_pencipta ? ' - ' + reklasSpekBaru.lainnya_pencipta : ''); syncCurrentSpekToActiveItem();"
                                                               placeholder="Contoh: Lukisan Sejarah Pelayanan RSUD Bondowoso / Patung Ornamen Medis"
                                                               class="w-full bg-slate-900 border border-slate-700 focus:border-purple-400 rounded-xl px-3 py-2 text-xs text-white font-semibold focus:outline-none transition-all">
                                                    </div>
                                                    <div>
                                                        <label class="block text-[10px] font-bold text-slate-300 uppercase tracking-wider mb-1">Pencipta / Seniman:</label>
                                                        <input type="text" x-model="reklasSpekBaru.lainnya_pencipta"
                                                               @input="reklasSpekBaru.lainnya_judul_pencipta = (reklasSpekBaru.lainnya_judul || '') + (reklasSpekBaru.lainnya_pencipta ? ' - ' + reklasSpekBaru.lainnya_pencipta : ''); syncCurrentSpekToActiveItem();"
                                                               placeholder="Contoh: Sanggar Seni Rupa Bondowoso"
                                                               class="w-full bg-slate-900 border border-slate-700 focus:border-purple-400 rounded-xl px-3 py-2 text-xs text-white focus:outline-none transition-all">
                                                    </div>
                                                    <div>
                                                        <label class="block text-[10px] font-bold text-slate-300 uppercase tracking-wider mb-1">Asal Daerah / Wilayah:</label>
                                                        <input type="text" x-model="reklasSpekBaru.lainnya_asal_daerah"
                                                               @input="syncCurrentSpekToActiveItem();"
                                                               placeholder="Contoh: Bondowoso, Jawa Timur"
                                                               class="w-full bg-slate-900 border border-slate-700 focus:border-purple-400 rounded-xl px-3 py-2 text-xs text-white focus:outline-none transition-all">
                                                    </div>
                                                    <!-- Baris 3 Kolom Seimbang: Bahan, Ukuran & Kondisi Fisik -->
                                                    <div class="sm:col-span-2 grid grid-cols-1 sm:grid-cols-3 gap-3">
                                                        <div>
                                                            <label class="block text-[10px] font-bold text-slate-300 uppercase tracking-wider mb-1">Bahan Pembuatan:</label>
                                                            <input type="text" x-model="reklasSpekBaru.lainnya_bahan"
                                                                   @input="syncCurrentSpekToActiveItem();"
                                                                   placeholder="Contoh: Kanvas Cat Minyak / Logam Perunggu / Kayu Jati"
                                                                   class="w-full bg-slate-900 border border-slate-700 focus:border-purple-400 rounded-xl px-3 py-2 text-xs text-white focus:outline-none transition-all">
                                                        </div>
                                                        <div>
                                                            <label class="block text-[10px] font-bold text-slate-300 uppercase tracking-wider mb-1">Ukuran / Dimensi:</label>
                                                            <input type="text" x-model="reklasSpekBaru.lainnya_ukuran"
                                                                   @input="syncCurrentSpekToActiveItem();"
                                                                   placeholder="Contoh: 150 x 200 cm / Tinggi 1.8 Meter"
                                                                   class="w-full bg-slate-900 border border-slate-700 focus:border-purple-400 rounded-xl px-3 py-2 text-xs text-white focus:outline-none transition-all">
                                                        </div>
                                                        <div>
                                                            <label class="block text-[10px] font-bold text-slate-300 uppercase tracking-wider mb-1">Kondisi Fisik Barang:</label>
                                                            <select x-model="reklasSpekBaru.kondisi"
                                                                    @change="if (reklasSpekBaru) { reklasSpekBaru.lainnya_kondisi = reklasSpekBaru.kondisi; } syncCurrentSpekToActiveItem();"
                                                                    class="w-full bg-slate-900 border border-slate-700 focus:border-purple-400 rounded-xl px-3 py-2 text-xs text-white font-bold focus:outline-none transition-all cursor-pointer">
                                                                <option value="Baik">🟢 Baik (B)</option>
                                                                <option value="Kurang Baik">🟡 Kurang Baik (KB)</option>
                                                                <option value="Rusak Berat">🔴 Rusak Berat (RB)</option>
                                                            </select>
                                                        </div>
                                                    </div>
                                                    <div class="sm:col-span-2">
                                                        <label class="block text-[10px] font-bold text-slate-300 uppercase tracking-wider mb-1">Spesifikasi / Deskripsi Karya:</label>
                                                        <input type="text" x-model="reklasSpekBaru.lainnya_spesifikasi"
                                                               @input="syncCurrentSpekToActiveItem();"
                                                               placeholder="Contoh: Pigura ukir kayu mahoni gold, terpajang di lobi utama RSUD"
                                                               class="w-full bg-slate-900 border border-slate-700 focus:border-purple-400 rounded-xl px-3 py-2 text-xs text-white focus:outline-none transition-all">
                                                    </div>
                                                </div>
                                            </div>

                                            <!-- 3. Form Sub-Kategori: Hewan & Tanaman -->
                                            <div x-show="reklasSpekBaru.kib_e_type === 'hewan_tumbuhan'" class="p-3.5 rounded-2xl bg-slate-950/70 border border-emerald-500/30 space-y-3">
                                                <div class="flex items-center justify-between border-b border-slate-800/80 pb-1.5">
                                                    <span class="text-[10.5px] font-extrabold text-emerald-300 uppercase tracking-wider flex items-center gap-1.5">
                                                        <span>🌿</span>
                                                        <span>Atribut Hewan, Ternak &amp; Tanaman:</span>
                                                    </span>
                                                    <span class="text-[9px] px-2 py-0.5 rounded bg-emerald-500/10 text-emerald-300 border border-emerald-500/20 font-bold">KIB E Flora/Fauna</span>
                                                </div>
                                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                                    <div class="sm:col-span-2">
                                                        <label class="block text-[10px] font-bold text-slate-300 uppercase tracking-wider mb-1">
                                                            Jenis Hewan / Tanaman <span class="text-rose-400">*</span>
                                                        </label>
                                                        <input type="text" x-model="reklasSpekBaru.lainnya_judul"
                                                               @input="reklasSpekBaru.lainnya_nama_barang = reklasSpekBaru.lainnya_judul; reklasSpekBaru.lainnya_judul_pencipta = (reklasSpekBaru.lainnya_judul || '') + (reklasSpekBaru.lainnya_pencipta ? ' - ' + reklasSpekBaru.lainnya_pencipta : ''); syncCurrentSpekToActiveItem();"
                                                               placeholder="Contoh: Pohon Ketapang Kencana / Palem Raja / Tanaman Hias Lanskap"
                                                               class="w-full bg-slate-900 border border-slate-700 focus:border-emerald-400 rounded-xl px-3 py-2 text-xs text-white font-semibold focus:outline-none transition-all">
                                                    </div>
                                                    <!-- Baris 3 Kolom Seimbang: Ukuran, Asal Usul & Kondisi Fisik -->
                                                    <div class="sm:col-span-2 grid grid-cols-1 sm:grid-cols-3 gap-3">
                                                        <div>
                                                            <label class="block text-[10px] font-bold text-slate-300 uppercase tracking-wider mb-1">Ukuran / Tinggi / Usia:</label>
                                                            <input type="text" x-model="reklasSpekBaru.lainnya_ukuran"
                                                                   @input="syncCurrentSpekToActiveItem();"
                                                                   placeholder="Contoh: Tinggi 3.5 Meter / Usia 2 Tahun"
                                                                   class="w-full bg-slate-900 border border-slate-700 focus:border-emerald-400 rounded-xl px-3 py-2 text-xs text-white focus:outline-none transition-all">
                                                        </div>
                                                        <div>
                                                            <label class="block text-[10px] font-bold text-slate-300 uppercase tracking-wider mb-1">Asal Usul / Bibit:</label>
                                                            <input type="text" x-model="reklasSpekBaru.lainnya_asal_daerah"
                                                                   @input="syncCurrentSpekToActiveItem();"
                                                                   placeholder="Contoh: Balai Pembibitan Pertanian Jawa Timur"
                                                                   class="w-full bg-slate-900 border border-slate-700 focus:border-emerald-400 rounded-xl px-3 py-2 text-xs text-white focus:outline-none transition-all">
                                                        </div>
                                                        <div>
                                                            <label class="block text-[10px] font-bold text-slate-300 uppercase tracking-wider mb-1">Kondisi Fisik Hewan / Tanaman:</label>
                                                            <select x-model="reklasSpekBaru.kondisi"
                                                                    @change="if (reklasSpekBaru) { reklasSpekBaru.lainnya_kondisi = reklasSpekBaru.kondisi; } syncCurrentSpekToActiveItem();"
                                                                    class="w-full bg-slate-900 border border-slate-700 focus:border-emerald-400 rounded-xl px-3 py-2 text-xs text-white font-bold focus:outline-none transition-all cursor-pointer">
                                                                <option value="Baik">🟢 Baik (B)</option>
                                                                <option value="Kurang Baik">🟡 Kurang Baik (KB)</option>
                                                                <option value="Rusak Berat">🔴 Rusak Berat (RB)</option>
                                                            </select>
                                                        </div>
                                                    </div>
                                                    <div class="sm:col-span-2">
                                                        <label class="block text-[10px] font-bold text-slate-300 uppercase tracking-wider mb-1">Keterangan / Lokasi Penghijauan:</label>
                                                        <input type="text" x-model="reklasSpekBaru.lainnya_spesifikasi"
                                                               @input="syncCurrentSpekToActiveItem();"
                                                               placeholder="Contoh: Penghijauan Taman Lobi Rawat Jalan RSUD Dr. H. Koesnandi"
                                                               class="w-full bg-slate-900 border border-slate-700 focus:border-emerald-400 rounded-xl px-3 py-2 text-xs text-white focus:outline-none transition-all">
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </template>

                                <!-- Form Spesifik: ATB - Aset Tak Berwujud -->
                                <template x-if="reklasTujuanKib === 'ATB'">
                                    <div class="space-y-3">
                                        <!-- Judul / Nama Software -->
                                        <div>
                                            <label class="block text-slate-400 text-[10px] mb-1 font-semibold">Judul / Nama Software &amp; Lisensi</label>
                                            <input type="text" 
                                                   x-model="reklasSpekBaru.atb_judul_nama" 
                                                   @input="reklasSpekBaru.atb_nama_software = reklasSpekBaru.atb_judul_nama; syncCurrentSpekToActiveItem();"
                                                   placeholder="Aplikasi SIMAT-RK (Sistem Informasi Manajemen Aset)..."
                                                   class="w-full bg-slate-950 border border-slate-700 rounded-xl px-3 py-2 text-xs text-white focus:outline-none focus:border-cyan-500">
                                        </div>

                                        <!-- Pencipta / Vendor -->
                                        <div>
                                            <label class="block text-slate-400 text-[10px] mb-1 font-semibold">Pencipta / Vendor / Pengembang</label>
                                            <input type="text" 
                                                   x-model="reklasSpekBaru.atb_pencipta" 
                                                   @input="reklasSpekBaru.atb_pengembang = reklasSpekBaru.atb_pencipta; syncCurrentSpekToActiveItem();"
                                                   placeholder="Tim IT SIMRS RSUD & Pengembang Sistem"
                                                   class="w-full bg-slate-950 border border-slate-700 rounded-xl px-3 py-2 text-xs text-white focus:outline-none focus:border-cyan-500">
                                        </div>

                                        <!-- Spesifikasi -->
                                        <div>
                                            <label class="block text-slate-400 text-[10px] mb-1 font-semibold">Spesifikasi Software / Hak Cipta</label>
                                            <textarea rows="2" 
                                                      x-model="reklasSpekBaru.atb_spesifikasi" 
                                                      @input="syncCurrentSpekToActiveItem();"
                                                      placeholder="Web-Based, Multi-Role Access, Integrasi SatuSehat & RME..."
                                                      class="w-full bg-slate-950 border border-slate-700 rounded-xl px-3 py-2 text-xs text-cyan-300 focus:outline-none focus:border-cyan-500 resize-none"></textarea>
                                        </div>
                                    </div>
                                </template>

                                <!-- Form Spesifik: ASET LAIN - Aset Lain-Lain (1.5.4) -->
                                <template x-if="reklasTujuanKib === 'ASET LAIN' || reklasTujuanKib === 'ASET LAIN-LAIN'">
                                    <div class="space-y-3">
                                        <div class="p-3.5 rounded-2xl bg-slate-950/70 border border-violet-500/30 space-y-3 shadow-inner">
                                            <div class="flex items-center justify-between">
                                                <label class="block text-[11px] font-extrabold text-violet-300 uppercase tracking-wider flex items-center gap-1.5">
                                                    <span>📦</span>
                                                    <span>Kondisi &amp; Status Aset Lain-Lain (Akun 1.5.4):</span>
                                                </label>
                                                <span class="px-2 py-0.5 rounded-full text-[10px] font-mono font-extrabold"
                                                      :class="(reklasSpekBaru.aset_lain_kondisi === 'Baik' || reklasSpekBaru.kondisi === 'Baik') ? 'bg-emerald-500/20 text-emerald-300 border border-emerald-500/40' : ((reklasSpekBaru.aset_lain_kondisi === 'Kurang Baik' || reklasSpekBaru.kondisi === 'Kurang Baik') ? 'bg-amber-500/20 text-amber-300 border border-amber-500/40' : 'bg-rose-500/20 text-rose-300 border border-rose-500/40')"
                                                      x-text="'Kondisi Terpilih: ' + (reklasSpekBaru.kondisi || 'Rusak Berat')"></span>
                                            </div>

                                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                                <div>
                                                    <label class="block text-[10px] font-bold text-slate-300 uppercase tracking-wider mb-1">Kondisi Fisik / Status Barang:</label>
                                                    <select x-model="reklasSpekBaru.aset_lain_kondisi"
                                                            @change="onAsetLainKondisiChange()"
                                                            class="w-full bg-slate-950 border border-slate-700 focus:border-violet-400 rounded-xl px-3 py-2 text-xs text-white focus:outline-none">
                                                        <option value="Rusak Berat (Menunggu Penghapusan)">🔴 Rusak Berat (Menunggu Usulan Penghapusan)</option>
                                                        <option value="KDP Dihentikan (Tidak Dilanjutkan)">🏗️ KDP Dihentikan (Tidak Dilanjutkan / Non-Operasional)</option>
                                                        <option value="Baik">🟢 Baik (Sewa Dibayar Dimuka / Pinjam Pakai / Non-Operasional)</option>
                                                        <option value="Kurang Baik">🟡 Kurang Baik (Dihentikan dari Operasional)</option>
                                                        <option value="Tidak Dapat Digunakan Lagi">⚪ Tidak Dapat Digunakan Lagi / Usang</option>
                                                        <option value="Hilang / Tidak Ditemukan">🟣 Hilang / Tidak Ditemukan</option>
                                                        <option value="Sengketa / Status Hukum">⚖️ Sengketa / Status Hukum</option>
                                                    </select>
                                                </div>
                                                <div>
                                                    <label class="block text-[10px] font-bold text-slate-300 uppercase tracking-wider mb-1">Catatan / Alasan Khusus Pengalihan:</label>
                                                    <input type="text" x-model="reklasSpekBaru.aset_lain_alasan"
                                                           @input="syncCurrentSpekToActiveItem()"
                                                           placeholder="Contoh: Dihentikan dari operasional / Rusak berat / Sewa dibayar dimuka"
                                                           class="w-full bg-slate-950 border border-slate-700 focus:border-violet-400 rounded-xl px-3 py-2 text-xs text-white focus:outline-none">
                                                </div>
                                            </div>

                                            <!-- Hint Keterangan Otomatis -->
                                            <div class="p-2.5 rounded-xl bg-violet-950/30 border border-violet-500/20 text-[11px] text-slate-300 flex items-start gap-2">
                                                <span class="text-sm shrink-0">💡</span>
                                                <div class="leading-relaxed space-y-1">
                                                    <p class="font-bold text-violet-300">Pedoman Akuntansi Permendagri 108 (Akun 1.5.4):</p>
                                                    <template x-if="reklasSubSubRincianKode && reklasSubSubRincianKode.includes('.019')">
                                                        <p class="text-emerald-300">
                                                            Rekening <strong>1.5.4.01.01.03.019 (Sewa Dibayar Dimuka)</strong> otomatis diset kondisi <strong>Baik</strong> karena mencatat hak manfaat persekot sewa aktif jangka panjang (&gt; 12 bulan).
                                                        </p>
                                                    </template>
                                                    <template x-if="reklasSubRincianKode && reklasSubRincianKode.startsWith('1.5.4.01.01.01')">
                                                        <p class="text-rose-300">
                                                            Rekening <strong>1.5.4.01.01.01 (ASET RUSAK BERAT/USANG)</strong> otomatis diset kondisi <strong>Rusak Berat</strong> untuk proses pemindahtanganan / pemusnahan BMD.
                                                        </p>
                                                    </template>
                                                    <template x-if="!reklasSubSubRincianKode?.includes('.019') && !reklasSubRincianKode?.startsWith('1.5.4.01.01.01')">
                                                        <p class="text-slate-300">
                                                            Barang yang dialihkan ke Akun 1.5.4 dibekukan dari neraca aset tetap operasional RSUD. Anda dapat menyesuaikan opsi kondisi fisik di atas sesuai fakta riil di lapangan.
                                                        </p>
                                                    </template>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </template>
                            </div>

                            <div class="p-2.5 rounded-xl bg-indigo-950/30 border border-indigo-500/20 flex items-start gap-2.5">
                                <span class="text-sm shrink-0">💡</span>
                                <p class="text-[11px] leading-relaxed text-slate-300">
                                    <strong class="text-indigo-300 font-semibold">Petunjuk:</strong> Pilih <strong class="text-white">KIB tujuan</strong> terlebih dahulu, tentukan <strong class="text-white">Sub-Rincian</strong> &amp; <strong class="text-white">Nama Barang 108</strong>, serta sesuaikan rincian spesifikasi fisik di atas.
                                </p>
                            </div>
                        </div>


                        <!-- Jika KDP: Pilihan KIB Tujuan Definitif & Kunci Progres Fisik 100% -->
                        <div x-show="reklasJenis === 'kdp'" class="space-y-3.5">
                            <!-- 1. Pilihan KIB Tujuan Definitif -->
                            <div class="p-3.5 rounded-2xl bg-slate-950/60 border border-rose-500/30 shadow-lg shadow-rose-950/20 space-y-2">
                                <div class="flex items-center justify-between">
                                    <label class="block text-rose-300 font-bold text-[11px] uppercase tracking-wider flex items-center space-x-1.5">
                                        <span>🏗️</span>
                                        <span>Alihkan KDP Selesai ke KIB Definitif:</span>
                                    </label>
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-rose-500/20 text-rose-300 border border-rose-500/40">
                                        KIB F &rarr; Definitif
                                    </span>
                                </div>
                                <select x-model="reklasTujuanKib"
                                        class="w-full bg-slate-900 border border-rose-500/40 rounded-xl px-3 py-2.5 text-xs font-bold text-white focus:outline-none focus:border-rose-400 focus:ring-1 focus:ring-rose-400/50 transition-all cursor-pointer">
                                    <option value="KIB C">🏛️ KIB C - Gedung &amp; Bangunan (Definitif)</option>
                                    <option value="KIB D">🛣️ KIB D - Jalan, Jaringan &amp; Irigasi (Definitif)</option>
                                </select>
                                <p class="text-[10px] text-slate-400 leading-relaxed">
                                    Akumulasi belanja modal KDP akan dikapitalisasi dan dibukukan sebagai aset tetap definitif pada kelompok KIB di atas.
                                </p>
                            </div>

                            <!-- 2. Panel Transformasi Progres Fisik Konstruksi (Otomatis 100% Selesai) -->
                            <div class="p-4 rounded-2xl bg-gradient-to-br from-emerald-950/40 via-slate-950/70 to-slate-900 border border-emerald-500/40 shadow-xl shadow-emerald-950/30 space-y-3">
                                <div class="flex items-center justify-between">
                                    <div class="flex items-center space-x-2">
                                        <span class="p-1.5 rounded-lg bg-emerald-500/20 text-emerald-400 border border-emerald-500/30 text-xs">
                                            ✅
                                        </span>
                                        <div>
                                            <h4 class="text-xs font-black text-white tracking-wide">Transformasi Progres Fisik KDP</h4>
                                            <p class="text-[10px] text-emerald-300/80">Syarat mutlak kapitalisasi KDP ke aset definitif</p>
                                        </div>
                                    </div>
                                    <span class="inline-flex items-center space-x-1 px-2.5 py-1 rounded-full text-[10px] font-black bg-emerald-500/20 text-emerald-300 border border-emerald-500/40 shadow-sm animate-pulse">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span>
                                        <span>DIKUNCI 100%</span>
                                    </span>
                                </div>

                                <!-- Komparasi Progres Semula vs Progres Baru -->
                                <div class="grid grid-cols-1 sm:grid-cols-11 gap-2.5 items-center bg-slate-900/80 p-3 rounded-xl border border-slate-800">
                                    <!-- Progres Awal -->
                                    <div class="sm:col-span-5 bg-slate-950/80 p-2.5 rounded-lg border border-slate-800/80 flex items-center justify-between">
                                        <div>
                                            <span class="text-[9.5px] font-bold text-slate-400 uppercase tracking-wider block">Progres Semula (KIB F):</span>
                                            <span class="text-xs font-extrabold text-amber-300 font-mono" x-text="(reklasKdpProgresAwal || 0) + '% Fisik'"></span>
                                        </div>
                                        <span class="text-[10px] px-2 py-0.5 rounded bg-amber-500/10 text-amber-300 border border-amber-500/20 font-semibold">
                                            Dalam Pengerjaan
                                        </span>
                                    </div>

                                    <!-- Indikator Panah -->
                                    <div class="sm:col-span-1 text-center py-1 sm:py-0">
                                        <span class="text-emerald-400 font-black text-sm">&rarr;</span>
                                    </div>

                                    <!-- Progres Baru (100%) -->
                                    <div class="sm:col-span-5 bg-emerald-950/40 p-2.5 rounded-lg border border-emerald-500/40 flex items-center justify-between">
                                        <div>
                                            <span class="text-[9.5px] font-bold text-emerald-300 uppercase tracking-wider block">Progres Baru (Definitif):</span>
                                            <span class="text-xs font-black text-emerald-200 font-mono">100% Selesai Penuh</span>
                                        </div>
                                        <span class="text-[10px] px-2 py-0.5 rounded bg-emerald-500/20 text-emerald-300 border border-emerald-500/40 font-bold">
                                            Terbit BAST 100%
                                        </span>
                                    </div>
                                </div>

                                <!-- Progress Bar Visual 100% -->
                                <div class="space-y-1">
                                    <div class="flex justify-between text-[10px] font-medium text-slate-400">
                                        <span>Tingkat Kesiapan Aset:</span>
                                        <span class="font-mono font-bold text-emerald-300">100% (Pekerjaan Fisik Selesai)</span>
                                    </div>
                                    <div class="w-full bg-slate-950 rounded-full h-2.5 p-0.5 border border-slate-800 overflow-hidden">
                                        <div class="bg-gradient-to-r from-emerald-500 via-teal-400 to-cyan-400 h-1.5 rounded-full w-full transition-all duration-500 shadow-sm shadow-emerald-500/50"></div>
                                    </div>
                                </div>

                                <!-- Catatan Akuntansi & Neraca RSUD -->
                                <div class="p-2.5 rounded-xl bg-slate-950/70 border border-slate-800 text-[10.5px] text-slate-300 leading-relaxed flex items-start space-x-2">
                                    <span class="text-emerald-400 text-xs shrink-0 mt-0.5">ℹ️</span>
                                    <div>
                                        <strong class="text-white">Dampak Buku &amp; Neraca:</strong> Saldo <span class="text-rose-300 font-mono font-bold">KIB F (Konstruksi)</span> akan dinihilkan / berkurang (-) di neraca, dan berpindah menjadi <span class="text-emerald-300 font-mono font-bold" x-text="reklasTujuanKib || 'KIB Definitif'"></span> aktif (+) yang siap dioperasikan serta dihitung penyusutannya.
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Jika Koreksi Nilai / Audit BPK (Koreksi Lain-Lain) -->
                        <div x-show="reklasJenis === 'koreksi_nilai'" class="space-y-4">
                            <!-- 1. Pilihan 3 Sub-Kategori Koreksi Nilai Resmi -->
                            <div class="space-y-2">
                                <div class="flex items-center justify-between">
                                    <label class="block text-cyan-300 font-extrabold text-[11px] uppercase tracking-wider flex items-center gap-1.5">
                                        <span>⚖️</span>
                                        <span>Sub-Kategori Koreksi Nilai:</span>
                                        <span class="text-rose-400">*</span>
                                    </label>
                                    <span class="text-[9.5px] font-mono font-bold text-slate-400">Pilih klasifikasi audit / rekon</span>
                                </div>

                                <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                                    <!-- A. Koreksi Biasa (Internal RSUD) -->
                                    <label class="relative flex flex-col p-3 rounded-2xl border cursor-pointer transition-all select-none group"
                                           :class="reklasSubKoreksi === 'biasa' 
                                                ? 'bg-indigo-500/15 border-indigo-500/60 shadow-lg shadow-indigo-500/10 ring-1 ring-indigo-500/40' 
                                                : 'bg-slate-950/70 border-slate-800 hover:border-slate-700'">
                                        <input type="radio" name="reklas_sub_koreksi" value="biasa" x-model="reklasSubKoreksi" class="hidden" style="display: none;">
                                        <div class="flex items-center justify-between mb-1.5">
                                            <div class="flex items-center space-x-2">
                                                <div class="w-4 h-4 rounded-full border flex items-center justify-center transition-all"
                                                     :class="reklasSubKoreksi === 'biasa' ? 'border-indigo-400 bg-indigo-500/30' : 'border-slate-700 bg-slate-900'">
                                                    <div x-show="reklasSubKoreksi === 'biasa'" class="w-1.5 h-1.5 rounded-full bg-indigo-400"></div>
                                                </div>
                                                <span class="text-xs font-black" :class="reklasSubKoreksi === 'biasa' ? 'text-indigo-300' : 'text-white'">
                                                    Koreksi Biasa
                                                </span>
                                            </div>
                                            <span class="text-xs">📝</span>
                                        </div>
                                        <div class="text-[9.5px] text-slate-400 leading-tight">
                                            Internal kas RSUD, pembulatan SP2D, koreksi salah catat belanja.
                                        </div>
                                    </label>

                                    <!-- B. Koreksi LKD (BPK RI) -->
                                    <label class="relative flex flex-col p-3 rounded-2xl border cursor-pointer transition-all select-none group"
                                           :class="reklasSubKoreksi === 'lkd' 
                                                ? 'bg-cyan-500/15 border-cyan-500/60 shadow-lg shadow-cyan-500/10 ring-1 ring-cyan-500/40' 
                                                : 'bg-slate-950/70 border-slate-800 hover:border-slate-700'">
                                        <input type="radio" name="reklas_sub_koreksi" value="lkd" x-model="reklasSubKoreksi" class="hidden" style="display: none;">
                                        <div class="flex items-center justify-between mb-1.5">
                                            <div class="flex items-center space-x-2">
                                                <div class="w-4 h-4 rounded-full border flex items-center justify-center transition-all"
                                                     :class="reklasSubKoreksi === 'lkd' ? 'border-cyan-400 bg-cyan-500/30' : 'border-slate-700 bg-slate-900'">
                                                    <div x-show="reklasSubKoreksi === 'lkd'" class="w-1.5 h-1.5 rounded-full bg-cyan-400"></div>
                                                </div>
                                                <span class="text-xs font-black" :class="reklasSubKoreksi === 'lkd' ? 'text-cyan-300' : 'text-white'">
                                                    Koreksi LKD
                                                </span>
                                            </div>
                                            <span class="text-xs">⚖️</span>
                                        </div>
                                        <div class="text-[9.5px] text-slate-400 leading-tight">
                                            Temuan audit BPK RI, rekomendasi LHP LKPD, kelebihan bayar/TGR.
                                        </div>
                                    </label>

                                    <!-- C. Koreksi Manset (BPKAD) -->
                                    <label class="relative flex flex-col p-3 rounded-2xl border cursor-pointer transition-all select-none group"
                                           :class="reklasSubKoreksi === 'manset' 
                                                ? 'bg-emerald-500/15 border-emerald-500/60 shadow-lg shadow-emerald-500/10 ring-1 ring-emerald-500/40' 
                                                : 'bg-slate-950/70 border-slate-800 hover:border-slate-700'">
                                        <input type="radio" name="reklas_sub_koreksi" value="manset" x-model="reklasSubKoreksi" class="hidden" style="display: none;">
                                        <div class="flex items-center justify-between mb-1.5">
                                            <div class="flex items-center space-x-2">
                                                <div class="w-4 h-4 rounded-full border flex items-center justify-center transition-all"
                                                     :class="reklasSubKoreksi === 'manset' ? 'border-emerald-400 bg-emerald-500/30' : 'border-slate-700 bg-slate-900'">
                                                    <div x-show="reklasSubKoreksi === 'manset'" class="w-1.5 h-1.5 rounded-full bg-emerald-400"></div>
                                                </div>
                                                <span class="text-xs font-black" :class="reklasSubKoreksi === 'manset' ? 'text-emerald-300' : 'text-white'">
                                                    Koreksi Manset
                                                </span>
                                            </div>
                                            <span class="text-xs">🏢</span>
                                        </div>
                                        <div class="text-[9.5px] text-slate-400 leading-tight">
                                            Penyelarasan SIMDA BMD / E-Manset BPKAD Kab. Bondowoso.
                                        </div>
                                    </label>
                                </div>
                            </div>

                            <!-- 2. Dynamic Info Banner & Pemetaan Kolom RMB -->
                            <div class="p-3 rounded-2xl border text-[11px] leading-relaxed flex items-start gap-2.5 transition-all shadow-inner"
                                 :class="{
                                     'bg-indigo-950/30 border-indigo-500/35 text-indigo-200': reklasSubKoreksi === 'biasa',
                                     'bg-cyan-950/30 border-cyan-500/35 text-cyan-200': reklasSubKoreksi === 'lkd',
                                     'bg-emerald-950/30 border-emerald-500/35 text-emerald-200': reklasSubKoreksi === 'manset'
                                 }">
                                <span class="text-base shrink-0">💡</span>
                                <div class="flex-1">
                                    <template x-if="reklasSubKoreksi === 'biasa'">
                                        <div>
                                            <strong>Koreksi Biasa (Internal RSUD):</strong> Digunakan jika ada kesalahan input nominal, pembulatan SP2D, atau selisih pencatatan antara bendahara pengeluaran dan aset.
                                            Di matriks RMB 21 kolom, pengurangan akan masuk ke <strong>Kolom 15 (KOREKSI −)</strong> dan penambahan ke <strong>Kolom 5 (Koreksi Rekening +)</strong>.
                                        </div>
                                    </template>
                                    <template x-if="reklasSubKoreksi === 'lkd'">
                                        <div>
                                            <strong>Koreksi LKD (BPK RI):</strong> Digunakan untuk menindaklanjuti temuan resmi LHP BPK atas LKPD, kelebihan bayar yang telah disetor ke Kasda, atau koreksi kapitalisasi auditor eksternal.
                                            Di matriks RMB 21 kolom, pengurangan akan masuk ke <strong>Kolom 16 (KOREKSI LKD −)</strong> dan penambahan ke <strong>Kolom 6 (Koreksi LKD +)</strong>.
                                        </div>
                                    </template>
                                    <template x-if="reklasSubKoreksi === 'manset'">
                                        <div>
                                            <strong>Koreksi Manset (Bidang Aset BPKAD):</strong> Digunakan untuk menyelaraskan nilai saldo aset antara SIMAT RSUD dengan aplikasi SIMDA BMD / E-Manset BPKAD Bondowoso.
                                            Di matriks RMB 21 kolom, pengurangan akan masuk ke <strong>Kolom 17 (KOREKSI MANSET −)</strong> dan penambahan ke <strong>Kolom 7 (Koreksi Manset +)</strong>.
                                        </div>
                                    </template>
                                </div>
                            </div>

                            <!-- 3. Dokumen Dasar Penyesuaian (Contextual Inputs & Upload Scan) -->
                            <div class="p-3.5 rounded-2xl bg-slate-950/70 border border-slate-800 space-y-3">
                                <div class="text-[10px] font-bold text-slate-400 uppercase tracking-wider flex items-center justify-between">
                                    <div class="flex items-center gap-1.5">
                                        <span>📄</span>
                                        <span>Dokumen Dasar Penyesuaian Nilai:</span>
                                    </div>
                                    <span x-show="reklasSubKoreksi === 'lkd' || reklasSubKoreksi === 'manset'" class="text-[9px] font-semibold text-rose-400">
                                        * Wajib Berdasar LHP / BA Rekon
                                    </span>
                                </div>
                                <div class="grid grid-cols-1 sm:grid-cols-12 gap-3">
                                    <div class="sm:col-span-8 space-y-1">
                                        <label class="block text-[10px] font-bold text-slate-300">
                                            <span x-text="reklasSubKoreksi === 'lkd' ? 'Nomor LHP BPK RI / Rekomendasi' : (reklasSubKoreksi === 'manset' ? 'Nomor BA Rekonsiliasi Manset BPKAD' : 'Nomor Dokumen / Nota Rekonsiliasi Internal')"></span>
                                            <span x-show="reklasSubKoreksi === 'lkd' || reklasSubKoreksi === 'manset'" class="text-rose-400 font-black">*</span>
                                        </label>
                                        <input type="text" x-model="reklasNoDokumenKoreksi"
                                               :placeholder="reklasSubKoreksi === 'lkd' ? 'Contoh: 12/LHP/XVIII.SBY/05/2026' : (reklasSubKoreksi === 'manset' ? 'Contoh: 000.2/BA-MANSET/BPKAD/2026' : 'Contoh: 000.1.2/BA-REKON/RSUD/2026')"
                                               class="w-full px-3 py-1.5 bg-slate-900 border border-slate-700 focus:border-cyan-400 rounded-xl text-xs font-mono text-white focus:outline-none">
                                    </div>
                                    <div class="sm:col-span-4 space-y-1">
                                        <label class="block text-[10px] font-bold text-slate-300">
                                            <span>Tanggal Dokumen</span>
                                            <span x-show="reklasSubKoreksi === 'lkd' || reklasSubKoreksi === 'manset'" class="text-rose-400 font-black">*</span>
                                        </label>
                                        <input type="date" x-model="reklasDokumenTglKoreksi"
                                               class="w-full px-3 py-1.5 bg-slate-900 border border-slate-700 focus:border-cyan-400 rounded-xl text-xs font-mono text-white focus:outline-none">
                                    </div>
                                </div>

                                <!-- Slot Upload Scan PDF LHP BPK / BA Rekonsiliasi (Opsional) -->
                                <div class="pt-2.5 border-t border-slate-800/80">
                                    <label class="block text-[10px] font-bold text-slate-300 uppercase tracking-wider mb-1.5 flex items-center justify-between">
                                        <span class="flex items-center gap-1.5">
                                            <span>📎</span>
                                            <span>Unggah Scan PDF Dokumen (LHP BPK / BA Rekonsiliasi / Bukti Kas):</span>
                                        </span>
                                        <span class="text-[9px] font-normal text-slate-400">PDF, JPG, PNG (Maks. 10 MB)</span>
                                    </label>
                                    <div class="p-3 rounded-xl bg-slate-900/80 border-2 border-dashed border-slate-700 hover:border-cyan-400/60 transition-all text-center relative group">
                                        <input type="file" id="astap_reklas_koreksi_dokumen_file" @change="handleDokumenFile" accept=".pdf,.jpg,.jpeg,.png"
                                               class="absolute inset-0 w-full h-full opacity-0 cursor-pointer z-10">
                                        <div class="space-y-1 pointer-events-none">
                                            <p class="text-xs font-bold text-slate-300 group-hover:text-cyan-300 transition-colors">
                                                <span x-show="!selectedDokumenFile">Klik atau seret file PDF / scan bukti ke sini (Opsional)</span>
                                                <span x-show="selectedDokumenFile" class="text-cyan-300 font-mono" x-text="selectedDokumenFile ? selectedDokumenFile.name : ''"></span>
                                            </p>
                                            <p class="text-[9.5px] text-slate-500">Bukti resmi pendukung pemeriksaan auditor & pembukuan BPKAD</p>
                                        </div>
                                    </div>
                                    <div x-show="selectedDokumenFile" class="mt-2 flex items-center justify-between p-2 rounded-xl bg-cyan-950/40 border border-cyan-500/30 text-xs">
                                        <span class="text-cyan-200 font-mono truncate flex items-center gap-2">
                                            <span>📄</span>
                                            <strong x-text="selectedDokumenFile?.name"></strong>
                                            <span class="text-slate-400" x-text="'(' + ((selectedDokumenFile?.size || 0) / 1024).toFixed(1) + ' KB)'"></span>
                                        </span>
                                        <button type="button" @click="clearDokumenFile()" class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-rose-500/20 hover:bg-rose-500/30 text-rose-300 border border-rose-500/30 text-[10.5px] font-bold transition-all ml-2 cursor-pointer">
                                            ✕ Batal
                                        </button>
                                    </div>
                                </div>
                            </div>

                            <!-- 1. Grid Anggaran & Realisasi (Kondisional: Anggaran hanya di Belanja Modal & Di-Lock) -->
                            <div class="grid gap-3"
                                 :class="isReklasBelanjaModal() ? 'grid-cols-1 sm:grid-cols-2' : 'grid-cols-1'">
                                <!-- Nilai Anggaran (DPA/RBA) - HANYA TAMPIL DI BELANJA MODAL & TERKUNCI (READ-ONLY) -->
                                <template x-if="isReklasBelanjaModal()">
                                    <div class="p-3.5 rounded-xl bg-slate-950/70 border border-slate-800 space-y-2">
                                        <div class="flex items-center justify-between">
                                            <label class="block text-slate-300 font-bold text-[10.5px] uppercase tracking-wider flex items-center gap-1.5">
                                                <span>🔒</span>
                                                <span>Nilai Anggaran (DPA/RBA):</span>
                                            </label>
                                        </div>
                                        <div class="relative">
                                            <span class="absolute left-3 top-2 text-slate-500 text-xs font-mono font-bold">Rp</span>
                                            <input type="text" readonly
                                                   :value="Number(reklasNilaiAnggaran || 0).toLocaleString('id-ID')"
                                                   class="w-full pl-9 pr-3.5 py-1.5 bg-slate-900/60 border border-slate-700/80 rounded-xl text-xs font-mono font-bold text-slate-300 cursor-not-allowed text-right select-none focus:outline-none">
                                        </div>
                                        <p class="text-[9.5px] text-slate-500 leading-tight">Pagu awal DPA APBD/BLUD bersifat permanen sebagai dokumen otorisasi awal.</p>
                                    </div>
                                </template>

                                <!-- Nilai Realisasi Aset -->
                                <div class="p-3.5 rounded-xl bg-emerald-950/30 border border-emerald-500/40 space-y-2"
                                     :class="!isReklasBelanjaModal() ? 'w-full' : ''">
                                    <div class="flex items-center justify-between">
                                        <label class="block text-emerald-300 font-bold text-[10.5px] uppercase tracking-wider flex items-center gap-1.5">
                                            <span>📦</span>
                                            <span>Total Nilai Realisasi Aset:</span>
                                        </label>
                                        <template x-if="!isReklasBelanjaModal()">
                                            <span class="px-2 py-0.5 rounded text-[9px] font-mono font-bold bg-cyan-950/80 border border-cyan-800/80 text-cyan-300"
                                                  x-text="selectedAstapReklas?.sumber_dana === 'hibah' ? 'Perolehan Hibah (Non-DPA)' : (selectedAstapReklas?.sumber_dana === 'kemitraan' ? 'Perolehan Kemitraan (Non-DPA)' : 'Perolehan Non-DPA')">
                                            </span>
                                        </template>
                                    </div>
                                    <div class="relative">
                                        <span class="absolute left-3 top-2 text-slate-400 text-xs font-mono font-bold">Rp</span>
                                        <input type="text" readonly :value="Number(reklasNilaiRealisasiBaru || 0).toLocaleString('id-ID')"
                                               class="w-full pl-9 pr-3 py-1.5 bg-slate-950 border border-emerald-500/40 rounded-xl text-xs font-mono font-extrabold text-emerald-300 cursor-not-allowed text-right focus:outline-none select-none">
                                    </div>
                                    <p class="text-[9.5px] text-slate-400 leading-tight">Terkalkulasi otomatis dari akumulasi nilai barang (Barang 1, 2, dst) di bawah.</p>
                                </div>
                            </div>

                            <!-- Peringatan Visual Pagu Belanja Modal DPA (Jika Tambah Nilai Melampaui DPA) -->
                            <template x-if="isReklasBelanjaModal() && reklasTipeKoreksiNilai === 'tambah' && parseFloat(reklasNilaiRealisasiBaru || 0) > parseFloat(reklasNilaiAnggaran || 0)">
                                <div class="p-3 rounded-2xl bg-amber-500/10 border border-amber-500/40 text-amber-200 text-xs flex items-start gap-2.5 shadow-md">
                                    <span class="text-base shrink-0 mt-0.5">⚠️</span>
                                    <div class="space-y-1 flex-1 leading-relaxed">
                                        <strong class="text-amber-300 font-extrabold uppercase tracking-wide text-[11px] block">Peringatan Pagu Belanja Modal DPA:</strong>
                                        <div>
                                            Nilai realisasi baru (<span class="font-mono font-bold text-amber-300" x-text="'Rp ' + Number(reklasNilaiRealisasiBaru || 0).toLocaleString('id-ID')"></span>) melampaui Pagu Anggaran DPA (<span class="font-mono font-bold text-slate-300" x-text="'Rp ' + Number(reklasNilaiAnggaran || 0).toLocaleString('id-ID')"></span>) sebesar <span class="font-mono font-bold text-rose-300" x-text="'Rp ' + Number((parseFloat(reklasNilaiRealisasiBaru || 0) - parseFloat(reklasNilaiAnggaran || 0))).toLocaleString('id-ID')"></span>.
                                        </div>
                                        <p class="text-[10px] text-amber-300/80">
                                            Pastikan penambahan realisasi belanja modal ini telah memiliki dasar otorisasi Pergeseran Anggaran atau Perubahan DPA (PAK APBD/BLUD).
                                        </p>
                                    </div>
                                </div>
                            </template>

                            <!-- 2. Rincian Barang & Nilai Kapitalisasi (Barang 1, Barang 2, dst) -->
                            <div class="space-y-3 pt-2">
                                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-1.5 pb-2 border-b border-slate-800/80">
                                    <div class="flex items-center gap-2 flex-wrap">
                                        <span class="text-xs font-black text-cyan-300 uppercase tracking-wider flex items-center gap-1.5">
                                            <span>📦</span>
                                            <span>Rincian Nilai Kapitalisasi Barang:</span>
                                        </span>
                                        <span class="px-2.5 py-0.5 rounded-lg text-[10px] font-mono font-extrabold bg-cyan-500/15 text-cyan-300 border border-cyan-500/30 shadow-xs"
                                              x-text="reklasExtracomItems.length + ' Item Terdaftar'"></span>
                                    </div>
                                    <span class="text-[10.5px] text-slate-400 font-medium">Ubah nilai per unit barang temuan</span>
                                </div>

                                <!-- Cards Container Barang 1 & 2 -->
                                <div class="space-y-3 max-h-[300px] overflow-y-auto custom-scrollbar pr-1">
                                    <template x-for="(item, idx) in reklasExtracomItems" :key="idx">
                                        <div class="p-4 rounded-2xl bg-slate-950/80 border border-slate-800/90 hover:border-cyan-500/40 transition-all space-y-3 shadow-lg group backdrop-blur-sm">
                                            <!-- Baris Atas Item: Badge Nomor & Nama Barang & Volume -->
                                            <div class="flex items-center justify-between gap-2.5">
                                                <div class="flex items-center gap-2 min-w-0 flex-1">
                                                    <span class="px-2.5 py-1 rounded-lg text-[10.5px] font-mono font-black bg-cyan-500/15 text-cyan-300 border border-cyan-500/35 shrink-0 shadow-xs"
                                                          x-text="'Barang #' + (idx + 1)"></span>
                                                    <span class="text-xs sm:text-sm font-extrabold text-white truncate" 
                                                          :title="item.nama_barang || ('Barang #' + (idx + 1))"
                                                          x-text="item.nama_barang || ('Barang #' + (idx + 1))"></span>
                                                </div>
                                                <div class="px-2.5 py-1 rounded-lg bg-slate-900 border border-slate-800 text-slate-300 text-[11px] font-mono font-semibold shrink-0 shadow-inner flex items-center gap-1.5">
                                                    <span class="text-slate-500 text-[10px]">Qty:</span>
                                                    <span class="text-cyan-300 font-bold" x-text="item.jumlah_volume || 1"></span>
                                                    <span class="text-slate-400 text-[10px]" x-text="item.satuan || 'Unit'"></span>
                                                </div>
                                            </div>

                                            <!-- Grid Input: Nilai Kapitalisasi Satuan & Subtotal (Symmetric & Responsive) -->
                                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 items-start pt-3 border-t border-slate-800/80">
                                                <!-- Nilai Satuan -->
                                                <div class="space-y-1.5">
                                                    <label class="flex items-center gap-1.5 text-slate-400 font-bold text-[10px] uppercase tracking-wider h-4">
                                                        <span>🏷️</span>
                                                        <span>Nilai Satuan (Rp):</span>
                                                    </label>
                                                    <div class="relative flex items-center h-10 rounded-xl bg-slate-900/90 border border-cyan-500/40 focus-within:border-cyan-400 focus-within:ring-2 focus-within:ring-cyan-500/20 shadow-inner transition-all overflow-hidden">
                                                        <span class="h-full px-3 flex items-center justify-center bg-slate-950/80 border-r border-slate-800 text-cyan-400 font-mono font-bold text-xs select-none">
                                                            Rp
                                                        </span>
                                                        <input type="text"
                                                               inputmode="numeric"
                                                               :value="formatRupiahInput(item.harga_satuan)"
                                                               @keydown="if (!/[0-9]/.test($event.key) && !['Backspace', 'Delete', 'ArrowLeft', 'ArrowRight', 'Tab', 'Enter', 'Home', 'End'].includes($event.key) && !$event.ctrlKey && !$event.metaKey) { $event.preventDefault(); }"
                                                               @input="updateItemHargaSatuan(item, $event)"
                                                               @paste="$nextTick(() => updateItemHargaSatuan(item, $event))"
                                                               @focus="$event.target.select()"
                                                               placeholder="0"
                                                               class="w-full h-full bg-transparent px-3 text-xs sm:text-sm font-mono font-extrabold text-cyan-200 focus:outline-none text-right placeholder-slate-600">
                                                    </div>
                                                </div>

                                                <!-- Subtotal -->
                                                <div class="space-y-1.5">
                                                    <div class="flex items-center justify-between text-slate-400 font-bold text-[10px] uppercase tracking-wider h-4">
                                                        <span>Subtotal Barang:</span>
                                                        <span class="text-[9.5px] font-mono text-slate-500 font-normal lowercase" x-text="'(' + (item.jumlah_volume || 1) + ' ' + (item.satuan || 'unit') + ')'"></span>
                                                    </div>
                                                    <div class="flex items-center justify-between px-3.5 h-10 rounded-xl bg-emerald-950/30 border border-emerald-500/40 shadow-inner">
                                                        <span class="text-[9.5px] font-mono font-bold text-emerald-400/80 uppercase tracking-wider">Subtotal</span>
                                                        <div class="text-xs sm:text-sm font-mono font-black text-emerald-300"
                                                             x-text="'Rp ' + Number((item.jumlah_volume || 1) * (parseFloat(item.harga_satuan) || 0)).toLocaleString('id-ID')">
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </template>
                                </div>
                            </div>

                            <!-- 3. Ringkasan Perbandingan & Dampak Selisih Koreksi -->
                            <div class="p-3 rounded-xl bg-slate-900/90 border border-slate-800 flex flex-wrap items-center justify-between gap-2.5 text-[11px]">
                                <div class="flex items-center space-x-2">
                                    <span class="text-slate-400">Realisasi Semula:</span>
                                    <span class="font-mono text-slate-200 font-bold" x-text="selectedAstapReklas?.jumlah_realisasi || 'Rp 0'"></span>
                                </div>
                                <div class="flex items-center space-x-2">
                                    <span class="text-slate-400">➔ Realisasi Baru:</span>
                                    <span class="font-mono text-emerald-400 font-extrabold" x-text="'Rp ' + Number(reklasNilaiRealisasiBaru || 0).toLocaleString('id-ID')"></span>
                                </div>
                                <div class="flex items-center space-x-1.5">
                                    <span class="text-slate-400">Dampak Koreksi:</span>
                                    <template x-if="reklasNominalKoreksi > 0">
                                        <span class="px-2 py-0.5 rounded text-[10px] font-extrabold border"
                                              :class="reklasTipeKoreksiNilai === 'kurang' ? 'bg-rose-500/20 text-rose-300 border-rose-500/40' : 'bg-emerald-500/20 text-emerald-300 border-emerald-500/40'"
                                              x-text="(reklasTipeKoreksiNilai === 'kurang' ? '🔻 Berkurang Rp ' : '🔺 Bertambah Rp ') + Number(reklasNominalKoreksi).toLocaleString('id-ID')"></span>
                                    </template>
                                    <template x-if="reklasNominalKoreksi <= 0">
                                        <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-slate-800 text-slate-400 border border-slate-700">Tidak ada selisih nilai</span>
                                    </template>
                                </div>
                            </div>
                        </div>

                        <!-- Jika Ekstrakomptabel ATAU Kapitalisasi Intrakomptabel: Form Penyesuaian Harga Satuan per Item -->
                        <div x-show="reklasJenis === 'extracom' || reklasJenis === 'intracom'" class="space-y-3">
                            <!-- Info Box Penjelasan -->
                            <div x-show="reklasJenis === 'extracom'" class="p-3 rounded-xl bg-amber-950/30 border border-amber-500/30 flex items-start space-x-2.5">
                                <span class="text-amber-400 text-sm shrink-0">💡</span>
                                <div class="text-[11px] text-amber-200/90 leading-relaxed">
                                    Barang ini dialihkan ke kelompok <strong>Ekstrakomtable</strong> (batas nilai satuan &le; Rp 300.000 per unit).<br>
                                    <span class="text-cyan-300 font-semibold">Saran jika ingin diubah ke Intrakomtable:</span> Nilai satuan barang wajib disesuaikan menjadi <strong>di atas Rp 300.000 (&gt; Rp 300.000)</strong> per unit.
                                </div>
                            </div>
                            <div x-show="reklasJenis === 'intracom'" class="p-3 rounded-xl bg-emerald-950/30 border border-emerald-500/30 flex items-start space-x-2.5">
                                <span class="text-emerald-400 text-sm shrink-0">💡</span>
                                <div class="text-[11px] text-emerald-200/90 leading-relaxed">
                                    Barang Ekstrakomtable ini akan <strong>dimasukkan kembali ke Neraca Aset Tetap (Intrakomtable)</strong>.<br>
                                    <span class="text-emerald-300 font-semibold">Syarat Kapitalisasi:</span> Nilai satuan barang wajib <strong>di atas Rp 300.000 (&gt; Rp 300.000)</strong> per unit. Silakan sesuaikan harga satuan langsung di bawah ini.
                                </div>
                            </div>

                            <!-- Header Section Rincian Barang -->
                            <div class="flex items-center justify-between pt-1">
                                <div class="flex items-center space-x-2">
                                    <span class="text-xs font-bold uppercase tracking-wider"
                                          :class="reklasJenis === 'intracom' ? 'text-emerald-300' : 'text-amber-300'">📦 Rincian Barang &amp; Harga Satuan:</span>
                                    <span class="px-2 py-0.5 rounded text-[10px] font-extrabold border"
                                          :class="reklasJenis === 'intracom' ? 'bg-emerald-500/20 text-emerald-300 border-emerald-500/30' : 'bg-amber-500/20 text-amber-300 border-amber-500/30'"
                                          x-text="reklasExtracomItems.length + ' Item'"></span>
                                </div>
                            </div>

                            <!-- Daftar Rincian Barang (Repeater Cards) -->
                            <div class="space-y-2.5 max-h-[300px] overflow-y-auto custom-scrollbar pr-1">
                                <template x-for="(item, idx) in reklasExtracomItems" :key="idx">
                                    <div class="p-3 rounded-xl bg-slate-900/90 border transition-all space-y-2.5"
                                         :class="reklasJenis === 'intracom'
                                            ? (parseFloat(item.harga_satuan) <= 300000 ? 'border-rose-500/60 bg-rose-950/10' : 'border-slate-800 hover:border-slate-700')
                                            : (parseFloat(item.harga_satuan) > 300000 ? 'border-rose-500/60 bg-rose-950/10' : (parseFloat(item.harga_satuan) <= 0 ? 'border-amber-500/40' : 'border-slate-800 hover:border-slate-700'))">
                                        
                                        <!-- Baris Atas Item: Nomor & Nama Barang -->
                                        <div class="flex items-center justify-between">
                                            <div class="flex items-center space-x-2">
                                                <span class="px-2 py-0.5 rounded text-[10px] font-extrabold bg-slate-800 text-slate-300 border border-slate-700"
                                                      x-text="'Barang #' + (idx + 1)"></span>
                                                <span class="text-[11px] font-bold text-white truncate max-w-[220px]" x-text="item.nama_barang || 'Barang Baru'"></span>
                                            </div>
                                        </div>

                                        <!-- Grid Input Kolom -->
                                        <div class="grid grid-cols-1 sm:grid-cols-12 gap-2.5 items-end">
                                            <!-- 1. Nama Barang (Cols 4) -->
                                            <div class="sm:col-span-4">
                                                <label class="block text-slate-400 font-bold text-[10px] uppercase tracking-wider mb-1">Nama Barang:</label>
                                                <input type="text" x-model="item.nama_barang" placeholder="Nama barang..."
                                                       class="w-full bg-slate-950 border border-slate-700 rounded-lg px-2.5 py-1.5 text-xs text-white focus:outline-none font-medium"
                                                       :class="reklasJenis === 'intracom' ? 'focus:border-emerald-500' : 'focus:border-amber-500'">
                                            </div>

                                            <!-- 2. Volume & Satuan (Cols 4 - Diperluas) -->
                                            <div class="sm:col-span-4">
                                                <label class="block text-slate-400 font-bold text-[10px] uppercase tracking-wider mb-1">Volume &amp; Satuan:</label>
                                                <div class="flex items-center space-x-1.5">
                                                    <input type="number" min="1" x-model.number="item.jumlah_volume" placeholder="1"
                                                           @input="if (item.jumlah_volume !== undefined && item.jumlah_volume !== null && item.jumlah_volume < 1 && item.jumlah_volume !== '') item.jumlah_volume = 1;"
                                                           title="Jumlah Volume"
                                                           class="w-12 shrink-0 bg-slate-950 border border-slate-700 rounded-lg px-1.5 py-1.5 text-xs text-white text-center focus:outline-none font-bold no-spinner [appearance:textfield] [&::-webkit-outer-spin-button]:appearance-none [&::-webkit-inner-spin-button]:appearance-none"
                                                           :class="reklasJenis === 'intracom' ? 'focus:border-emerald-500' : 'focus:border-amber-500'">
                                                    <input type="text" x-model="item.satuan" placeholder="Satuan..."
                                                           title="Satuan Barang"
                                                           class="flex-1 min-w-0 bg-slate-950 border border-slate-700 rounded-lg px-2.5 py-1.5 text-xs text-white focus:outline-none"
                                                           :class="reklasJenis === 'intracom' ? 'focus:border-emerald-500' : 'focus:border-amber-500'">
                                                </div>
                                            </div>

                                            <!-- 3. Harga Satuan (Rp) (Cols 4) -->
                                            <div class="sm:col-span-4">
                                                <div class="mb-1">
                                                    <label class="block font-bold text-[10px] uppercase tracking-wider"
                                                           :class="reklasJenis === 'intracom' ? 'text-emerald-300' : 'text-amber-300'">Harga Satuan (Rp):</label>
                                                </div>
                                                <div class="relative flex items-center rounded-xl bg-slate-950 border focus-within:ring-2 shadow-inner transition-all overflow-hidden"
                                                     :class="reklasJenis === 'intracom'
                                                         ? (parseFloat(item.harga_satuan) <= 300000 ? 'border-rose-500 text-rose-300 focus-within:border-rose-400 focus-within:ring-rose-500/20' : 'border-slate-700 text-emerald-400 focus-within:border-emerald-500 focus-within:ring-emerald-500/20')
                                                         : (parseFloat(item.harga_satuan) > 300000 ? 'border-rose-500 text-rose-300 focus-within:border-rose-400 focus-within:ring-rose-500/20' : (parseFloat(item.harga_satuan) <= 0 ? 'border-amber-500/60 text-amber-300 focus-within:border-amber-400 focus-within:ring-amber-500/20' : 'border-slate-700 text-emerald-400 focus-within:border-emerald-500 focus-within:ring-emerald-500/20'))">
                                                    <span class="px-3 py-2 bg-slate-900 border-r border-slate-800 text-slate-400 font-mono font-bold text-xs select-none">
                                                        Rp
                                                    </span>
                                                    <input type="text"
                                                           inputmode="numeric"
                                                           :value="formatRupiahInput(item.harga_satuan)"
                                                           @keydown="if (!/[0-9]/.test($event.key) && !['Backspace', 'Delete', 'ArrowLeft', 'ArrowRight', 'Tab', 'Enter', 'Home', 'End'].includes($event.key) && !$event.ctrlKey && !$event.metaKey) { $event.preventDefault(); }"
                                                           @input="updateItemHargaSatuan(item, $event)"
                                                           @paste="$nextTick(() => updateItemHargaSatuan(item, $event))"
                                                           @focus="$event.target.select()"
                                                           placeholder="0"
                                                           class="w-full bg-transparent px-3 py-2 text-xs font-mono font-extrabold focus:outline-none text-right transition-colors"
                                                           :class="reklasJenis === 'intracom'
                                                                ? (parseFloat(item.harga_satuan) <= 300000 ? 'text-rose-300 placeholder-rose-700' : 'text-emerald-400 placeholder-slate-600')
                                                                : (parseFloat(item.harga_satuan) > 300000 ? 'text-rose-300 placeholder-rose-700' : (parseFloat(item.harga_satuan) <= 0 ? 'text-amber-300 placeholder-amber-700' : 'text-emerald-400 placeholder-slate-600'))">
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Subtotal & Status Validasi per Item -->
                                        <div class="flex items-center justify-between pt-1 border-t border-slate-800/60 text-[11px]">
                                            <div>
                                                <!-- Jika Intrakom: Validasi > 300.000 -->
                                                <template x-if="reklasJenis === 'intracom'">
                                                    <div>
                                                        <template x-if="parseFloat(item.harga_satuan) <= 300000">
                                                            <div class="space-y-0.5">
                                                                <span class="text-rose-400 font-bold flex items-center space-x-1">
                                                                    <span>⚠️</span>
                                                                    <span>Belum memenuhi batas nilai minimum Intrakomtable</span>
                                                                </span>
                                                                <div class="text-[10px] text-rose-300/85 pl-4 flex items-center space-x-1">
                                                                    <span>ℹ️</span>
                                                                    <span>Batas Intrakomtable: Nilai satuan wajib <strong>&gt; Rp 300.000</strong> per unit</span>
                                                                </div>
                                                                <div class="text-[9.5px] text-amber-300/90 pl-4 flex items-center space-x-1 mt-0.5">
                                                                    <span>💡</span>
                                                                    <span>Saran: Naikkan harga satuan di atas <strong>Rp 300.000</strong> agar memenuhi syarat kapitalisasi ke Aset Tetap Intrakomtable.</span>
                                                                </div>
                                                            </div>
                                                        </template>
                                                        <template x-if="parseFloat(item.harga_satuan) > 300000">
                                                            <div class="space-y-0.5">
                                                                <span class="text-slate-400">
                                                                    <span class="text-slate-300 font-medium" x-text="(item.jumlah_volume || 1) + ' ' + (item.satuan || 'Unit')"></span> &times; 
                                                                    <span class="text-emerald-400 font-mono font-bold" x-text="'Rp ' + Number(item.harga_satuan || 0).toLocaleString('id-ID')"></span>
                                                                </span>
                                                                <div class="text-[9.5px] text-emerald-400/80 pl-0.5">
                                                                    ✓ Memenuhi batas Intrakomtable (&gt; Rp 300.000)
                                                                </div>
                                                            </div>
                                                        </template>
                                                    </div>
                                                </template>

                                                <!-- Jika Ekstrakom: Validasi <= 300.000 & > 0 -->
                                                <template x-if="reklasJenis === 'extracom'">
                                                    <div>
                                                        <template x-if="parseFloat(item.harga_satuan) > 300000">
                                                            <div class="space-y-0.5">
                                                                <span class="text-rose-400 font-bold flex items-center space-x-1">
                                                                    <span>⚠️</span>
                                                                    <span>Melebihi batas nilai maksimum Ekstrakomtable</span>
                                                                </span>
                                                                <div class="text-[10px] text-rose-300/85 pl-4 flex items-center space-x-1">
                                                                    <span>ℹ️</span>
                                                                    <span>Batas Ekstrakomtable: Nilai satuan maksimal <strong>Rp 300.000</strong> per unit</span>
                                                                </div>
                                                                <div class="text-[9.5px] text-emerald-300/90 pl-4 flex items-center space-x-1 mt-0.5">
                                                                    <span>✨</span>
                                                                    <span>Nilai ini memenuhi syarat kapitalisasi ke <strong>Intrakomtable (&gt; Rp 300.000)</strong>.</span>
                                                                </div>
                                                            </div>
                                                        </template>
                                                        <template x-if="parseFloat(item.harga_satuan) <= 0">
                                                            <div class="space-y-0.5">
                                                                <span class="text-amber-400 font-medium flex items-center space-x-1">
                                                                    <span>⚠️</span>
                                                                    <span>Wajib diisi (&gt; Rp 0)</span>
                                                                </span>
                                                                <div class="text-[10px] text-amber-300/80 pl-4">
                                                                    Batas Ekstrakomtable: Rp 1 s/d Rp 300.000 per unit
                                                                </div>
                                                            </div>
                                                        </template>
                                                        <template x-if="parseFloat(item.harga_satuan) > 0 && parseFloat(item.harga_satuan) <= 300000">
                                                            <div class="space-y-0.5">
                                                                <span class="text-slate-400">
                                                                    <span class="text-slate-300 font-medium" x-text="(item.jumlah_volume || 1) + ' ' + (item.satuan || 'Unit')"></span> &times; 
                                                                    <span class="text-emerald-400 font-mono font-bold" x-text="'Rp ' + Number(item.harga_satuan || 0).toLocaleString('id-ID')"></span>
                                                                </span>
                                                                <div class="text-[9.5px] text-emerald-400/80 pl-0.5">
                                                                    ✓ Memenuhi batas Ekstrakomtable (&le; Rp 300.000)
                                                                </div>
                                                                <div class="text-[9.5px] text-cyan-300/90 pl-0.5 flex items-center space-x-1 mt-0.5">
                                                                    <span>💡</span>
                                                                    <span>Saran jika ingin diubah ke <strong>Intrakomtable</strong>: Nilai satuan wajib di atas <strong>Rp 300.000</strong> (&gt; Rp 300.000).</span>
                                                                </div>
                                                            </div>
                                                        </template>
                                                    </div>
                                                </template>
                                            </div>
                                            <div class="text-right">
                                                <span class="text-slate-400 text-[10px]">Subtotal: </span>
                                                <span class="font-mono font-extrabold text-emerald-300"
                                                      x-text="'Rp ' + Number((item.jumlah_volume || 1) * (item.harga_satuan || 0)).toLocaleString('id-ID')"></span>
                                            </div>
                                        </div>
                                    </div>
                                </template>
                            </div>

                            <!-- Total Ringkasan Ekstrakomptabel / Intrakomptabel -->
                            <div class="p-3 rounded-xl border flex items-center justify-between"
                                 :class="reklasJenis === 'intracom' ? 'bg-emerald-500/10 border-emerald-500/30' : 'bg-amber-500/10 border-amber-500/30'">
                                <div>
                                    <div class="text-[10px] uppercase font-bold tracking-wider"
                                         :class="reklasJenis === 'intracom' ? 'text-emerald-300' : 'text-amber-300'"
                                         x-text="reklasJenis === 'intracom' ? 'Total Nilai Intrakomtable:' : 'Total Nilai Ekstrakomtable:'"></div>
                                    <div class="text-[11px] text-slate-400 mt-0.5">
                                        Semula: <span class="line-through text-slate-400 font-mono" x-text="selectedAstapReklas?.jumlah_realisasi || 'Rp 0'"></span>
                                        <span class="font-bold ml-1" :class="reklasJenis === 'intracom' ? 'text-emerald-400' : 'text-amber-400'">➔ Disesuaikan</span>
                                    </div>
                                </div>
                                <div class="text-right">
                                    <div class="text-base font-extrabold font-mono"
                                         :class="reklasJenis === 'intracom' ? 'text-emerald-300' : 'text-amber-300'"
                                         x-text="'Rp ' + Number(getReklasExtracomTotal()).toLocaleString('id-ID')"></div>
                                    <div class="text-[10.5px] font-mono"
                                         :class="reklasJenis === 'intracom' ? 'text-emerald-200/80' : 'text-amber-200/80'"
                                         x-text="getReklasExtracomTotalVolume() + ' Total Unit'"></div>
                                </div>
                            </div>
                        </div>

                        <!-- Jika Hibah (Bantuan Pemerintah - Hibah Keluar) -->
                        <div x-show="reklasJenis === 'hibah'" class="space-y-4">
                            <!-- Header Info Panel Hibah Keluar -->
                            <div class="flex items-center justify-between border-b border-slate-800/80 pb-3">
                                <div class="flex items-center gap-3">
                                    <div class="w-8 h-8 rounded-xl bg-purple-500/15 border border-purple-500/30 flex items-center justify-center text-purple-300 shadow-sm shadow-purple-500/10">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v13m0-13V6a2 2 0 112 2h-2zm0 0V5.5A2.5 2.5 0 109.5 8H12zm-7 4h14M5 12a2 2 0 110-4h14a2 2 0 110 4M5 12v7a2 2 0 002 2h10a2 2 0 002-2v-7" />
                                        </svg>
                                    </div>
                                    <div>
                                        <span class="text-xs font-black text-purple-300 uppercase tracking-wider block">
                                            Informasi Hibah Keluar (Aset Diserahkan)
                                        </span>
                                        <span class="text-[10px] text-slate-400">Pengalihan aset RSUD kepada Puskesmas / Desa / Instansi Luar</span>
                                    </div>
                                </div>
                                <span class="inline-flex items-center gap-1.5 text-[10px] px-2.5 py-1 rounded-full bg-purple-500/10 text-purple-300 border border-purple-500/30 font-bold tracking-wide">
                                    <span class="w-1.5 h-1.5 rounded-full bg-purple-400 animate-pulse"></span>
                                    Baris 40 / Kolom 12 (DIHIBAHKAN)
                                </span>
                            </div>

                            <!-- Box Penjelasan Dampak Neraca BMD -->
                            <div class="p-3.5 rounded-2xl bg-purple-950/25 border border-purple-500/30 flex items-start gap-3 shadow-inner">
                                <div class="p-1.5 rounded-lg bg-purple-500/20 text-purple-300 shrink-0 mt-0.5 border border-purple-500/30 shadow-sm shadow-purple-500/20">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                    </svg>
                                </div>
                                <div class="text-[11px] text-purple-200/90 leading-relaxed">
                                    <strong class="text-white block mb-0.5">Dampak Pencatatan Neraca BMD (Hibah Keluar):</strong>
                                    <span>Transaksi ini akan mencatat <strong>Mutasi Kurang (−)</strong> di KIB dan mengisi penyeimbang <strong>Mutasi Tambah (+) di Baris 40: Hibah (KOR_HIBAH)</strong> serta mengisi <strong>Kolom 12 (DIHIBAHKAN)</strong> pada Laporan Rekonsiliasi BMD.</span>
                                </div>
                            </div>

                            <!-- Bagian 1: Identitas Pihak Pertama (Yang Menyerahkan Hibah - RSUD Dr. H. Koesnadi) -->
                            <div class="p-4 sm:p-5 rounded-2xl bg-slate-900/90 border border-purple-500/30 shadow-lg shadow-purple-950/20 space-y-4">
                                <div class="flex items-center justify-between gap-3 border-b border-slate-800/80 pb-3">
                                    <div class="flex items-center gap-3 min-w-0">
                                        <div class="w-8 h-8 rounded-xl bg-purple-500/15 border border-purple-500/30 flex items-center justify-center text-purple-300 shadow-sm shadow-purple-500/10 shrink-0">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                                            </svg>
                                        </div>
                                        <div class="min-w-0">
                                            <span class="text-xs font-black text-purple-300 uppercase tracking-wider truncate block">PIHAK PERTAMA (PENYERAH HIBAH)</span>
                                            <span class="text-[10px] text-slate-400 truncate block">RSUD Dr. H. Koesnadi · Instansi Penyerah BMD</span>
                                        </div>
                                    </div>
                                    <span class="inline-flex items-center gap-1.5 text-[10px] px-2.5 py-1 rounded-full bg-purple-500/10 text-purple-300 border border-purple-500/30 font-bold tracking-wide whitespace-nowrap shrink-0">
                                        <span class="w-1.5 h-1.5 rounded-full bg-purple-400 animate-pulse"></span>
                                        Internal RSUD
                                    </span>
                                </div>

                                <div class="space-y-3.5 text-xs">
                                    <!-- Baris 1: Nama Pejabat Penyerah RSUD (Lebar Penuh) -->
                                    <div class="relative space-y-1.5 min-w-0" @click.away="isPejabatAsalDropdownOpen = false">
                                        <div class="flex items-center justify-between">
                                            <label class="flex items-center gap-1.5 text-[10.5px] font-bold text-slate-300 uppercase tracking-wider">
                                                <svg class="w-3.5 h-3.5 text-purple-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" /></svg>
                                                <span>Nama Pejabat Penyerah Hibah RSUD</span>
                                                <span class="text-rose-400 font-bold">*</span>
                                            </label>
                                            <span class="text-[9.5px] font-mono text-purple-300/80" x-show="filteredPejabatAsalList.length > 0" x-text="filteredPejabatAsalList.length + ' Pilihan Pejabat'"></span>
                                        </div>
                                        <div class="relative">
                                            <input type="text" x-model="reklasPjAsalNama"
                                                   @focus="isPejabatAsalDropdownOpen = true"
                                                   @input="isPejabatAsalDropdownOpen = true"
                                                   placeholder="Ketik atau pilih pejabat penyerah..."
                                                   class="w-full h-10 bg-slate-950 border border-slate-700/80 focus:border-purple-400 focus:ring-1 focus:ring-purple-400/30 rounded-xl px-3.5 pr-9 text-xs text-white placeholder-slate-500 focus:outline-none font-bold transition-all shadow-inner">
                                            <button type="button" @click="isPejabatAsalDropdownOpen = !isPejabatAsalDropdownOpen"
                                                    class="absolute right-2.5 top-1/2 -translate-y-1/2 p-1 text-slate-400 hover:text-purple-300 rounded-lg hover:bg-slate-800 transition-colors"
                                                    title="Buka pilihan pejabat">
                                                <svg class="w-4 h-4 transition-transform duration-200" :class="isPejabatAsalDropdownOpen ? 'rotate-180 text-purple-400' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" /></svg>
                                            </button>
                                        </div>

                                        <!-- Dropdown Pejabat RSUD -->
                                        <div x-show="isPejabatAsalDropdownOpen && filteredPejabatAsalList.length > 0" x-cloak
                                             class="absolute z-40 mt-1 w-full bg-slate-900 border border-purple-500/40 rounded-xl shadow-2xl overflow-hidden divide-y divide-slate-800 custom-scrollbar backdrop-blur-xl max-h-48 overflow-y-auto">
                                            <div class="px-3 py-1.5 bg-slate-950 text-[10px] font-bold text-purple-400 uppercase tracking-wider flex items-center justify-between">
                                                <span>Pilihan Pejabat Penyerah RSUD</span>
                                                <span class="font-mono text-slate-400" x-text="filteredPejabatAsalList.length + ' hasil'"></span>
                                            </div>
                                            <template x-for="(pj, pjIdx) in filteredPejabatAsalList" :key="pjIdx">
                                                <div @click="selectPejabatAsal(pj)"
                                                     class="p-2.5 hover:bg-purple-500/15 cursor-pointer text-left transition-colors flex items-center justify-between gap-2">
                                                    <div class="min-w-0">
                                                        <div class="font-bold text-white text-xs" x-text="pj.nama"></div>
                                                        <div class="text-[10px] text-purple-400 font-mono mt-0.5" x-text="'NIP: ' + (pj.nip || '-') + ' · ' + (pj.jabatan || 'Pejabat RSUD')"></div>
                                                    </div>
                                                    <span class="text-[9px] px-2 py-0.5 rounded bg-purple-500/10 text-purple-300 border border-purple-500/25 font-bold shrink-0">
                                                        Pilih ↵
                                                    </span>
                                                </div>
                                            </template>
                                        </div>
                                    </div>

                                    <!-- Baris 2: NIP dan Jabatan (2 Kolom Lapang) -->
                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                                        <div class="space-y-1.5 min-w-0">
                                            <label class="flex items-center gap-1.5 text-[10.5px] font-bold text-slate-300 uppercase tracking-wider">
                                                <svg class="w-3.5 h-3.5 text-purple-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V8a2 2 0 00-2-2h-5m-4 0V5a2 2 0 114 0v1m-4 0a2 2 0 104 0m-5 8a2 2 0 100-4 2 2 0 000 4zm0 0c1.306 0 2.417.835 2.83 2M9 14a3.001 3.001 0 00-2.83 2M15 11h3m-3 4h2" /></svg>
                                                <span>NIP Pejabat Penyerah RSUD</span>
                                            </label>
                                            <input type="text" x-model="reklasPjAsalNip"
                                                   placeholder="19xxxxxxxxxxxxxx"
                                                   class="w-full h-10 bg-slate-950 border border-slate-700/80 focus:border-purple-400 focus:ring-1 focus:ring-purple-400/30 rounded-xl px-3.5 text-xs text-white placeholder-slate-500 focus:outline-none font-mono tracking-wider transition-all shadow-inner">
                                        </div>

                                        <div class="space-y-1.5 min-w-0">
                                            <label class="flex items-center gap-1.5 text-[10.5px] font-bold text-slate-300 uppercase tracking-wider">
                                                <svg class="w-3.5 h-3.5 text-purple-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" /></svg>
                                                <span>Jabatan Penyerah RSUD</span>
                                            </label>
                                            <input type="text" x-model="reklasPjAsalJabatan"
                                                   placeholder="Jabatan penyerah RSUD..."
                                                   class="w-full h-10 bg-slate-950 border border-slate-700/80 focus:border-purple-400 focus:ring-1 focus:ring-purple-400/30 rounded-xl px-3.5 text-xs text-white placeholder-slate-500 focus:outline-none transition-all shadow-inner">
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Bagian 2: Field Informasi BAST Hibah & Pihak Penerima -->
                            <div class="p-4 sm:p-5 rounded-2xl bg-slate-900/90 border border-purple-500/30 shadow-lg shadow-purple-950/20 space-y-4">
                                <div class="flex items-center justify-between border-b border-slate-800/80 pb-3">
                                    <div class="flex items-center gap-3">
                                        <div class="w-8 h-8 rounded-xl bg-purple-500/15 border border-purple-500/30 flex items-center justify-center text-purple-300 shadow-sm shadow-purple-500/10">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                            </svg>
                                        </div>
                                        <div>
                                            <span class="text-xs font-black text-purple-300 uppercase tracking-wider block">DOKUMEN BAST &amp; PIHAK PENERIMA HIBAH</span>
                                            <span class="text-[10px] text-slate-400">Identitas Berita Acara &amp; Instansi Penerima Aset</span>
                                        </div>
                                    </div>
                                    <span class="inline-flex items-center gap-1.5 text-[10px] px-2.5 py-1 rounded-full bg-purple-500/10 text-purple-300 border border-purple-500/30 font-bold tracking-wide">
                                        Pihak Kedua
                                    </span>
                                </div>

                                <!-- Baris 1: Field Informasi BAST Hibah (2 Kolom Sejajar h-10) -->
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                                    <div class="space-y-1.5 min-w-0">
                                        <label class="flex items-center gap-1.5 text-[10.5px] font-bold text-slate-300 uppercase tracking-wider">
                                            <svg class="w-3.5 h-3.5 text-purple-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                            </svg>
                                            <span>Nomor Dokumen BAST Hibah</span>
                                            <span class="text-rose-400 font-bold">*</span>
                                        </label>
                                        <input type="text" x-model="reklasNomorBastHibah" placeholder="Nomor dokumen BAST..."
                                               class="w-full h-10 bg-slate-950 border border-slate-700/80 focus:border-purple-400 focus:ring-1 focus:ring-purple-400/30 rounded-xl px-3.5 text-xs font-mono text-purple-200 placeholder-slate-500 focus:outline-none transition-all shadow-inner">
                                    </div>
                                    <div class="space-y-1.5 min-w-0">
                                        <label class="flex items-center gap-1.5 text-[10.5px] font-bold text-slate-300 uppercase tracking-wider">
                                            <svg class="w-3.5 h-3.5 text-purple-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                            </svg>
                                            <span>Tanggal BAST Hibah</span>
                                            <span class="text-rose-400 font-bold">*</span>
                                        </label>
                                        <input type="date" x-model="reklasTanggalBastHibah"
                                               class="w-full h-10 bg-slate-950 border border-slate-700/80 focus:border-purple-400 focus:ring-1 focus:ring-purple-400/30 rounded-xl px-3.5 text-xs font-mono text-white focus:outline-none transition-all shadow-inner">
                                    </div>
                                </div>

                                <!-- Baris 2: Pihak Penerima & Nilai Buku Aset yang Dihibahkan (Presisi Sejajar h-10) -->
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                                    <div class="space-y-1.5 min-w-0 relative" @click.away="isInstansiHibahDropdownOpen = false">
                                        <label class="flex items-center gap-1.5 text-[10.5px] font-bold text-slate-300 uppercase tracking-wider h-5 whitespace-nowrap">
                                            <svg class="w-3.5 h-3.5 text-purple-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                                            </svg>
                                            <span class="truncate">Instansi / Pihak Penerima Hibah</span>
                                            <span class="text-rose-400 font-bold shrink-0">*</span>
                                        </label>

                                        <div class="relative">
                                            <input type="text" x-model="reklasPihakHibah"
                                                   @focus="isInstansiHibahDropdownOpen = true"
                                                   @input="isInstansiHibahDropdownOpen = true"
                                                   placeholder="Ketik atau pilih instansi..."
                                                   autocomplete="off"
                                                   class="w-full h-10 bg-slate-950 border border-slate-700/80 focus:border-purple-400 focus:ring-1 focus:ring-purple-400/30 rounded-xl px-3.5 pr-9 text-xs text-white placeholder-slate-500 focus:outline-none font-bold shadow-inner transition-all">
                                            <button type="button" x-show="reklasPihakHibah"
                                                    @click="reklasPihakHibah = ''; isInstansiHibahDropdownOpen = true"
                                                    class="absolute right-2.5 top-1/2 -translate-y-1/2 p-1 text-slate-400 hover:text-rose-300 rounded-lg hover:bg-slate-800 transition-colors">
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                                            </button>
                                        </div>

                                        <!-- Dropdown List Direktori Instansi Hibah (Mirip Gambar 2) -->
                                        <div x-show="isInstansiHibahDropdownOpen && filteredInstansiHibahList.length > 0" x-cloak
                                             class="absolute z-40 mt-1 w-full bg-slate-900 border border-purple-500/40 rounded-xl shadow-2xl overflow-hidden divide-y divide-slate-800 custom-scrollbar backdrop-blur-xl max-h-56 overflow-y-auto">
                                            <div class="px-3 py-1.5 bg-slate-950 text-[10px] font-bold text-purple-400 uppercase tracking-wider flex items-center justify-between">
                                                <span>Pilih Direktori Instansi Pemkab</span>
                                                <span class="font-mono text-slate-400" x-text="filteredInstansiHibahList.length + ' hasil'"></span>
                                            </div>
                                            <template x-for="(instansi, iIdx) in filteredInstansiHibahList" :key="iIdx">
                                                <div @click="selectInstansiHibah(instansi)"
                                                     class="p-2.5 hover:bg-purple-500/15 cursor-pointer transition-colors group flex items-center justify-between gap-2.5 text-left"
                                                     :class="reklasPihakHibah === instansi ? 'bg-purple-500/20 text-purple-200' : 'text-slate-200'">
                                                    <div class="min-w-0">
                                                        <div class="font-bold text-xs group-hover:text-purple-300 truncate" x-text="instansi"></div>
                                                        <div class="text-[10px] text-slate-400 truncate flex items-center gap-1 mt-0.5" x-show="skpdDirectory[instansi]?.alamat">
                                                            <svg class="w-3.5 h-3.5 text-slate-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" /><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" /></svg>
                                                            <span x-text="skpdDirectory[instansi]?.alamat"></span>
                                                        </div>
                                                    </div>
                                                    <span class="text-[9px] px-2 py-0.5 rounded bg-purple-500/10 text-purple-300 border border-purple-500/25 font-bold shrink-0">
                                                        Pilih ↵
                                                    </span>
                                                </div>
                                            </template>
                                        </div>
                                    </div>
                                    <div class="space-y-1.5 min-w-0">
                                        <label class="flex items-center gap-1.5 text-[10.5px] font-bold text-slate-300 uppercase tracking-wider h-5 whitespace-nowrap">
                                            <svg class="w-3.5 h-3.5 text-purple-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z" />
                                            </svg>
                                            <span class="truncate">Nilai Buku Aset yang Dihibahkan</span>
                                        </label>
                                        <div class="w-full h-10 rounded-xl bg-purple-950/40 border border-purple-500/40 px-3.5 flex items-center justify-between shadow-inner">
                                            <span class="text-[10px] uppercase font-bold text-purple-300/80 tracking-wider">Total Nilai:</span>
                                            <span class="text-xs font-mono font-black text-purple-200"
                                                  x-text="'Rp ' + (Number(getReklasMutasiSelectedNilai()) || 0).toLocaleString('id-ID')"></span>
                                        </div>
                                    </div>
                                </div>

                                <!-- Baris 3: Nama Penerima & NIP (2 Kolom Sejajar Presisi) -->
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                                    <div class="space-y-1.5 min-w-0 relative" @click.away="isPejabatHibahDropdownOpen = false">
                                        <label class="flex items-center gap-1.5 text-[10.5px] font-bold text-slate-300 uppercase tracking-wider h-5 whitespace-nowrap">
                                            <svg class="w-3.5 h-3.5 text-purple-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                                            </svg>
                                            <span class="truncate">Nama Penerima Hibah</span>
                                            <span class="text-rose-400 font-bold shrink-0">*</span>
                                        </label>
                                        <div class="relative">
                                            <input type="text" x-model="reklasPenerimaNama"
                                                   @focus="isPejabatHibahDropdownOpen = true"
                                                   @input="isPejabatHibahDropdownOpen = true"
                                                   placeholder="Nama pejabat penerima..."
                                                   class="w-full h-10 bg-slate-950 border border-slate-700/80 focus:border-purple-400 focus:ring-1 focus:ring-purple-400/30 rounded-xl px-3.5 pr-9 text-xs text-white placeholder-slate-500 focus:outline-none transition-all shadow-inner font-bold">
                                            <button type="button" x-show="availablePejabatPenerimaHibahList.length > 0"
                                                    @click="isPejabatHibahDropdownOpen = !isPejabatHibahDropdownOpen"
                                                    class="absolute right-2.5 top-1/2 -translate-y-1/2 p-1 text-slate-400 hover:text-purple-300 rounded-lg hover:bg-slate-800 transition-colors"
                                                    title="Buka riwayat pejabat penerima">
                                                <svg class="w-4 h-4 transition-transform duration-200" :class="isPejabatHibahDropdownOpen ? 'rotate-180 text-purple-400' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" /></svg>
                                            </button>
                                        </div>

                                        <!-- Dropdown List Pejabat Penerima Hibah (Mirip Gambar 2) -->
                                        <div x-show="isPejabatHibahDropdownOpen && filteredPejabatPenerimaHibahList.length > 0" x-cloak
                                             class="absolute z-40 mt-1 w-full bg-slate-900 border border-purple-500/40 rounded-xl shadow-2xl overflow-hidden divide-y divide-slate-800 custom-scrollbar backdrop-blur-xl max-h-48 overflow-y-auto">
                                            <div class="px-3 py-1.5 bg-slate-950 text-[10px] font-bold text-purple-400 uppercase tracking-wider flex items-center justify-between">
                                                <span>Pilihan Pejabat Penerima Hibah</span>
                                                <span class="font-mono text-slate-400" x-text="filteredPejabatPenerimaHibahList.length + ' hasil'"></span>
                                            </div>
                                            <template x-for="(pj, pIdx) in filteredPejabatPenerimaHibahList" :key="pIdx">
                                                <div @click="selectPejabatPenerimaHibah(pj)"
                                                     class="p-2.5 hover:bg-purple-500/15 cursor-pointer text-left transition-colors flex items-center justify-between gap-2">
                                                    <div class="min-w-0">
                                                        <div class="font-bold text-white text-xs" x-text="pj.nama"></div>
                                                        <div class="text-[10px] text-purple-400 font-mono mt-0.5" x-text="'NIP: ' + (pj.nip || '-') + ' · ' + (pj.jabatan || 'Penerima Hibah')"></div>
                                                    </div>
                                                    <span class="text-[9px] px-2 py-0.5 rounded bg-purple-500/10 text-purple-300 border border-purple-500/25 font-bold shrink-0">
                                                        Pilih ↵
                                                    </span>
                                                </div>
                                            </template>
                                        </div>
                                    </div>

                                    <div class="space-y-1.5 min-w-0">
                                        <label class="flex items-center gap-1.5 text-[10.5px] font-bold text-slate-300 uppercase tracking-wider h-5 whitespace-nowrap">
                                            <svg class="w-3.5 h-3.5 text-purple-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V8a2 2 0 00-2-2h-5m-4 0V5a2 2 0 114 0v1m-4 0a2 2 0 104 0m-5 8a2 2 0 100-4 2 2 0 000 4zm0 0c1.306 0 2.417.835 2.83 2M9 14a3.001 3.001 0 00-2.83 2M15 11h3m-3 4h2" />
                                            </svg>
                                            <span class="truncate">NIP Pejabat Penerima (Opsional)</span>
                                        </label>
                                        <input type="text" x-model="reklasPenerimaNip" placeholder="NIP penerima (opsional)..."
                                               class="w-full h-10 bg-slate-950 border border-slate-700/80 focus:border-purple-400 focus:ring-1 focus:ring-purple-400/30 rounded-xl px-3.5 text-xs font-mono text-purple-200 placeholder-slate-500 focus:outline-none transition-all shadow-inner">
                                    </div>
                                </div>

                                <!-- Baris 4: Jabatan & Alamat Kantor Penerima (2 Kolom Sejajar Presisi) -->
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                                    <div class="space-y-1.5 min-w-0">
                                        <label class="flex items-center gap-1.5 text-[10.5px] font-bold text-slate-300 uppercase tracking-wider h-5 whitespace-nowrap">
                                            <svg class="w-3.5 h-3.5 text-purple-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                                            </svg>
                                            <span class="truncate">Jabatan Pejabat Penerima</span>
                                            <span class="text-rose-400 font-bold shrink-0">*</span>
                                        </label>
                                        <input type="text" x-model="reklasPenerimaJabatan" placeholder="Jabatan pejabat penerima..."
                                               class="w-full h-10 bg-slate-950 border border-slate-700/80 focus:border-purple-400 focus:ring-1 focus:ring-purple-400/30 rounded-xl px-3.5 text-xs text-white placeholder-slate-500 focus:outline-none transition-all shadow-inner font-medium">
                                    </div>
                                    <div class="space-y-1.5 min-w-0">
                                        <label class="flex items-center gap-1.5 text-[10.5px] font-bold text-slate-300 uppercase tracking-wider h-5 whitespace-nowrap">
                                            <svg class="w-3.5 h-3.5 text-purple-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                                            </svg>
                                            <span class="truncate">Alamat Kantor / Domisili Penerima</span>
                                            <span class="text-rose-400 font-bold shrink-0">*</span>
                                        </label>
                                        <input type="text" x-model="reklasPenerimaAlamat" placeholder="Alamat kantor / instansi..."
                                               class="w-full h-10 bg-slate-950 border border-slate-700/80 focus:border-purple-400 focus:ring-1 focus:ring-purple-400/30 rounded-xl px-3.5 text-xs text-white placeholder-slate-500 focus:outline-none transition-all shadow-inner">
                                    </div>
                                </div>
                            </div>

                            <!-- Bagian 3: Checklist Unit Register NIBAR & Pembaruan Kondisi Serah Terima Hibah -->
                            <div class="space-y-3">
                                <div class="p-3.5 sm:p-4 rounded-2xl bg-slate-900/90 border border-purple-500/30 shadow-lg shadow-purple-950/20 space-y-3">
                                    <div class="flex items-center justify-between gap-3 border-b border-slate-800/80 pb-2.5">
                                        <div class="flex items-center space-x-2.5 min-w-0">
                                            <div class="w-7 h-7 rounded-lg bg-purple-500/15 border border-purple-500/30 flex items-center justify-center text-purple-300 shadow-sm shadow-purple-500/10 shrink-0">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4" />
                                                </svg>
                                            </div>
                                            <span class="text-xs font-black text-purple-300 uppercase tracking-wider flex items-center gap-1.5 min-w-0">
                                                <span class="truncate">Pilih Unit Register &amp; Kondisi Serah:</span>
                                                <span class="text-rose-400 shrink-0">*</span>
                                            </span>
                                        </div>
                                        <div class="flex items-center space-x-2 shrink-0">
                                            <span class="text-[10px] font-mono px-2 py-1 rounded-lg bg-purple-500/10 text-purple-300 border border-purple-500/25 whitespace-nowrap"
                                                  x-text="(reklasSelectedNibarIds ? reklasSelectedNibarIds.length : 0) + ' Terpilih'"></span>
                                            <button type="button" @click="toggleSelectAllNibars(true)"
                                                    class="text-[10px] font-bold px-2.5 py-1 rounded-lg bg-purple-500/20 hover:bg-purple-500/30 text-purple-300 border border-purple-500/40 transition-all cursor-pointer whitespace-nowrap active:scale-95">
                                                Pilih Semua
                                            </button>
                                            <button type="button" @click="toggleSelectAllNibars(false)"
                                                    class="text-[10px] font-bold px-2.5 py-1 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-400 hover:text-slate-200 border border-slate-700 transition-all cursor-pointer whitespace-nowrap active:scale-95">
                                                Batal Pilih
                                            </button>
                                        </div>
                                    </div>

                                    <!-- Daftar Unit Register NIBAR (Scrollable) -->
                                    <div class="space-y-2 max-h-56 overflow-y-auto custom-scrollbar pr-1">
                                        <template x-for="reg in getReklasAvailableRegisters()" :key="reg.id">
                                            <div class="p-3 rounded-xl border transition-all"
                                                 :class="(reg.status === 'Mutasi Keluar OPD' || reg.status === 'Dihibahkan') 
                                                     ? 'bg-slate-950/40 border-slate-900 opacity-60' 
                                                     : (isNibarSelected(reg.id) 
                                                         ? 'bg-purple-500/10 border-purple-500/50 shadow-sm shadow-purple-500/10' 
                                                         : 'bg-slate-900/60 border-slate-800/90 hover:border-slate-700')">
                                                
                                                <!-- Baris Atas: Checkbox + NIBAR (Kiri) & Nilai Satuan (Kanan) -->
                                                <div class="flex items-center justify-between gap-3">
                                                    <div class="flex items-center space-x-2.5 min-w-0 flex-1">
                                                        <template x-if="reg.status !== 'Mutasi Keluar OPD' && reg.status !== 'Dihibahkan'">
                                                            <input type="checkbox" :value="reg.id" x-model="reklasSelectedNibarIds"
                                                                   @change="onNibarCheckboxChange()"
                                                                   class="w-4 h-4 rounded border-slate-700 text-purple-500 focus:ring-purple-400/30 bg-slate-950 cursor-pointer shrink-0">
                                                        </template>
                                                        <template x-if="reg.status === 'Mutasi Keluar OPD' || reg.status === 'Dihibahkan'">
                                                            <span class="text-slate-500 cursor-not-allowed inline-flex items-center shrink-0" :title="'Unit ini sudah dialihkan keluar (' + reg.status + ')'">
                                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" /></svg>
                                                            </span>
                                                        </template>
                                                        <span class="font-mono font-bold text-xs tracking-tight truncate"
                                                              :class="isNibarSelected(reg.id) ? 'text-purple-300' : 'text-slate-300'"
                                                              x-text="reg.nibar || reg.no_register || ('Unit #' + reg.id)"></span>
                                                    </div>

                                                    <div class="text-right shrink-0">
                                                        <template x-if="reg.status === 'Mutasi Keluar OPD'">
                                                            <span class="px-2 py-0.5 rounded text-[9px] font-black uppercase tracking-wide bg-cyan-500/20 text-cyan-300 border border-cyan-500/30">
                                                                Sudah Keluar OPD
                                                            </span>
                                                        </template>
                                                        <template x-if="reg.status === 'Dihibahkan'">
                                                            <span class="px-2 py-0.5 rounded text-[9px] font-black uppercase tracking-wide bg-purple-500/20 text-purple-300 border border-purple-500/30">
                                                                Sudah Dihibahkan
                                                            </span>
                                                        </template>
                                                        <template x-if="reg.status !== 'Mutasi Keluar OPD' && reg.status !== 'Dihibahkan'">
                                                            <div class="flex items-center gap-1.5">
                                                                <span class="text-[9.5px] uppercase font-bold tracking-wider text-slate-400">Nilai Satuan:</span>
                                                                <span class="text-xs font-mono font-extrabold text-purple-300"
                                                                      x-text="'Rp ' + Number(getRegisterNilaiSatuan(reg)).toLocaleString('id-ID')"></span>
                                                            </div>
                                                        </template>
                                                    </div>
                                                </div>

                                                <!-- Baris Bawah: Ruangan / Gudang Aset (Kiri) & Dropdown Kondisi Serah (Kanan) -->
                                                <div class="mt-2.5 pt-2 border-t border-slate-800/60 flex items-center justify-between gap-3 pl-6.5">
                                                    <div class="text-[10.5px] flex items-center space-x-1.5 min-w-0">
                                                        <template x-if="reg.status === 'Mutasi Keluar OPD' || (reg.ruang_pemegang && reg.ruang_pemegang.startsWith('Mutasi Keluar'))">
                                                            <div class="flex items-center space-x-1 text-cyan-300 font-medium">
                                                                <svg class="w-3 h-3 text-cyan-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 14v3m4-3v3m4-3v3M3 21h18M3 10h18M3 7l9-4 9 4M4 10h16v11H4V10z" /></svg>
                                                                <span class="text-cyan-400 font-bold">Instansi:</span>
                                                                <span class="truncate" x-text="reg.ruang_pemegang ? reg.ruang_pemegang.replace(/^Mutasi Keluar:\s*/i, '') : 'OPD Luar'"></span>
                                                            </div>
                                                        </template>
                                                        <template x-if="reg.status === 'Dihibahkan' || (reg.ruang_pemegang && reg.ruang_pemegang.startsWith('Dihibahkan'))">
                                                            <div class="flex items-center space-x-1 text-purple-300 font-medium">
                                                                <svg class="w-3 h-3 text-purple-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v13m0-13V6a2 2 0 112 2h-2zm0 0V5.5A2.5 2.5 0 109.5 8H12zm-7 4h14M5 12a2 2 0 110-4h14a2 2 0 110 4M5 12v7a2 2 0 002 2h10a2 2 0 002-2v-7" /></svg>
                                                                <span class="text-purple-400 font-bold">Penerima Hibah:</span>
                                                                <span class="truncate" x-text="reg.ruang_pemegang ? reg.ruang_pemegang.replace(/^Dihibahkan:\s*/i, '') : (reklasPihakHibah || 'Penerima Hibah')"></span>
                                                            </div>
                                                        </template>
                                                        <template x-if="reg.status !== 'Mutasi Keluar OPD' && reg.status !== 'Dihibahkan' && (!reg.ruang_pemegang || (!reg.ruang_pemegang.startsWith('Mutasi Keluar') && !reg.ruang_pemegang.startsWith('Dihibahkan'))) && ((reg.ruang_pemegang && reg.ruang_pemegang !== 'Belum Ditempatkan') || (selectedAstapReklas?.ruang_unit && selectedAstapReklas?.ruang_unit !== 'Belum Ditempatkan'))">
                                                            <div class="flex items-center space-x-1 text-slate-400">
                                                                <svg class="w-3 h-3 text-slate-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" /><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" /></svg>
                                                                <span class="text-slate-500">Ruangan:</span>
                                                                <span class="text-slate-300 truncate" x-text="reg.ruang_pemegang || selectedAstapReklas?.ruang_unit"></span>
                                                            </div>
                                                        </template>
                                                        <template x-if="reg.status !== 'Mutasi Keluar OPD' && reg.status !== 'Dihibahkan' && (!reg.ruang_pemegang || (!reg.ruang_pemegang.startsWith('Mutasi Keluar') && !reg.ruang_pemegang.startsWith('Dihibahkan'))) && (!reg.ruang_pemegang || reg.ruang_pemegang === 'Belum Ditempatkan') && (!selectedAstapReklas?.ruang_unit || selectedAstapReklas?.ruang_unit === 'Belum Ditempatkan')">
                                                            <div class="inline-flex items-center space-x-1 text-amber-300/90 font-medium text-[10px]">
                                                                <svg class="w-3 h-3 text-amber-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" /></svg>
                                                                <span class="px-1.5 py-0.5 rounded bg-amber-500/10 border border-amber-500/25">Belum Ditempatkan (Gudang Aset)</span>
                                                            </div>
                                                        </template>
                                                    </div>

                                                    <!-- Dropdown Pembaruan Kondisi Aktual Serah Terima (Kanan) -->
                                                    <div class="flex items-center gap-1.5 bg-slate-950/80 border border-purple-500/40 rounded-xl px-2.5 py-1.5 shadow-inner shrink-0"
                                                         x-show="isNibarSelected(reg.id)">
                                                        <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider whitespace-nowrap">Kondisi Serah:</span>
                                                        <select x-model="reklasRegisterKondisiMap[reg.id]"
                                                                @click.stop
                                                                class="bg-transparent border-none text-[11px] font-extrabold text-purple-300 focus:ring-0 focus:outline-none cursor-pointer py-0 pl-1 pr-6">
                                                            <option value="Baik" class="bg-slate-900 text-white">Baik (B)</option>
                                                            <option value="Kurang Baik" class="bg-slate-900 text-white">Kurang Baik (KB)</option>
                                                            <option value="Rusak Berat" class="bg-slate-900 text-white">Rusak Berat (RB)</option>
                                                        </select>
                                                    </div>
                                                </div>
                                            </div>
                                        </template>
                                        <template x-if="getReklasAvailableRegisters().length === 0">
                                            <div class="p-3 text-center text-xs text-slate-500 italic">
                                                Tidak ditemukan rincian register NIBAR pada aset ini. Seluruh kuantitas volume (1 Unit) akan dihibahkan.
                                            </div>
                                        </template>
                                    </div>

                                    <!-- Ringkasan Kalkulasi Pilihan (Real-Time Dynamic Box) -->
                                    <div class="p-3 rounded-xl bg-slate-900 border border-purple-500/30 flex flex-wrap items-center justify-between gap-3">
                                        <div>
                                            <span class="text-[10px] uppercase font-bold tracking-wider text-slate-400 block">Unit Terpilih yang Dihibahkan:</span>
                                            <div class="flex items-baseline space-x-1.5 mt-0.5">
                                                <span class="text-base font-black font-mono text-purple-300" x-text="getReklasMutasiSelectedVolume()"></span>
                                                <span class="text-xs text-slate-400">Unit</span>
                                                <span class="text-xs text-slate-600">|</span>
                                                <span class="text-sm font-extrabold font-mono text-white" x-text="'Rp ' + Number(getReklasMutasiSelectedNilai()).toLocaleString('id-ID')"></span>
                                            </div>
                                        </div>
                                        <div class="text-right">
                                            <span class="text-[10px] uppercase font-bold tracking-wider text-slate-400 block">Sisa Unit Aktif di RSUD:</span>
                                            <div class="flex items-baseline justify-end space-x-1.5 mt-0.5">
                                                <span class="text-base font-black font-mono text-emerald-400" x-text="getReklasMutasiRemainingVolume()"></span>
                                                <span class="text-xs text-slate-400">Unit</span>
                                                <span class="text-xs text-slate-600">|</span>
                                                <span class="text-sm font-extrabold font-mono text-emerald-400" x-text="'Rp ' + Number(getReklasMutasiRemainingNilai()).toLocaleString('id-ID')"></span>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Pesan Status Hibah (Parsial vs Full 100%) -->
                                    <div class="p-2.5 rounded-xl bg-slate-950/80 border border-slate-800 text-[11px] text-slate-300 leading-relaxed">
                                        <template x-if="getReklasMutasiRemainingVolume() > 0 && getReklasMutasiSelectedVolume() > 0">
                                            <div class="flex items-center space-x-2">
                                                <span class="text-purple-400 text-sm">ℹ️</span>
                                                <span><strong>Hibah Parsial:</strong> <span class="font-bold font-mono text-white" x-text="getReklasMutasiRemainingVolume()"></span> unit (<span class="font-bold font-mono text-emerald-300" x-text="'Rp ' + Number(getReklasMutasiRemainingNilai()).toLocaleString('id-ID')"></span>) akan <strong>tetap aktif di RSUD Koesnadi</strong> dan tetap tampil pada daftar ASTAP.</span>
                                            </div>
                                        </template>
                                        <template x-if="getReklasMutasiRemainingVolume() <= 0 && getReklasMutasiSelectedVolume() > 0">
                                            <div class="flex items-center space-x-2">
                                                <span class="text-amber-400 text-sm">⚠️</span>
                                                <span><strong>Hibah Penuh (100%):</strong> Seluruh unit akan diserahkan keluar. Aset ini akan <strong>diarsipkan dari daftar aktif ASTAP</strong> dengan status Dihibahkan.</span>
                                            </div>
                                        </template>
                                        <template x-if="getReklasMutasiSelectedVolume() === 0">
                                            <div class="flex items-center space-x-2 text-rose-300">
                                                <span class="text-rose-400 text-sm">⚠️</span>
                                                <span>Pilih minimal 1 unit register NIBAR untuk melanjutkan proses hibah keluar.</span>
                                            </div>
                                        </template>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Jika Mutasi Eksternal (Antar-OPD) -->
                        <div x-show="reklasJenis === 'mutasi_eksternal'" class="space-y-4">
                            <!-- Header Info Panel Mutasi Antar-OPD -->
                            <div class="flex items-center justify-between border-b border-slate-800/80 pb-3">
                                <div class="flex items-center gap-2.5">
                                    <div class="w-7 h-7 rounded-lg bg-teal-500/20 text-teal-300 border border-teal-500/40 flex items-center justify-center">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 14v3m4-3v3m4-3v3M3 21h18M3 10h18M3 7l9-4 9 4M4 10h16v11H4V10z" /></svg>
                                    </div>
                                    <span class="text-xs font-bold text-white uppercase tracking-wider">
                                        Informasi Pengalihan Aset Antar-OPD (Mutasi Keluar)
                                    </span>
                                </div>
                                <span class="text-[10px] font-bold px-2.5 py-0.5 rounded-md bg-teal-500/20 text-teal-300 border border-teal-500/40">
                                    Baris 42 Koreksi Lain / Kolom 13 Mutasi (−)
                                </span>
                            </div>

                            <!-- Box Penjelasan Dampak Neraca BMD & Sinkronisasi Sistem -->
                            <div class="p-3.5 rounded-2xl bg-teal-950/30 border border-teal-500/30 flex items-start gap-3">
                                <div class="p-1 rounded-md bg-teal-500/20 text-teal-300 shrink-0 mt-0.5">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                                </div>
                                <div class="text-[11px] text-teal-200/90 leading-relaxed space-y-1">
                                    <div>
                                        <strong class="text-white">Pengalihan Barang RSUD ke SKPD / Dinas Luar Pemkab:</strong>
                                        Aset ini akan dialihkan keluar dari RSUD dr. H. Koesnadi ke SKPD penerima. Di laporan rekon BMD, transaksi ini mencatat <strong>Mutasi Kurang (−)</strong> di KIB asal dan mengisi penyeimbang <strong>Mutasi Tambah (+) di Baris 42: Koreksi Lain-Lain (KOR_LAIN)</strong> serta mengisi <strong>Kolom 13 (MUTASI −)</strong>.
                                    </div>
                                    <div class="text-[10.5px] text-teal-300/80 pt-1 border-t border-teal-500/20 flex items-center gap-1.5">
                                        <span class="text-emerald-400 font-bold">✓</span>
                                        <span>Otomatis tercatat di modul <strong>Mutasi Eksternal Keluar</strong> &amp; status register NIBAR ditandai <strong>Mutasi Keluar OPD</strong> (tidak lagi masuk KIR ruangan aktif).</span>
                                    </div>
                                </div>
                            </div>

                            <!-- Bagian 1: Identitas Pihak Pertama (RSUD Dr. H. Koesnadi) -->
                            <div class="p-4 sm:p-5 rounded-2xl bg-slate-900/90 border border-teal-500/30 shadow-lg shadow-teal-950/20 space-y-4">
                                <div class="flex items-center justify-between gap-3 border-b border-slate-800/80 pb-3">
                                    <div class="flex items-center gap-3 min-w-0">
                                        <div class="w-8 h-8 rounded-xl bg-teal-500/15 border border-teal-500/30 flex items-center justify-center text-teal-300 shadow-sm shadow-teal-500/10 shrink-0">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                                            </svg>
                                        </div>
                                        <div class="min-w-0">
                                            <span class="text-xs font-black text-teal-300 uppercase tracking-wider truncate block">PIHAK PERTAMA (PENYERAH ASET)</span>
                                            <span class="text-[10px] text-slate-400 truncate block">RSUD Dr. H. Koesnadi · Instansi Penyerah BMD</span>
                                        </div>
                                    </div>
                                    <span class="inline-flex items-center gap-1.5 text-[10px] px-2.5 py-1 rounded-full bg-teal-500/10 text-teal-300 border border-teal-500/30 font-bold tracking-wide whitespace-nowrap shrink-0">
                                        <span class="w-1.5 h-1.5 rounded-full bg-teal-400 animate-pulse"></span>
                                        Internal RSUD
                                    </span>
                                </div>

                                <div class="space-y-3.5 text-xs">
                                    <!-- Baris 1: Nama Pejabat Penyerah RSUD (Lebar Penuh) -->
                                    <div class="relative space-y-1.5 min-w-0" @click.away="isPejabatAsalDropdownOpen = false">
                                        <div class="flex items-center justify-between">
                                            <label class="flex items-center gap-1.5 text-[10.5px] font-bold text-slate-300 uppercase tracking-wider">
                                                <svg class="w-3.5 h-3.5 text-teal-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" /></svg>
                                                <span>Nama Pejabat Penyerah RSUD</span>
                                                <span class="text-rose-400 font-bold">*</span>
                                            </label>
                                            <span class="text-[9.5px] font-mono text-teal-300/80" x-show="filteredPejabatAsalList.length > 0" x-text="filteredPejabatAsalList.length + ' Pilihan Pejabat'"></span>
                                        </div>
                                        <div class="relative">
                                            <input type="text" x-model="reklasPjAsalNama"
                                                   @focus="isPejabatAsalDropdownOpen = true"
                                                   @input="isPejabatAsalDropdownOpen = true"
                                                   placeholder="Ketik atau pilih pejabat penyerah..."
                                                   class="w-full h-10 bg-slate-950 border border-slate-700/80 focus:border-teal-400 focus:ring-1 focus:ring-teal-400/30 rounded-xl px-3.5 pr-9 text-xs text-white placeholder-slate-500 focus:outline-none font-bold transition-all shadow-inner">
                                            <button type="button" @click="isPejabatAsalDropdownOpen = !isPejabatAsalDropdownOpen"
                                                    class="absolute right-2.5 top-1/2 -translate-y-1/2 p-1 text-slate-400 hover:text-teal-300 rounded-lg hover:bg-slate-800 transition-colors"
                                                    title="Buka pilihan pejabat">
                                                <svg class="w-4 h-4 transition-transform duration-200" :class="isPejabatAsalDropdownOpen ? 'rotate-180 text-teal-400' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" /></svg>
                                            </button>
                                        </div>

                                        <!-- Dropdown Pejabat RSUD (Otomatis menutup jika tidak ada hasil yang cocok) -->
                                        <div x-show="isPejabatAsalDropdownOpen && filteredPejabatAsalList.length > 0" x-cloak
                                             class="absolute z-40 mt-1 w-full bg-slate-900 border border-teal-500/40 rounded-xl shadow-2xl overflow-hidden divide-y divide-slate-800 custom-scrollbar backdrop-blur-xl max-h-48 overflow-y-auto">
                                            <div class="px-3 py-1.5 bg-slate-950 text-[10px] font-bold text-teal-400 uppercase tracking-wider flex items-center justify-between">
                                                <span>Pilihan Pejabat Penyerah RSUD</span>
                                                <span class="font-mono text-slate-400" x-text="filteredPejabatAsalList.length + ' hasil'"></span>
                                            </div>
                                            <template x-for="(pj, pjIdx) in filteredPejabatAsalList" :key="pjIdx">
                                                <div @click="selectPejabatAsal(pj)"
                                                     class="p-2.5 hover:bg-teal-500/15 cursor-pointer text-left transition-colors flex items-center justify-between gap-2">
                                                    <div class="min-w-0">
                                                        <div class="font-bold text-white text-xs" x-text="pj.nama"></div>
                                                        <div class="text-[10px] text-teal-400 font-mono mt-0.5" x-text="'NIP: ' + (pj.nip || '-') + ' · ' + (pj.jabatan || 'Pejabat RSUD')"></div>
                                                    </div>
                                                    <span class="text-[9px] px-2 py-0.5 rounded bg-teal-500/10 text-teal-300 border border-teal-500/25 font-bold shrink-0">
                                                        Pilih ↵
                                                    </span>
                                                </div>
                                            </template>
                                        </div>
                                    </div>

                                    <!-- Baris 2: NIP dan Jabatan (2 Kolom Lapang) -->
                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                                        <!-- NIP Pejabat Penyerah RSUD -->
                                        <div class="space-y-1.5 min-w-0">
                                            <label class="flex items-center gap-1.5 text-[10.5px] font-bold text-slate-300 uppercase tracking-wider">
                                                <svg class="w-3.5 h-3.5 text-teal-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V8a2 2 0 00-2-2h-5m-4 0V5a2 2 0 114 0v1m-4 0a2 2 0 104 0m-5 8a2 2 0 100-4 2 2 0 000 4zm0 0c1.306 0 2.417.835 2.83 2M9 14a3.001 3.001 0 00-2.83 2M15 11h3m-3 4h2" /></svg>
                                                <span>NIP Pejabat Penyerah RSUD</span>
                                            </label>
                                            <input type="text" x-model="reklasPjAsalNip"
                                                   placeholder="19xxxxxxxxxxxxxx"
                                                   class="w-full h-10 bg-slate-950 border border-slate-700/80 focus:border-teal-400 focus:ring-1 focus:ring-teal-400/30 rounded-xl px-3.5 text-xs text-white placeholder-slate-500 focus:outline-none font-mono tracking-wider transition-all shadow-inner">
                                        </div>

                                        <!-- Jabatan Penyerah RSUD -->
                                        <div class="space-y-1.5 min-w-0">
                                            <label class="flex items-center gap-1.5 text-[10.5px] font-bold text-slate-300 uppercase tracking-wider">
                                                <svg class="w-3.5 h-3.5 text-teal-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" /></svg>
                                                <span>Jabatan Penyerah RSUD</span>
                                            </label>
                                            <input type="text" x-model="reklasPjAsalJabatan"
                                                   placeholder="Jabatan penyerah RSUD..."
                                                   class="w-full h-10 bg-slate-950 border border-slate-700/80 focus:border-teal-400 focus:ring-1 focus:ring-teal-400/30 rounded-xl px-3.5 text-xs text-white placeholder-slate-500 focus:outline-none font-semibold transition-all shadow-inner">
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Bagian 2: Identitas Pihak Kedua (SKPD / OPD Penerima) -->
                            <div class="p-4 sm:p-5 rounded-2xl bg-slate-900/90 border border-cyan-500/30 shadow-lg shadow-cyan-950/20 space-y-4">
                                <div class="flex items-center justify-between border-b border-slate-800/80 pb-3">
                                    <div class="flex items-center gap-3">
                                        <div class="w-8 h-8 rounded-xl bg-cyan-500/15 border border-cyan-500/30 flex items-center justify-center text-cyan-300 shadow-sm shadow-cyan-500/10">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 14v3m4-3v3m4-3v3M3 21h18M3 10h18M3 7l9-4 9 4M4 10h16v11H4V10z" />
                                            </svg>
                                        </div>
                                        <div>
                                            <span class="text-xs font-black text-cyan-300 uppercase tracking-wider block">PIHAK KEDUA (Yang Menerima - SKPD / OPD Tujuan)</span>
                                            <span class="text-[10px] text-slate-400">Instansi Pemerintah Daerah Penerima Aset</span>
                                        </div>
                                    </div>
                                    <span class="inline-flex items-center gap-1.5 text-[10px] px-2.5 py-1 rounded-full bg-cyan-500/10 text-cyan-300 border border-cyan-500/30 font-bold tracking-wide">
                                        <span class="w-1.5 h-1.5 rounded-full bg-cyan-400 animate-pulse"></span>
                                        Eksternal Pemkab
                                    </span>
                                </div>

                                <!-- Combobox Autocomplete SKPD Penerima -->
                                <div class="relative space-y-1" @click.away="isSkpdDropdownOpen = false">
                                    <div class="flex items-center justify-between">
                                        <label class="flex items-center gap-1.5 text-[10px] font-bold text-slate-300 uppercase tracking-wider">
                                            <svg class="w-3.5 h-3.5 text-cyan-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" /></svg>
                                            <span>SKPD / OPD Penerima BMD</span>
                                            <span class="text-rose-400 font-bold">*</span>
                                        </label>
                                        <template x-if="skpdList && skpdList.length > 0">
                                            <span class="text-[9.5px] text-cyan-300/80 font-mono" x-text="skpdList.length + ' Pilihan Instansi'"></span>
                                        </template>
                                    </div>

                                    <div class="relative">
                                        <input type="text" x-model="reklasSkpdTujuan"
                                               @focus="isSkpdDropdownOpen = true"
                                               @input="isSkpdDropdownOpen = true"
                                               placeholder="Ketik atau pilih SKPD penerima..."
                                               autocomplete="off"
                                               class="w-full bg-slate-950 border border-slate-700/80 focus:border-cyan-400 focus:ring-1 focus:ring-cyan-400/30 rounded-xl px-3.5 py-2.5 pl-9 pr-9 text-xs text-white placeholder-slate-500 focus:outline-none font-bold shadow-inner transition-all">
                                        <div class="absolute left-3 top-1/2 -translate-y-1/2 text-cyan-400 pointer-events-none">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 14v3m4-3v3m4-3v3M3 21h18M3 10h18M3 7l9-4 9 4M4 10h16v11H4V10z" /></svg>
                                        </div>
                                        <button type="button" x-show="reklasSkpdTujuan"
                                                @click="reklasSkpdTujuan = ''; isSkpdDropdownOpen = true"
                                                class="absolute right-2.5 top-1/2 -translate-y-1/2 p-1 text-slate-400 hover:text-rose-300 rounded-lg hover:bg-slate-800 transition-colors">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                                        </button>
                                    </div>

                                    <!-- Dropdown List SKPD -->
                                    <div x-show="isSkpdDropdownOpen && filteredSkpdList.length > 0" x-cloak
                                         class="absolute z-40 mt-1 w-full bg-slate-900 border border-cyan-500/40 rounded-xl shadow-2xl overflow-hidden divide-y divide-slate-800 custom-scrollbar backdrop-blur-xl max-h-56 overflow-y-auto">
                                        <div class="px-3 py-1.5 bg-slate-950 text-[10px] font-bold text-cyan-400 uppercase tracking-wider flex items-center justify-between">
                                            <span>Pilih Direktori SKPD Pemkab</span>
                                            <span class="font-mono text-slate-400" x-text="filteredSkpdList.length + ' hasil'"></span>
                                        </div>
                                        <template x-for="(skpd, sIdx) in filteredSkpdList" :key="sIdx">
                                            <div @click="selectSkpd(skpd)"
                                                 class="p-2.5 hover:bg-cyan-500/15 cursor-pointer transition-colors group flex items-center justify-between gap-2.5 text-left"
                                                 :class="reklasSkpdTujuan === skpd ? 'bg-cyan-500/20 text-cyan-200' : 'text-slate-200'">
                                                <div class="min-w-0">
                                                    <div class="font-bold text-xs group-hover:text-cyan-300 truncate" x-text="skpd"></div>
                                                    <div class="text-[10px] text-slate-400 truncate flex items-center gap-1 mt-0.5" x-show="skpdDirectory[skpd]?.alamat">
                                                        <svg class="w-3.5 h-3.5 text-slate-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" /><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" /></svg>
                                                        <span x-text="skpdDirectory[skpd]?.alamat"></span>
                                                    </div>
                                                </div>
                                                <span class="text-[9px] px-2 py-0.5 rounded bg-cyan-500/10 text-cyan-300 border border-cyan-500/25 font-bold shrink-0">
                                                    Pilih ↵
                                                </span>
                                            </div>
                                        </template>
                                    </div>
                                </div>

                                <!-- Pejabat Penerima OPD (Tata Letak Lapang: Baris 1 Nama Penuh, Baris 2 NIP & Jabatan) -->
                                <div class="space-y-3.5 text-xs">
                                    <!-- Nama Pejabat Penerima OPD (Lebar Penuh) -->
                                    <div class="relative space-y-1.5 min-w-0" @click.away="isPejabatTujuanDropdownOpen = false">
                                        <div class="flex items-center justify-between">
                                            <label class="flex items-center gap-1.5 text-[10.5px] font-bold text-slate-300 uppercase tracking-wider">
                                                <svg class="w-3.5 h-3.5 text-cyan-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" /></svg>
                                                <span>Nama Pejabat Penerima OPD</span>
                                                <span class="text-rose-400 font-bold">*</span>
                                            </label>
                                            <span class="text-[9.5px] font-mono text-cyan-300/80" x-show="filteredPejabatTujuanList.length > 0" x-text="filteredPejabatTujuanList.length + ' Riwayat'"></span>
                                        </div>
                                        <div class="relative">
                                            <input type="text" x-model="reklasPejabatOpdTujuan"
                                                   @focus="isPejabatTujuanDropdownOpen = true"
                                                   @input="isPejabatTujuanDropdownOpen = true"
                                                   placeholder="Nama pejabat penerima..."
                                                   class="w-full h-10 bg-slate-950 border border-slate-700/80 focus:border-cyan-400 focus:ring-1 focus:ring-cyan-400/30 rounded-xl px-3.5 pr-9 text-xs text-white placeholder-slate-500 focus:outline-none font-bold transition-all shadow-inner">
                                            <button type="button" x-show="availablePejabatTujuanList.length > 0"
                                                    @click="isPejabatTujuanDropdownOpen = !isPejabatTujuanDropdownOpen"
                                                    class="absolute right-2.5 top-1/2 -translate-y-1/2 p-1 text-slate-400 hover:text-cyan-300 rounded-lg hover:bg-slate-800 transition-colors"
                                                    title="Buka riwayat pejabat OPD">
                                                <svg class="w-4 h-4 transition-transform duration-200" :class="isPejabatTujuanDropdownOpen ? 'rotate-180 text-cyan-400' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" /></svg>
                                            </button>
                                        </div>

                                        <!-- Dropdown Riwayat Pejabat Tujuan -->
                                        <div x-show="isPejabatTujuanDropdownOpen && filteredPejabatTujuanList.length > 0" x-cloak
                                             class="absolute z-40 mt-1 w-full bg-slate-900 border border-cyan-500/40 rounded-xl shadow-2xl overflow-hidden divide-y divide-slate-800 custom-scrollbar backdrop-blur-xl max-h-44 overflow-y-auto">
                                            <div class="px-3 py-1 bg-slate-950 text-[10px] font-bold text-cyan-400 uppercase tracking-wider flex items-center justify-between">
                                                <span>Riwayat Pejabat SKPD Terpilih</span>
                                                <span class="font-mono text-slate-400" x-text="filteredPejabatTujuanList.length + ' hasil'"></span>
                                            </div>
                                            <template x-for="(p, pIdx) in filteredPejabatTujuanList" :key="pIdx">
                                                <div @click="selectPejabatTujuan(p)"
                                                     class="p-2.5 hover:bg-cyan-500/15 cursor-pointer text-left transition-colors flex items-center justify-between gap-2">
                                                    <div class="min-w-0">
                                                        <div class="font-bold text-white text-xs" x-text="p.nama"></div>
                                                        <div class="text-[10px] text-slate-400 font-mono mt-0.5" x-text="'NIP: ' + (p.nip || '-') + ' · ' + (p.jabatan || '')"></div>
                                                    </div>
                                                    <span class="text-[9px] px-2 py-0.5 rounded bg-cyan-500/10 text-cyan-300 border border-cyan-500/25 font-bold shrink-0">
                                                        Pilih ↵
                                                    </span>
                                                </div>
                                            </template>
                                        </div>
                                    </div>

                                    <!-- Baris 2: NIP dan Jabatan Penerima (2 Kolom Lapang) -->
                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                                        <!-- NIP Pejabat Penerima OPD -->
                                        <div class="space-y-1.5 min-w-0">
                                            <label class="flex items-center gap-1.5 text-[10.5px] font-bold text-slate-300 uppercase tracking-wider">
                                                <svg class="w-3.5 h-3.5 text-cyan-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V8a2 2 0 00-2-2h-5m-4 0V5a2 2 0 114 0v1m-4 0a2 2 0 104 0m-5 8a2 2 0 100-4 2 2 0 000 4zm0 0c1.306 0 2.417.835 2.83 2M9 14a3.001 3.001 0 00-2.83 2M15 11h3m-3 4h2" /></svg>
                                                <span>NIP Pejabat Penerima OPD</span>
                                            </label>
                                            <input type="text" x-model="reklasNipPejabatOpdTujuan"
                                                   placeholder="NIP penerima (opsional)..."
                                                   class="w-full h-10 bg-slate-950 border border-slate-700/80 focus:border-cyan-400 focus:ring-1 focus:ring-cyan-400/30 rounded-xl px-3.5 text-xs text-white placeholder-slate-500 focus:outline-none font-mono tracking-wider transition-all shadow-inner">
                                        </div>

                                        <!-- Jabatan Pejabat Penerima -->
                                        <div class="space-y-1.5 min-w-0">
                                            <label class="flex items-center gap-1.5 text-[10.5px] font-bold text-slate-300 uppercase tracking-wider">
                                                <svg class="w-3.5 h-3.5 text-cyan-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" /></svg>
                                                <span>Jabatan Pejabat Penerima</span>
                                            </label>
                                            <input type="text" x-model="reklasJabatanOpdTujuan"
                                                   placeholder="Jabatan pejabat penerima..."
                                                   class="w-full h-10 bg-slate-950 border border-slate-700/80 focus:border-cyan-400 focus:ring-1 focus:ring-cyan-400/30 rounded-xl px-3.5 text-xs text-white placeholder-slate-500 focus:outline-none font-semibold transition-all shadow-inner">
                                        </div>
                                    </div>
                                </div>

                                <!-- Alamat SKPD Penerima (12 Kolom Penuh) -->
                                <div class="space-y-1">
                                    <label class="flex items-center gap-1.5 text-[10px] font-bold text-slate-300 uppercase tracking-wider">
                                        <svg class="w-3.5 h-3.5 text-cyan-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" /><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" /></svg>
                                        <span>Alamat Kantor SKPD / Instansi Penerima</span>
                                    </label>
                                    <div class="relative">
                                        <input type="text" x-model="reklasAlamatInstansi"
                                               placeholder="Alamat kantor / SKPD..."
                                               class="w-full bg-slate-950 border border-slate-700/80 focus:border-cyan-400 focus:ring-1 focus:ring-cyan-400/30 rounded-xl px-3.5 py-2.5 pl-9 text-xs text-white placeholder-slate-500 focus:outline-none transition-all shadow-inner">
                                        <div class="absolute left-3 top-1/2 -translate-y-1/2 text-slate-500 pointer-events-none">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" /><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" /></svg>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Bagian 3: Dokumen Legalitas BAST, Validasi Tanggal & Unggah Berkas Fisik -->
                            <div class="p-4 sm:p-5 rounded-2xl bg-slate-900/90 border border-amber-500/30 shadow-lg shadow-amber-950/20 space-y-4">
                                <div class="flex items-center justify-between border-b border-slate-800/80 pb-3">
                                    <div class="flex items-center gap-3">
                                        <div class="w-8 h-8 rounded-xl bg-amber-500/15 border border-amber-500/30 flex items-center justify-center text-amber-300 shadow-sm shadow-amber-500/10">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                            </svg>
                                        </div>
                                        <div>
                                            <span class="text-xs font-black text-white uppercase tracking-wider block">Legalitas Berita Acara &amp; Dokumen Lampiran</span>
                                            <span class="text-[10px] text-slate-400 font-mono">BAST &amp; SK Bupati Mutasi Aset</span>
                                        </div>
                                    </div>
                                    <span class="text-[10px] px-2.5 py-1 rounded-full bg-slate-800 text-slate-300 border border-slate-700 font-mono">
                                        Dokumen Sah
                                    </span>
                                </div>

                                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3.5 text-xs items-start">
                                    <div class="space-y-1.5">
                                        <label class="flex items-center gap-1.5 text-[10.5px] font-bold text-slate-300 uppercase tracking-wider h-5 whitespace-nowrap">
                                            <svg class="w-3.5 h-3.5 text-amber-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z" /></svg>
                                            <span>Nomor BAST Mutasi</span>
                                            <span class="text-rose-400 font-bold shrink-0">*</span>
                                        </label>
                                        <input type="text" x-model="reklasNomorBastMutasi"
                                               placeholder="Nomor dokumen BAST..."
                                               class="w-full h-10 bg-slate-950 border border-slate-700/80 focus:border-amber-400 focus:ring-1 focus:ring-amber-400/30 rounded-xl px-3.5 text-xs text-white placeholder-slate-500 focus:outline-none font-mono tracking-wider transition-all shadow-inner">
                                    </div>

                                    <div class="space-y-1.5">
                                        <label class="flex items-center gap-1.5 text-[10.5px] font-bold text-slate-300 uppercase tracking-wider h-5 whitespace-nowrap">
                                            <svg class="w-3.5 h-3.5 text-amber-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" /></svg>
                                            <span>Tanggal BAST Mutasi</span>
                                            <span class="text-rose-400 font-bold shrink-0">*</span>
                                        </label>
                                        <input type="date" x-model="reklasTanggalBastMutasi"
                                               :max="new Date().toISOString().split('T')[0]"
                                               :class="isTanggalBastInvalid() ? 'border-rose-500 bg-rose-950/20 text-rose-200' : 'border-slate-700/80 bg-slate-950 text-white'"
                                               class="w-full h-10 border border-slate-700/80 bg-slate-950 focus:border-amber-400 focus:ring-1 focus:ring-amber-400/30 rounded-xl px-3.5 text-xs focus:outline-none font-mono transition-all shadow-inner">
                                        <template x-if="isTanggalBastInvalid()">
                                            <p class="text-[10px] text-rose-400 font-semibold mt-1 flex items-center gap-1">
                                                <svg class="w-3 h-3 shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd" /></svg>
                                                <span>Tanggal dokumen BAST tidak boleh melebihi tanggal hari ini!</span>
                                            </p>
                                        </template>
                                    </div>

                                    <div class="space-y-1.5">
                                        <label class="flex items-center gap-1.5 text-[10.5px] font-bold text-slate-300 uppercase tracking-wider h-5 whitespace-nowrap">
                                            <svg class="w-3.5 h-3.5 text-amber-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" /></svg>
                                            <span>Nomor SK Dasar</span>
                                        </label>
                                        <input type="text" x-model="reklasNomorSkDasar"
                                               placeholder="Nomor SK Bupati..."
                                               class="w-full h-10 bg-slate-950 border border-slate-700/80 focus:border-amber-400 focus:ring-1 focus:ring-amber-400/30 rounded-xl px-3.5 text-xs text-white placeholder-slate-500 focus:outline-none font-mono tracking-wider transition-all shadow-inner">
                                    </div>
                                </div>

                                <!-- Dropzone Unggah Berkas Fisik (BAST / SK) -->
                                <div class="pt-3 border-t border-slate-800/80">
                                    <label class="block text-[10px] font-bold text-slate-300 uppercase tracking-wider mb-2 flex items-center justify-between">
                                        <span class="flex items-center gap-1.5">
                                            <svg class="w-3.5 h-3.5 text-teal-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12" /></svg>
                                            <span>Unggah Berkas Fisik Berita Acara (Scan BAST Basah / SK Bupati):</span>
                                        </span>
                                        <span class="text-[9px] font-normal text-slate-400">Opsional (Maks. 10 MB: PDF, JPG, PNG)</span>
                                    </label>

                                    <div class="p-4 rounded-xl bg-slate-950 border-2 border-dashed border-slate-700 hover:border-teal-400/60 transition-all text-center relative group">
                                        <input type="file" id="astap_reklas_dokumen_file_input" @change="handleDokumenFile" accept=".pdf,.jpg,.jpeg,.png"
                                               class="absolute inset-0 w-full h-full opacity-0 cursor-pointer z-10">
                                        
                                        <div class="space-y-1.5 pointer-events-none">
                                            <div class="w-9 h-9 mx-auto rounded-xl bg-teal-500/10 border border-teal-500/20 text-teal-400 flex items-center justify-center group-hover:scale-110 transition-transform">
                                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12" /></svg>
                                            </div>
                                            <p class="text-xs font-bold text-slate-300 group-hover:text-teal-300 transition-colors">
                                                <span x-show="!selectedDokumenFile">Klik atau seret scan BAST/SK ke sini (Opsional)</span>
                                                <span x-show="selectedDokumenFile" class="text-teal-300 font-mono" x-text="selectedDokumenFile ? selectedDokumenFile.name : ''"></span>
                                            </p>
                                            <p class="text-[10px] text-slate-500">Format yang didukung: PDF, JPG, JPEG, PNG</p>
                                        </div>
                                    </div>

                                    <div x-show="selectedDokumenFile" class="mt-2.5 flex items-center justify-between p-2.5 rounded-xl bg-teal-950/40 border border-teal-500/30 text-xs">
                                        <span class="text-teal-200 font-mono truncate flex items-center gap-2">
                                            <svg class="w-4 h-4 text-teal-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" /></svg>
                                            <strong x-text="selectedDokumenFile?.name"></strong>
                                            <span class="text-slate-400" x-text="'(' + (selectedDokumenFile?.size / 1024).toFixed(1) + ' KB)'"></span>
                                        </span>
                                        <button type="button" @click="clearDokumenFile()" class="inline-flex items-center gap-1 px-2 py-1 rounded-lg bg-rose-500/20 hover:bg-rose-500/30 text-rose-300 border border-rose-500/30 text-xs font-bold transition-all ml-2">
                                            <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                                            <span>Batal</span>
                                        </button>
                                    </div>
                                </div>
                            </div>

                            <!-- Bagian 4: Checklist Unit Register NIBAR & Pembaruan Kondisi Serah Terima -->
                            <div class="space-y-3">
                                <!-- PANEL CHECKLIST UNIT REGISTER NIBAR -->
                                <div class="p-3.5 sm:p-4 rounded-2xl bg-slate-900/90 border border-teal-500/30 shadow-lg shadow-teal-950/20 space-y-3">
                                    <div class="flex items-center justify-between gap-3 border-b border-slate-800/80 pb-2.5">
                                        <div class="flex items-center space-x-2.5 min-w-0">
                                            <div class="w-7 h-7 rounded-lg bg-teal-500/15 border border-teal-500/30 flex items-center justify-center text-teal-300 shadow-sm shadow-teal-500/10 shrink-0">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4" />
                                                </svg>
                                            </div>
                                            <span class="text-xs font-black text-teal-300 uppercase tracking-wider flex items-center gap-1.5 min-w-0">
                                                <span class="truncate">Pilih Unit Register &amp; Kondisi Serah:</span>
                                                <span class="text-rose-400 shrink-0">*</span>
                                            </span>
                                        </div>
                                        <div class="flex items-center space-x-2 shrink-0">
                                            <span class="text-[10px] font-mono px-2 py-1 rounded-lg bg-teal-500/10 text-teal-300 border border-teal-500/25 whitespace-nowrap"
                                                  x-text="(reklasSelectedNibarIds ? reklasSelectedNibarIds.length : 0) + ' Terpilih'"></span>
                                            <button type="button" @click="toggleSelectAllNibars(true)"
                                                    class="text-[10px] font-bold px-2.5 py-1 rounded-lg bg-teal-500/20 hover:bg-teal-500/30 text-teal-300 border border-teal-500/40 transition-all cursor-pointer whitespace-nowrap active:scale-95">
                                                Pilih Semua
                                            </button>
                                            <button type="button" @click="toggleSelectAllNibars(false)"
                                                    class="text-[10px] font-bold px-2.5 py-1 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-400 hover:text-slate-200 border border-slate-700 transition-all cursor-pointer whitespace-nowrap active:scale-95">
                                                Batal Pilih
                                            </button>
                                        </div>
                                    </div>

                                    <!-- Daftar Unit Register NIBAR (Scrollable) -->
                                    <div class="space-y-2 max-h-56 overflow-y-auto custom-scrollbar pr-1">
                                        <template x-for="reg in getReklasAvailableRegisters()" :key="reg.id">
                                            <div class="p-3 rounded-xl border transition-all"
                                                 :class="(reg.status === 'Mutasi Keluar OPD' || reg.status === 'Dihibahkan') 
                                                     ? 'bg-slate-950/40 border-slate-900 opacity-60' 
                                                     : (isNibarSelected(reg.id) 
                                                         ? 'bg-teal-500/10 border-teal-500/50 shadow-sm shadow-teal-500/10' 
                                                         : 'bg-slate-900/60 border-slate-800/90 hover:border-slate-700')">
                                                
                                                <!-- Baris Atas: Checkbox + NIBAR (Kiri) & Nilai Satuan (Kanan) -->
                                                <div class="flex items-center justify-between gap-3">
                                                    <div class="flex items-center space-x-2.5 min-w-0 flex-1">
                                                        <template x-if="reg.status !== 'Mutasi Keluar OPD' && reg.status !== 'Dihibahkan'">
                                                            <input type="checkbox" :value="reg.id" x-model="reklasSelectedNibarIds"
                                                                   @change="onNibarCheckboxChange()"
                                                                   class="w-4 h-4 rounded border-slate-700 text-teal-500 focus:ring-teal-400/30 bg-slate-950 cursor-pointer shrink-0">
                                                        </template>
                                                        <template x-if="reg.status === 'Mutasi Keluar OPD' || reg.status === 'Dihibahkan'">
                                                            <span class="text-slate-500 cursor-not-allowed inline-flex items-center shrink-0" :title="'Unit ini sudah dialihkan keluar (' + reg.status + ')'">
                                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" /></svg>
                                                            </span>
                                                        </template>
                                                        <span class="font-mono font-bold text-xs tracking-tight truncate"
                                                              :class="isNibarSelected(reg.id) ? 'text-teal-300' : 'text-emerald-400'"
                                                              x-text="reg.nibar || reg.no_register || ('Unit #' + reg.id)"></span>
                                                    </div>

                                                    <div class="text-right shrink-0">
                                                        <template x-if="reg.status === 'Mutasi Keluar OPD'">
                                                            <span class="px-2 py-0.5 rounded text-[9px] font-black uppercase tracking-wide bg-cyan-500/20 text-cyan-300 border border-cyan-500/30">
                                                                Sudah Keluar OPD
                                                            </span>
                                                        </template>
                                                        <template x-if="reg.status === 'Dihibahkan'">
                                                            <span class="px-2 py-0.5 rounded text-[9px] font-black uppercase tracking-wide bg-purple-500/20 text-purple-300 border border-purple-500/30">
                                                                Sudah Dihibahkan
                                                            </span>
                                                        </template>
                                                        <template x-if="reg.status !== 'Mutasi Keluar OPD' && reg.status !== 'Dihibahkan'">
                                                            <div class="flex items-center gap-1.5">
                                                                <span class="text-[9.5px] uppercase font-bold tracking-wider text-slate-400">Nilai Satuan:</span>
                                                                <span class="text-xs font-mono font-extrabold text-teal-300"
                                                                      x-text="'Rp ' + Number(getRegisterNilaiSatuan(reg)).toLocaleString('id-ID')"></span>
                                                            </div>
                                                        </template>
                                                    </div>
                                                </div>

                                                <!-- Baris Bawah: Ruangan / Gudang Aset (Kiri) & Dropdown Kondisi Serah (Kanan) -->
                                                <div class="mt-2.5 pt-2 border-t border-slate-800/60 flex items-center justify-between gap-3 pl-6.5">
                                                    <!-- Keterangan Penempatan Ruangan RSUD vs Instansi Tujuan vs Belum Ditempatkan -->
                                                    <div class="text-[10.5px] flex items-center space-x-1.5 min-w-0">
                                                        {{-- 1. Jika sudah dialihkan keluar ke instansi/OPD lain --}}
                                                        <template x-if="reg.status === 'Mutasi Keluar OPD' || (reg.ruang_pemegang && reg.ruang_pemegang.startsWith('Mutasi Keluar'))">
                                                            <div class="flex items-center space-x-1 text-cyan-300 font-medium">
                                                                <svg class="w-3 h-3 text-cyan-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 14v3m4-3v3m4-3v3M3 21h18M3 10h18M3 7l9-4 9 4M4 10h16v11H4V10z" /></svg>
                                                                <span class="text-cyan-400 font-bold">Instansi:</span>
                                                                <span class="truncate" x-text="reg.ruang_pemegang ? reg.ruang_pemegang.replace(/^Mutasi Keluar:\s*/i, '') : (selectedAstapReklas?.opd_tujuan || selectedAstapReklas?.mutasi_keluar?.opd_tujuan || 'OPD Luar')"></span>
                                                            </div>
                                                        </template>

                                                        {{-- 1b. Jika sudah dihibahkan keluar --}}
                                                        <template x-if="reg.status === 'Dihibahkan' || (reg.ruang_pemegang && reg.ruang_pemegang.startsWith('Dihibahkan'))">
                                                            <div class="flex items-center space-x-1 text-purple-300 font-medium">
                                                                <svg class="w-3 h-3 text-purple-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v13m0-13V6a2 2 0 112 2h-2zm0 0V5.5A2.5 2.5 0 109.5 8H12zm-7 4h14M5 12a2 2 0 110-4h14a2 2 0 110 4M5 12v7a2 2 0 002 2h10a2 2 0 002-2v-7" /></svg>
                                                                <span class="text-purple-400 font-bold">Penerima Hibah:</span>
                                                                <span class="truncate" x-text="reg.ruang_pemegang ? reg.ruang_pemegang.replace(/^Dihibahkan:\s*/i, '') : (selectedAstapReklas?.pihak_hibah || 'Penerima Hibah')"></span>
                                                            </div>
                                                        </template>

                                                        {{-- 2. Jika aktif di RSUD & sudah ada ruangan penempatan resmi --}}
                                                        <template x-if="reg.status !== 'Mutasi Keluar OPD' && reg.status !== 'Dihibahkan' && (!reg.ruang_pemegang || (!reg.ruang_pemegang.startsWith('Mutasi Keluar') && !reg.ruang_pemegang.startsWith('Dihibahkan'))) && ((reg.ruang_pemegang && reg.ruang_pemegang !== 'Belum Ditempatkan') || (selectedAstapReklas?.ruang_unit && selectedAstapReklas?.ruang_unit !== 'Belum Ditempatkan'))">
                                                            <div class="flex items-center space-x-1 text-slate-400">
                                                                <svg class="w-3 h-3 text-slate-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" /><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" /></svg>
                                                                <span class="text-slate-500">Ruangan:</span>
                                                                <span class="text-slate-300 truncate" x-text="reg.ruang_pemegang || selectedAstapReklas?.ruang_unit"></span>
                                                            </div>
                                                        </template>

                                                        {{-- 3. Jika aktif di RSUD tapi belum ditempatkan ke ruangan (masih di gudang aset) --}}
                                                        <template x-if="reg.status !== 'Mutasi Keluar OPD' && reg.status !== 'Dihibahkan' && (!reg.ruang_pemegang || (!reg.ruang_pemegang.startsWith('Mutasi Keluar') && !reg.ruang_pemegang.startsWith('Dihibahkan'))) && (!reg.ruang_pemegang || reg.ruang_pemegang === 'Belum Ditempatkan') && (!selectedAstapReklas?.ruang_unit || selectedAstapReklas?.ruang_unit === 'Belum Ditempatkan')">
                                                            <div class="inline-flex items-center space-x-1 text-amber-300/90 font-medium text-[10px]">
                                                                <svg class="w-3 h-3 text-amber-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" /></svg>
                                                                <span class="px-1.5 py-0.5 rounded bg-amber-500/10 border border-amber-500/25">Belum Ditempatkan (Gudang Aset)</span>
                                                            </div>
                                                        </template>
                                                    </div>

                                                    <!-- Dropdown Pembaruan Kondisi Aktual Serah Terima (Kanan) -->
                                                    <div class="flex items-center gap-1.5 bg-slate-950/80 border border-teal-500/40 rounded-xl px-2.5 py-1.5 shadow-inner shrink-0"
                                                         x-show="isNibarSelected(reg.id)">
                                                        <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider whitespace-nowrap">Kondisi Serah:</span>
                                                        <select x-model="reklasRegisterKondisiMap[reg.id]"
                                                                @click.stop
                                                                class="bg-transparent border-none text-[11px] font-extrabold text-teal-300 focus:ring-0 focus:outline-none cursor-pointer py-0 pl-1 pr-6">
                                                            <option value="Baik" class="bg-slate-900 text-white">Baik (B)</option>
                                                            <option value="Kurang Baik" class="bg-slate-900 text-white">Kurang Baik (KB)</option>
                                                            <option value="Rusak Berat" class="bg-slate-900 text-white">Rusak Berat (RB)</option>
                                                        </select>
                                                    </div>
                                                </div>
                                            </div>
                                        </template>
                                        <template x-if="getReklasAvailableRegisters().length === 0">
                                            <div class="p-3 text-center text-xs text-slate-500 italic">
                                                Tidak ditemukan rincian register NIBAR pada aset ini. Seluruh kuantitas volume (1 Unit) akan dimutasikan.
                                            </div>
                                        </template>
                                    </div>

                                    <!-- Ringkasan Kalkulasi Pilihan (Real-Time Dynamic Box) -->
                                    <div class="p-3 rounded-xl bg-slate-900 border border-teal-500/30 flex flex-wrap items-center justify-between gap-3">
                                        <div>
                                            <span class="text-[10px] uppercase font-bold tracking-wider text-slate-400 block">Unit Terpilih yang Dialihkan:</span>
                                            <div class="text-xs font-bold text-white flex items-center gap-1.5 mt-0.5">
                                                <span class="px-2 py-0.5 rounded bg-teal-500/20 text-teal-300 border border-teal-500/40 font-mono"
                                                      x-text="getReklasMutasiSelectedVolume() + ' Unit Terpilih'"></span>
                                                <span class="text-slate-400 text-[11px]"
                                                      x-text="'dari total ' + (selectedAstapReklas?.registers?.length || selectedAstapReklas?.jumlah_volume || 1) + ' unit'"></span>
                                            </div>
                                        </div>
                                        <div class="text-right">
                                            <span class="text-[10px] uppercase font-bold tracking-wider text-slate-400 block">Total Nilai Mutasi Keluar:</span>
                                            <span class="text-sm font-mono font-extrabold text-teal-300"
                                                  x-text="'Rp ' + Number(getReklasMutasiSelectedNilai()).toLocaleString('id-ID')"></span>
                                        </div>
                                    </div>

                                    <!-- Indikator Status Dampak Mutasi -->
                                    <div class="text-[10.5px] p-2.5 rounded-xl border"
                                         :class="getReklasMutasiRemainingVolume() > 0 ? 'bg-indigo-950/30 border-indigo-500/30 text-indigo-200' : 'bg-amber-950/30 border-amber-500/30 text-amber-200'">
                                        <template x-if="getReklasMutasiRemainingVolume() > 0">
                                            <div class="flex items-center space-x-2">
                                                <span class="text-indigo-400 text-sm">ℹ️</span>
                                                <span><strong>Mutasi Parsial:</strong> <span class="font-bold font-mono text-white" x-text="getReklasMutasiRemainingVolume()"></span> unit (<span class="font-bold font-mono text-emerald-300" x-text="'Rp ' + Number(getReklasMutasiRemainingNilai()).toLocaleString('id-ID')"></span>) akan <strong>tetap aktif di RSUD Koesnadi</strong> dan tetap tampil pada daftar ASTAP.</span>
                                            </div>
                                        </template>
                                        <template x-if="getReklasMutasiRemainingVolume() <= 0 && getReklasMutasiSelectedVolume() > 0">
                                            <div class="flex items-center space-x-2">
                                                <span class="text-amber-400 text-sm">⚠️</span>
                                                <span><strong>Mutasi Penuh (100%):</strong> Seluruh unit akan dipindahtangankan keluar. Aset ini akan <strong>diarsipkan dari daftar aktif ASTAP</strong> dan dipindahkan ke katalog Mutasi Eksternal Keluar.</span>
                                            </div>
                                        </template>
                                        <template x-if="getReklasMutasiSelectedVolume() === 0">
                                            <div class="flex items-center space-x-2 text-rose-300">
                                                <span class="text-rose-400 text-sm">⚠️</span>
                                                <span>Pilih minimal 1 unit register NIBAR untuk melanjutkan mutasi eksternal.</span>
                                            </div>
                                        </template>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Nomor Dokumen / Berita Acara Reklasifikasi (Dapat Disesuaikan / Otomatis) -->
                        <div x-show="reklasJenis !== 'hibah' && reklasJenis !== 'mutasi_eksternal' && reklasJenis !== 'koreksi_nilai'" class="space-y-1.5">
                            <div class="flex items-center justify-between">
                                <label class="block text-indigo-300 font-bold text-[10.5px] uppercase tracking-wider flex items-center space-x-1.5">
                                    <span>📄</span>
                                    <span>Nomor Berita Acara / Dokumen Reklasifikasi:</span>
                                </label>
                                <span class="text-[9.5px] text-slate-400 font-medium">
                                    (Otomatis BAST/Pengadaan atau Sesuaikan BA Fisik)
                                </span>
                            </div>
                            <input type="text" x-model="reklasNomorBa"
                                   placeholder="Nomor dokumen BAST / SPK / BA Reklas..."
                                   class="w-full bg-slate-900/90 border border-slate-700 focus:border-indigo-400 rounded-xl px-3 py-2 text-xs text-white font-mono focus:outline-none transition-all">
                        </div>

                        <!-- Alasan Reklasifikasi (Wajib Diisi untuk Semua Jenis Reklas) -->
                        <div class="space-y-1.5">
                            <div class="flex items-center justify-between">
                                <label class="block text-indigo-300 font-bold text-[10.5px] uppercase tracking-wider flex items-center space-x-1.5">
                                    <span>📝</span>
                                    <span>Alasan Kenapa Melakukan Reklasifikasi:</span>
                                    <span class="text-rose-400 font-black text-xs">*</span>
                                </label>
                                <span class="px-2 py-0.5 rounded text-[9.5px] font-extrabold bg-rose-500/20 text-rose-300 border border-rose-500/30">
                                    Wajib Diisi
                                </span>
                            </div>
                            <textarea x-model="reklasAlasan" rows="2" 
                                      placeholder="Tuliskan alasan reklasifikasi (misal: Selesai fisik 100%, koreksi rekening, dsb)..."
                                      :class="(!reklasAlasan || !reklasAlasan.trim()) ? 'border-rose-500/60 focus:border-rose-400 focus:ring-1 focus:ring-rose-400/40' : 'border-indigo-500/40 focus:border-indigo-400 focus:ring-1 focus:ring-indigo-400/40'"
                                      class="w-full bg-slate-900/90 border rounded-xl px-3 py-2 text-xs text-white focus:outline-none transition-all resize-none placeholder-slate-500"></textarea>
                            <p class="text-[10px] text-slate-400 flex items-center space-x-1">
                                <span class="text-amber-400">⚠️</span>
                                <span>Alasan reklasifikasi wajib diisi untuk semua jenis reklasifikasi sebagai dasar pencatatan berita acara &amp; audit.</span>
                            </p>
                        </div>
                    </div>

                    <!-- Live Preview Narasi Resmi Sheet 3 Keterangan -->
                    <div class="p-3.5 rounded-2xl bg-indigo-950/30 border border-indigo-500/30 space-y-1.5">
                        <div class="flex items-center space-x-1.5 text-indigo-300 font-bold text-xs">
                            <span>📋</span>
                            <span>Pratinjau Narasi Keterangan (Sheet 3 Reklas RSDK):</span>
                        </div>
                        <p class="text-[11px] text-indigo-200/90 italic leading-relaxed"
                           x-text="getReklasNarasiPreview()"></p>
                    </div>

                </div>

                <!-- 3. Modal Footer Actions (Fixed Bottom) -->
                <div class="shrink-0 px-6 py-3.5 border-t border-slate-800/90 bg-slate-950/70 flex items-center justify-end space-x-3">
                    <button type="button" @click="typeof closeReklasModal === 'function' ? closeReklasModal() : (showReklasModal = false)"
                        class="px-4 py-2 rounded-xl bg-slate-800/80 hover:bg-slate-700 text-slate-300 hover:text-white font-bold text-xs border border-slate-700/80 shadow-sm transition-all active:scale-95 cursor-pointer">
                        Batal
                    </button>
                    <button type="button" @click="submitReklas()"
                        :disabled="isSubmittingReklas || (reklasJenis === 'mutasi_eksternal' && (typeof isCurrentAstapMutasiKeluarFull === 'function' && isCurrentAstapMutasiKeluarFull()))"
                        class="px-5 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-500 active:bg-indigo-700 text-white font-bold text-xs shadow-lg shadow-indigo-600/30 border border-indigo-500/50 hover:border-indigo-400 transition-all active:scale-95 disabled:opacity-50 disabled:cursor-not-allowed flex items-center space-x-2 cursor-pointer">
                        <template x-if="isSubmittingReklas">
                            <svg class="animate-spin w-4 h-4 text-white shrink-0" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                            </svg>
                        </template>
                        <template x-if="!isSubmittingReklas">
                            <svg class="w-4 h-4 text-indigo-100 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                            </svg>
                        </template>
                        <span x-text="isSubmittingReklas ? 'Menyimpan...' : 'Simpan Reklasifikasi'"></span>
                    </button>
                </div>

            </div>
        </div>
    </template>
