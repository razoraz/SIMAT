@php
    $isEdit = isset($belanja);
    $initialBelanja = null;
    if ($isEdit) {
        $astapsList = $belanja->astaps ?? collect();
        $firstAstap = $astapsList->first();
        $rawTgl = $belanja->tanggal_faktur;
        $tglFaktur = date('Y-m-d');
        if ($rawTgl) {
            try {
                $tglFaktur = \Carbon\Carbon::parse($rawTgl)->format('Y-m-d');
            } catch (\Throwable $e) {
                $tglFaktur = date('Y-m-d');
            }
        }

        $tanahItems = [];
        $mesinItems = [];
        $gedungItems = [];
        $jaringanItems = [];
        $lainnyaItems = [];
        $firstCategory = 'mesin';
        $hasFirstCat = false;

        foreach ($astapsList as $idxAst => $ast) {
            $spec = is_array($ast->spesifikasi_json) ? $ast->spesifikasi_json : (is_string($ast->spesifikasi_json) ? (json_decode($ast->spesifikasi_json, true) ?: []) : []);
            $kode108 = $ast->kode_108 ?: ($ast->jenisAstap?->sub_sub_rincian_objek ?: ($ast->jenisAstap?->jenis ?: ''));
            $cat = 'mesin';
            if (str_starts_with($kode108, '1.3.1') || $ast->category === 'KIB A') $cat = 'tanah';
            elseif (str_starts_with($kode108, '1.3.3') || $ast->category === 'KIB C') $cat = 'gedung';
            elseif (str_starts_with($kode108, '1.3.4') || $ast->category === 'KIB D') $cat = 'jaringan';
            elseif (str_starts_with($kode108, '1.3.5') || $ast->category === 'KIB E') $cat = 'lainnya';

            if (!$hasFirstCat) {
                $firstCategory = $cat;
                $hasFirstCat = true;
            }

            $vol = max(1, (int) ($ast->jumlah_volume ?: 1));
            $harga = (float) ($ast->harga_satuan ?: ($ast->total_realisasi / $vol));
            $kondisi = $spec['kondisi'] ?? ($ast->registers?->first()?->kondisi ?: 'Baik');
            $isExtra = (bool) ($ast->is_extracomtable || !empty($spec['is_extracom']));

            if ($cat === 'tanah') {
                $tanahItems[] = [
                    'astap_id'           => $ast->id,
                    'tanah_kode_barang'  => $kode108,
                    'tanah_nama_barang'  => $ast->nama_barang,
                    'tanah_jumlah_barang'=> $vol,
                    'tanah_satuan'       => $ast->satuan ?: 'Bidang',
                    'tanah_nilai_satuan' => $harga,
                    'tanah_luas_m2'      => $spec['luas_m2'] ?? '',
                    'tanah_hak'          => $spec['hak_tanah'] ?? 'Hak Pakai',
                    'tanah_kondisi'      => $kondisi,
                ];
            } elseif ($cat === 'gedung') {
                $gedungItems[] = [
                    'astap_id'               => $ast->id,
                    'gedung_kode_barang'     => $kode108,
                    'gedung_nama_barang'     => $ast->nama_barang,
                    'gedung_jumlah_bangunan' => $vol,
                    'gedung_satuan'          => $ast->satuan ?: 'Gedung',
                    'gedung_nilai_satuan'    => $harga,
                    'gedung_luas_m2'         => $spec['gedung_luas_m2'] ?? '',
                    'gedung_beton'           => $spec['beton'] ?? 'Ya',
                    'gedung_kondisi'         => $kondisi,
                ];
            } elseif ($cat === 'jaringan') {
                $jaringanItems[] = [
                    'astap_id'            => $ast->id,
                    'jaringan_kode_barang'=> $kode108,
                    'jaringan_nama_barang'=> $ast->nama_barang,
                    'jaringan_jumlah'     => $vol,
                    'jaringan_satuan'     => $ast->satuan ?: 'Ruas',
                    'jaringan_nilai_satuan'=> $harga,
                    'jaringan_panjang_m'  => $spec['jaringan_panjang_m'] ?? '',
                    'jaringan_kondisi'    => $kondisi,
                ];
            } elseif ($cat === 'lainnya') {
                $lainnyaItems[] = [
                    'astap_id'            => $ast->id,
                    'lainnya_kode_barang' => $kode108,
                    'lainnya_nama_barang' => $ast->nama_barang,
                    'lainnya_jumlah'      => $vol,
                    'lainnya_satuan'      => $ast->satuan ?: 'Buah',
                    'lainnya_nilai_satuan'=> $harga,
                    'lainnya_judul'       => $spec['lainnya_judul'] ?? $ast->nama_barang,
                    'lainnya_pencipta'    => $spec['lainnya_pencipta'] ?? '',
                    'lainnya_spesifikasi' => $spec['lainnya_spesifikasi'] ?? '',
                    'lainnya_kondisi'     => $kondisi,
                    'is_extracom'         => $isExtra,
                ];
            } else {
                $mesinItems[] = [
                    'astap_id'              => $ast->id,
                    'mesin_kode_barang'     => $kode108,
                    'mesin_nama_barang'     => $ast->nama_barang,
                    'mesin_jumlah_barang'   => $vol,
                    'mesin_satuan'          => $ast->satuan ?: 'Unit',
                    'mesin_nilai_satuan'    => $harga,
                    'mesin_merk'            => $spec['merk'] ?? '',
                    'mesin_type'            => $spec['type'] ?? '',
                    'mesin_ukuran'          => $spec['ukuran'] ?? '',
                    'mesin_bahan'           => $spec['bahan'] ?? '',
                    'mesin_no_pabrik'       => $spec['no_pabrik'] ?? '',
                    'mesin_tahun_pembuatan' => $spec['tahun_pembuatan'] ?? '',
                    'mesin_kondisi'         => $kondisi,
                    'is_extracom'           => $isExtra,
                ];
            }
        }

        $initialBelanja = [
            'id'                      => $belanja->id,
            'activeKibCategory'       => $firstCategory,
            'tahun_perolehan'         => (int) ($firstAstap?->tahun_perolehan ?: date('Y', strtotime($tglFaktur))),
            'triwulan'                => $firstAstap?->triwulan ?: 'TW I',
            'rekening_penyedia'       => $belanja->toko_penyedia ?: '',
            'rekening_nomor_faktur'   => $belanja->nomor_faktur ?: '',
            'rekening_tanggal_faktur' => $tglFaktur,
            'rekening_keterangan'     => $belanja->keterangan ?: '',
            'ppk_nama'                => $firstAstap?->ppk_nama ?: 'BUDI HARTONO, S.Sos',
            'ppk_nip'                 => $firstAstap?->ppk_nip ?: '19760229 200801 1 010',
            'tanah_items'             => $tanahItems,
            'mesin_items'             => $mesinItems,
            'gedung_items'            => $gedungItems,
            'jaringan_items'          => $jaringanItems,
            'lainnya_items'           => $lainnyaItems,
        ];
    }
