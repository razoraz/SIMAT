<!-- ========================================================================= -->
<!-- MODAL CETAK 6: LEMBAR DOKUMEN BAST BELANJA BARANG RESMI (AKUN 5.1.02)     -->
<!-- Format Tunggal Resmi Selaras Halaman Kelola Belanja Barang                -->
<!-- ========================================================================= -->
<template x-teleport="body">
    <div x-show="showPrintBelanjaBarangModal"
         x-cloak
         @click.self="closeBelanjaBarangModal()"
         @keydown.escape.window="if(showPrintBelanjaBarangModal) closeBelanjaBarangModal()"
         class="fixed inset-0 z-[99999] flex items-center justify-center bg-slate-950/90 backdrop-blur-md p-2 sm:p-4 overflow-y-auto custom-scrollbar">

        <div class="bg-slate-900 border border-slate-800 rounded-3xl max-w-4xl w-full p-4 sm:p-6 shadow-2xl space-y-4 my-auto relative">

            <!-- Action Bar Modal (Hidden when Printed) -->
            <div class="no-print flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3 pb-3 border-b border-slate-800">
                <div class="flex items-center space-x-2.5">
                    <span class="p-2 rounded-xl text-sm bg-indigo-500/20 text-indigo-300 border border-indigo-500/30 shrink-0">
                        🏪
                    </span>
                    <div>
                        <div class="flex items-center space-x-2 flex-wrap">
                            <h3 class="text-base font-extrabold text-white">Berita Acara Serah Terima (BAST) Belanja Barang</h3>
                            <span class="px-2 py-0.5 rounded text-[10px] font-black bg-indigo-500/20 text-indigo-300 border border-indigo-500/40">
                                AKUN 5.1.02
                            </span>
                        </div>
                        <p class="text-[11px] text-slate-400 font-mono" x-text="selectedBelanjaBarang ? ('Faktur: ' + (selectedBelanjaBarang.nomor_faktur || '-') + ' · ' + (selectedBelanjaBarang.toko_penyedia || '')) : ''"></p>
                    </div>
                </div>

                <div class="flex items-center flex-wrap gap-2 shrink-0">
                    <template x-if="selectedBelanjaBarang && selectedBelanjaBarang.dokumen_faktur_url">
                        <a :href="selectedBelanjaBarang.dokumen_faktur_url" target="_blank"
                           class="px-3 py-1.5 rounded-xl bg-indigo-500/20 hover:bg-indigo-500/30 text-indigo-300 border border-indigo-500/40 font-bold text-xs transition-all cursor-pointer">
                            📄 Nota Asli
                        </a>
                    </template>
                    <template x-if="selectedBelanjaBarang && selectedBelanjaBarang.dokumen_kuitansi_url">
                        <a :href="selectedBelanjaBarang.dokumen_kuitansi_url" target="_blank"
                           class="px-3 py-1.5 rounded-xl bg-cyan-500/20 hover:bg-cyan-500/30 text-cyan-300 border border-cyan-500/40 font-bold text-xs transition-all cursor-pointer">
                            📦 Kuitansi
                        </a>
                    </template>

                    <!-- Toggle Form Edit -->
                    <button type="button" @click="showEditBelanjaBarangForm = !showEditBelanjaBarangForm"
                        class="px-3 py-1.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-200 border border-slate-700 font-bold text-xs transition-all active:scale-95 cursor-pointer">
                        <span x-text="showEditBelanjaBarangForm ? '✕ Tutup Edit' : '✏️ Edit Data'"></span>
                    </button>

                    <!-- Toggle TTD BSrE -->
                    @if(Auth::user()?->role === 'master_admin' || Auth::user()?->canDo('bast', 'tte'))
                    <button type="button" @click="toggleSignBelanjaBarang(selectedBelanjaBarang)"
                        :class="selectedBelanjaBarang && selectedBelanjaBarang.signed ? 'bg-teal-500/20 text-teal-300 border border-teal-500/40 hover:bg-teal-500/30' : 'bg-slate-800 text-slate-300 border border-slate-700 hover:bg-slate-700'"
                        class="px-3 py-1.5 rounded-xl font-bold text-xs transition-all active:scale-95 cursor-pointer flex items-center space-x-1">
                        <span x-text="selectedBelanjaBarang && selectedBelanjaBarang.signed ? '✓ TTE BSrE Aktif' : '✍️ TTE BSrE'"></span>
                    </button>
                    @endif

                    <!-- Buka Tab Cetak Penuh -->
                    <template x-if="selectedBelanjaBarang && selectedBelanjaBarang.id">
                        <a :href="'/master-data/belanja-barang/' + selectedBelanjaBarang.id + '/cetak'" target="_blank"
                            class="px-3 py-1.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-cyan-300 border border-cyan-500/30 font-bold text-xs transition-all flex items-center space-x-1 cursor-pointer">
                            <span>↗ Tab Baru</span>
                        </a>
                    </template>

                    <!-- Tombol Reset Draft -->
                    <button type="button" @click="resetBelanjaBarangBast()"
                        title="Kembalikan perubahan ke data sistem"
                        class="px-3 py-1.5 rounded-xl bg-rose-500/10 hover:bg-rose-500/20 text-rose-300 border border-rose-500/30 font-bold text-xs transition-all active:scale-95 cursor-pointer">
                        <span>🔄 Reset</span>
                    </button>

                    <!-- Tombol Cetak Langsung -->
                    <button type="button" @click="printCurrent()"
                        class="px-4 py-1.5 rounded-xl bg-emerald-500 hover:bg-emerald-400 text-slate-950 font-extrabold text-xs shadow-lg shadow-emerald-500/20 transition-all flex items-center space-x-1.5 active:scale-95 cursor-pointer">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                        <span>🖨️ Cetak Surat</span>
                    </button>

                    <!-- Tutup Modal -->
                    <button type="button" @click="closeBelanjaBarangModal()" class="p-1.5 rounded-lg text-slate-400 hover:text-white font-bold text-lg cursor-pointer">&times;</button>
                </div>
            </div>

            <!-- Formulir Live Edit BAST Belanja Barang (Hidden when Printed) -->
            <template x-if="selectedBelanjaBarang">
                <div x-show="showEditBelanjaBarangForm" class="no-print bg-slate-950 p-4 rounded-2xl border border-slate-800 text-xs space-y-3.5 shadow-inner">
                    <div class="flex items-center justify-between border-b border-slate-800 pb-2">
                        <span class="font-bold text-indigo-300 text-[11px] uppercase tracking-wider flex items-center space-x-1.5">
                            <span>✏️ Live Edit Dokumen BAST Belanja Barang:</span>
                        </span>
                        <span class="text-[10px] text-emerald-400 font-mono">Perubahan otomatis tertera pada lembar cetak</span>
                    </div>

                    <!-- Baris 1: Informasi Surat & Tanggal -->
                    <div class="grid grid-cols-2 sm:grid-cols-6 gap-2.5">
                        <div class="col-span-2">
                            <label class="block text-slate-400 text-[10px] mb-1">Nomor BAST</label>
                            <input type="text" x-model="selectedBelanjaBarang.nomor_bast" class="w-full bg-slate-900 border border-slate-700 rounded-lg px-2.5 py-1 text-cyan-300 font-mono font-bold text-xs">
                        </div>
                        <div>
                            <label class="block text-slate-400 text-[10px] mb-1">Hari</label>
                            <input type="text" x-model="selectedBelanjaBarang.hari" class="w-full bg-slate-900 border border-slate-700 rounded-lg px-2.5 py-1 text-white text-xs">
                        </div>
                        <div>
                            <label class="block text-slate-400 text-[10px] mb-1">Tanggal</label>
                            <input type="text" x-model="selectedBelanjaBarang.tgl_angka" class="w-full bg-slate-900 border border-slate-700 rounded-lg px-2.5 py-1 text-white text-xs">
                        </div>
                        <div>
                            <label class="block text-slate-400 text-[10px] mb-1">Bulan</label>
                            <input type="text" x-model="selectedBelanjaBarang.bulan" class="w-full bg-slate-900 border border-slate-700 rounded-lg px-2.5 py-1 text-white text-xs">
                        </div>
                        <div>
                            <label class="block text-slate-400 text-[10px] mb-1">Tahun</label>
                            <input type="text" x-model="selectedBelanjaBarang.tahun" class="w-full bg-slate-900 border border-slate-700 rounded-lg px-2.5 py-1 text-amber-300 font-bold text-xs">
                        </div>
                    </div>

                    <!-- Baris 2: Data Pihak Penyedia & Penerima -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-2 border-t border-slate-800/80">
                        <!-- Pihak 1 (Penyedia) -->
                        <div>
                            <label class="block text-slate-400 text-[10px] mb-1">Nama Toko Rekanan (Pihak Pertama)</label>
                            <input type="text" x-model="selectedBelanjaBarang.pihak_1_nama" class="w-full bg-slate-900 border border-slate-700 rounded-lg px-2.5 py-1 text-white font-bold text-xs mb-2">
                            <label class="block text-slate-400 text-[10px] mb-1">Jabatan / Kedudukan Pihak Pertama</label>
                            <input type="text" x-model="selectedBelanjaBarang.pihak_1_jabatan" class="w-full bg-slate-900 border border-slate-700 rounded-lg px-2.5 py-1 text-cyan-300 text-xs">
                        </div>

                        <!-- Pihak 2 (RSUD) -->
                        <div>
                            <label class="block text-slate-400 text-[10px] mb-1">Nama Pengurus Barang (Pihak Kedua)</label>
                            <input type="text" x-model="selectedBelanjaBarang.pihak_2_nama" class="w-full bg-slate-900 border border-slate-700 rounded-lg px-2.5 py-1 text-white font-bold text-xs mb-1">
                            <div class="grid grid-cols-2 gap-2 mt-1">
                                <div>
                                    <label class="block text-slate-400 text-[10px] mb-0.5">NIP Pengurus Barang</label>
                                    <input type="text" x-model="selectedBelanjaBarang.pihak_2_nip" class="w-full bg-slate-900 border border-slate-700 rounded-lg px-2.5 py-1 text-slate-300 font-mono text-xs">
                                </div>
                                <div>
                                    <label class="block text-slate-400 text-[10px] mb-0.5">Jabatan</label>
                                    <input type="text" x-model="selectedBelanjaBarang.pihak_2_jabatan" class="w-full bg-slate-900 border border-slate-700 rounded-lg px-2.5 py-1 text-slate-300 text-xs">
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Baris 3: PPK & Faktur -->
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5 pt-2 border-t border-slate-800/80">
                        <div>
                            <label class="block text-slate-400 text-[10px] mb-1">Nomor Faktur</label>
                            <input type="text" x-model="selectedBelanjaBarang.nomor_faktur" class="w-full bg-slate-900 border border-slate-700 rounded-lg px-2.5 py-1 text-sky-300 font-mono text-xs">
                        </div>
                        <div>
                            <label class="block text-slate-400 text-[10px] mb-1">Nama PPK (Mengetahui)</label>
                            <input type="text" x-model="selectedBelanjaBarang.ppk_nama" class="w-full bg-slate-900 border border-slate-700 rounded-lg px-2.5 py-1 text-white font-bold text-xs">
                        </div>
                        <div>
                            <label class="block text-slate-400 text-[10px] mb-1">NIP PPK</label>
                            <input type="text" x-model="selectedBelanjaBarang.ppk_nip" class="w-full bg-slate-900 border border-slate-700 rounded-lg px-2.5 py-1 text-slate-300 font-mono text-xs">
                        </div>
                    </div>
                </div>
            </template>

            <!-- LEMBAR PREVIEW CETAK RESMI (A4 PUTIH) -->
            <template x-if="selectedBelanjaBarang">
                <div class="bg-gray-200 p-3 sm:p-6 rounded-2xl border border-slate-700 flex justify-center items-start overflow-y-auto max-h-[75vh] custom-scrollbar shadow-inner">
                    <div id="print-area-bast-belanja" style="font-family: Arial, 'Helvetica Neue', Helvetica, sans-serif; font-size: 10pt; color: #000000 !important; background-color: #ffffff !important; min-height: 100%; box-sizing: border-box;" class="w-full max-w-[760px] shrink-0 bg-white text-black p-8 sm:p-12 md:p-14 shadow-2xl rounded-sm space-y-3.5 select-text print:p-0 print:m-0 print:shadow-none print:max-w-none">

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
                            <h3 class="font-bold text-[11pt] sm:text-[11.5pt] uppercase underline tracking-normal text-black m-0">BERITA ACARA SERAH TERIMA (BAST)</h3>
                            <h4 class="font-bold text-[10pt] sm:text-[10.5pt] uppercase tracking-normal text-black m-0 mt-0.5">
                                PENERIMAAN BARANG HASIL BELANJA PERBEKALAN / BARANG (AKUN 5.1.02)
                            </h4>
                            <p class="text-[9.5pt] sm:text-[10pt] font-semibold text-black mt-1 m-0">
                                Nomor : <span class="font-mono font-bold" x-text="selectedBelanjaBarang.nomor_bast"></span>
                            </p>
                        </div>

                        <!-- KLAUSUL PEMBUKA -->
                        <p class="text-justify mb-2.5 text-[9.5pt] sm:text-[10pt] leading-[1.5] text-black">
                            Pada hari ini <strong x-text="selectedBelanjaBarang.hari"></strong> tanggal <strong x-text="selectedBelanjaBarang.tgl_angka || selectedBelanjaBarang.tanggal_angka"></strong> bulan <strong x-text="selectedBelanjaBarang.bulan"></strong> tahun <strong x-text="selectedBelanjaBarang.tahun"></strong>, bertempat di Rumah Sakit Umum Daerah dr. H. Koesnandi Kabupaten Bondowoso, yang bertanda tangan di bawah ini :
                        </p>

                        <!-- IDENTITAS PIHAK KESATU & PIHAK KEDUA -->
                        <div class="space-y-2 mb-3 text-[9.5pt] sm:text-[10pt] leading-[1.4] text-black">
                            <table class="w-full border-none text-[9.5pt] sm:text-[10pt]" style="border: none !important; margin: 0 !important; width: 100%;">
                                <!-- PIHAK KESATU -->
                                <tr style="border: none !important;">
                                    <td style="border: none !important; width: 25px; vertical-align: top; padding: 1px 0;">1.</td>
                                    <td style="border: none !important; width: 150px; vertical-align: top; padding: 1px 0;">Nama Toko / Penyedia</td>
                                    <td style="border: none !important; width: 15px; vertical-align: top; padding: 1px 0;">:</td>
                                    <td style="border: none !important; vertical-align: top; padding: 1px 0;" class="font-bold uppercase" x-text="selectedBelanjaBarang.pihak_1_nama"></td>
                                </tr>
                                <tr style="border: none !important;">
                                    <td style="border: none !important;"></td>
                                    <td style="border: none !important; vertical-align: top; padding: 1px 0;">Kedudukan / Jabatan</td>
                                    <td style="border: none !important; vertical-align: top; padding: 1px 0;">:</td>
                                    <td style="border: none !important; vertical-align: top; padding: 1px 0;" x-text="selectedBelanjaBarang.pihak_1_jabatan"></td>
                                </tr>
                                <tr style="border: none !important;">
                                    <td style="border: none !important;"></td>
                                    <td colspan="3" style="border: none !important; vertical-align: top; padding: 2px 0 6px 0;" class="italic text-[9pt]">
                                        Selanjutnya disebut sebagai <strong>PIHAK PERTAMA (Yang Menyerahkan)</strong>.
                                    </td>
                                </tr>

                                <!-- PIHAK KEDUA -->
                                <tr style="border: none !important;">
                                    <td style="border: none !important; width: 25px; vertical-align: top; padding: 1px 0;">2.</td>
                                    <td style="border: none !important; width: 150px; vertical-align: top; padding: 1px 0;">Nama</td>
                                    <td style="border: none !important; width: 15px; vertical-align: top; padding: 1px 0;">:</td>
                                    <td style="border: none !important; vertical-align: top; padding: 1px 0;" class="font-bold uppercase" x-text="selectedBelanjaBarang.pihak_2_nama"></td>
                                </tr>
                                <tr style="border: none !important;">
                                    <td style="border: none !important;"></td>
                                    <td style="border: none !important; vertical-align: top; padding: 1px 0;">NIP</td>
                                    <td style="border: none !important; vertical-align: top; padding: 1px 0;">:</td>
                                    <td style="border: none !important; vertical-align: top; padding: 1px 0;" class="font-mono" x-text="selectedBelanjaBarang.pihak_2_nip || '-'"></td>
                                </tr>
                                <tr style="border: none !important;">
                                    <td style="border: none !important;"></td>
                                    <td style="border: none !important; vertical-align: top; padding: 1px 0;">Jabatan</td>
                                    <td style="border: none !important; vertical-align: top; padding: 1px 0;">:</td>
                                    <td style="border: none !important; vertical-align: top; padding: 1px 0;" x-text="selectedBelanjaBarang.pihak_2_jabatan"></td>
                                </tr>
                                <tr style="border: none !important;">
                                    <td style="border: none !important;"></td>
                                    <td style="border: none !important; vertical-align: top; padding: 1px 0;">Instansi Penerima</td>
                                    <td style="border: none !important; vertical-align: top; padding: 1px 0;">:</td>
                                    <td style="border: none !important; vertical-align: top; padding: 1px 0;" class="font-semibold" x-text="selectedBelanjaBarang.pihak_2_instansi"></td>
                                </tr>
                                <tr style="border: none !important;">
                                    <td style="border: none !important;"></td>
                                    <td colspan="3" style="border: none !important; vertical-align: top; padding: 2px 0 6px 0;" class="italic text-[9pt]">
                                        Selanjutnya disebut sebagai <strong>PIHAK KEDUA (Yang Menerima)</strong>.
                                    </td>
                                </tr>
                            </table>
                        </div>

                        <!-- KLAUSUL TRANSAKSI -->
                        <p class="text-justify mb-2.5 text-[9.5pt] leading-[1.5] text-black">
                            Berdasarkan <strong>Faktur / Nota Pembelian Nomor: <span x-text="selectedBelanjaBarang.nomor_faktur"></span></strong> tanggal <strong x-text="selectedBelanjaBarang.tanggal_faktur"></strong>,
                            <strong>PIHAK PERTAMA</strong> telah menyerahkan barang perbekalan operasional kepada <strong>PIHAK KEDUA</strong>, dan <strong>PIHAK KEDUA</strong> telah menerima, memeriksa fisik, dan menguji kelayakan seluruh barang belanja tersebut dalam keadaan lengkap, baru, dan berfungsi baik dengan rincian sebagai berikut:
                        </p>

                        <!-- TABEL DAFTAR BARANG -->
                        <div class="mb-3">
                            <table class="w-full border-collapse border border-black text-[9pt]" style="border: 1px solid #000000; width: 100%;">
                                <thead>
                                    <tr class="bg-gray-100 text-center font-bold" style="background-color: #f3f4f6;">
                                        <th class="border border-black p-1 w-8">No</th>
                                        <th class="border border-black p-1 text-left">Nama Barang &amp; Kode 108</th>
                                        <th class="border border-black p-1 w-14">Vol</th>
                                        <th class="border border-black p-1 w-14">Satuan</th>
                                        <th class="border border-black p-1 w-24 text-right">Harga (Rp)</th>
                                        <th class="border border-black p-1 w-28 text-right">Subtotal (Rp)</th>
                                        <th class="border border-black p-1 w-28 text-center">Penempatan</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <template x-for="(it, idx) in (selectedBelanjaBarang.items || [])" :key="idx">
                                        <tr>
                                            <td class="border border-black p-1 text-center align-top" x-text="idx + 1"></td>
                                            <td class="border border-black p-1 align-top">
                                                <div class="font-bold" x-text="it.nama_barang"></div>
                                                <div class="font-mono text-[7.5pt] text-gray-700" x-text="'Kode: ' + (it.kode_108 || '-')"></div>
                                                <template x-if="it.registers && it.registers.length > 0">
                                                    <div class="mt-0.5 pt-0.5 border-t border-gray-200 text-[7pt] font-mono text-gray-800">
                                                        <span class="font-bold">NIBAR:</span>
                                                        <span x-text="it.registers.slice(0, 3).map(r => r.nibar || r.no_register).join(', ')"></span>
                                                        <template x-if="it.registers.length > 3">
                                                            <span class="italic text-gray-600" x-text="' (+' + (it.registers.length - 3) + ' lainnya)'"></span>
                                                        </template>
                                                    </div>
                                                </template>
                                            </td>
                                            <td class="border border-black p-1 text-center font-bold align-top" x-text="it.jumlah_volume || it.volume || 1"></td>
                                            <td class="border border-black p-1 text-center align-top" x-text="it.satuan || 'Unit'"></td>
                                            <td class="border border-black p-1 text-right font-mono align-top" x-text="Number(it.harga_satuan || 0).toLocaleString('id-ID')"></td>
                                            <td class="border border-black p-1 text-right font-mono font-bold align-top" x-text="Number(it.subtotal || it.nilai_total || ((it.jumlah_volume || it.volume || 1) * (it.harga_satuan || 0))).toLocaleString('id-ID')"></td>
                                            <td class="border border-black p-1 text-center text-[8pt] align-top" x-text="it.ruangan || 'Belum Ditempatkan'"></td>
                                        </tr>
                                    </template>
                                </tbody>
                                <tfoot>
                                    <tr class="bg-gray-100 font-bold" style="background-color: #f3f4f6;">
                                        <td colspan="2" class="border border-black p-1 text-center uppercase tracking-wider">TOTAL BELANJA</td>
                                        <td class="border border-black p-1 text-center font-mono" x-text="selectedBelanjaBarang.total_volume || 0"></td>
                                        <td class="border border-black p-1 text-center">Unit</td>
                                        <td class="border border-black p-1 text-center">-</td>
                                        <td class="border border-black p-1 text-right font-mono font-black text-[9.5pt]" x-text="'Rp ' + Number(selectedBelanjaBarang.total_pembelian || 0).toLocaleString('id-ID')"></td>
                                        <td class="border border-black p-1 text-center text-[7.5pt] text-gray-700" x-text="selectedBelanjaBarang.status_alokasi === 'ruangan' ? 'Ruangan Unit' : 'Belum Ditempatkan'"></td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>

                        <!-- TERBILANG TOTAL NILAI RUPIAH -->
                        <div class="mb-2.5 p-2 bg-gray-50 border border-gray-400 text-[8.5pt] rounded-sm" style="background-color: #f9fafb; border: 1px solid #9ca3af;">
                            <span class="font-bold">Terbilang :</span>
                            <span class="italic font-serif font-bold text-gray-900" x-text="'&quot;' + (selectedBelanjaBarang.terbilang || 'Nol Rupiah') + '&quot;'"></span>
                        </div>

                        <!-- CATATAN -->
                        <template x-if="selectedBelanjaBarang.keterangan && selectedBelanjaBarang.keterangan !== '-'">
                            <div class="mb-2 text-[8.5pt] text-gray-800">
                                <span class="font-bold">Catatan Pembelian :</span>
                                <span x-text="selectedBelanjaBarang.keterangan"></span>
                            </div>
                        </template>

                        <!-- KLAUSUL PENUTUP -->
                        <p class="text-justify mb-3 text-[9pt] leading-[1.4] text-black">
                            Demikian Berita Acara Serah Terima ini dibuat dengan sebenarnya dalam rangkap secukupnya untuk dapat dipergunakan sebagaimana mestinya dan menjadi bukti pencatatan resmi Buku Inventaris Barang Milik Daerah (BMD) RSUD dr. H. Koesnandi Kabupaten Bondowoso.
                        </p>

                        <!-- BLOK TANDA TANGAN (3 PIHAK) -->
                        <div class="mt-4 pt-1">
                            <table class="w-full text-center border-none text-[9pt] leading-normal" style="border: none !important; width: 100%;">
                                <tr style="border: none !important;">
                                    <td class="w-1/2 align-top pb-2" style="border: none !important;">
                                        <p class="font-bold m-0">PIHAK PERTAMA</p>
                                        <p class="text-[8.5pt] text-gray-700 m-0">Yang Menyerahkan,</p>
                                        <p class="font-bold uppercase text-[8.5pt] m-0" x-text="selectedBelanjaBarang.pihak_1_nama"></p>
                                        <div class="h-16 flex items-center justify-center">
                                            <span class="text-gray-400 text-[7.5pt] italic">(Tanda Tangan &amp; Cap Toko)</span>
                                        </div>
                                        <p class="font-bold underline uppercase m-0" x-text="selectedBelanjaBarang.pihak_1_nama"></p>
                                        <p class="text-[8pt] text-gray-700 m-0" x-text="selectedBelanjaBarang.pihak_1_jabatan"></p>
                                    </td>
                                    <td class="w-1/2 align-top pb-2" style="border: none !important;">
                                        <p class="font-bold m-0">PIHAK KEDUA</p>
                                        <p class="text-[8.5pt] text-gray-700 m-0">Yang Menerima,</p>
                                        <p class="font-bold text-[8.5pt] m-0" x-text="selectedBelanjaBarang.pihak_2_instansi"></p>
                                        <div class="h-16 flex items-center justify-center">
                                            <template x-if="selectedBelanjaBarang.signed">
                                                <div class="border border-emerald-600 bg-emerald-50/60 p-1 rounded flex items-center space-x-1.5 text-left" style="border: 1px solid #059669; background-color: #ecfdf5;">
                                                    <img :src="typeof window.getQrCodeSvg === 'function' ? window.getQrCodeSvg(window.location.origin + '/validasi-tte/' + (selectedBelanjaBarang.qr_hash || selectedBelanjaBarang.nomor_bast), 1) : ''" alt="TTE BSrE" class="w-10 h-10">
                                                    <div class="text-[6.5pt] text-emerald-800 leading-tight">
                                                        <div class="font-bold text-[7pt]">DITANDATANGANI ELEKTRONIK</div>
                                                        <div>Balai Sertifikasi Elektronik (BSrE)</div>
                                                        <div class="font-mono text-[6pt] text-emerald-600 mt-0.5" x-text="'ID: ' + (selectedBelanjaBarang.nomor_bast || '').replace(/[^a-zA-Z0-9]/g, '').slice(-8)"></div>
                                                    </div>
                                                </div>
                                            </template>
                                            <template x-if="!selectedBelanjaBarang.signed">
                                                <span class="text-gray-400 text-[7.5pt] italic">(Tanda Tangan Pejabat)</span>
                                            </template>
                                        </div>
                                        <p class="font-bold underline uppercase m-0" x-text="selectedBelanjaBarang.pihak_2_nama"></p>
                                        <p class="text-[8pt] text-gray-700 font-mono m-0" x-text="'NIP. ' + (selectedBelanjaBarang.pihak_2_nip || '-')"></p>
                                        <p class="text-[8pt] text-gray-700 m-0" x-text="selectedBelanjaBarang.pihak_2_jabatan"></p>
                                    </td>
                                </tr>
                                <tr style="border: none !important;">
                                    <td colspan="2" class="pt-3 align-top" style="border: none !important;">
                                        <p class="font-bold m-0">Mengetahui / Mengesahkan,</p>
                                        <p class="text-[8.5pt] text-gray-700 m-0">Pejabat Pembuat Komitmen (PPK)</p>
                                        <p class="font-bold text-[8.5pt] m-0">RSUD dr. H. Koesnandi Kabupaten Bondowoso</p>
                                        <div class="h-14 flex items-center justify-center">
                                            <span class="text-gray-400 text-[7.5pt] italic">(Tanda Tangan &amp; Stempel Basah)</span>
                                        </div>
                                        <p class="font-bold underline uppercase m-0" x-text="selectedBelanjaBarang.ppk_nama"></p>
                                        <p class="text-[8pt] text-gray-700 font-mono m-0" x-text="'NIP. ' + (selectedBelanjaBarang.ppk_nip || '-')"></p>
                                    </td>
                                </tr>
                            </table>
                        </div>

                    </div>
                </div>
            </template>

        </div>
    </div>
</template>
