<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cetak SK Penghapusan BMD - {{ $sk['nomor_sk'] }}</title>
    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="stylesheet" href="{{ asset('vendor/print/simat-print.css') }}">
    <style>
        @media print {
            body {
                background: #ffffff !important;
                color: #000000 !important;
                padding: 0 !important;
                margin: 0 !important;
            }
            .no-print {
                display: none !important;
            }
            .print-scroll-wrap {
                overflow: visible !important;
                max-width: 100% !important;
                width: 100% !important;
            }
            .print-container {
                box-shadow: none !important;
                border: none !important;
                max-width: 100% !important;
                width: 100% !important;
                padding: 0 !important;
                margin: 0 !important;
            }
            @page {
                size: A4 portrait;
                margin: 12mm 15mm 12mm 15mm;
            }
        }
    </style>
</head>
<body class="bg-slate-900 text-slate-100 min-h-screen p-4 sm:p-8 flex flex-col items-center">

    <!-- Toolbar Aksi (Disembunyikan saat Print) -->
    <div class="no-print w-full max-w-4xl bg-slate-950/90 border border-slate-800 rounded-2xl p-4 mb-6 flex flex-col sm:flex-row items-center justify-between gap-3 shadow-xl text-center sm:text-left">
        <div class="flex flex-col sm:flex-row items-center gap-3 min-w-0">
            <a href="{{ route('recycle_bin.index', ['tab' => 'sk_penghapusan']) }}"
               class="px-3.5 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-300 hover:text-white text-xs font-bold transition-all flex items-center gap-1.5 cursor-pointer shrink-0">
                <span>&larr;</span>
                <span>Kembali ke Recycle Bin</span>
            </a>
            <div class="min-w-0">
                <div class="flex items-center justify-center sm:justify-start gap-2 flex-wrap">
                    <h2 class="text-sm font-bold text-white">Lembar Cetak Resmi SK Penghapusan BMD</h2>
                    <span class="px-2 py-0.5 rounded text-[10px] font-black bg-rose-500/20 text-rose-300 border border-rose-500/40">
                        📋 SK PENGHAPUSAN
                    </span>
                </div>
                <p class="text-[11px] text-slate-400 font-mono mt-0.5 break-all sm:break-normal">Nomor SK: {{ $sk['nomor_sk'] }} • Tanggal: {{ $sk['tanggal_sk_long'] ?? $sk['tanggal_sk'] }}</p>
            </div>
        </div>

        <button type="button" onclick="window.print()"
                class="w-full sm:w-auto justify-center px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-bold shadow-lg shadow-emerald-600/25 transition-all flex items-center gap-1.5 cursor-pointer shrink-0">
            <span>🖨️</span>
            <span>Cetak / Simpan PDF</span>
        </button>
    </div>

    <!-- Dokumen Resmi SK Penghapusan (Padat 1 Halaman A4, aman digeser horizontal di layar HP) -->
    <div class="print-scroll-wrap w-full max-w-4xl overflow-x-auto rounded-sm shadow-2xl">
    <div class="print-container bg-white text-black min-w-[680px] sm:min-w-0 max-w-4xl w-full p-6 sm:p-10 rounded-sm text-[9.5pt] leading-snug"
         style="font-family: Arial, 'Helvetica Neue', Helvetica, sans-serif;">

        <!-- KOP SURAT PEMKAB BONDOWOSO & RSUD DR. H. KOESNANDI (SAMA DENGAN BAST) -->
        <div class="border-b-[2.5px] border-black pb-2.5 mb-4" style="border-bottom: 2.5px solid #000000;">
            <div class="flex items-center justify-between gap-4">
                <div class="w-20 shrink-0 flex justify-center">
                    <img src="{{ asset('img/logo-bondowoso.png') }}" alt="Logo Bondowoso" class="h-16 w-16 object-contain">
                </div>
                <div class="flex-1 text-center text-black">
                    <h4 class="font-bold text-[11pt] sm:text-[12pt] uppercase tracking-normal leading-tight text-black m-0 p-0">PEMERINTAH KABUPATEN BONDOWOSO</h4>
                    <h3 class="font-bold text-[12.5pt] sm:text-[13.5pt] uppercase tracking-normal leading-tight text-black mt-0.5 mb-0 p-0">RUMAH SAKIT UMUM DAERAH DR. H. KOESNADI</h3>
                    <p class="text-[8.5pt] italic leading-tight text-black mt-0.5 mb-0 p-0">Jl. Kapten Piere Tendean No. 3 Telp. (0332) 421974 Fax. (0332) 422311</p>
                    <p class="text-[8.5pt] leading-tight text-black m-0 p-0">e-mail: rsu.koesnadi@gmail.com, Website: rsudrkoesnadi.go.id</p>
                    <p class="font-bold text-[10pt] uppercase text-black mt-1 mb-0 p-0" style="letter-spacing: 0.35em;">B O N D O W O S O</p>
                </div>
                <div class="w-20 shrink-0 flex justify-center">
                    <img src="{{ asset('img/Logo-rsud/logo-rsud.png') }}" alt="Logo RSUD" class="h-16 w-16 object-contain">
                </div>
            </div>
        </div>

        <!-- JUDUL SURAT KEPUTUSAN -->
        <div class="text-center mb-4">
            <h3 class="font-bold text-[11.5pt] uppercase underline tracking-normal m-0 text-black">KEPUTUSAN DIREKTUR RSUD DR. H. KOESNANDI BONDOWOSO</h3>
            <h4 class="font-bold text-[10pt] uppercase tracking-normal mt-0.5 mb-0 text-black">PENGHAPUSAN BARANG MILIK DAERAH (BMD)</h4>
            <p class="text-[9.5pt] font-semibold mt-1 text-black">
                Nomor : <span class="font-mono font-bold">{{ $sk['nomor_sk'] }}</span>
                &nbsp;|&nbsp;
                Tanggal : <span class="font-bold">{{ $sk['tanggal_sk_long'] ?? $sk['tanggal_sk'] }}</span>
            </p>
        </div>

        <!-- RINGKASAN KEPUTUSAN & ALASAN -->
        <div class="mb-4 text-[9.5pt] text-justify space-y-2">
            <p>
                Berdasarkan ketentuan pengelolaan Barang Milik Daerah (PP No. 27 Tahun 2014 jo. PP No. 28 Tahun 2020 dan Permendagri No. 19 Tahun 2016 serta Permendagri No. 108 Tahun 2016), dengan mempertimbangkan alasan:
                <strong>{{ $sk['alasan_sk'] }}</strong>,
                Direktur RSUD dr. H. Koesnandi Kabupaten Bondowoso menetapkan penghapusan Barang Milik Daerah sebanyak
                <strong>{{ $sk['total_barang'] }} jenis barang ({{ $sk['total_unit'] }} unit)</strong>
                dengan total nilai perolehan sebesar <strong>{{ $sk['total_nilai'] }}</strong> dari Daftar Inventaris Aset Tetap sebagai berikut:
            </p>
        </div>

        <!-- TABEL DAFTAR BARANG YANG DIHAPUSKAN -->
        <table class="w-full border-collapse border border-black text-[8.5pt] mb-5">
            <thead>
                <tr class="bg-slate-100 text-center font-bold">
                    <th class="border border-black px-2 py-1.5 w-8">No</th>
                    <th class="border border-black px-2 py-1.5">Kode Barang (108)</th>
                    <th class="border border-black px-2 py-1.5">Nama Barang / Aset</th>
                    <th class="border border-black px-2 py-1.5 w-20">KIB &amp; Thn</th>
                    <th class="border border-black px-2 py-1.5">Rincian NIBAR</th>
                    <th class="border border-black px-2 py-1.5 w-14">Unit</th>
                    <th class="border border-black px-2 py-1.5 text-right w-28">Nilai Perolehan</th>
                </tr>
            </thead>
            <tbody>
                @foreach($sk['items'] as $idx => $item)
                    <tr>
                        <td class="border border-black px-2 py-1.5 text-center align-top">{{ $idx + 1 }}</td>
                        <td class="border border-black px-2 py-1.5 font-mono align-top">{{ $item['kode_108'] }}</td>
                        <td class="border border-black px-2 py-1.5 font-semibold align-top">
                            {{ $item['nama_barang'] }}
                            <span class="block text-[7.5pt] font-normal text-slate-700">
                                ({{ $item['mode'] === 'full' ? 'Seluruh Paket' : 'Sebagian NIBAR' }})
                            </span>
                        </td>
                        <td class="border border-black px-2 py-1.5 text-center align-top">
                            {{ $item['category'] }} ({{ $item['tahun'] }})
                        </td>
                        <td class="border border-black px-2 py-1.5 font-mono text-[7.5pt] align-top">
                            @if(!empty($item['registers']))
                                @foreach($item['registers'] as $reg)
                                    <div class="leading-tight">• {{ $reg['nibar'] }} ({{ $reg['kondisi'] }})</div>
                                @endforeach
                            @else
                                -
                            @endif
                        </td>
                        <td class="border border-black px-2 py-1.5 text-center align-top">{{ $item['unit_count'] }}</td>
                        <td class="border border-black px-2 py-1.5 text-right font-mono align-top">{{ $item['nilai_formatted'] }}</td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr class="bg-slate-100 font-bold">
                    <td colspan="5" class="border border-black px-2 py-1.5 text-right uppercase">Total Nilai Penghapusan</td>
                    <td class="border border-black px-2 py-1.5 text-center">{{ $sk['total_unit'] }}</td>
                    <td class="border border-black px-2 py-1.5 text-right font-mono">{{ $sk['total_nilai'] }}</td>
                </tr>
            </tfoot>
        </table>

        <!-- BLOK TANDA TANGAN RINGKAS -->
        <div class="flex justify-end mt-4">
            <div class="w-72 text-left text-[9pt]">
                <p>Ditetapkan di : Bondowoso</p>
                <p class="border-b border-black pb-1 mb-1.5">Pada tanggal : {{ $sk['tanggal_sk_long'] ?? $sk['tanggal_sk'] }}</p>
                <p class="font-bold uppercase">DIREKTUR RSUD DR. H. KOESNANDI</p>
                <p class="font-bold uppercase mb-14">KABUPATEN BONDOWOSO</p>
                <p class="font-bold underline">............................................................</p>
                <p class="text-[8pt]">NIP. .......................................................</p>
            </div>
        </div>

    </div>
    </div>
</body>
</html>
