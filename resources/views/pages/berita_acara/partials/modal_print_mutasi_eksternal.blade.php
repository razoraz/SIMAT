<!-- ========================================================================= -->
<!-- MODAL CETAK 3B: LEMBAR DOKUMEN BAST MUTASI EKSTERNAL (MASUK & KELUAR OPD) -->
<!-- Format Tunggal Resmi Selaras Halaman Mutasi Eksternal (10 Kolom & BSrE)    -->
<!-- ========================================================================= -->
<template x-teleport="body">
    <div x-show="showPrintMutasiEksternalModal"
         x-cloak
         @click.self="closeMutasiEksternalModal()"
         @keydown.escape.window="if(showPrintMutasiEksternalModal) closeMutasiEksternalModal()"
         class="fixed inset-0 z-[99999] flex items-center justify-center bg-slate-950/90 backdrop-blur-md p-2 sm:p-4 overflow-y-auto custom-scrollbar">

        <div class="bg-slate-900 border border-slate-800 rounded-3xl max-w-4xl w-full p-4 sm:p-6 shadow-2xl space-y-4 my-auto relative">

            <!-- Action Bar Modal (Hidden when Printed) -->
            <div class="no-print flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3 pb-3 border-b border-slate-800">
                <div class="flex items-center space-x-2.5">
                    <span class="p-2 rounded-xl text-sm shrink-0"
                        :class="selectedMutasiEksternal && selectedMutasiEksternal.tipe === 'keluar' ? 'bg-rose-500/20 text-rose-300' : 'bg-cyan-500/20 text-cyan-300'">
                        <span x-text="selectedMutasiEksternal && selectedMutasiEksternal.tipe === 'keluar' ? '📤' : '🏛️'"></span>
                    </span>
                    <div>
                        <div class="flex items-center space-x-2 flex-wrap">
                            <h3 class="text-base font-extrabold text-white"
                                x-text="selectedMutasiEksternal && selectedMutasiEksternal.tipe === 'keluar' ? 'Berita Acara Serah Terima (BAST) Mutasi Keluar BMD' : 'Berita Acara Serah Terima (BAST) Mutasi Masuk BMD'"></h3>
                            <template x-if="selectedMutasiEksternal">
                                <span class="px-2 py-0.5 rounded text-[10px] font-black uppercase border"
                                    :class="selectedMutasiEksternal.tipe === 'keluar' ? 'bg-rose-500/20 text-rose-300 border-rose-500/30' : 'bg-cyan-500/20 text-cyan-300 border-cyan-500/30'"
                                    x-text="selectedMutasiEksternal.tipe === 'keluar' ? 'MUTASI KELUAR OPD' : 'MUTASI MASUK OPD'"></span>
                            </template>
                        </div>
                        <p class="text-[11px] text-slate-400 font-mono" x-text="selectedMutasiEksternal ? ('Nomor BAST: ' + (selectedMutasiEksternal.nomor_bast || selectedMutasiEksternal.kode || '-')) : ''"></p>
                    </div>
                </div>

                <div class="flex items-center flex-wrap gap-2 shrink-0">
                    <!-- Toggle Form Edit -->
                    <button type="button" @click="showEditMutasiEksternalForm = !showEditMutasiEksternalForm"
                        class="px-3 py-1.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-200 border border-slate-700 font-bold text-xs transition-all active:scale-95 cursor-pointer">
                        <span x-text="showEditMutasiEksternalForm ? '✕ Tutup Edit' : '✏️ Edit Data'"></span>
                    </button>

                    <!-- Toggle TTD BSrE -->
                    @if(Auth::user()?->role === 'master_admin' || Auth::user()?->canDo('bast', 'tte'))
                    <button type="button" @click="toggleSignMutasiEksternal(selectedMutasiEksternal)"
                        :class="selectedMutasiEksternal && selectedMutasiEksternal.signed ? 'bg-teal-500/20 text-teal-300 border border-teal-500/40 hover:bg-teal-500/30' : 'bg-slate-800 text-slate-300 border border-slate-700 hover:bg-slate-700'"
                        class="px-3 py-1.5 rounded-xl font-bold text-xs transition-all active:scale-95 cursor-pointer flex items-center space-x-1">
                        <span x-text="selectedMutasiEksternal && selectedMutasiEksternal.signed ? '✓ TTE BSrE Aktif' : '✍️ TTE BSrE'"></span>
                    </button>
                    @endif

                    <!-- Buka Tab Cetak Penuh -->
                    <template x-if="selectedMutasiEksternal && (selectedMutasiEksternal.mutasi_id || selectedMutasiEksternal.id)">
                        <a :href="'/mutasi-eksternal/' + (selectedMutasiEksternal.mutasi_id || selectedMutasiEksternal.id) + '/cetak'" target="_blank"
                            class="px-3 py-1.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-cyan-300 border border-cyan-500/30 font-bold text-xs transition-all flex items-center space-x-1 cursor-pointer">
                            <span>↗ Tab Baru</span>
                        </a>
                    </template>

                    <!-- Tombol Reset Draft -->
                    <button type="button" @click="resetMutasiEksternalBast()"
                        title="Kembalikan perubahan ke data sistem"
                        class="px-3 py-1.5 rounded-xl bg-rose-500/10 hover:bg-rose-500/20 text-rose-300 border border-rose-500/30 font-bold text-xs transition-all active:scale-95 cursor-pointer">
                        <span>🔄 Reset</span>
                    </button>

                    <!-- Tombol Cetak Langsung -->
                    <button type="button" @click="printCurrent()"
                        class="px-4 py-1.5 rounded-xl bg-purple-500 hover:bg-purple-400 text-slate-950 font-extrabold text-xs shadow-lg shadow-purple-500/20 transition-all flex items-center space-x-1.5 active:scale-95 cursor-pointer">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                        <span>🖨️ Cetak Surat</span>
                    </button>

                    <!-- Tutup Modal -->
                    <button type="button" @click="closeMutasiEksternalModal()" class="p-1.5 rounded-lg text-slate-400 hover:text-white font-bold text-lg cursor-pointer">&times;</button>
                </div>
            </div>

            <!-- Formulir Live Edit BAST Mutasi Eksternal (Hidden when Printed) -->
            <template x-if="selectedMutasiEksternal">
                <div x-show="showEditMutasiEksternalForm" class="no-print bg-slate-950 p-4 rounded-2xl border border-purple-500/40 text-xs space-y-3.5 shadow-inner">
                    <div class="flex items-center justify-between border-b border-slate-800 pb-2">
                        <span class="font-bold text-purple-300 text-[11px] uppercase tracking-wider flex items-center space-x-1.5">
                            <span x-text="selectedMutasiEksternal.tipe === 'keluar' ? '✏️ Live Edit BAST Mutasi Keluar BMD:' : '✏️ Live Edit BAST Mutasi Masuk BMD:'"></span>
                        </span>
                        <span class="text-[10px] text-emerald-400 font-mono">Perubahan otomatis tertera pada lembar cetak</span>
                    </div>

                    <!-- Baris 1: Informasi Dokumen & Tanggal -->
                    <div class="grid grid-cols-2 sm:grid-cols-6 gap-2.5">
                        <div class="col-span-2">
                            <label class="block text-slate-400 text-[10px] mb-1" x-text="selectedMutasiEksternal.tipe === 'keluar' ? 'Nomor BAST Mutasi Keluar' : 'Nomor BAST Mutasi Masuk'"></label>
                            <input type="text" x-model="selectedMutasiEksternal.nomor_bast" class="w-full bg-slate-900 border border-slate-700 rounded-lg px-2.5 py-1 text-purple-300 font-mono font-bold text-xs">
                        </div>
                        <div>
                            <label class="block text-slate-400 text-[10px] mb-1">Hari</label>
                            <input type="text" x-model="selectedMutasiEksternal.hari" class="w-full bg-slate-900 border border-slate-700 rounded-lg px-2.5 py-1 text-white text-xs">
                        </div>
                        <div>
                            <label class="block text-slate-400 text-[10px] mb-1">Tgl</label>
                            <input type="text" x-model="selectedMutasiEksternal.tgl_angka" class="w-full bg-slate-900 border border-slate-700 rounded-lg px-2.5 py-1 text-white text-xs">
                        </div>
                        <div>
                            <label class="block text-slate-400 text-[10px] mb-1">Bulan</label>
                            <input type="text" x-model="selectedMutasiEksternal.bulan" class="w-full bg-slate-900 border border-slate-700 rounded-lg px-2.5 py-1 text-white text-xs">
                        </div>
                        <div>
                            <label class="block text-slate-400 text-[10px] mb-1">Tahun</label>
                            <input type="text" x-model="selectedMutasiEksternal.tahun" class="w-full bg-slate-900 border border-slate-700 rounded-lg px-2.5 py-1 text-amber-300 font-bold text-xs">
                        </div>
                    </div>

                    <!-- Baris 2: Pihak Kesatu (Yang Menyerahkan) -->
                    <div class="pt-2 border-t border-slate-800/80">
                        <span class="text-[10.5px] font-bold text-slate-300 uppercase tracking-wider block mb-2"
                            x-text="selectedMutasiEksternal.tipe === 'keluar' ? '1. Pihak Kesatu (Yang Menyerahkan / RSUD Dr. H. Koesnandi):' : '1. Pihak Kesatu (Yang Menyerahkan / SKPD Pengirim):'"></span>
                        <div class="grid grid-cols-1 sm:grid-cols-5 gap-2.5">
                            <div class="col-span-1 sm:col-span-2">
                                <label class="block text-slate-400 text-[10px] mb-1" x-text="selectedMutasiEksternal.tipe === 'keluar' ? 'Nama Instansi / OPD Penyerah' : 'Nama Instansi / OPD Pengirim'"></label>
                                <input type="text" x-model="selectedMutasiEksternal.opd_asal" class="w-full bg-slate-900 border border-slate-700 rounded-lg px-2.5 py-1 text-cyan-300 font-bold text-xs">
                            </div>
                            <div class="col-span-1">
                                <label class="block text-slate-400 text-[10px] mb-1">Alamat Instansi</label>
                                <input type="text" x-model="selectedMutasiEksternal.alamat_instansi" placeholder="Jl. ..." class="w-full bg-slate-900 border border-slate-700 rounded-lg px-2.5 py-1 text-slate-200 text-xs">
                            </div>
                            <div>
                                <label class="block text-slate-400 text-[10px] mb-1">Nama Pejabat Penyerah</label>
                                <input type="text" x-model="selectedMutasiEksternal.pj_asal_nama" class="w-full bg-slate-900 border border-slate-700 rounded-lg px-2.5 py-1 text-white font-bold text-xs">
                            </div>
                            <div>
                                <label class="block text-slate-400 text-[10px] mb-1">NIP Pejabat Penyerah</label>
                                <input type="text" x-model="selectedMutasiEksternal.pj_asal_nip" class="w-full bg-slate-900 border border-slate-700 rounded-lg px-2.5 py-1 text-slate-200 font-mono text-xs">
                            </div>
                        </div>
                    </div>

                    <!-- Baris 3: Pihak Kedua (Yang Menerima) & Direktur -->
                    <div class="pt-2 border-t border-slate-800/80">
                        <span class="text-[10.5px] font-bold text-slate-300 uppercase tracking-wider block mb-2"
                            x-text="selectedMutasiEksternal.tipe === 'keluar' ? '2. Pihak Kedua (Yang Menerima / OPD Luar) & Pejabat Pengesah:' : '2. Pihak Kedua (Yang Menerima / RSUD) & Pejabat Pengesah:'"></span>
                        <div class="grid grid-cols-1 sm:grid-cols-5 gap-2.5">
                            <div>
                                <label class="block text-slate-400 text-[10px] mb-1">Instansi Penerima</label>
                                <input type="text" x-model="selectedMutasiEksternal.opd_tujuan" class="w-full bg-slate-900 border border-slate-700 rounded-lg px-2.5 py-1 text-indigo-300 font-bold text-xs">
                            </div>
                            <div>
                                <label class="block text-slate-400 text-[10px] mb-1" x-text="selectedMutasiEksternal.tipe === 'keluar' ? 'Nama Pejabat Penerima OPD' : 'Nama Pengurus Barang (Penerima)'"></label>
                                <input type="text" x-model="selectedMutasiEksternal.pj_tujuan_nama" class="w-full bg-slate-900 border border-slate-700 rounded-lg px-2.5 py-1 text-emerald-300 font-bold text-xs">
                            </div>
                            <div>
                                <label class="block text-slate-400 text-[10px] mb-1" x-text="selectedMutasiEksternal.tipe === 'keluar' ? 'NIP Pejabat Penerima' : 'NIP Pengurus Barang'"></label>
                                <input type="text" x-model="selectedMutasiEksternal.pj_tujuan_nip" class="w-full bg-slate-900 border border-slate-700 rounded-lg px-2.5 py-1 text-slate-200 font-mono text-xs">
                            </div>
                            <div>
                                <label class="block text-slate-400 text-[10px] mb-1">Nama Direktur RSUD</label>
                                <input type="text" x-model="selectedMutasiEksternal.direktur_nama" class="w-full bg-slate-900 border border-slate-700 rounded-lg px-2.5 py-1 text-white font-bold text-xs">
                            </div>
                            <div>
                                <label class="block text-slate-400 text-[10px] mb-1">NIP Direktur RSUD</label>
                                <input type="text" x-model="selectedMutasiEksternal.direktur_nip" class="w-full bg-slate-900 border border-slate-700 rounded-lg px-2.5 py-1 text-slate-200 font-mono text-xs">
                            </div>
                        </div>
                    </div>
                </div>
            </template>

            <!-- LEMBAR PREVIEW CETAK RESMI (A4 PUTIH) -->
            <template x-if="selectedMutasiEksternal">
                <div class="bg-gray-200 p-3 sm:p-6 rounded-2xl border border-slate-700 flex justify-center items-start overflow-y-auto max-h-[75vh] custom-scrollbar shadow-inner">
                    <div id="print-area-mutasi-eksternal" style="font-family: Arial, 'Helvetica Neue', Helvetica, sans-serif; font-size: 10pt; color: #000000 !important; background-color: #ffffff !important; min-height: 100%; box-sizing: border-box;" class="w-full max-w-[760px] shrink-0 bg-white text-black p-8 sm:p-12 md:p-14 shadow-2xl rounded-sm space-y-3.5 select-text print:p-0 print:m-0 print:shadow-none print:max-w-none">

                        <!-- KOP SURAT PEMKAB & RSUD -->
                        <div class="border-b-[2.5px] border-black pb-2 mb-3" style="border-bottom: 2.5px solid #000000;">
                            <div class="flex items-center justify-between gap-3">
                                <div class="w-16 sm:w-20 shrink-0 flex justify-center">
                                    <img src="{{ asset('img/logo-bondowoso.png') }}" alt="Logo Bondowoso" class="h-16 w-16 object-contain">
                                </div>
                                <div class="flex-1 text-center text-black" style="font-family: Arial, 'Helvetica Neue', Helvetica, sans-serif;">
                                    <h4 class="font-bold text-[11pt] sm:text-[12pt] uppercase tracking-normal leading-tight text-black m-0 p-0">PEMERINTAH KABUPATEN BONDOWOSO</h4>
                                    <h3 class="font-bold text-[12.5pt] sm:text-[13.5pt] uppercase tracking-normal leading-tight text-black mt-0.5 mb-0 p-0">RUMAH SAKIT UMUM DAERAH DR. H. KOESNADI</h3>
                                    <p class="text-[8.5pt] sm:text-[9pt] italic leading-tight text-black mt-0.5 mb-0 p-0">Jl. Kapten Piere Tendean No. 3 Telp. (0332) 421974 Fax. (0332) 422311</p>
                                    <p class="text-[8.5pt] sm:text-[9pt] leading-tight text-black m-0 p-0">e-mail: rsu.koesnadi@gmail.com, Website: rsudrkoesnadi.go.id</p>
                                    <p class="font-bold text-[10pt] sm:text-[10.5pt] uppercase text-black mt-1 mb-0 p-0" style="letter-spacing: 0.35em;">B O N D O W O S O</p>
                                </div>
                                <div class="w-16 sm:w-20 shrink-0 flex justify-center">
                                    <img src="{{ asset('img/Logo-rsud/logo-rsud.png') }}" alt="Logo RSUD" class="h-16 w-16 object-contain">
                                </div>
                            </div>
                        </div>

                        <!-- JUDUL SURAT RESMI -->
                        <div class="text-center text-black mb-3">
                            <h3 class="font-bold text-[11pt] sm:text-[11.5pt] uppercase underline tracking-normal text-black m-0"
                                x-text="selectedMutasiEksternal.tipe === 'keluar' ? 'BERITA ACARA SERAH TERIMA PEMINDAHTANGANAN BMD' : 'BERITA ACARA SERAH TERIMA BARANG MILIK DAERAH (BMD)'"></h3>
                            <p class="text-[9.5pt] sm:text-[10pt] font-semibold text-black mt-1 m-0">
                                Nomor : <span x-text="selectedMutasiEksternal.nomor_bast || selectedMutasiEksternal.kode"></span>
                            </p>
                        </div>

                        <!-- KLAUSUL PEMBUKA -->
                        <p class="text-justify mb-2.5 text-[9.5pt] sm:text-[10pt] leading-[1.5] text-black">
                            Pada hari ini <strong x-text="selectedMutasiEksternal.hari"></strong> tanggal <strong x-text="selectedMutasiEksternal.tgl_angka || selectedMutasiEksternal.tanggal_angka"></strong> bulan <strong x-text="selectedMutasiEksternal.bulan"></strong> tahun <strong x-text="selectedMutasiEksternal.tahun"></strong>, bertempat di Rumah Sakit Umum Daerah dr. H. Koesnandi Kabupaten Bondowoso, kami yang bertanda tangan di bawah ini :
                        </p>

                        <!-- IDENTITAS PIHAK KESATU & PIHAK KEDUA -->
                        <div class="space-y-2 mb-3 text-[9.5pt] sm:text-[10pt] leading-[1.4] text-black">
                            <table class="w-full border-none text-[9.5pt] sm:text-[10pt]" style="border: none !important; margin: 0 !important; width: 100%;">
                                <!-- PIHAK KESATU -->
                                <tr style="border: none !important;">
                                    <td style="border: none !important; width: 25px; vertical-align: top; padding: 1px 0;">1.</td>
                                    <td style="border: none !important; width: 130px; vertical-align: top; padding: 1px 0;">Nama</td>
                                    <td style="border: none !important; width: 15px; vertical-align: top; padding: 1px 0;">:</td>
                                    <td style="border: none !important; vertical-align: top; padding: 1px 0;" class="font-bold uppercase" x-text="selectedMutasiEksternal.pj_asal_nama"></td>
                                </tr>
                                <tr style="border: none !important;">
                                    <td style="border: none !important;"></td>
                                    <td style="border: none !important; vertical-align: top; padding: 1px 0;">NIP</td>
                                    <td style="border: none !important; vertical-align: top; padding: 1px 0;">:</td>
                                    <td style="border: none !important; vertical-align: top; padding: 1px 0;" class="font-mono" x-text="selectedMutasiEksternal.pj_asal_nip || '-'"></td>
                                </tr>
                                <tr style="border: none !important;">
                                    <td style="border: none !important;"></td>
                                    <td style="border: none !important; vertical-align: top; padding: 1px 0;">Jabatan</td>
                                    <td style="border: none !important; vertical-align: top; padding: 1px 0;">:</td>
                                    <td style="border: none !important; vertical-align: top; padding: 1px 0;" x-text="selectedMutasiEksternal.pj_asal_jabatan || 'Pengurus Barang / PPK Asal'"></td>
                                </tr>
                                <tr style="border: none !important;">
                                    <td style="border: none !important;"></td>
                                    <td style="border: none !important; vertical-align: top; padding: 1px 0;">Instansi / OPD</td>
                                    <td style="border: none !important; vertical-align: top; padding: 1px 0;">:</td>
                                    <td style="border: none !important; vertical-align: top; padding: 1px 0;" class="font-bold uppercase" x-text="selectedMutasiEksternal.opd_asal"></td>
                                </tr>
                                <template x-if="selectedMutasiEksternal.alamat_instansi">
                                    <tr style="border: none !important;">
                                        <td style="border: none !important;"></td>
                                        <td style="border: none !important; vertical-align: top; padding: 1px 0;">Alamat Instansi</td>
                                        <td style="border: none !important; vertical-align: top; padding: 1px 0;">:</td>
                                        <td style="border: none !important; vertical-align: top; padding: 1px 0;" x-text="selectedMutasiEksternal.alamat_instansi"></td>
                                    </tr>
                                </template>
                                <tr style="border: none !important;">
                                    <td style="border: none !important;"></td>
                                    <td colspan="3" style="border: none !important; vertical-align: top; padding: 2px 0 6px 0;" class="italic text-[9pt]">
                                        Selanjutnya disebut sebagai <strong>PIHAK KESATU (Yang Menyerahkan)</strong>.
                                    </td>
                                </tr>

                                <!-- PIHAK KEDUA -->
                                <tr style="border: none !important;">
                                    <td style="border: none !important; width: 25px; vertical-align: top; padding: 1px 0;">2.</td>
                                    <td style="border: none !important; width: 130px; vertical-align: top; padding: 1px 0;">Nama</td>
                                    <td style="border: none !important; width: 15px; vertical-align: top; padding: 1px 0;">:</td>
                                    <td style="border: none !important; vertical-align: top; padding: 1px 0;" class="font-bold uppercase" x-text="selectedMutasiEksternal.pj_tujuan_nama"></td>
                                </tr>
                                <tr style="border: none !important;">
                                    <td style="border: none !important;"></td>
                                    <td style="border: none !important; vertical-align: top; padding: 1px 0;">NIP</td>
                                    <td style="border: none !important; vertical-align: top; padding: 1px 0;">:</td>
                                    <td style="border: none !important; vertical-align: top; padding: 1px 0;" class="font-mono" x-text="selectedMutasiEksternal.pj_tujuan_nip || '-'"></td>
                                </tr>
                                <tr style="border: none !important;">
                                    <td style="border: none !important;"></td>
                                    <td style="border: none !important; vertical-align: top; padding: 1px 0;">Jabatan</td>
                                    <td style="border: none !important; vertical-align: top; padding: 1px 0;">:</td>
                                    <td style="border: none !important; vertical-align: top; padding: 1px 0;" x-text="selectedMutasiEksternal.pj_tujuan_jabatan"></td>
                                </tr>
                                <tr style="border: none !important;">
                                    <td style="border: none !important;"></td>
                                    <td style="border: none !important; vertical-align: top; padding: 1px 0;">Instansi / Unit</td>
                                    <td style="border: none !important; vertical-align: top; padding: 1px 0;">:</td>
                                    <td style="border: none !important; vertical-align: top; padding: 1px 0;" class="font-bold uppercase" x-text="selectedMutasiEksternal.opd_tujuan || 'RSUD dr. H. Koesnandi Kabupaten Bondowoso'"></td>
                                </tr>
                                <tr style="border: none !important;">
                                    <td style="border: none !important;"></td>
                                    <td colspan="3" style="border: none !important; vertical-align: top; padding: 2px 0 4px 0;" class="italic text-[9pt]">
                                        Selanjutnya disebut sebagai <strong>PIHAK KEDUA (Yang Menerima)</strong>.
                                    </td>
                                </tr>
                            </table>
                        </div>

                        <!-- KLAUSUL PERNYATAAN PENYERAHAN -->
                        <p class="text-justify mb-2.5 text-[9.5pt] sm:text-[10pt] leading-[1.5] text-black">
                            PIHAK KESATU menyerahkan kepada PIHAK KEDUA, dan PIHAK KEDUA menerima dari PIHAK KESATU Barang Milik Daerah (BMD) hasil mutasi eksternal antar-OPD dengan rincian sebagai berikut :
                        </p>

                        <!-- TABEL RESMI BARANG MILIK DAERAH (BMD) 10 KOLOM -->
                        <div class="my-2.5 overflow-x-auto">
                            <table class="w-full text-center border-collapse border border-black text-[9pt] sm:text-[9.5pt]" style="border-collapse: collapse; width: 100%; border: 1px solid black; background-color: #ffffff !important; color: #000000 !important;">
                                <thead>
                                    <tr style="font-weight:700; border:1px solid black; background-color:#ffffff; color:#000000 !important;">
                                        <th rowspan="2" style="border:1px solid black; padding:5px 4px; text-align:center; width:4%; font-weight:700; color:#000000;">No</th>
                                        <th rowspan="2" style="border:1px solid black; padding:5px 6px; text-align:left; width:22%; font-weight:700; color:#000000;">Nama Barang / Aset</th>
                                        <th rowspan="2" style="border:1px solid black; padding:5px 6px; text-align:left; width:18%; font-weight:700; color:#000000;">Kode 108 / NIBAR</th>
                                        <th rowspan="2" style="border:1px solid black; padding:5px 4px; text-align:center; width:6%; font-weight:700; color:#000000;">Vol</th>
                                        <th rowspan="2" style="border:1px solid black; padding:5px 4px; text-align:center; width:6%; font-weight:700; color:#000000;">Sat</th>
                                        <th colspan="3" style="border:1px solid black; padding:3px; text-align:center; width:11%; font-weight:700; color:#000000;">Kondisi</th>
                                        <th rowspan="2" style="border:1px solid black; padding:5px 6px; text-align:right; width:15%; font-weight:700; color:#000000;">Harga Satuan (Rp)</th>
                                        <th rowspan="2" style="border:1px solid black; padding:5px 6px; text-align:right; width:18%; font-weight:700; color:#000000;">Nilai Total (Rp)</th>
                                    </tr>
                                    <tr style="font-weight:700; border:1px solid black; background-color:#ffffff; color:#000000 !important;">
                                        <th style="border:1px solid black; padding:2px 3px; text-align:center; font-size:7.5pt; font-weight:700; color:#000000;">Baik</th>
                                        <th style="border:1px solid black; padding:2px 3px; text-align:center; font-size:7.5pt; font-weight:700; color:#000000;">KB</th>
                                        <th style="border:1px solid black; padding:2px 3px; text-align:center; font-size:7.5pt; font-weight:700; color:#000000;">RB</th>
                                    </tr>
                                </thead>
                                <tbody style="background-color: #ffffff !important; color: #000000 !important;">
                                    <template x-for="(sub, idx) in (selectedMutasiEksternal.items || [])" :key="idx">
                                        <tr style="border: 1px solid black; background-color: #ffffff !important; color: #000000 !important;">
                                            <td class="px-1.5 py-1 text-center" style="border: 1px solid black;" x-text="idx + 1"></td>
                                            <td class="px-2 py-1 text-left font-bold" style="border: 1px solid black;" x-text="sub.nama_barang || selectedMutasiEksternal.nama_barang"></td>
                                            <td class="px-2 py-1 font-mono text-[8.5pt] text-left break-all" style="border: 1px solid black;">
                                                <div x-text="sub.kode_108 || selectedMutasiEksternal.kode_108 || '-'"></div>
                                                <div class="text-[8pt] text-black" x-text="sub.nibar ? ('NIBAR: ' + sub.nibar) : ''"></div>
                                            </td>
                                            <td class="px-1 py-1 text-center font-bold" style="border: 1px solid black;" x-text="sub.volume || sub.qty || 1"></td>
                                            <td class="px-1 py-1 text-center" style="border: 1px solid black;" x-text="sub.satuan || selectedMutasiEksternal.satuan || 'Unit'"></td>
                                            <td class="px-1 py-1 text-center text-[8.5pt]" style="border: 1px solid black;" x-text="(sub.kondisi === 'Baik' || !sub.kondisi) ? '✓' : ''"></td>
                                            <td class="px-1 py-1 text-center text-[8.5pt]" style="border: 1px solid black;" x-text="(sub.kondisi === 'Kurang Baik' || sub.kondisi === 'KB' || sub.kondisi === 'Rusak Ringan' || sub.kondisi === 'RR') ? '✓' : ''"></td>
                                            <td class="px-1 py-1 text-center text-[8.5pt]" style="border: 1px solid black;" x-text="(sub.kondisi === 'Rusak Berat' || sub.kondisi === 'RB' || sub.kondisi === 'Rusak') ? '✓' : ''"></td>
                                            <td class="px-2 py-1 text-right font-mono text-[8.5pt]" style="border: 1px solid black;" x-text="formatRupiah(sub.harga_satuan || selectedMutasiEksternal.harga_satuan)"></td>
                                            <td class="px-2 py-1 text-right font-mono font-bold text-[8.5pt]" style="border: 1px solid black;" x-text="formatRupiah(sub.nilai_total || sub.nilai_aset || (sub.volume ? sub.volume * (sub.harga_satuan || selectedMutasiEksternal.harga_satuan) : selectedMutasiEksternal.nilai_perolehan))"></td>
                                        </tr>
                                    </template>

                                    <!-- Baris Total -->
                                    <tr style="font-weight: 700; border: 1px solid black; background-color: #ffffff !important; color: #000000 !important;">
                                        <td colspan="3" style="border: 1px solid black; padding: 5px 8px; text-align: right; text-transform: uppercase;">Total Aset Yang Diserahkan</td>
                                        <td style="border: 1px solid black; padding: 5px 4px; text-align: center;" x-text="selectedMutasiEksternal.jumlah_volume || selectedMutasiEksternal.vol || selectedMutasiEksternal.items?.length || 1"></td>
                                        <td style="border: 1px solid black; padding: 5px 4px; text-align: center;" x-text="selectedMutasiEksternal.satuan || 'Unit'"></td>
                                        <td colspan="3" style="border: 1px solid black;"></td>
                                        <td colspan="2" style="border: 1px solid black; padding: 5px 8px; text-align: right; font-family: monospace; font-size: 9.5pt;" x-text="formatRupiah(selectedMutasiEksternal.total_realisasi_num || selectedMutasiEksternal.nilai_perolehan)"></td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>

                        <!-- ALASAN / MAKSUD MUTASI -->
                        <div class="my-2.5 p-2 rounded border border-black text-[9pt] leading-relaxed" style="background-color: #ffffff !important; color: #000000 !important;">
                            <strong x-text="selectedMutasiEksternal.tipe === 'keluar' ? 'Maksud / Catatan Mutasi Keluar:' : 'Maksud / Catatan Mutasi Masuk:'"></strong>
                            <span x-text="selectedMutasiEksternal.alasan_mutasi || (selectedMutasiEksternal.tipe === 'keluar' ? 'Pelimpahan / pemindahtanganan aset barang milik daerah dari RSUD dr. H. Koesnandi ke instansi/OPD tujuan.' : 'Mutasi masuk aset barang milik daerah dari OPD luar ke RSUD dr. H. Koesnandi Kabupaten Bondowoso.')"></span>
                        </div>

                        <!-- KLAUSUL PENUTUP -->
                        <p class="text-justify my-3 text-[9.5pt] sm:text-[10pt] leading-[1.5] text-black">
                            Demikian Berita Acara Serah Terima Barang Milik Daerah ini dibuat dengan sebenarnya dalam rangkap secukupnya untuk dipergunakan sebagaimana mestinya.
                        </p>

                        <!-- BLOK TANDA TANGAN RESMI (3 PIHAK: PENYERAH, PENERIMA BSrE, MENGETAHUI DIREKTUR) -->
                        <div class="mt-5 pt-2 space-y-4" style="color: #000000 !important;">
                            <!-- Baris Atas: Pihak Kesatu & Pihak Kedua -->
                            <div class="grid grid-cols-2 gap-8 text-center text-black text-[9.5pt] sm:text-[10pt]" style="display: grid; grid-template-columns: 1fr 1fr; gap: 2rem; color: #000000 !important;">
                                <!-- Kolom Kiri: PIHAK KESATU (Yang Menyerahkan) -->
                                <div>
                                    <p class="m-0">Yang Menyerahkan,</p>
                                    <p class="font-bold m-0" x-text="selectedMutasiEksternal.tipe === 'keluar' ? 'Pengurus Barang Pengguna' : selectedMutasiEksternal.opd_asal"></p>

                                    <div class="my-1 flex items-center justify-center" style="height: 55px; min-height: 55px;">
                                        <template x-if="selectedMutasiEksternal.tipe === 'keluar' && selectedMutasiEksternal.signed">
                                            <div style="padding:4px; border:1.5px solid #16a34a; background:#f0fdf4; border-radius:5px; display:inline-flex; align-items:center; gap:6px; text-align:left;">
                                                <img :src="getQrCodeSvg(window.location.origin + '/validasi-tte/' + (selectedMutasiEksternal.qr_hash || selectedMutasiEksternal.nomor_bast || 'BSRE-MUTASI-EKSTERNAL'))" alt="QR TTE" style="width:36px; height:36px; flex-shrink:0;">
                                                <div style="font-size:7.5px; line-height:1.35; color:#1e293b;">
                                                    <div style="font-weight:700; color:#14532d;">DITANDATANGANI ELEKTRONIK</div>
                                                    <div style="color:#374151;">Pengurus Barang Pengguna</div>
                                                    <div style="font-size:6.5px; color:#6b7280; font-family:monospace;">Sertifikat BSrE - BSSN</div>
                                                </div>
                                            </div>
                                        </template>
                                        <template x-if="!(selectedMutasiEksternal.tipe === 'keluar' && selectedMutasiEksternal.signed)">
                                            <span style="font-size:7.5pt; border:1px dashed #94a3b8; padding:2px 8px; border-radius:4px; color:#64748b;">Tanda Tangan &amp; Cap Instansi</span>
                                        </template>
                                    </div>

                                    <p class="font-bold underline uppercase m-0" x-text="selectedMutasiEksternal.pj_asal_nama"></p>
                                    <p class="m-0 font-mono text-[8.5pt]" x-text="selectedMutasiEksternal.pj_asal_nip && selectedMutasiEksternal.pj_asal_nip !== '-' ? ('NIP. ' + selectedMutasiEksternal.pj_asal_nip) : ''"></p>
                                </div>

                                <!-- Kolom Kanan: PIHAK KEDUA (Yang Menerima) -->
                                <div>
                                    <p class="m-0">Yang Menerima,</p>
                                    <p class="font-bold m-0" x-text="selectedMutasiEksternal.tipe === 'keluar' ? (selectedMutasiEksternal.opd_tujuan || 'Pengurus Barang OPD Penerima') : 'Pengurus Barang Pengguna'"></p>

                                    <div class="my-1 flex items-center justify-center" style="height: 55px; min-height: 55px;">
                                        <template x-if="selectedMutasiEksternal.tipe !== 'keluar' && selectedMutasiEksternal.signed">
                                            <div style="padding:4px; border:1.5px solid #16a34a; background:#f0fdf4; border-radius:5px; display:inline-flex; align-items:center; gap:6px; text-align:left;">
                                                <img :src="getQrCodeSvg(window.location.origin + '/validasi-tte/' + (selectedMutasiEksternal.qr_hash || selectedMutasiEksternal.nomor_bast || 'BSRE-MUTASI-EKSTERNAL'))" alt="QR TTE" style="width:36px; height:36px; flex-shrink:0;">
                                                <div style="font-size:7.5px; line-height:1.35; color:#1e293b;">
                                                    <div style="font-weight:700; color:#14532d;">DITANDATANGANI ELEKTRONIK</div>
                                                    <div style="color:#374151;">Pengurus Barang Pengguna</div>
                                                    <div style="font-size:6.5px; color:#6b7280; font-family:monospace;">Sertifikat BSrE - BSSN</div>
                                                </div>
                                            </div>
                                        </template>
                                        <template x-if="!(selectedMutasiEksternal.tipe !== 'keluar' && selectedMutasiEksternal.signed)">
                                            <span style="font-size:7.5pt; border:1px dashed #94a3b8; padding:2px 8px; border-radius:4px; color:#64748b;">Tanda Tangan &amp; Cap Instansi</span>
                                        </template>
                                    </div>

                                    <p class="font-bold underline uppercase m-0" x-text="selectedMutasiEksternal.pj_tujuan_nama"></p>
                                    <p class="m-0 font-mono text-[8.5pt]" x-text="selectedMutasiEksternal.pj_tujuan_nip && selectedMutasiEksternal.pj_tujuan_nip !== '-' ? ('NIP. ' + selectedMutasiEksternal.pj_tujuan_nip) : ''"></p>
                                </div>
                            </div>

                            <!-- Baris Bawah: Mengetahui DIREKTUR RSUD Dr. H. Koesnandi -->
                            <div class="text-center text-black text-[9.5pt] sm:text-[10pt] pt-2" style="color: #000000 !important;">
                                <p class="m-0">Mengetahui,</p>
                                <p class="font-bold m-0">DIREKTUR RSUD dr. H. KOESNADI</p>
                                <p class="m-0 text-[8.5pt]">KABUPATEN BONDOWOSO</p>

                                <div class="my-1 flex items-center justify-center" style="height: 55px; min-height: 55px;"></div>

                                <p class="font-bold underline uppercase m-0" x-text="selectedMutasiEksternal.direktur_nama || 'dr. DIAN ARISANDI, M.Kes'"></p>
                                <p class="m-0 font-mono text-[8.5pt]" x-text="'NIP. ' + (selectedMutasiEksternal.direktur_nip || '19730514 200212 2 003')"></p>
                            </div>
                        </div>

                    </div>
                </div>
            </template>

        </div>
    </div>
</template>
