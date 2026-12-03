<!-- ========================================================================= -->
<!-- MODAL CETAK 5: LEMBAR DOKUMEN BAST PEMANFAATAN & PENAMBAHAN KEMITRAAN     -->
<!-- Format Tunggal Resmi Selaras Halaman Master Kemitraan (RSUD Bondowoso)    -->
<!-- ========================================================================= -->
<template x-teleport="body">
    <div x-show="showPrintKemitraanModal"
         class="fixed inset-0 z-[99999] flex items-center justify-center bg-slate-950/90 backdrop-blur-md p-2 sm:p-4 overflow-y-auto custom-scrollbar"
         x-cloak
         @click.self="closeKemitraanModal()"
         @keydown.escape.window="if(showPrintKemitraanModal) closeKemitraanModal()">

        <div class="bg-slate-900 border border-slate-800 rounded-3xl max-w-4xl w-full p-4 sm:p-6 shadow-2xl space-y-4 my-auto relative">

            <!-- Action Bar Modal (Disembunyikan saat cetak) -->
            <div class="no-print flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3 pb-3 border-b border-slate-800">
                <div class="flex items-center space-x-2.5">
                    <span class="p-2 rounded-xl bg-purple-500/20 text-purple-300 text-sm flex items-center justify-center shrink-0">
                        🖨️
                    </span>
                    <div>
                        <h3 class="text-base font-extrabold text-white flex items-center gap-2 flex-wrap">
                            <span>Cetak Berita Acara Serah Terima Barang (Kemitraan)</span>
                            <span x-show="isKemitraanBastModified" class="text-[10px] font-mono px-2 py-0.5 rounded-full bg-purple-500/20 text-purple-300 border border-purple-500/40" style="display: none;">
                                💾 Tersimpan
                            </span>
                        </h3>
                        <p class="text-[11px] text-slate-400">
                            <template x-if="bastKemitraanDoc && bastKemitraanDoc.format_tipe === 'ditambahkan'">
                                <span class="text-emerald-400 font-semibold">Dokumen Resmi Penerimaan Pengadaan &amp; Penambahan Aset Mitra ke RSUD (Akun 1.5.2)</span>
                            </template>
                            <template x-if="bastKemitraanDoc && bastKemitraanDoc.format_tipe === 'pengembalian'">
                                <span class="text-amber-400 font-semibold">Dokumen Resmi Pengembalian Barang Kemitraan Kepada Pihak Ketiga</span>
                            </template>
                            <template x-if="bastKemitraanDoc && bastKemitraanDoc.format_tipe === 'serah_terima_rsud'">
                                <span class="text-indigo-400 font-semibold">Dokumen Resmi Pengalihan Aset Kemitraan Menjadi BMD Definitif RSUD</span>
                            </template>
                            <template x-if="!bastKemitraanDoc || bastKemitraanDoc.format_tipe === 'dimanfaatkan'">
                                <span class="text-cyan-400 font-semibold">Dokumen Resmi Pengesahan Pemanfaatan BMD RSUD Dr. H. Koesnandi kepada Mitra</span>
                            </template>
                        </p>
                    </div>
                </div>

                <div class="flex items-center space-x-2 shrink-0 flex-wrap">
                    <!-- 1. Tombol Toggle Live Edit -->
                    <button type="button" @click="showEditKemitraanForm = !showEditKemitraanForm"
                        class="px-3.5 py-1.5 rounded-xl bg-purple-500/20 hover:bg-purple-500/30 text-purple-300 border border-purple-500/40 font-bold text-xs transition-all active:scale-95 cursor-pointer">
                        <span x-text="showEditKemitraanForm ? '✕ Tutup Form Edit' : '✏️ Edit Data & Pejabat BAST'">✏️ Edit Data & Pejabat BAST</span>
                    </button>

                    <!-- 2. Toggle Button TTD BSrE -->
                    @if(Auth::user()?->role === 'master_admin' || Auth::user()?->canDo('bast', 'tte'))
                    <button type="button" @click="toggleSignKemitraan(selectedKemitraan)"
                        :class="selectedKemitraan && selectedKemitraan.signed ? 'bg-rose-500/20 text-rose-300 border border-rose-500/40 hover:bg-rose-500/30' : 'bg-amber-500 text-slate-950 font-extrabold shadow-md'"
                        class="px-3.5 py-1.5 rounded-xl font-bold text-xs transition-all active:scale-95 cursor-pointer">
                        <span x-text="selectedKemitraan && selectedKemitraan.signed ? '↩️ Batal TTD BSrE' : '✍️ TTD BSrE'"></span>
                    </button>
                    @endif

                    <!-- 3. Tombol Reset -->
                    <button type="button" @click="resetKemitraanBastData()"
                        title="Kembalikan data ke nilai awal sistem"
                        class="px-3 py-1.5 rounded-xl bg-rose-500/10 hover:bg-rose-500/20 text-rose-300 border border-rose-500/30 font-bold text-xs transition-all active:scale-95 cursor-pointer">
                        <span>🔄 Reset</span>
                    </button>

                    <!-- 4. Tombol Cetak Surat -->
                    <button type="button" @click="printCurrent()"
                        class="px-4 py-1.5 rounded-xl bg-purple-500 hover:bg-purple-400 text-slate-950 font-bold text-xs shadow-lg shadow-purple-500/20 transition-all active:scale-95 cursor-pointer flex items-center space-x-1.5">
                        <span>🖨️</span>
                        <span>Cetak Surat</span>
                    </button>

                    <!-- 5. Tutup Modal -->
                    <button type="button" @click="closeKemitraanModal()"
                        class="p-1 rounded-lg text-slate-400 hover:text-white font-bold text-lg leading-none cursor-pointer"
                        title="Tutup">
                        &times;
                    </button>
                </div>
            </div>

            <!-- ========================================================================= -->
            <!-- FORMULIR LIVE EDIT SURAT BAST (ACCORDION COLLAPSIBLE)                    -->
            <!-- ========================================================================= -->
            <template x-if="bastKemitraanDoc">
                <div x-show="showEditKemitraanForm" x-transition class="no-print bg-slate-950 p-5 rounded-2xl border border-purple-500/40 text-xs space-y-4 shadow-2xl" style="display: none;">
                    <div class="flex items-center justify-between border-b border-slate-800 pb-2.5 flex-wrap gap-2">
                        <div class="flex items-center space-x-2">
                            <span class="p-1.5 rounded-lg bg-purple-500/20 text-purple-300">✏️</span>
                            <div class="font-bold text-purple-300 text-xs uppercase tracking-wider">
                                Live Edit Surat BAST Kemitraan (Otomatis Berubah Pada Lembar Cetak):
                            </div>
                        </div>
                        <button type="button" @click="saveKemitraanBastData()"
                            class="px-4 py-1.5 rounded-xl bg-purple-500 hover:bg-purple-400 text-slate-950 font-extrabold text-xs shadow-md transition-all active:scale-95 flex items-center space-x-1.5 cursor-pointer">
                            <span>💾 Simpan Perubahan</span>
                        </button>
                    </div>

                    <!-- Pemilih Format / Template BAST -->
                    <div class="p-3 bg-slate-900/90 rounded-2xl border border-purple-500/30 flex flex-col sm:flex-row sm:items-center justify-between gap-2.5">
                        <div>
                            <span class="text-[10.5px] font-bold text-slate-300 uppercase tracking-wider block">Pilihan Template / Format BAST:</span>
                            <p class="text-[11px] text-slate-400">Pilih alur serah terima sesuai klasifikasi objek barang kemitraan.</p>
                        </div>
                        <div class="flex items-center gap-2 flex-wrap">
                            <button type="button" @click="switchKemitraanBastFormat('dimanfaatkan')"
                                :class="bastKemitraanDoc.format_tipe === 'dimanfaatkan' ? 'bg-cyan-500/25 text-cyan-300 border-cyan-400 font-extrabold shadow-md shadow-cyan-500/20 ring-1 ring-cyan-400/50' : 'bg-slate-950 text-slate-400 border-slate-700 hover:text-white'"
                                class="px-3 py-1.5 rounded-xl border text-xs transition-all flex items-center gap-1.5 cursor-pointer">
                                <span>🏛️</span>
                                <span>1. Pemanfaatan BMD (RSUD ➔ Mitra)</span>
                            </button>
                            <button type="button" @click="switchKemitraanBastFormat('ditambahkan')"
                                :class="bastKemitraanDoc.format_tipe === 'ditambahkan' ? 'bg-emerald-500/25 text-emerald-300 border-emerald-400 font-extrabold shadow-md shadow-emerald-500/20 ring-1 ring-emerald-400/50' : 'bg-slate-950 text-slate-400 border-slate-700 hover:text-white'"
                                class="px-3 py-1.5 rounded-xl border text-xs transition-all flex items-center gap-1.5 cursor-pointer">
                                <span>📦</span>
                                <span>2. Penambahan Aset Mitra (Mitra ➔ RSUD)</span>
                            </button>
                        </div>
                    </div>

                    <!-- Section 1: Informasi Dokumen & Waktu -->
                    <div class="space-y-1.5">
                        <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">📄 Informasi Dokumen &amp; Perjanjian (PKS)</span>
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                            <div>
                                <label class="block text-slate-400 text-[10px] mb-1">Nomor Surat BAST</label>
                                <input type="text" x-model="bastKemitraanDoc.nomor_bast" class="w-full bg-slate-900 border border-slate-700 rounded-lg px-2.5 py-1.5 text-purple-300 font-mono font-bold text-xs focus:border-purple-400 focus:outline-none">
                            </div>
                            <div>
                                <label class="block text-slate-400 text-[10px] mb-1">Hari &amp; Tanggal BAST</label>
                                <input type="text" x-model="bastKemitraanDoc.hari_tanggal" class="w-full bg-slate-900 border border-slate-700 rounded-lg px-2.5 py-1.5 text-white text-xs focus:border-purple-400 focus:outline-none">
                            </div>
                            <div>
                                <label class="block text-slate-400 text-[10px] mb-1">Lokasi Pelaksanaan</label>
                                <input type="text" x-model="bastKemitraanDoc.lokasi" class="w-full bg-slate-900 border border-slate-700 rounded-lg px-2.5 py-1.5 text-white text-xs focus:border-purple-400 focus:outline-none">
                            </div>
                            <div>
                                <label class="block text-slate-400 text-[10px] mb-1">Nomor Surat PKS</label>
                                <input type="text" x-model="bastKemitraanDoc.nomor_pks" class="w-full bg-slate-900 border border-slate-700 rounded-lg px-2.5 py-1.5 text-white font-mono text-xs focus:border-purple-400 focus:outline-none">
                            </div>
                            <div>
                                <label class="block text-slate-400 text-[10px] mb-1">Tanggal Surat PKS</label>
                                <input type="text" x-model="bastKemitraanDoc.tanggal_pks" class="w-full bg-slate-900 border border-slate-700 rounded-lg px-2.5 py-1.5 text-white text-xs focus:border-purple-400 focus:outline-none">
                            </div>
                            <div>
                                <label class="block text-slate-400 text-[10px] mb-1">Skema Kemitraan</label>
                                <input type="text" x-model="bastKemitraanDoc.skema_kemitraan" class="w-full bg-slate-900 border border-slate-700 rounded-lg px-2.5 py-1.5 text-white text-xs focus:border-purple-400 focus:outline-none">
                            </div>
                        </div>
                    </div>

                    <!-- Section 2: Pihak I & Pihak II -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-2 border-t border-slate-800">
                        <!-- Pihak I -->
                        <div class="p-3.5 bg-slate-900/90 rounded-2xl border border-purple-500/20 space-y-2.5">
                            <span class="text-[10px] font-bold text-purple-300 uppercase tracking-wider block"
                                  x-text="bastKemitraanDoc.format_tipe === 'ditambahkan' ? '🏛️ PIHAK I (RSUD - Pihak Yang Menerima)' : '🏛️ PIHAK I (RSUD - Pihak Yang Menyerahkan)'">
                            </span>
                            <div>
                                <label class="block text-slate-400 text-[10px] mb-0.5">Nama Lengkap &amp; Gelar</label>
                                <input type="text" x-model="bastKemitraanDoc.p1_nama" class="w-full bg-slate-950 border border-slate-700 rounded-lg px-2.5 py-1.5 text-white font-bold text-xs focus:border-purple-400 focus:outline-none">
                            </div>
                            <div class="grid grid-cols-2 gap-2">
                                <div>
                                    <label class="block text-slate-400 text-[10px] mb-0.5">NIP</label>
                                    <input type="text" x-model="bastKemitraanDoc.p1_nip" class="w-full bg-slate-950 border border-slate-700 rounded-lg px-2.5 py-1.5 text-slate-200 font-mono text-xs focus:border-purple-400 focus:outline-none">
                                </div>
                                <div>
                                    <label class="block text-slate-400 text-[10px] mb-0.5">Pangkat / Golongan</label>
                                    <input type="text" x-model="bastKemitraanDoc.p1_pangkat" class="w-full bg-slate-950 border border-slate-700 rounded-lg px-2.5 py-1.5 text-slate-200 text-xs focus:border-purple-400 focus:outline-none">
                                </div>
                            </div>
                            <div>
                                <label class="block text-slate-400 text-[10px] mb-0.5">Jabatan Resmi</label>
                                <input type="text" x-model="bastKemitraanDoc.p1_jabatan" class="w-full bg-slate-950 border border-slate-700 rounded-lg px-2.5 py-1.5 text-slate-200 text-xs focus:border-purple-400 focus:outline-none">
                            </div>
                        </div>

                        <!-- Pihak II -->
                        <div class="p-3.5 bg-slate-900/90 rounded-2xl border border-emerald-500/20 space-y-2.5">
                            <span class="text-[10px] font-bold text-emerald-300 uppercase tracking-wider block"
                                  x-text="bastKemitraanDoc.format_tipe === 'ditambahkan' ? '🏢 PIHAK II (MITRA - Pihak Yang Menyerahkan)' : '🏢 PIHAK II (MITRA - Pihak Yang Menerima)'">
                            </span>
                            <div>
                                <label class="block text-slate-400 text-[10px] mb-0.5">Nama Perusahaan / Mitra</label>
                                <input type="text" x-model="bastKemitraanDoc.p2_perusahaan" class="w-full bg-slate-950 border border-slate-700 rounded-lg px-2.5 py-1.5 text-emerald-300 font-bold text-xs focus:border-emerald-400 focus:outline-none">
                            </div>
                            <div class="grid grid-cols-2 gap-2">
                                <div>
                                    <label class="block text-slate-400 text-[10px] mb-0.5">Nama Pimpinan / Direktur</label>
                                    <input type="text" x-model="bastKemitraanDoc.p2_pimpinan" class="w-full bg-slate-950 border border-slate-700 rounded-lg px-2.5 py-1.5 text-white font-bold text-xs focus:border-emerald-400 focus:outline-none">
                                </div>
                                <div>
                                    <label class="block text-slate-400 text-[10px] mb-0.5">Jabatan Pimpinan</label>
                                    <input type="text" x-model="bastKemitraanDoc.p2_jabatan" class="w-full bg-slate-950 border border-slate-700 rounded-lg px-2.5 py-1.5 text-slate-200 text-xs focus:border-emerald-400 focus:outline-none">
                                </div>
                            </div>
                            <div>
                                <label class="block text-slate-400 text-[10px] mb-0.5">Alamat Domisili Mitra</label>
                                <input type="text" x-model="bastKemitraanDoc.p2_alamat" class="w-full bg-slate-950 border border-slate-700 rounded-lg px-2.5 py-1.5 text-slate-200 text-xs focus:border-emerald-400 focus:outline-none">
                            </div>
                        </div>
                    </div>

                    <!-- Section 3: Objek Barang & Nilai -->
                    <div class="space-y-1.5 pt-2 border-t border-slate-800">
                        <span class="text-[10px] font-bold text-purple-300 uppercase tracking-wider block"
                              x-text="bastKemitraanDoc.format_tipe === 'ditambahkan' ? '📦 Rincian Pengadaan & Penambahan Aset Mitra (Akun 1.5.2)' : '📦 Rincian Objek Barang Milik Daerah (BMD)'">
                        </span>
                        <div class="grid grid-cols-1 sm:grid-cols-4 gap-3">
                            <div class="sm:col-span-2">
                                <label class="block text-slate-400 text-[10px] mb-1">Nama Barang / Spesifikasi Objek</label>
                                <input type="text" x-model="bastKemitraanDoc.aset_nama" class="w-full bg-slate-900 border border-slate-700 rounded-lg px-2.5 py-1.5 text-white font-bold text-xs focus:border-purple-400 focus:outline-none">
                            </div>
                            <template x-if="bastKemitraanDoc.format_tipe === 'ditambahkan'">
                                <div>
                                    <label class="block text-slate-400 text-[10px] mb-1">Merk / Type</label>
                                    <input type="text" x-model="bastKemitraanDoc.aset_merk" placeholder="Contoh: Siemens / GE" class="w-full bg-slate-900 border border-slate-700 rounded-lg px-2.5 py-1.5 text-white text-xs focus:border-purple-400 focus:outline-none">
                                </div>
                            </template>
                            <template x-if="bastKemitraanDoc.format_tipe === 'ditambahkan'">
                                <div>
                                    <label class="block text-slate-400 text-[10px] mb-1">No. Seri / Pabrik</label>
                                    <input type="text" x-model="bastKemitraanDoc.aset_no_pabrik" placeholder="No pabrik jika ada" class="w-full bg-slate-900 border border-slate-700 rounded-lg px-2.5 py-1.5 text-white text-xs focus:border-purple-400 focus:outline-none">
                                </div>
                            </template>
                            <div>
                                <label class="block text-slate-400 text-[10px] mb-1" x-text="bastKemitraanDoc.format_tipe === 'ditambahkan' ? 'Kode 108 Kemitraan' : 'Kode 108'"></label>
                                <input type="text" x-model="bastKemitraanDoc.aset_kode108" class="w-full bg-slate-900 border border-slate-700 rounded-lg px-2.5 py-1.5 text-slate-200 font-mono text-xs focus:border-purple-400 focus:outline-none">
                            </div>
                            <div>
                                <label class="block text-slate-400 text-[10px] mb-1" x-text="bastKemitraanDoc.format_tipe === 'ditambahkan' ? 'NIBAR / Identitas Aset' : 'NIBAR'"></label>
                                <input type="text" x-model="bastKemitraanDoc.aset_nibar" class="w-full bg-slate-900 border border-slate-700 rounded-lg px-2.5 py-1.5 text-slate-200 font-mono text-xs focus:border-purple-400 focus:outline-none">
                            </div>
                            <div>
                                <label class="block text-slate-400 text-[10px] mb-1">Jumlah / Volume</label>
                                <input type="text" x-model="bastKemitraanDoc.aset_volume" class="w-full bg-slate-900 border border-slate-700 rounded-lg px-2.5 py-1.5 text-white text-xs focus:border-purple-400 focus:outline-none">
                            </div>
                            <div>
                                <label class="block text-slate-400 text-[10px] mb-1">Kondisi</label>
                                <input type="text" x-model="bastKemitraanDoc.aset_kondisi" class="w-full bg-slate-900 border border-slate-700 rounded-lg px-2.5 py-1.5 text-white text-xs focus:border-purple-400 focus:outline-none">
                            </div>
                            <div>
                                <label class="block text-slate-400 text-[10px] mb-1">Masa Konsesi / Keterangan</label>
                                <input type="text" x-model="bastKemitraanDoc.aset_keterangan" class="w-full bg-slate-900 border border-slate-700 rounded-lg px-2.5 py-1.5 text-white text-xs focus:border-purple-400 focus:outline-none">
                            </div>
                            <div>
                                <label class="block text-slate-400 text-[10px] mb-1" x-text="bastKemitraanDoc.format_tipe === 'ditambahkan' ? 'Nilai Pengadaan / Perolehan (Rp)' : 'Taksiran Nilai (Rp)'"></label>
                                <input type="text" x-model="bastKemitraanDoc.aset_nilai" class="w-full bg-slate-900 border border-slate-700 rounded-lg px-2.5 py-1.5 text-emerald-400 font-mono font-bold text-xs focus:border-purple-400 focus:outline-none">
                            </div>
                        </div>
                    </div>

                    <!-- Section 4: Pengurus Barang Pengguna -->
                    <div class="space-y-1.5 pt-2 border-t border-slate-800">
                        <div class="flex items-center justify-between">
                            <span class="text-[10px] font-bold text-amber-400 uppercase tracking-wider block">✍️ Pengurus Barang Pengguna (Mengetahui / Mengesahkan)</span>
                            <span class="text-[9.5px] text-teal-400 bg-teal-500/10 border border-teal-500/30 px-2 py-0.5 rounded-md font-mono">
                                🔒 QR Code BSrE Offline Aktif
                            </span>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-slate-400 text-[10px] mb-1">Nama Pengurus Barang</label>
                                <input type="text" x-model="bastKemitraanDoc.pb_nama" class="w-full bg-slate-900 border border-slate-700 rounded-lg px-2.5 py-1.5 text-white font-bold text-xs focus:border-purple-400 focus:outline-none">
                            </div>
                            <div>
                                <label class="block text-slate-400 text-[10px] mb-1">NIP Pengurus Barang</label>
                                <input type="text" x-model="bastKemitraanDoc.pb_nip" class="w-full bg-slate-900 border border-slate-700 rounded-lg px-2.5 py-1.5 text-slate-200 font-mono text-xs focus:border-purple-400 focus:outline-none">
                            </div>
                        </div>
                    </div>
                </div>
            </template>

            <!-- ========================================================================= -->
            <!-- LEMBAR PREVIEW DOKUMEN CETAK (FORMAT RESMI HALAMAN KEMITRAAN RSUD)       -->
            <!-- ========================================================================= -->
            <template x-if="bastKemitraanDoc">
                <div class="bg-gray-200 p-3 sm:p-6 rounded-2xl border border-slate-700 flex justify-center items-start overflow-y-auto max-h-[75vh] custom-scrollbar shadow-inner">
                    <div id="print-area-kemitraan"
                         style="font-family: Arial, 'Helvetica Neue', Helvetica, sans-serif; font-size: 10pt; color: #000000 !important; background-color: #ffffff !important; min-height: 100%; box-sizing: border-box;"
                         class="print-container w-full max-w-[760px] shrink-0 bg-white text-black p-6 sm:p-10 md:p-12 shadow-2xl rounded-sm space-y-3.5 select-text print:p-0 print:m-0 print:shadow-none print:max-w-none">

                        <!-- KOP SURAT RESMI DENGAN DUA LOGO RESMI (KABUPATEN & RSUD) -->
                        <div class="kop-section border-b-[2.5px] border-black pb-2 mb-3" style="border-bottom: 2.5px solid #000000;">
                            <div class="flex items-center justify-between gap-3">
                                <div class="w-16 sm:w-20 shrink-0 flex justify-center">
                                    <img src="{{ asset('img/logo-bondowoso.png') }}" alt="Logo Kabupaten Bondowoso" class="h-16 w-16 object-contain">
                                </div>
                                <div class="flex-1 text-center text-black" style="font-family: Arial, 'Helvetica Neue', Helvetica, sans-serif;">
                                    <h4 class="font-bold text-[11pt] sm:text-[12pt] uppercase tracking-normal leading-tight text-black m-0 p-0">PEMERINTAH KABUPATEN BONDOWOSO</h4>
                                    <h3 class="font-bold text-[12.5pt] sm:text-[13.5pt] uppercase tracking-normal leading-tight text-black mt-0.5 mb-0 p-0">RUMAH SAKIT UMUM DAERAH DR. H. KOESNANDI</h3>
                                    <p class="text-[8.5pt] sm:text-[9pt] italic leading-tight text-black mt-0.5 mb-0 p-0">Jl. Kapten Piere Tendean No. 3 Telp. (0332) 421974 Fax. (0332) 422311</p>
                                    <p class="text-[8.5pt] sm:text-[9pt] leading-tight text-black m-0 p-0">e-mail: rsu.koesnadi@gmail.com, Website: rsudrkoesnadi.go.id</p>
                                    <p class="font-bold text-[10pt] sm:text-[10.5pt] uppercase text-black mt-1 mb-0 p-0" style="letter-spacing: 0.35em;">B O N D O W O S O</p>
                                </div>
                                <div class="w-16 sm:w-20 shrink-0 flex justify-center">
                                    <img src="{{ asset('img/Logo-rsud/logo-rsud.png') }}" alt="Logo RSUD Koesnandi" class="h-16 w-16 object-contain">
                                </div>
                            </div>
                        </div>

                        <!-- JUDUL SURAT & NOMOR (DINAMIS SESUAI TIPE BAST) -->
                        <div class="text-center text-black mb-3">
                            <h3 class="font-bold text-[11pt] sm:text-[11.5pt] uppercase underline tracking-normal text-black m-0"
                                x-text="bastKemitraanDoc.format_tipe === 'pengembalian'
                                    ? 'BERITA ACARA PENGEMBALIAN BARANG KEMITRAAN KEPADA PIHAK KETIGA'
                                    : (bastKemitraanDoc.format_tipe === 'serah_terima_rsud'
                                        ? 'BERITA ACARA SERAH TERIMA ASET KEMITRAAN MENJADI BARANG MILIK DAERAH RSUD'
                                        : (bastKemitraanDoc.format_tipe === 'ditambahkan'
                                            ? 'BERITA ACARA SERAH TERIMA PENGADAAN & PENAMBAHAN ASET KEMITRAAN'
                                            : 'BERITA ACARA SERAH TERIMA PEMANFAATAN BARANG MILIK DAERAH (BMD)'))">
                            </h3>
                            <p class="text-[9.5pt] sm:text-[10pt] font-semibold text-black mt-1 m-0">
                                Nomor: <span class="font-mono font-bold" x-text="bastKemitraanDoc.nomor_bast"></span>
                            </p>
                        </div>

                        <!-- PEMBUKA RESMI -->
                        <p class="text-justify mb-2.5 text-[9.5pt] sm:text-[10pt] leading-[1.5] text-black">
                            Pada hari ini <strong x-text="bastKemitraanDoc.hari_tanggal"></strong> bertempat di <span x-text="bastKemitraanDoc.lokasi || 'Rumah Sakit Umum Daerah dr. H. Koesnandi Kabupaten Bondowoso'"></span>, yang bertanda tangan di bawah ini:
                        </p>

                        <!-- PIHAK 1 (RSUD DR. H. KOESNANDI) -->
                        <div class="space-y-1 mb-2.5 text-[9.5pt] sm:text-[10pt] leading-[1.4] text-black">
                            <table class="w-full border-none text-[9.5pt] sm:text-[10pt]" style="border: none !important; margin: 0 !important; width: 100%;">
                                <tr style="border: none !important;">
                                    <td style="border: none !important; width: 22px; vertical-align: top; padding: 1.5px 0;" class="font-bold">1.</td>
                                    <td style="border: none !important; width: 85px; vertical-align: top; padding: 1.5px 0;">Nama</td>
                                    <td style="border: none !important; width: 15px; vertical-align: top; padding: 1.5px 0;">:</td>
                                    <td style="border: none !important; vertical-align: top; padding: 1.5px 0;" class="font-bold uppercase" x-text="bastKemitraanDoc.p1_nama"></td>
                                </tr>
                                <tr style="border: none !important;">
                                    <td style="border: none !important; padding: 1.5px 0;"></td>
                                    <td style="border: none !important; vertical-align: top; padding: 1.5px 0;">NIP</td>
                                    <td style="border: none !important; vertical-align: top; padding: 1.5px 0;">:</td>
                                    <td style="border: none !important; vertical-align: top; padding: 1.5px 0;" class="font-mono" x-text="bastKemitraanDoc.p1_nip"></td>
                                </tr>
                                <tr style="border: none !important;">
                                    <td style="border: none !important; padding: 1.5px 0;"></td>
                                    <td style="border: none !important; vertical-align: top; padding: 1.5px 0;">Jabatan</td>
                                    <td style="border: none !important; vertical-align: top; padding: 1.5px 0;">:</td>
                                    <td style="border: none !important; vertical-align: top; padding: 1.5px 0;" class="font-semibold" x-text="bastKemitraanDoc.p1_jabatan"></td>
                                </tr>
                                <tr style="border: none !important;">
                                    <td style="border: none !important; padding: 1.5px 0;"></td>
                                    <td colspan="3" style="border: none !important; padding: 2px 0;" class="italic">
                                        <template x-if="bastKemitraanDoc.format_tipe === 'ditambahkan'">
                                            <span>Dalam hal ini bertindak untuk dan atas nama RSUD Dr. H. Koesnandi selaku <strong class="not-italic">PIHAK KESATU</strong> (Pihak Yang Menerima Aset Kemitraan).</span>
                                        </template>
                                        <template x-if="bastKemitraanDoc.format_tipe === 'pengembalian'">
                                            <span>Dalam hal ini bertindak untuk dan atas nama RSUD Dr. H. Koesnandi selaku <strong class="not-italic">PIHAK KESATU</strong> (Pihak Yang Menyerahkan Kembali Aset Kemitraan Kepada Mitra Rekanan).</span>
                                        </template>
                                        <template x-if="bastKemitraanDoc.format_tipe === 'serah_terima_rsud'">
                                            <span>Dalam hal ini bertindak untuk dan atas nama RSUD Dr. H. Koesnandi selaku <strong class="not-italic">PIHAK KESATU</strong> (Pihak Yang Menerima Pengalihan Hak Kepemilikan Menjadi Barang Milik Daerah Definitif).</span>
                                        </template>
                                        <template x-if="bastKemitraanDoc.format_tipe === 'dimanfaatkan'">
                                            <span>Dalam hal ini bertindak untuk dan atas nama RSUD Dr. H. Koesnandi selaku <strong class="not-italic">PIHAK KESATU</strong> (Pihak Yang Menyerahkan Hak Pemanfaatan BMD).</span>
                                        </template>
                                    </td>
                                </tr>
                            </table>
                        </div>

                        <!-- PIHAK 2 (MITRA KERJA SAMA) -->
                        <div class="space-y-1 mb-3 text-[9.5pt] sm:text-[10pt] leading-[1.4] text-black">
                            <table class="w-full border-none text-[9.5pt] sm:text-[10pt]" style="border: none !important; margin: 0 !important; width: 100%;">
                                <tr style="border: none !important;">
                                    <td style="border: none !important; width: 22px; vertical-align: top; padding: 1.5px 0;" class="font-bold">2.</td>
                                    <td style="border: none !important; width: 85px; vertical-align: top; padding: 1.5px 0;">Nama</td>
                                    <td style="border: none !important; width: 15px; vertical-align: top; padding: 1.5px 0;">:</td>
                                    <td style="border: none !important; vertical-align: top; padding: 1.5px 0;" class="font-bold uppercase" x-text="bastKemitraanDoc.p2_pimpinan"></td>
                                </tr>
                                <tr style="border: none !important;">
                                    <td style="border: none !important; padding: 1.5px 0;"></td>
                                    <td style="border: none !important; vertical-align: top; padding: 1.5px 0;">Perusahaan</td>
                                    <td style="border: none !important; vertical-align: top; padding: 1.5px 0;">:</td>
                                    <td style="border: none !important; vertical-align: top; padding: 1.5px 0;" class="font-bold uppercase" x-text="bastKemitraanDoc.p2_perusahaan"></td>
                                </tr>
                                <tr style="border: none !important;">
                                    <td style="border: none !important; padding: 1.5px 0;"></td>
                                    <td style="border: none !important; vertical-align: top; padding: 1.5px 0;">Jabatan</td>
                                    <td style="border: none !important; vertical-align: top; padding: 1.5px 0;">:</td>
                                    <td style="border: none !important; vertical-align: top; padding: 1.5px 0;" x-text="bastKemitraanDoc.p2_jabatan"></td>
                                </tr>
                                <tr style="border: none !important;">
                                    <td style="border: none !important; padding: 1.5px 0;"></td>
                                    <td colspan="3" style="border: none !important; padding: 2px 0;" class="italic">
                                        <template x-if="bastKemitraanDoc.format_tipe === 'ditambahkan'">
                                            <span>Dalam hal ini bertindak untuk dan atas nama <span class="font-semibold not-italic" x-text="bastKemitraanDoc.p2_perusahaan"></span> selaku <strong class="not-italic">PIHAK KEDUA</strong> (Pihak Penyedia / Yang Menyerahkan Aset Pengadaan Baru).</span>
                                        </template>
                                        <template x-if="bastKemitraanDoc.format_tipe === 'pengembalian'">
                                            <span>Dalam hal ini bertindak untuk dan atas nama <span class="font-semibold not-italic" x-text="bastKemitraanDoc.p2_perusahaan"></span> selaku <strong class="not-italic">PIHAK KEDUA</strong> (Pihak Rekanan Yang Menerima Kembali Aset Kemitraan).</span>
                                        </template>
                                        <template x-if="bastKemitraanDoc.format_tipe === 'serah_terima_rsud'">
                                            <span>Dalam hal ini bertindak untuk dan atas nama <span class="font-semibold not-italic" x-text="bastKemitraanDoc.p2_perusahaan"></span> selaku <strong class="not-italic">PIHAK KEDUA</strong> (Pihak Mitra Yang Menyerahkan Kepemilikan Aset Kepada Pemerintah Daerah).</span>
                                        </template>
                                        <template x-if="bastKemitraanDoc.format_tipe === 'dimanfaatkan'">
                                            <span>Dalam hal ini bertindak untuk dan atas nama <span class="font-semibold not-italic" x-text="bastKemitraanDoc.p2_perusahaan"></span> selaku <strong class="not-italic">PIHAK KEDUA</strong> (Pihak Yang Menerima Hak Pemanfaatan BMD).</span>
                                        </template>
                                    </td>
                                </tr>
                            </table>
                        </div>

                        <!-- PERNYATAAN PENYERAHAN & DASAR PKS -->
                        <template x-if="bastKemitraanDoc.format_tipe === 'ditambahkan'">
                            <p class="text-justify mb-2 text-[9.5pt] sm:text-[10pt] leading-[1.5] text-black">
                                Berdasarkan Surat Perjanjian Kerja Sama (PKS) Nomor: <strong class="font-mono" x-text="bastKemitraanDoc.nomor_pks"></strong> Tanggal <strong x-text="bastKemitraanDoc.tanggal_pks"></strong> perihal Kerja Sama Operasional skema <strong x-text="bastKemitraanDoc.skema_kemitraan"></strong>, <strong>PIHAK KEDUA</strong> telah menyelesaikan pengadaan, penyediaan, instalasi, dan uji fungsi (<em>commissioning</em>) barang baru, serta <strong>menyerahkan kepada PIHAK KESATU</strong>, dan <strong>PIHAK KESATU menerima penyerahan objek aset tersebut</strong> dalam keadaan baru (100%), lengkap, dan berfungsi normal untuk operasional pelayanan pasien di RSUD Dr. H. Koesnandi serta dicatat pada Aset Kemitraan Pihak Ketiga (Akun 1.5.2), dengan rincian sebagai berikut:
                            </p>
                        </template>
                        <template x-if="bastKemitraanDoc.format_tipe === 'pengembalian'">
                            <p class="text-justify mb-2 text-[9.5pt] sm:text-[10pt] leading-[1.5] text-black">
                                Sehubungan dengan telah berakhirnya jangka waktu masa konsesi Kerja Sama berdasarkan Surat Perjanjian Kerja Sama (PKS) Nomor: <strong class="font-mono" x-text="bastKemitraanDoc.nomor_pks"></strong> Tanggal <strong x-text="bastKemitraanDoc.tanggal_pks"></strong>, <strong>PIHAK KESATU menyerahkan kembali</strong> kepada <strong>PIHAK KEDUA</strong>, dan <strong>PIHAK KEDUA menerima penyerahan kembali objek barang kemitraan</strong> dalam keadaan baik dan lengkap untuk dibawa/dikelola kembali oleh pihak penyedia rekanan, dengan rincian sebagai berikut:
                            </p>
                        </template>
                        <template x-if="bastKemitraanDoc.format_tipe === 'serah_terima_rsud'">
                            <p class="text-justify mb-2 text-[9.5pt] sm:text-[10pt] leading-[1.5] text-black">
                                Sehubungan dengan telah berakhirnya masa konsesi dan pemenuhan kewajiban pengalihan kepemilikan aset kerja sama (Bangun Guna Serah / Hibah Aset) berdasarkan Surat Perjanjian Kerja Sama (PKS) Nomor: <strong class="font-mono" x-text="bastKemitraanDoc.nomor_pks"></strong> Tanggal <strong x-text="bastKemitraanDoc.tanggal_pks"></strong>, <strong>PIHAK KEDUA menyerahkan hak kepemilikan aset sepenuhnya kepada PIHAK KESATU</strong>, dan <strong>PIHAK KESATU menerima penyerahan objek aset tersebut</strong> untuk dicatat secara sah sebagai <strong>Barang Milik Daerah (BMD) definitif milik Pemerintah Kabupaten Bondowoso pada RSUD Dr. H. Koesnandi</strong>, dengan rincian sebagai berikut:
                            </p>
                        </template>
                        <template x-if="bastKemitraanDoc.format_tipe === 'dimanfaatkan'">
                            <p class="text-justify mb-2 text-[9.5pt] sm:text-[10pt] leading-[1.5] text-black">
                                Berdasarkan Surat Perjanjian Kerja Sama (PKS) Nomor: <strong class="font-mono" x-text="bastKemitraanDoc.nomor_pks"></strong> Tanggal <strong x-text="bastKemitraanDoc.tanggal_pks"></strong> perihal Kerja Sama Pemanfaatan Barang Milik Daerah skema <strong x-text="bastKemitraanDoc.skema_kemitraan"></strong>, <strong>PIHAK KESATU menyerahkan kepada PIHAK KEDUA</strong>, dan <strong>PIHAK KEDUA menerima penyerahan objek Barang Milik Daerah (BMD)</strong> milik Pemerintah Kabupaten Bondowoso yang tercatat pada RSUD Dr. H. Koesnandi dalam keadaan baik dan lengkap untuk dimanfaatkan sesuai ketentuan kerja sama, dengan rincian sebagai berikut:
                            </p>
                        </template>

                        <!-- TABEL RINCIAN OBJEK BARANG KEMITRAAN (STANDAR KEDINASAN RESMI 7 KOLOM) -->
                        <div class="my-2.5 w-full">
                            <table class="w-full text-black border-collapse border border-black text-[9pt] sm:text-[9.5pt]" style="border-collapse: collapse; width: 100%; border: 1.5px solid black; table-layout: fixed;">
                                <thead>
                                    <tr style="font-weight: 700; color: #000000; border: 1.5px solid black; background-color: #f8fafc;">
                                        <th style="border: 1px solid black; padding: 6px 4px; text-align: center; width: 5%; font-weight: 700; font-size: 8.5pt;">NO</th>
                                        <th style="border: 1px solid black; padding: 6px 8px; text-align: left; width: 30%; font-weight: 700; font-size: 8.5pt;"
                                            x-text="bastKemitraanDoc.format_tipe === 'ditambahkan' ? 'NAMA BARANG / MERK & SPESIFIKASI' : 'NAMA BARANG / SPESIFIKASI'"></th>
                                        <th style="border: 1px solid black; padding: 6px 4px; text-align: center; width: 15%; font-weight: 700; font-size: 8.5pt;"
                                            x-text="bastKemitraanDoc.format_tipe === 'ditambahkan' ? 'KODE 108 KEMITRAAN' : 'KODE 108'"></th>
                                        <th style="border: 1px solid black; padding: 6px 4px; text-align: center; width: 19%; font-weight: 700; font-size: 8.5pt;"
                                            x-text="bastKemitraanDoc.format_tipe === 'ditambahkan' ? 'NO. PABRIK / SERI / NIBAR' : 'NIBAR'"></th>
                                        <th style="border: 1px solid black; padding: 6px 4px; text-align: center; width: 9%; font-weight: 700; font-size: 8.5pt;">VOL</th>
                                        <th style="border: 1px solid black; padding: 6px 4px; text-align: center; width: 9%; font-weight: 700; font-size: 8.5pt;">KONDISI</th>
                                        <th style="border: 1px solid black; padding: 6px 8px; text-align: right; width: 13%; font-weight: 700; font-size: 8.5pt;"
                                            x-text="bastKemitraanDoc.format_tipe === 'ditambahkan' ? 'NILAI PENGADAAN (Rp)' : 'NILAI (Rp)'"></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr style="border: 1px solid black; background-color: #ffffff; color: #000000;">
                                        <td style="border: 1px solid black; padding: 6px 4px; text-align: center; font-weight: 700; vertical-align: top; font-size: 8.5pt;">1</td>
                                        <td style="border: 1px solid black; padding: 6px 8px; text-align: left; vertical-align: top; font-size: 8.5pt; word-break: break-word;">
                                            <strong class="block leading-snug" x-text="bastKemitraanDoc.aset_nama"></strong>
                                            <template x-if="bastKemitraanDoc.format_tipe === 'ditambahkan' && (bastKemitraanDoc.aset_merk || bastKemitraanDoc.aset_type)">
                                                <span class="text-[8pt] text-slate-700 block mt-0.5 leading-tight font-semibold" x-text="'Merk / Type: ' + [bastKemitraanDoc.aset_merk, bastKemitraanDoc.aset_type].filter(Boolean).join(' / ')"></span>
                                            </template>
                                            <template x-if="bastKemitraanDoc.format_tipe === 'ditambahkan' && bastKemitraanDoc.aset_no_pabrik">
                                                <span class="text-[8pt] text-slate-700 block mt-0.5 leading-tight font-mono" x-text="'No. Seri/Pabrik: ' + bastKemitraanDoc.aset_no_pabrik"></span>
                                            </template>
                                            <span class="text-[8pt] text-slate-700 block mt-0.5 leading-tight">
                                                Lokasi: <span x-text="bastKemitraanDoc.aset_lokasi || 'Kompleks RSUD Dr. H. Koesnandi Bondowoso'"></span>
                                            </span>
                                            <span class="text-[8pt] text-slate-700 block italic mt-0.5 leading-tight" x-show="bastKemitraanDoc.aset_keterangan" x-text="'Masa Konsesi: ' + bastKemitraanDoc.aset_keterangan"></span>
                                        </td>
                                        <td style="border: 1px solid black; padding: 6px 4px; text-align: center; font-family: monospace; font-size: 8pt; vertical-align: top; word-break: break-all;" x-text="bastKemitraanDoc.aset_kode108"></td>
                                        <td style="border: 1px solid black; padding: 6px 4px; text-align: center; font-family: monospace; font-size: 7.5pt; vertical-align: top; word-break: break-all; line-height: 1.3;" x-text="bastKemitraanDoc.aset_nibar"></td>
                                        <td style="border: 1px solid black; padding: 6px 4px; text-align: center; vertical-align: top; font-size: 8.5pt;" x-text="bastKemitraanDoc.aset_volume"></td>
                                        <td style="border: 1px solid black; padding: 6px 4px; text-align: center; vertical-align: top; font-size: 8.5pt;" x-text="bastKemitraanDoc.aset_kondisi"></td>
                                        <td style="border: 1px solid black; padding: 6px 8px; text-align: right; font-weight: 700; font-family: monospace; vertical-align: top; font-size: 8.5pt; white-space: nowrap;" x-text="bastKemitraanDoc.aset_nilai"></td>
                                    </tr>
                                    <!-- BARIS TOTAL JUMLAH (7 KOLOM RAPI PRESISI) -->
                                    <tr style="border: 1.5px solid black; font-weight: 700; background-color: #f8fafc; color: #000000;">
                                        <td colspan="4" style="border: 1px solid black; padding: 6px 8px; text-align: center; font-weight: 700; font-size: 8.5pt; letter-spacing: 0.2px;"
                                            x-text="bastKemitraanDoc.format_tipe === 'ditambahkan' ? 'TOTAL NILAI PENGADAAN / PENAMBAHAN ASET MITRA' : 'TOTAL TAKSIRAN NILAI PEMANFAATAN BMD'">
                                        </td>
                                        <td style="border: 1px solid black; padding: 6px 4px; text-align: center; font-weight: 700; font-size: 8.5pt;" x-text="bastKemitraanDoc.aset_volume"></td>
                                        <td style="border: 1px solid black; padding: 6px 4px; text-align: center; font-size: 8.5pt; color: #64748b;">-</td>
                                        <td style="border: 1px solid black; padding: 6px 8px; text-align: right; font-weight: 700; font-family: monospace; font-size: 8.5pt; white-space: nowrap;" x-text="'Rp ' + (bastKemitraanDoc.aset_nilai ? (bastKemitraanDoc.aset_nilai.startsWith('Rp') ? bastKemitraanDoc.aset_nilai.replace('Rp', '').trim() : bastKemitraanDoc.aset_nilai) : '0')"></td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>

                        <!-- KETENTUAN OPERASIONAL & KONSESI PASCA SERAH TERIMA -->
                        <template x-if="bastKemitraanDoc.format_tipe === 'ditambahkan'">
                            <p class="text-justify my-2 text-[9.5pt] sm:text-[10pt] leading-[1.5] text-black">
                                Objek peralatan/barang kemitraan yang diserahterimakan tersebut dipergunakan untuk menunjang kelancaran pelayanan kesehatan di RSUD Dr. H. Koesnandi. Selama masa konsesi berlangsung, PIHAK KEDUA bertanggung jawab penuh terhadap jaminan garansi purna jual (<em>warranty</em>), kalibrasi berkala, ketersediaan suku cadang/reagen operasional, serta pemeliharaan teknis tanpa membebankan anggaran RSUD. Pada saat berakhirnya masa konsesi/perjanjian kerja sama, hak kepemilikan yuridis dan fisik atas aset tersebut beralih sepenuhnya menjadi Barang Milik Daerah (Aset Tetap Milik RSUD Dr. H. Koesnandi) melalui mekanisme Reklasifikasi Aset sesuai ketentuan peraturan perundang-undangan.
                            </p>
                        </template>
                        <template x-if="bastKemitraanDoc.format_tipe !== 'ditambahkan'">
                            <p class="text-justify my-2 text-[9.5pt] sm:text-[10pt] leading-[1.5] text-black">
                                Objek Barang Milik Daerah tersebut dipergunakan oleh PIHAK KEDUA semata-mata untuk penyelenggaraan operasional kegiatan kemitraan sesuai hak dan kewajiban yang telah disepakati dalam Surat Perjanjian Kerja Sama (PKS). Selama masa kerja sama berlangsung, PIHAK KEDUA berkewajiban memelihara, merawat, dan menjaga keamanan serta kebersihan barang tersebut dengan sebaik-baiknya, dan wajib menyerahkan kembali kepada PIHAK KESATU dalam kondisi baik saat masa perjanjian kerja sama berakhir.
                            </p>
                        </template>

                        <!-- PENUTUP -->
                        <p class="text-justify my-2.5 text-[9.5pt] sm:text-[10pt] leading-[1.5] text-black">
                            Demikian Berita Acara Serah Terima (BAST) ini dibuat dan ditandatangani oleh PARA PIHAK pada hari dan tanggal tersebut di atas dalam rangkap 2 (dua) bermeterai cukup, serta memiliki kekuatan hukum yang sama bagi masing-masing pihak untuk dipergunakan sebagaimana mestinya.
                        </p>

                        <!-- TANDA TANGAN DUA PIHAK KANAN KIRI -->
                        <div class="ttd-section">
                            <!-- KONDISI 1: PEMANFAATAN BMD / TERMINASI (RSUD di Kiri, MITRA di Kanan) -->
                            <template x-if="bastKemitraanDoc.format_tipe !== 'ditambahkan'">
                                <div class="grid grid-cols-2 gap-8 text-center text-black text-[9.5pt] sm:text-[10pt] mt-5 pt-2" style="display: grid; grid-template-columns: 1fr 1fr; gap: 2rem;">
                                    <div>
                                        <p class="m-0 font-bold uppercase">PIHAK KESATU</p>
                                        <p class="text-[8.5pt] text-slate-700 m-0">RSUD Dr. H. Koesnandi Bondowoso</p>
                                        <p class="text-[8pt] text-slate-600 font-semibold m-0"
                                           x-text="bastKemitraanDoc.format_tipe === 'serah_terima_rsud' ? 'Kuasa Pengguna Barang (Menerima)' : 'Kuasa Pengguna Barang (Menyerahkan)'"></p>

                                        <div class="h-20 my-1" style="height:75px; margin:4px 0;"></div>

                                        <p class="font-bold underline uppercase m-0" x-text="bastKemitraanDoc.p1_nama"></p>
                                        <p class="m-0 font-mono text-[9pt]" x-text="'NIP. ' + bastKemitraanDoc.p1_nip"></p>
                                    </div>

                                    <div>
                                        <p class="m-0 font-bold uppercase">PIHAK KEDUA</p>
                                        <p class="text-[8.5pt] text-slate-700 font-bold uppercase m-0" x-text="bastKemitraanDoc.p2_perusahaan"></p>
                                        <p class="text-[8pt] text-slate-600 font-semibold m-0"
                                           x-text="bastKemitraanDoc.format_tipe === 'serah_terima_rsud' ? 'Mitra Kerja Sama (Menyerahkan)' : 'Mitra Kerja Sama (Menerima)'"></p>

                                        <div class="h-20 flex items-center justify-center my-1" style="height:75px; margin:4px 0;">
                                            <span style="font-size:7.5pt; border:1px dashed #94a3b8; padding:3px 8px; border-radius:4px; color:#64748b;">
                                                Meterai Rp 10.000,- &amp; Cap Basah
                                            </span>
                                        </div>

                                        <p class="font-bold underline uppercase m-0" x-text="bastKemitraanDoc.p2_pimpinan"></p>
                                        <p class="text-[8.5pt] text-slate-700 m-0" x-text="bastKemitraanDoc.p2_jabatan"></p>
                                    </div>
                                </div>
                            </template>

                            <!-- KONDISI 2: PENAMBAHAN ASET MITRA (MITRA Menyerahkan di Kiri, RSUD Menerima di Kanan) -->
                            <template x-if="bastKemitraanDoc.format_tipe === 'ditambahkan'">
                                <div class="grid grid-cols-2 gap-8 text-center text-black text-[9.5pt] sm:text-[10pt] mt-5 pt-2" style="display: grid; grid-template-columns: 1fr 1fr; gap: 2rem;">
                                    <div>
                                        <p class="m-0 font-bold uppercase">PIHAK KEDUA</p>
                                        <p class="text-[8.5pt] text-slate-700 font-bold uppercase m-0" x-text="bastKemitraanDoc.p2_perusahaan"></p>
                                        <p class="text-[8pt] text-slate-600 font-semibold m-0">Mitra Penyedia (Menyerahkan Aset)</p>

                                        <div class="h-20 flex items-center justify-center my-1" style="height:75px; margin:4px 0;">
                                            <span style="font-size:7.5pt; border:1px dashed #94a3b8; padding:3px 8px; border-radius:4px; color:#64748b;">
                                                Meterai Rp 10.000,- &amp; Cap Basah
                                            </span>
                                        </div>

                                        <p class="font-bold underline uppercase m-0" x-text="bastKemitraanDoc.p2_pimpinan"></p>
                                        <p class="text-[8.5pt] text-slate-700 m-0" x-text="bastKemitraanDoc.p2_jabatan"></p>
                                    </div>

                                    <div>
                                        <p class="m-0 font-bold uppercase">PIHAK KESATU</p>
                                        <p class="text-[8.5pt] text-slate-700 m-0">RSUD Dr. H. Koesnandi Bondowoso</p>
                                        <p class="text-[8pt] text-slate-600 font-semibold m-0">Kuasa Pengguna Barang (Menerima)</p>

                                        <div class="h-20 my-1" style="height:75px; margin:4px 0;"></div>

                                        <p class="font-bold underline uppercase m-0" x-text="bastKemitraanDoc.p1_nama"></p>
                                        <p class="m-0 font-mono text-[9pt]" x-text="'NIP. ' + bastKemitraanDoc.p1_nip"></p>
                                    </div>
                                </div>
                            </template>

                            <!-- MENGETAHUI / MENGESAHKAN: PENGURUS BARANG PENGGUNA RSUD + TTE BSrE -->
                            <div class="mt-4 text-center text-black text-[9.5pt] sm:text-[10pt]" style="text-align: center;">
                                <p class="m-0 font-bold uppercase text-[9.5pt]">MENGETAHUI / MENGESAHKAN:</p>
                                <p class="font-bold text-[9pt] text-slate-800 uppercase m-0">PENGURUS BARANG PENGGUNA RSUD DR. H. KOESNANDI</p>

                                <div class="my-1.5 flex items-center justify-center" style="display: flex; justify-content: center; align-items: center; margin: 6px 0; min-height: 55px;">
                                    <template x-if="!selectedKemitraan || selectedKemitraan.signed">
                                        <div style="padding: 4px 8px; border: 1.5px solid #0d9488; background: #f0fdfa; border-radius: 6px; display: inline-flex; align-items: center; gap: 8px; text-align: left;">
                                            <img :src="getQrCodeSvg(window.location.origin + '/validasi-tte/' + (bastKemitraanDoc.qr_hash || bastKemitraanDoc.nomor_bast || 'BSRE-KEMITRAAN-PENGURUS'))"
                                                 alt="QR TTE BSrE"
                                                 style="width: 42px; height: 42px; flex-shrink: 0; display: block; border-radius: 2px;">
                                            <div style="font-size: 7.5px; line-height: 1.35; color: #1e293b;">
                                                <div style="font-weight: 800; color: #134e4a; font-size: 8px; letter-spacing: 0.3px;">DITANDATANGANI ELEKTRONIK</div>
                                                <div style="color: #374151; font-weight: 600;">Pengurus Barang Pengguna</div>
                                                <div style="font-size: 6.5px; color: #6b7280; font-family: monospace;">Sertifikat BSrE - BSSN</div>
                                                <div style="font-size: 6.5px; color: #0f766e; font-family: monospace; font-weight: 700;" x-text="'Tgl: ' + (bastKemitraanDoc.hari_tanggal ? bastKemitraanDoc.hari_tanggal.split('tanggal').pop().trim() : '{{ date('d/m/Y') }}')"></div>
                                            </div>
                                        </div>
                                    </template>
                                    <template x-if="selectedKemitraan && !selectedKemitraan.signed">
                                        <span class="text-[8pt] italic text-gray-400 border border-dashed border-gray-300 px-3 py-1 rounded">Belum Ditandatangani Elektronik BSrE</span>
                                    </template>
                                </div>

                                <p class="font-bold underline uppercase m-0" style="color: #000000 !important;" x-text="bastKemitraanDoc.pb_nama || 'BUDI HARTONO, S.Sos'"></p>
                                <p class="m-0 font-mono text-[9pt]" style="color: #000000 !important;" x-text="'NIP. ' + (bastKemitraanDoc.pb_nip || '19760229 200801 1 010')"></p>
                            </div>
                        </div>

                    </div>
                </div>
            </template>

        </div>
    </div>
</template>