@endphp

<x-layout :title="($isEdit ? 'Ubah Belanja Barang: ' . ($belanja->nomor_faktur ?? 'Faktur') : 'Pencatatan Belanja Barang (Perbekalan)') . ' - SIMAT-RK'">
    @section('page-title', $isEdit ? 'Ubah Data Belanja Barang' : 'Pencatatan Belanja Barang')
    @section('breadcrumb', $isEdit ? 'Master Aset / Kelola Belanja Barang / Ubah Belanja Barang' : 'Master Aset / Kelola Belanja Barang / Tambah Belanja Barang')

    @if($initialBelanja)
    <script>
        window.__initialBelanjaData = @json($initialBelanja);
    </script>
    @endif

    <!-- 1. Script Logika Form (Alpine.js & State Management) -->
    @include('pages.belanja_barang.form_partials.scripts')

    <div x-data="formBelanjaBarang()" x-cloak class="space-y-6">

        <!-- 2. Header Banner & Stepper Tabs Navigation -->
        @include('pages.belanja_barang.form_partials.stepper_header')

        <!-- 3. Main Form Container -->
        <div class="bg-slate-900/90 border border-slate-800 rounded-3xl p-6 sm:p-8 shadow-2xl">

            <!-- LANGKAH 1: Dokumen Pembelian Faktur/Nota & Toko Rekanan & Berkas Upload -->
            @include('pages.belanja_barang.form_partials.step1_faktur_toko')

            <!-- LANGKAH 2: Keranjang Barang Multi-Item, Klasifikasi 108 & Alokasi Penempatan -->
            @include('pages.belanja_barang.form_partials.step2_klasifikasi_108')

            <!-- LANGKAH 3: Lembar Verifikasi Data & Konfirmasi Resmi -->
            @include('pages.belanja_barang.form_partials.step3_verifikasi_data')

            <!-- Stepper Bottom Navigation (Sebelumnya / Lanjutkan / Simpan) -->
            @include('pages.belanja_barang.form_partials.stepper_navigation')

        </div>

        <!-- 4. Global Floating Toast Notification -->
        @include('pages.belanja_barang.form_partials.dialogs_and_toast')

    </div>
</x-layout>
