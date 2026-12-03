<!-- ========================================================================= -->
<!-- MODAL CETAK 7: LEMBAR DOKUMEN BA REKLASIFIKASI & KOREKSI NILAI BMD        -->
<!-- ========================================================================= -->
<div x-show="showPrintReklasModal" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/90 backdrop-blur-md p-2 sm:p-4 overflow-y-auto" x-cloak @click.self="closeReklasModal()">
    <div class="bg-slate-900 border border-slate-800 rounded-3xl max-w-4xl w-full p-4 sm:p-6 shadow-2xl space-y-4 my-auto relative">

        <div class="no-print flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3 pb-3 border-b border-slate-800">
            <div class="flex items-center space-x-2">
                <span class="p-2 rounded-xl bg-rose-500/20 text-rose-300 text-sm">🔀</span>
                <div>
                    <h3 class="text-base font-extrabold text-white">Berita Acara Reklasifikasi / Koreksi Nilai BMD</h3>
                    <p class="text-[11px] text-slate-400" x-text="selectedReklas ? ('No. BA: ' + selectedReklas.nomor_ba) : ''"></p>
                </div>
            </div>

            <div class="flex items-center space-x-2 shrink-0 flex-wrap gap-1.5">
                <template x-if="selectedReklas && selectedReklas.dokumen_url">
                    <a :href="selectedReklas.dokumen_url" target="_blank"
                       class="px-3 py-1.5 rounded-xl bg-indigo-500/20 hover:bg-indigo-500/30 text-indigo-300 border border-indigo-500/40 font-bold text-xs transition-all">
                        📄 Scan Lampiran
                    </a>
                </template>
                <button type="button" @click="showEditReklasForm = !showEditReklasForm"
                    class="px-3.5 py-1.5 rounded-xl bg-purple-500/20 hover:bg-purple-500/30 text-purple-300 border border-purple-500/40 font-bold text-xs transition-all">
                    <span x-text="showEditReklasForm ? '✕ Tutup Form Edit' : '✏️ Edit Data & Pejabat BA'"></span>
                </button>
                <button type="button" @click="printCurrent()" class="px-4 py-1.5 rounded-xl bg-rose-500 text-slate-950 font-bold text-xs shadow-lg cursor-pointer">
                    🖨️ Cetak Surat
                </button>
                <button type="button" @click="closeReklasModal()" class="p-1 rounded-lg text-slate-400 hover:text-white font-bold text-lg cursor-pointer">&times;</button>
            </div>
        </div>

        <!-- Formulir Edit Live BA Reklasifikasi -->
        <template x-if="selectedReklas">
            <div x-show="showEditReklasForm" class="no-print bg-slate-950 p-4 rounded-2xl border border-rose-500/40 text-xs space-y-3 shadow-inner">
                <div class="font-bold text-rose-300 text-[11px] uppercase tracking-wider border-b border-slate-800 pb-2">
                    ✏️ Live Edit Berita Acara Reklasifikasi (Otomatis Berubah Pada Lembar Cetak):
                </div>
                <div class="grid grid-cols-2 sm:grid-cols-6 gap-2.5">
                    <div class="col-span-2">
                        <label class="block text-slate-400 text-[10px] mb-1">Nomor Berita Acara</label>
                        <input type="text" x-model="selectedReklas.nomor_ba" class="w-full bg-slate-900 border border-slate-700 rounded-lg px-2.5 py-1 text-rose-300 font-mono font-bold text-xs">
                    </div>
                    <div>
                        <label class="block text-slate-400 text-[10px] mb-1">Hari</label>
                        <input type="text" x-model="selectedReklas.hari" class="w-full bg-slate-900 border border-slate-700 rounded-lg px-2.5 py-1 text-white text-xs">
                    </div>
                    <div>
                        <label class="block text-slate-400 text-[10px] mb-1">Tgl Angka</label>
                        <input type="text" x-model="selectedReklas.tanggal_angka" class="w-full bg-slate-900 border border-slate-700 rounded-lg px-2.5 py-1 text-white text-xs">
                    </div>
                    <div>
                        <label class="block text-slate-400 text-[10px] mb-1">Bulan</label>
                        <input type="text" x-model="selectedReklas.bulan" class="w-full bg-slate-900 border border-slate-700 rounded-lg px-2.5 py-1 text-white text-xs">
                    </div>
                    <div>
                        <label class="block text-slate-400 text-[10px] mb-1">Tahun</label>
                        <input type="text" x-model="selectedReklas.tahun" class="w-full bg-slate-900 border border-slate-700 rounded-lg px-2.5 py-1 text-white text-xs">
                    </div>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-2 border-t border-slate-800">
                    <div class="space-y-1.5">
                        <span class="text-[10px] font-bold text-cyan-400 uppercase">👤 Pengurus Barang Pengguna</span>
                        <input type="text" x-model="selectedReklas.pengurus_nama" class="w-full bg-slate-900 border border-slate-700 rounded-lg px-2 py-1 text-white font-bold text-xs">
                        <input type="text" x-model="selectedReklas.pengurus_nip" class="w-full bg-slate-900 border border-slate-700 rounded-lg px-2 py-1 text-slate-200 font-mono text-xs">
                    </div>
                    <div class="space-y-1.5">
                        <span class="text-[10px] font-bold text-emerald-400 uppercase">👤 Direktur RSUD</span>
                        <input type="text" x-model="selectedReklas.direktur_nama" class="w-full bg-slate-900 border border-slate-700 rounded-lg px-2 py-1 text-white font-bold text-xs">
                        <input type="text" x-model="selectedReklas.direktur_nip" class="w-full bg-slate-900 border border-slate-700 rounded-lg px-2 py-1 text-slate-200 font-mono text-xs">
                    </div>
                </div>
            </div>
        </template>

        <!-- Lembar Cetak Dokumen A4 Resmi BA Reklasifikasi -->
        <template x-if="selectedReklas">
            <div class="bg-gray-200 p-3 sm:p-6 rounded-2xl border border-slate-700 flex justify-center items-start overflow-y-auto max-h-[75vh] custom-scrollbar shadow-inner">
                <div id="print-area-reklasifikasi" style="font-family: Arial, 'Helvetica Neue', Helvetica, sans-serif; font-size: 10pt; color: #000000 !important; background-color: #ffffff !important; min-height: 100%; box-sizing: border-box;" class="w-full max-w-[760px] shrink-0 bg-white text-black p-8 sm:p-12 shadow-inner rounded-sm space-y-3.5 select-text">

                    <!-- Kop Surat Resmi -->
                    <div class="border-b-[2.5px] border-black pb-3 mb-4" style="border-bottom: 2.5px solid #000000;">
                        <div class="flex items-center justify-between gap-4">
                            <div class="w-20 shrink-0 flex justify-center">
                                <img src="{{ asset('img/logo-bondowoso.png') }}" alt="Logo Bondowoso" class="h-16 w-16 object-contain">
                            </div>
                            <div class="flex-1 text-center text-black">
                                <h4 class="font-bold text-[11pt] sm:text-[12pt] uppercase tracking-normal leading-tight text-black m-0 p-0">PEMERINTAH KABUPATEN BONDOWOSO</h4>
                                <h3 class="font-bold text-[12.5pt] sm:text-[13.5pt] uppercase tracking-normal leading-tight text-black mt-0.5 mb-0 p-0">RUMAH SAKIT UMUM DAERAH DR. H. KOESNADI</h3>
                                <p class="text-[8.5pt] sm:text-[9pt] italic leading-tight text-black mt-0.5 mb-0 p-0">Jl. Kapten Piere Tendean No. 3 Telp. (0332) 421974 Fax. (0332) 422311</p>
                                <p class="text-[8.5pt] sm:text-[9pt] leading-tight text-black m-0 p-0">e-mail: rsu.koesnadi@gmail.com, Website: rsudrkoesnadi.go.id</p>
                                <p class="font-bold text-[10pt] sm:text-[10.5pt] uppercase text-black mt-1 mb-0 p-0" style="letter-spacing: 0.35em;">B O N D O W O S O</p>
                            </div>
                            <div class="w-20 shrink-0 flex justify-center">
                                <img src="{{ asset('img/Logo-rsud/logo-rsud.png') }}" alt="Logo RSUD" class="h-16 w-16 object-contain">
                            </div>
                        </div>
                    </div>

                    <!-- Judul BA -->
                    <div class="text-center mb-4">
                        <h3 class="font-bold text-[12pt] uppercase underline tracking-normal m-0 text-black"
                            x-text="selectedReklas.jenis_reklas === 'KOREKSI_LAIN' ? 'BERITA ACARA AUDIT KOREKSI NILAI BMD' : 'BERITA ACARA REKLASIFIKASI BARANG MILIK DAERAH'"></h3>
                        <h4 class="font-bold text-[10pt] uppercase tracking-normal m-0 text-black" x-text="selectedReklas.jenis_label"></h4>
                        <p class="text-[10pt] font-semibold mt-1 text-black">Nomor : <span class="font-mono font-bold" x-text="selectedReklas.nomor_ba"></span></p>
                    </div>

                    <!-- Pembuka -->
                    <p class="text-justify mb-3 text-[10pt]">
                        Pada hari ini <strong class="capitalize" x-text="selectedReklas.hari"></strong> tanggal <strong x-text="selectedReklas.tanggal_angka + ' ' + selectedReklas.bulan + ' ' + selectedReklas.tahun"></strong> (<span x-text="selectedReklas.triwulan"></span>), bertempat di RSUD dr. H. Koesnandi Kabupaten Bondowoso, telah dilakukan penyesuaian klasifikasi akuntansi / koreksi nilai Barang Milik Daerah (BMD) dengan rincian sebagai berikut:
                    </p>

                    <!-- Tabel Rincian Reklasifikasi -->
                    <table class="w-full border-collapse border border-black text-[9pt] mb-4">
                        <thead>
                            <tr class="bg-gray-100 text-black font-bold text-center">
                                <th class="border border-black px-2 py-1.5 text-left">Nama Barang &amp; NIBAR</th>
                                <th class="border border-black px-2 py-1.5 text-left">Klasifikasi Asal</th>
                                <th class="border border-black px-2 py-1.5 text-left">Klasifikasi Tujuan</th>
                                <th class="border border-black px-2 py-1.5 text-right w-32">Nilai Penyesuaian</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td class="border border-black px-2 py-2 align-top">
                                    <div class="font-bold" x-text="selectedReklas.nama_barang"></div>
                                    <div class="text-[8pt] font-mono text-gray-700" x-text="selectedReklas.nibar && selectedReklas.nibar !== '-' ? ('NIBAR: ' + selectedReklas.nibar) : ''"></div>
                                </td>
                                <td class="border border-black px-2 py-2 align-top">
                                    <div class="font-semibold" x-text="selectedReklas.asal_kib"></div>
                                    <div class="text-[8pt] font-mono" x-text="selectedReklas.asal_kode"></div>
                                    <div class="text-[8pt] text-gray-700" x-text="selectedReklas.asal_nama"></div>
                                </td>
                                <td class="border border-black px-2 py-2 align-top">
                                    <div class="font-semibold" x-text="selectedReklas.tujuan_kib"></div>
                                    <div class="text-[8pt] font-mono" x-text="selectedReklas.tujuan_kode"></div>
                                    <div class="text-[8pt] text-gray-700" x-text="selectedReklas.tujuan_nama"></div>
                                </td>
                                <td class="border border-black px-2 py-2 text-right font-mono font-bold align-top" x-text="selectedReklas.nilai_format"></td>
                            </tr>
                        </tbody>
                    </table>

                    <!-- Alasan / Dasar Reklasifikasi -->
                    <div class="p-2.5 border border-black bg-gray-50 rounded-sm mb-4 text-[9pt]">
                        <span class="font-bold uppercase text-[8pt] text-gray-700 block">Dasar / Alasan Penyesuaian:</span>
                        <p class="mt-0.5 text-black" x-text="selectedReklas.alasan"></p>
                    </div>

                    <p class="text-justify mb-5 text-[9.5pt]">
                        Demikian Berita Acara ini dibuat dengan sebenarnya untuk menjadi dasar pencatatan pada Laporan Rekonsiliasi Belanja Modal (RMB) dan Buku Inventaris BMD RSUD dr. H. Koesnandi Kabupaten Bondowoso.
                    </p>

                    <!-- Tanda Tangan -->
                    <div class="grid grid-cols-2 gap-8 text-center text-[9.5pt]">
                        <div>
                            <p class="font-bold mb-1">PENGURUS BARANG PENGGUNA</p>
                            <p class="text-xs text-gray-600 mb-2">RSUD dr. H. Koesnandi,</p>
                            <div class="h-16 flex items-center justify-center">
                                <div class="flex flex-col items-center">
                                    <img :src="getQrCodeSvg(window.location.origin + '/validasi-tte/' + (selectedReklas.qr_hash || selectedReklas.nomor_ba || 'BSRE-REKLAS'))" class="w-14 h-14 object-contain" alt="QR BSrE">
                                    <span class="text-[7.5pt] font-mono text-emerald-800 font-bold mt-0.5">TERVERIFIKASI BSrE</span>
                                </div>
                            </div>
                            <p class="font-bold underline mt-2" x-text="selectedReklas.pengurus_nama"></p>
                            <p class="text-[8.5pt] font-mono" x-text="'NIP. ' + selectedReklas.pengurus_nip"></p>
                        </div>

                        <div>
                            <p class="font-bold mb-1">MENGETAHUI / MENYETUJUI</p>
                            <p class="text-xs text-gray-600 mb-2">Direktur RSUD dr. H. Koesnandi,</p>
                            <div class="h-16 flex items-center justify-center">
                                <span class="text-[8pt] italic text-gray-400 border border-dashed border-gray-300 px-3 py-1 rounded">Tanda Tangan &amp; Cap Dinas</span>
                            </div>
                            <p class="font-bold underline mt-2" x-text="selectedReklas.direktur_nama"></p>
                            <p class="text-[8.5pt] font-mono" x-text="'NIP. ' + selectedReklas.direktur_nip"></p>
                        </div>
                    </div>

                </div>
            </div>
        </template>

    </div>
</div>
