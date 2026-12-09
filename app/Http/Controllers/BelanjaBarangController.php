<?php

namespace App\Http\Controllers;

use App\Models\Astap;
use App\Models\AstapRegister;
use App\Models\AstapBelanjaBarang;
use App\Models\AstapBelanjaModal;
use App\Models\JenisAstap;
use App\Models\PeriodeTutupBuku;
use App\Models\Unit;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Carbon\Carbon;

class BelanjaBarangController extends Controller
{
    /**
     * Tampilkan Halaman Utama Master Belanja Barang (Akun 5.1.02 / Perbekalan Ruangan)
     */
    public function index(Request $request)
    {
        Carbon::setLocale('id');

        // Sinkronisasi otomatis: Jika ada Astap belanja_barang yang belum terhubung ke faktur belanja_barangs
        $unlinkedBelanja = Astap::whereIn('sumber_dana', ['belanja_barang', 'belanja_rekening'])
            ->where('is_deleted', 0)
            ->whereNull('belanja_barang_id')
            ->get();

        foreach ($unlinkedBelanja as $astap) {
            $spec = $astap->spesifikasi_json ?? [];
            $header = AstapBelanjaBarang::create([
                'astap_id'        => $astap->id,
                'toko_penyedia'   => $spec['toko_penyedia'] ?? ($spec['rekening_penyedia'] ?? 'Pusat Perbekalan RSUD'),
                'nomor_faktur'    => $spec['nomor_faktur'] ?? ($spec['rekening_nomor_faktur'] ?? '-'),
                'tanggal_faktur'  => $spec['tanggal_faktur'] ?? ($spec['rekening_tanggal_faktur'] ?? now()),
                'total_pembelian' => (float) $astap->total_realisasi,
                'status_alokasi'  => 'belum_ditempatkan',
                'keterangan'      => $astap->keterangan_tambahan ?? ($spec['keterangan'] ?? null),
            ]);
            $astap->update(['belanja_barang_id' => $header->id]);
        }

        $filterTahun = $request->query('tahun', 'all');
        $filterTw    = $request->query('triwulan', 'all');
        $search      = trim($request->query('search', ''));

        // Query utama data Faktur Belanja Barang (hanya yang aktif)
        $query = AstapBelanjaBarang::with([
                'astaps.jenisAstap',
                'astaps.registers.unit',
                'user'
            ])
            ->where('is_deleted', 0)
            ->orderBy('tanggal_faktur', 'desc')
            ->orderBy('id', 'desc');

        if ($filterTahun !== 'all') {
            $query->where(function ($q) use ($filterTahun) {
                $q->whereYear('tanggal_faktur', $filterTahun)
                  ->orWhereHas('astaps', fn($sq) => $sq->where('tahun_perolehan', $filterTahun));
            });
        }

        if ($filterTw !== 'all') {
            $query->whereHas('astaps', function ($q) use ($filterTw) {
                $q->where('triwulan', $filterTw);
            });
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('toko_penyedia', 'like', "%{$search}%")
                  ->orWhere('nomor_faktur', 'like', "%{$search}%")
                  ->orWhere('keterangan', 'like', "%{$search}%")
                  ->orWhereHas('astaps', function ($sq) use ($search) {
                      $sq->where('nama_barang', 'like', "%{$search}%")
                        ->orWhere('alamat_barang', 'like', "%{$search}%")
                        ->orWhereHas('registers', function ($rq) use ($search) {
                            $rq->where('nibar', 'like', "%{$search}%")
                              ->orWhere('ruang_pemegang', 'like', "%{$search}%")
                              ->orWhereHas('unit', function ($uq) use ($search) {
                                  $uq->where('nama', 'like', "%{$search}%");
                              });
                        });
                  });
            });
        }

        $belanjaBarangRecords = $query->get();

        // Hitung Statistik KPI sesuai filter aktif
        $totalNilaiBelanja = (float) $belanjaBarangRecords->sum('total_pembelian');
        $totalVolumeUnit   = (int) $belanjaBarangRecords->sum(function ($b) {
            $astaps = $b->astaps;
            if ($astaps->isEmpty() && $b->astap) {
                $astaps = collect([$b->astap]);
            }
            return (int) $astaps->sum('jumlah_volume');
        });
        $totalFaktur       = $belanjaBarangRecords->pluck('nomor_faktur')->filter()->unique()->count();
        $totalTokoUnik     = $belanjaBarangRecords->pluck('toko_penyedia')->filter()->unique()->count();

        // Daftar Unit & Jenis 108 untuk modal atau filter
        $dbUnits = Unit::orderBy('nama')->get();
        $dbMaster108 = JenisAstap::getNested108();

        return view('pages.belanja_barang.index', compact(
            'belanjaBarangRecords',
            'totalNilaiBelanja',
            'totalVolumeUnit',
            'totalFaktur',
            'totalTokoUnik',
            'dbUnits',
            'dbMaster108',
            'filterTahun',
            'filterTw',
            'search'
        ));
    }

    /**
     * Ambil data master pendukung form create & edit Belanja Barang
     */
    private function getFormMasterData(): array
    {
        $rawMaster108 = JenisAstap::getNested108();
        $dbMaster108 = array_values(array_filter($rawMaster108, function ($j) {
            $kode = (string) ($j['kode'] ?? '');
            $nama = strtolower($j['nama'] ?? '');
            if (str_starts_with($kode, '1.5.2') || str_starts_with($kode, '1.4') || str_contains($nama, 'kemitraan')) return false;
            if (str_starts_with($kode, '1.5.4') || str_contains($nama, 'aset lain-lain')) return false;
            return true;
        }));

        $dbUnits = Unit::orderBy('nama')->get();

        $dbPenyedias = AstapBelanjaModal::whereNotNull('penyedia_nama')
            ->where('penyedia_nama', '!=', '')
            ->distinct()
            ->pluck('penyedia_nama')
            ->values();

        $dbPejabats = Astap::whereNotNull('ppk_nama')
            ->where('ppk_nama', '!=', '')
            ->distinct()
            ->pluck('ppk_nama')
            ->values();

        $dbTokoPenyedias = AstapBelanjaBarang::whereNotNull('toko_penyedia')
            ->where('toko_penyedia', '!=', '')
            ->distinct()
            ->pluck('toko_penyedia')
            ->merge(
                Astap::whereIn('sumber_dana', ['belanja_barang', 'belanja_rekening'])
                    ->get()
                    ->map(fn($a) => $a->spesifikasi_json['toko_penyedia'] ?? ($a->spesifikasi_json['rekening_penyedia'] ?? null))
                    ->filter()
            )
            ->merge([
                'CV. Sahabat Medika Bondowoso',
                'PT. Kimia Farma Trading & Distribution',
                'Toko Buku & ATK Berkah Jaya',
                'CV. Sumber Logistik Mandiri',
                'Pusat Perbekalan Farmasi RSUD',
            ])
            ->map(fn($v) => trim($v))
            ->filter()
            ->unique()
            ->values();

        return compact(
            'dbMaster108',
            'dbUnits',
            'dbPenyedias',
            'dbPejabats',
            'dbTokoPenyedias'
        );
    }

    /**
     * Tampilkan Form Input Belanja Barang (Akun 5.1.02)
     */
    public function create()
    {
        return view('pages.belanja_barang.form', $this->getFormMasterData());
    }

    private function parseTriwulanInt(?string $tw): ?int
    {
        if (!$tw) return null;
        $upper = strtoupper(trim($tw));
        if (str_contains($upper, 'IV') || str_contains($upper, '4')) return 4;
        if (str_contains($upper, 'III') || str_contains($upper, '3')) return 3;
        if (str_contains($upper, 'II') || str_contains($upper, '2')) return 2;
        if (str_contains($upper, 'I') || str_contains($upper, '1')) return 1;
        return null;
    }

    /**
     * Tampilkan Form Ubah Belanja Barang (Akun 5.1.02)
     */
    public function edit($id)
    {
        $belanja = AstapBelanjaBarang::with([
            'astaps' => fn($q) => $q->where('is_deleted', 0)->with(['jenisAstap', 'registers']),
        ])->findOrFail($id);

        $firstAstap = $belanja->astaps->first();
        if ($firstAstap) {
            $isClosed = PeriodeTutupBuku::isLocked((int) $firstAstap->tahun_perolehan, $this->parseTriwulanInt($firstAstap->triwulan));
            if ($isClosed) {
                return redirect()->route('master.belanja_barang')
                    ->with('error', 'Faktur Belanja Barang ini sudah masuk periode Tutup Buku sehingga tidak dapat diubah lagi.');
            }
        }

        return view('pages.belanja_barang.form', array_merge($this->getFormMasterData(), [
            'belanja' => $belanja,
        ]));
    }

    /**
     * Ekstrak & validasi payload Belanja Barang untuk store() dan update()
     *
     * @return array|\Illuminate\Http\JsonResponse
     */
    private function validateAndPreparePayload(Request $request)
    {
        $rawItems = $request->input('items');
        if (empty($rawItems) && $request->filled('items_json')) {
            $rawItems = json_decode($request->input('items_json'), true);
        }
        if (!is_array($rawItems)) {
            $rawItems = [];
        }

        if (empty($rawItems) && $request->filled('nama_barang') && $request->filled('jenis_astap_id')) {
            $rawItems = [[
                'nama_barang'      => $request->input('nama_barang'),
                'jenis_astap_id'   => $request->input('jenis_astap_id'),
                'jumlah_volume'    => $request->input('jumlah_volume', 1),
                'satuan'           => $request->input('satuan', 'Unit'),
                'harga_satuan'     => $request->input('harga_satuan', 0) ?: ($request->input('total_realisasi', 0) / max(1, (int) $request->input('jumlah_volume', 1))),
                'mode_penempatan'  => 'belum_ditempatkan',
                'unit_id'          => null,
                'kondisi'          => $request->input('kondisi', 'Baik'),
                'alamat_barang'    => 'Belum Ditempatkan',
                'spesifikasi_json' => $request->input('spesifikasi_json', []),
            ]];
        }

        $request->merge(['items' => $rawItems]);

        $rules = [
            'tahun_perolehan'         => 'required|integer|min:1990|max:2100',
            'triwulan'                => 'required|string',
            'rekening_penyedia'       => 'required|string|max:500',
            'rekening_nomor_faktur'   => 'required|string|max:255',
            'rekening_tanggal_faktur' => 'required',
            'rekening_keterangan'     => 'nullable|string|max:2000',
            'status_alokasi_global'   => 'nullable|string',
            'dokumen_faktur'          => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
            'dokumen_kuitansi'        => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
            'is_data_verified'        => 'required|accepted',
            'items'                   => 'required|array|min:1',
            'items.*.astap_id'        => 'nullable|integer',
            'items.*.nama_barang'     => 'required|string|max:500',
            'items.*.jenis_astap_id'  => 'nullable|integer',
            'items.*.jumlah_volume'   => 'required|integer|min:1',
            'items.*.satuan'          => 'required|string|max:100',
            'items.*.harga_satuan'    => 'required|numeric|min:0',
        ];

        $messages = [
            'tahun_perolehan.required'         => 'Tahun perolehan / anggaran wajib diisi.',
            'triwulan.required'                => 'Triwulan pembukuan wajib dipilih.',
            'rekening_penyedia.required'       => 'Nama Toko / Supplier Rekanan wajib diisi.',
            'rekening_nomor_faktur.required'   => 'Nomor Faktur / Nota Toko wajib diisi.',
            'rekening_tanggal_faktur.required' => 'Tanggal Faktur / Pembelian wajib diisi.',
            'is_data_verified.required'        => 'Pernyataan verifikasi dan pengesahan pembukuan belanja barang wajib dicentang sebelum data dapat disimpan.',
            'is_data_verified.accepted'        => 'Pernyataan verifikasi dan pengesahan pembukuan belanja barang wajib dicentang sebelum data dapat disimpan.',
            'items.required'                   => 'Daftar rincian barang belanja wajib diisi.',
            'items.min'                        => 'Minimal harus ada 1 item barang yang diisi.',
            'items.*.nama_barang.required'     => 'Nama barang pada setiap baris belanja wajib diisi.',
            'items.*.jumlah_volume.required'   => 'Jumlah volume barang wajib diisi.',
            'items.*.jumlah_volume.min'        => 'Jumlah volume barang minimal 1.',
            'items.*.satuan.required'          => 'Satuan barang wajib diisi.',
            'items.*.harga_satuan.required'    => 'Harga satuan barang wajib diisi.',
            'items.*.harga_satuan.min'         => 'Harga satuan barang tidak boleh negatif.',
        ];

        $validated = $request->validate($rules, $messages);

        $defaultJenisId = JenisAstap::whereNotNull('sub_sub_rincian_objek')->value('id')
            ?? (JenisAstap::first()?->id ?? 1);

        $tahun = (int) $validated['tahun_perolehan'];
        $triwulan = $validated['triwulan'];
        $tokoPenyedia = trim($validated['rekening_penyedia']);
        $nomorFaktur = trim($validated['rekening_nomor_faktur']);

        $rawTgl = $validated['rekening_tanggal_faktur'];
        if (is_string($rawTgl) && preg_match('/^(\d{2})\/(\d{2})\/(\d{4})$/', trim($rawTgl), $matches)) {
            $tanggalFaktur = "{$matches[3]}-{$matches[2]}-{$matches[1]}";
        } else {
            $tanggalFaktur = date('Y-m-d', strtotime($rawTgl));
        }

        $keteranganFaktur = !empty($validated['rekening_keterangan']) ? trim($validated['rekening_keterangan']) : null;

        $dokumenFakturPath = null;
        if ($request->hasFile('dokumen_faktur') && $request->file('dokumen_faktur')->isValid()) {
            $dokumenFakturPath = \App\Services\DocumentStorageService::storeUploadedFile(
                $request->file('dokumen_faktur'),
                'belanja_barang/' . $tahun . '/faktur'
            );
        }

        $dokumenKuitansiPath = null;
        if ($request->hasFile('dokumen_kuitansi') && $request->file('dokumen_kuitansi')->isValid()) {
            $dokumenKuitansiPath = \App\Services\DocumentStorageService::storeUploadedFile(
                $request->file('dokumen_kuitansi'),
                'belanja_barang/' . $tahun . '/kuitansi'
            );
        }

        $isExtracomGlobal = $request->boolean('is_extracomtable');
        $itemsList = $validated['items'];

        $jenisIds = collect($itemsList)->pluck('jenis_astap_id')->filter()->unique()->toArray();
        if ($defaultJenisId) {
            $jenisIds[] = $defaultJenisId;
        }
        $jenisAstapMap = JenisAstap::whereIn('id', $jenisIds)->get()->keyBy('id');

        foreach ($itemsList as $idx => &$it) {
            if (empty($it['jenis_astap_id'])) {
                $it['jenis_astap_id'] = $defaultJenisId;
            }
            if (empty($it['satuan'])) {
                $it['satuan'] = 'Unit';
            }

            $isItemExtra = !empty($it['spesifikasi_json']['is_extracom']) || $isExtracomGlobal;
            $hrg = (float) ($it['harga_satuan'] ?? 0);
            if ($isItemExtra && $hrg > 300000) {
                $nama = !empty($it['nama_barang']) ? $it['nama_barang'] : ('Baris ke-' . ($idx + 1));
                return response()->json([
                    'success' => false,
                    'message' => "Nilai satuan untuk barang '{$nama}' berstatus Ekstrakomtabel tidak boleh melebihi batas maksimal Rp 300.000 (Nilai saat ini: Rp " . number_format($hrg, 0, ',', '.') . "). Silakan sesuaikan nilai satuan atau ubah status ke Aset Tetap Reguler.",
                    'errors'  => [
                        "items.{$idx}.harga_satuan" => ["Nilai satuan barang Ekstrakomtabel maksimal Rp 300.000."]
                    ]
                ], 422);
            }

            if (!$isItemExtra && $hrg > 0 && $hrg <= 300000) {
                $ja = $jenisAstapMap->get($it['jenis_astap_id']);
                $kd = $ja ? ($ja->sub_sub_rincian_objek ?: $ja->jenis) : '';
                $isTanahGedungJaringan = str_starts_with($kd, '1.3.1') || str_starts_with($kd, '1.3.3') || str_starts_with($kd, '1.3.4');
                if (!$isTanahGedungJaringan) {
                    $nama = !empty($it['nama_barang']) ? $it['nama_barang'] : ('Baris ke-' . ($idx + 1));
                    return response()->json([
                        'success' => false,
                        'message' => "Nilai satuan untuk barang '{$nama}' sebesar Rp " . number_format($hrg, 0, ',', '.') . " berada di bawah atau sama dengan batas kapitalisasi Rp 300.000 sehingga wajib dicatat sebagai Ekstrakomtabel. Silakan pilih status Ekstrakomtabel untuk melanjutkan.",
                        'errors'  => [
                            "items.{$idx}.harga_satuan" => ["Nilai satuan barang ≤ Rp 300.000 wajib masuk kategori Ekstrakomtabel."]
                        ]
                    ], 422);
                }
            }
        }
        unset($it);

        $totalPembelian = 0;
        foreach ($itemsList as $it) {
            $vol = max(1, (int) ($it['jumlah_volume'] ?? 1));
            $hrg = (float) ($it['harga_satuan'] ?? 0);
            $totalPembelian += ($vol * $hrg);
        }

        return [
            'tahun'               => $tahun,
            'triwulan'            => $triwulan,
            'tokoPenyedia'        => $tokoPenyedia,
            'nomorFaktur'         => $nomorFaktur,
            'tanggalFaktur'       => $tanggalFaktur,
            'keteranganFaktur'    => $keteranganFaktur,
            'dokumenFakturPath'   => $dokumenFakturPath,
            'dokumenKuitansiPath' => $dokumenKuitansiPath,
            'itemsList'           => $itemsList,
            'jenisAstapMap'       => $jenisAstapMap,
            'totalPembelian'      => $totalPembelian,
            'ppkNama'             => trim($request->input('ppk_nama') ?: 'BUDI HARTONO, S.Sos'),
            'ppkNip'              => trim($request->input('ppk_nip') ?: '19760229 200801 1 010'),
        ];
    }

    /**
     * Buat register NIBAR sejumlah $count untuk satu entitas Astap belanja barang
     */
    private function createRegistersForAstap(Astap $astap, int $count, int $tahun, int $jenisAstapId, $jenisAstapMap, string $namaBarang, string $kondisi): void
    {
        if ($count <= 0) {
            return;
        }

        $ja = $jenisAstapMap->get($jenisAstapId) ?? JenisAstap::find($jenisAstapId);
        $kode108Raw = $ja ? ($ja->sub_sub_rincian_objek ?: $ja->jenis) : '1.3.2.00.00.00';
        $kode108Clean = str_replace('.', '', $kode108Raw);

        $maxRegInt = AstapRegister::where('tahun_perolehan', $tahun)
            ->whereHas('astap', fn($sq) => $sq->where('jenis_astap_id', $jenisAstapId))
            ->lockForUpdate()
            ->max('no_register_int') ?? 0;

        $runningRegNum = (int) $maxRegInt;

        for ($i = 0; $i < $count; $i++) {
            $runningRegNum++;
            $noRegStr = str_pad($runningRegNum, 7, '0', STR_PAD_LEFT);
            $nibar = "1201351102000000280000{$tahun}{$kode108Clean}{$noRegStr}";

            while (AstapRegister::where('nibar', $nibar)->exists()) {
                $runningRegNum++;
                $noRegStr = str_pad($runningRegNum, 7, '0', STR_PAD_LEFT);
                $nibar = "1201351102000000280000{$tahun}{$kode108Clean}{$noRegStr}";
            }

            AstapRegister::create([
                'astap_id'        => $astap->id,
                'unit_id'         => null,
                'tahun_perolehan' => $tahun,
                'no_register_int' => $runningRegNum,
                'no_register'     => $nibar,
                'nibar'           => $nibar,
                'nama_barang'     => $namaBarang,
                'qr_code_path'    => "/scan/{$nibar}",
                'ruang_pemegang'  => 'Belum Ditempatkan',
                'kondisi'         => $kondisi,
                'status'          => 'Tersedia',
                'is_deleted'      => 0,
            ]);
        }
    }

    /**
     * Simpan Data Belanja Barang Multi-Item ke SIMAT-RK
     */
    public function store(Request $request)
    {
        $prepared = $this->validateAndPreparePayload($request);
        if ($prepared instanceof \Illuminate\Http\JsonResponse) {
            return $prepared;
        }

        extract($prepared);
        $statusAlokasiFaktur = 'belum_ditempatkan';

        $fakturHeader = DB::transaction(function () use (
            $itemsList,
            $tokoPenyedia,
            $nomorFaktur,
            $tanggalFaktur,
            $totalPembelian,
            $keteranganFaktur,
            $dokumenFakturPath,
            $dokumenKuitansiPath,
            $statusAlokasiFaktur,
            $tahun,
            $triwulan,
            $ppkNama,
            $ppkNip,
            $jenisAstapMap,
            $request
        ) {
            $faktur = AstapBelanjaBarang::create([
                'toko_penyedia'    => $tokoPenyedia,
                'nomor_faktur'     => $nomorFaktur,
                'tanggal_faktur'   => $tanggalFaktur,
                'total_pembelian'  => $totalPembelian,
                'dokumen_faktur'   => $dokumenFakturPath,
                'dokumen_kuitansi' => $dokumenKuitansiPath,
                'status_alokasi'   => $statusAlokasiFaktur,
                'keterangan'       => $keteranganFaktur,
                'user_id'          => Auth::id(),
                'is_deleted'       => 0,
            ]);

            $firstAstapId = null;

            foreach ($itemsList as $it) {
                $namaBarang   = trim($it['nama_barang']);
                $jenisAstapId = (int) $it['jenis_astap_id'];
                $vol          = max(1, (int) $it['jumlah_volume']);
                $satuan       = trim($it['satuan'] ?? 'Unit');
                $hargaSatuan  = (float) $it['harga_satuan'];
                $subtotal     = $vol * $hargaSatuan;
                $kondisi      = !empty($it['kondisi']) ? $it['kondisi'] : 'Baik';

                $spesifikasi = [
                    'sumber_dana'      => 'belanja_barang',
                    'toko_penyedia'    => $tokoPenyedia,
                    'nomor_faktur'     => $nomorFaktur,
                    'tanggal_faktur'   => $tanggalFaktur,
                    'mode_penempatan'  => 'belum_ditempatkan',
                    'ruang_pemegang'   => 'Belum Ditempatkan',
                    'kondisi'          => $kondisi,
                    'dokumen_faktur'   => $dokumenFakturPath,
                    'dokumen_kuitansi' => $dokumenKuitansiPath,
                    'ppk_nama'         => $ppkNama,
                    'ppk_nip'          => $ppkNip,
                ];

                if (!empty($it['spesifikasi_json']) && is_array($it['spesifikasi_json'])) {
                    $spesifikasi = array_merge($spesifikasi, $it['spesifikasi_json']);
                }

                $astap = Astap::create([
                    'belanja_barang_id'         => $faktur->id,
                    'nama_barang'               => $namaBarang,
                    'jenis_astap_id'            => $jenisAstapId,
                    'tahun_perolehan'           => $tahun,
                    'jumlah_volume'             => $vol,
                    'satuan'                    => $satuan,
                    'harga_satuan'              => $hargaSatuan,
                    'jumlah_anggaran'           => $subtotal,
                    'total_realisasi'           => $subtotal,
                    'biaya_administrasi_proyek' => 0,
                    'triwulan'                  => $triwulan,
                    'sumber_dana'               => 'belanja_barang',
                    'ppk_nama'                  => $ppkNama,
                    'ppk_nip'                   => $ppkNip,
                    'keterangan_tambahan'       => $keteranganFaktur,
                    'alamat_barang'             => 'Belum Ditempatkan',
                    'user_id'                   => Auth::id(),
                    'is_extracomtable'          => !empty($it['is_extracom']) || !empty($spesifikasi['is_extracom']) || $request->boolean('is_extracomtable'),
                    'is_reklas'                 => false,
                    'is_deleted'                => 0,
                    'spesifikasi_json'          => $spesifikasi,
                ]);

                if (!$firstAstapId) {
                    $firstAstapId = $astap->id;
                }

                $this->createRegistersForAstap($astap, $vol, $tahun, $jenisAstapId, $jenisAstapMap, $namaBarang, $kondisi);
            }

            if ($firstAstapId) {
                $faktur->update(['astap_id' => $firstAstapId]);
            }

            return $faktur;
        });

        try {
            $totalItemsCount = count($itemsList);
            NotificationService::sendToAdminAndMaster(
                "Faktur Belanja Barang: {$nomorFaktur}",
                "{$totalItemsCount} Macam Barang dari {$tokoPenyedia} • Total " . 'Rp ' . number_format($totalPembelian, 0, ',', '.'),
                'belanja_barang',
                route('master.belanja_barang', ['openDetail' => $fakturHeader->id, 'search' => $nomorFaktur]) . '#tabel-belanja-barang'
            );
        } catch (\Throwable $e) {
            Log::warning("Gagal kirim notif belanja barang: " . $e->getMessage());
        }

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success'      => true,
                'status'       => 'success',
                'message'      => 'Faktur Belanja Barang "' . $nomorFaktur . '" (' . count($itemsList) . ' macam barang) berhasil disimpan ke database SIMAT-RK!',
                'redirect'     => route('master.belanja_barang'),
                'redirect_url' => route('master.belanja_barang')
            ]);
        }

        return redirect()->route('master.belanja_barang')
            ->with('success', 'Faktur Belanja Barang "' . $nomorFaktur . '" (' . count($itemsList) . ' macam barang) berhasil ditambahkan.');
    }

    /**
     * Perbarui Data Belanja Barang Multi-Item di SIMAT-RK
     */
    public function update(Request $request, $id)
    {
        $belanja = AstapBelanjaBarang::with([
            'astaps' => fn($q) => $q->where('is_deleted', 0),
        ])->findOrFail($id);

        $firstExisting = $belanja->astaps->first();
        if ($firstExisting && PeriodeTutupBuku::isLocked((int) $firstExisting->tahun_perolehan, $this->parseTriwulanInt($firstExisting->triwulan))) {
            return response()->json([
                'success' => false,
                'message' => 'Faktur Belanja Barang ini sudah masuk periode Tutup Buku sehingga tidak dapat diubah lagi.'
            ], 422);
        }

        $prepared = $this->validateAndPreparePayload($request);
        if ($prepared instanceof \Illuminate\Http\JsonResponse) {
            return $prepared;
        }

        extract($prepared);

        DB::transaction(function () use (
            $belanja,
            $itemsList,
            $tokoPenyedia,
            $nomorFaktur,
            $tanggalFaktur,
            $totalPembelian,
            $keteranganFaktur,
            $dokumenFakturPath,
            $dokumenKuitansiPath,
            $tahun,
            $triwulan,
            $ppkNama,
            $ppkNip,
            $jenisAstapMap,
            $request
        ) {
            $finalFakturPath = $dokumenFakturPath ?: $belanja->dokumen_faktur;
            $finalKuitansiPath = $dokumenKuitansiPath ?: $belanja->dokumen_kuitansi;

            $belanja->update([
                'toko_penyedia'    => $tokoPenyedia,
                'nomor_faktur'     => $nomorFaktur,
                'tanggal_faktur'   => $tanggalFaktur,
                'total_pembelian'  => $totalPembelian,
                'dokumen_faktur'   => $finalFakturPath,
                'dokumen_kuitansi' => $finalKuitansiPath,
                'keterangan'       => $keteranganFaktur,
            ]);

            $existingAstaps = $belanja->astaps()->where('is_deleted', 0)->get()->keyBy('id');
            $keptAstapIds = [];
            $firstAstapId = null;

            foreach ($itemsList as $it) {
                $astapId      = !empty($it['astap_id']) ? (int) $it['astap_id'] : null;
                $namaBarang   = trim($it['nama_barang']);
                $jenisAstapId = (int) $it['jenis_astap_id'];
                $vol          = max(1, (int) $it['jumlah_volume']);
                $satuan       = trim($it['satuan'] ?? 'Unit');
                $hargaSatuan  = (float) $it['harga_satuan'];
                $subtotal     = $vol * $hargaSatuan;
                $kondisi      = !empty($it['kondisi']) ? $it['kondisi'] : 'Baik';
                $isExtracom   = !empty($it['is_extracom']) || !empty($it['spesifikasi_json']['is_extracom']) || $request->boolean('is_extracomtable');

                if ($astapId && $existingAstaps->has($astapId)) {
                    $astap = $existingAstaps->get($astapId);
                    $oldSpec = is_array($astap->spesifikasi_json) ? $astap->spesifikasi_json : [];

                    $spesifikasi = array_merge($oldSpec, [
                        'sumber_dana'      => 'belanja_barang',
                        'toko_penyedia'    => $tokoPenyedia,
                        'nomor_faktur'     => $nomorFaktur,
                        'tanggal_faktur'   => $tanggalFaktur,
                        'kondisi'          => $kondisi,
                        'dokumen_faktur'   => $finalFakturPath,
                        'dokumen_kuitansi' => $finalKuitansiPath,
                        'ppk_nama'         => $ppkNama,
                        'ppk_nip'          => $ppkNip,
                    ]);

                    if (!empty($it['spesifikasi_json']) && is_array($it['spesifikasi_json'])) {
                        $spesifikasi = array_merge($spesifikasi, $it['spesifikasi_json']);
                    }

                    $astap->update([
                        'nama_barang'         => $namaBarang,
                        'jenis_astap_id'      => $jenisAstapId,
                        'tahun_perolehan'     => $tahun,
                        'jumlah_volume'       => $vol,
                        'satuan'              => $satuan,
                        'harga_satuan'        => $hargaSatuan,
                        'jumlah_anggaran'     => $subtotal,
                        'total_realisasi'     => $subtotal,
                        'triwulan'            => $triwulan,
                        'ppk_nama'            => $ppkNama,
                        'ppk_nip'             => $ppkNip,
                        'keterangan_tambahan' => $keteranganFaktur,
                        'is_extracomtable'    => $isExtracom,
                        'spesifikasi_json'    => $spesifikasi,
                    ]);

                    // Sinkronkan register NIBAR
                    $regs = AstapRegister::where('astap_id', $astap->id)
                        ->where('is_deleted', 0)
                        ->orderBy('id', 'asc')
                        ->get();

                    $currentCount = $regs->count();
                    if ($vol > $currentCount) {
                        foreach ($regs as $reg) {
                            $reg->update([
                                'nama_barang'     => $namaBarang,
                                'tahun_perolehan' => $tahun,
                                'kondisi'         => $kondisi,
                            ]);
                        }
                        $this->createRegistersForAstap($astap, $vol - $currentCount, $tahun, $jenisAstapId, $jenisAstapMap, $namaBarang, $kondisi);
                    } elseif ($vol < $currentCount) {
                        $toRemove = $currentCount - $vol;
                        $removable = $regs->sortByDesc('id')->values();
                        $removedIds = [];
                        foreach ($removable as $reg) {
                            if (count($removedIds) >= $toRemove) break;
                            $reg->update([
                                'is_deleted' => 1,
                                'deleted_at' => now(),
                            ]);
                            $removedIds[] = $reg->id;
                        }
                        foreach ($regs as $reg) {
                            if (!in_array($reg->id, $removedIds, true)) {
                                $reg->update([
                                    'nama_barang'     => $namaBarang,
                                    'tahun_perolehan' => $tahun,
                                    'kondisi'         => $kondisi,
                                ]);
                            }
                        }
                    } else {
                        foreach ($regs as $reg) {
                            $reg->update([
                                'nama_barang'     => $namaBarang,
                                'tahun_perolehan' => $tahun,
                                'kondisi'         => $kondisi,
                            ]);
                        }
                    }

                    $keptAstapIds[] = $astap->id;
                } else {
                    $spesifikasi = [
                        'sumber_dana'      => 'belanja_barang',
                        'toko_penyedia'    => $tokoPenyedia,
                        'nomor_faktur'     => $nomorFaktur,
                        'tanggal_faktur'   => $tanggalFaktur,
                        'mode_penempatan'  => 'belum_ditempatkan',
                        'ruang_pemegang'   => 'Belum Ditempatkan',
                        'kondisi'          => $kondisi,
                        'dokumen_faktur'   => $finalFakturPath,
                        'dokumen_kuitansi' => $finalKuitansiPath,
                        'ppk_nama'         => $ppkNama,
                        'ppk_nip'          => $ppkNip,
                    ];
                    if (!empty($it['spesifikasi_json']) && is_array($it['spesifikasi_json'])) {
                        $spesifikasi = array_merge($spesifikasi, $it['spesifikasi_json']);
                    }

                    $astap = Astap::create([
                        'belanja_barang_id'         => $belanja->id,
                        'nama_barang'               => $namaBarang,
                        'jenis_astap_id'            => $jenisAstapId,
                        'tahun_perolehan'           => $tahun,
                        'jumlah_volume'             => $vol,
                        'satuan'                    => $satuan,
                        'harga_satuan'              => $hargaSatuan,
                        'jumlah_anggaran'           => $subtotal,
                        'total_realisasi'           => $subtotal,
                        'biaya_administrasi_proyek' => 0,
                        'triwulan'                  => $triwulan,
                        'sumber_dana'               => 'belanja_barang',
                        'ppk_nama'                  => $ppkNama,
                        'ppk_nip'                   => $ppkNip,
                        'keterangan_tambahan'       => $keteranganFaktur,
                        'alamat_barang'             => 'Belum Ditempatkan',
                        'user_id'                   => Auth::id(),
                        'is_extracomtable'          => $isExtracom,
                        'is_reklas'                 => false,
                        'is_deleted'                => 0,
                        'spesifikasi_json'          => $spesifikasi,
                    ]);

                    $this->createRegistersForAstap($astap, $vol, $tahun, $jenisAstapId, $jenisAstapMap, $namaBarang, $kondisi);
                    $keptAstapIds[] = $astap->id;
                }

                if (!$firstAstapId) {
                    $firstAstapId = $astap->id;
                }
            }

            // Soft-delete item yang dihapus user di form edit
            foreach ($existingAstaps as $oldId => $oldAstap) {
                if (!in_array($oldId, $keptAstapIds, true)) {
                    AstapRegister::where('astap_id', $oldId)->where('is_deleted', 0)->update([
                        'is_deleted' => 1,
                        'deleted_at' => now(),
                    ]);
                    $oldAstap->update([
                        'is_deleted' => 1,
                        'deleted_at' => now(),
                    ]);
                }
            }

            if ($firstAstapId) {
                $belanja->update(['astap_id' => $firstAstapId]);
            }
        });

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success'      => true,
                'status'       => 'success',
                'message'      => 'Faktur Belanja Barang "' . $nomorFaktur . '" berhasil diperbarui!',
                'redirect'     => route('master.belanja_barang'),
                'redirect_url' => route('master.belanja_barang'),
            ]);
        }

        return redirect()->route('master.belanja_barang')
            ->with('success', 'Faktur Belanja Barang "' . $nomorFaktur . '" berhasil diperbarui.');
    }

    /**
     * Hapus / Pindahkan Catatan Belanja Barang ke Pusat Pemulihan Data (Soft Delete)
     */
    public function destroy(Request $request, $id)
    {
        // Validasi Otorisasi: Hanya master_admin / admin atau user dengan izin delete yang boleh menghapus
        $user = Auth::user();
        if (!in_array($user?->role, ['master_admin', 'admin'], true) && !$user?->canDo('belanja_barang', 'delete')) {
            $msg = 'Anda tidak memiliki hak otorisasi untuk menghapus data Belanja Barang.';
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['success' => false, 'message' => $msg], 403);
            }
            return redirect()->route('master.belanja_barang')->with('error', $msg);
        }

        $belanja = AstapBelanjaBarang::with('astaps.registers')->findOrFail($id);

        // Validasi Proteksi Audit: Tolak hapus jika aset sudah ada di BAST Distribusi atau Mutasi
        $astapsForCheck = $belanja->astaps;
        if ($astapsForCheck->isEmpty() && $belanja->astap) {
            $astapsForCheck = collect([$belanja->astap]);
        }

        $allRegIds = [];
        foreach ($astapsForCheck as $a) {
            $allRegIds = array_merge($allRegIds, $a->registers->pluck('id')->toArray());
        }
        $allRegIds = array_unique(array_filter($allRegIds));

        if (!empty($allRegIds)) {
            $hasDistribusi = \App\Models\DistribusiItemRegister::whereIn('astap_register_id', $allRegIds)->exists();
            $hasMutasi = \App\Models\AstapMutasiRegister::whereIn('astap_register_id', $allRegIds)->exists();

            if ($hasDistribusi || $hasMutasi) {
                $reason = $hasDistribusi ? 'telah resmi diserahterimakan ke ruangan via BAST Distribusi' : 'memiliki riwayat mutasi aset';
                $msg = "Penghapusan ditolak: Faktur Belanja Barang \"{$belanja->nomor_faktur}\" memiliki unit aset yang {$reason}. Demi tertib administrasi BMD, aset yang telah memiliki riwayat distribusi/mutasi tidak dapat dihapus. Silakan lakukan mutasi aset atau ubah kondisinya.";
                if ($request->ajax() || $request->wantsJson()) {
                    return response()->json([
                        'success'    => false,
                        'is_blocked' => true,
                        'message'    => $msg
                    ], 422);
                }
                return redirect()->route('master.belanja_barang')->with('error', $msg);
            }
        }

        DB::transaction(function () use ($belanja) {
            $user = Auth::user();
            $deleterName = $user ? ($user->name . ' (' . ucfirst($user->role ?? 'user') . ')') : 'Administrator';
            $deleterId = $user?->id;
            $now = now();

            // 1. Soft delete faktur header
            $belanja->softDelete();

            // 2. Soft delete seluruh item Astap dan register NIBAR terkait
            $astaps = $belanja->astaps;
            if ($astaps->isEmpty() && $belanja->astap) {
                $astaps = collect([$belanja->astap]);
            }

            foreach ($astaps as $astap) {
                $regs = AstapRegister::where('astap_id', $astap->id)->get();
                foreach ($regs as $r) {
                    $origNibar = $r->nibar ?: $r->no_register;
                    $r->update([
                        'nibar'         => ($origNibar && !str_starts_with($origNibar, 'DEL_')) ? substr("DEL_{$r->id}_{$origNibar}", 0, 60) : $r->nibar,
                        'no_register'   => ($origNibar && !str_starts_with($origNibar, 'DEL_')) ? substr("DEL_{$r->id}_" . ($r->no_register ?: $origNibar), 0, 60) : $r->no_register,
                        'is_deleted'    => 1,
                        'deleted_by'    => $deleterName,
                        'deleted_by_id' => $deleterId,
                        'deleted_at'    => $now,
                    ]);
                }

                $astap->update([
                    'is_deleted'    => 1,
                    'deleted_by'    => $deleterName,
                    'deleted_by_id' => $deleterId,
                    'deleted_at'    => $now,
                ]);
            }
        });

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Faktur Belanja Barang beserta seluruh item aset terkait berhasil dipindahkan ke Pusat Pemulihan Data (Recycle Bin).'
            ]);
        }

        return redirect()->route('master.belanja_barang')
            ->with('success', 'Faktur Belanja Barang beserta seluruh item aset terkait berhasil dipindahkan ke Pusat Pemulihan Data (Recycle Bin).');
    }

    /**
     * Unggah atau Perbarui Berkas Faktur / Kuitansi Belanja Barang via Modal Detail
     */
    public function uploadDokumen(Request $request, $id)
    {
        $user = Auth::user();
        if (!in_array($user?->role, ['master_admin', 'admin'], true) && !$user?->canDo('belanja_barang', 'create')) {
            return response()->json([
                'success' => false,
                'message' => 'Anda tidak memiliki hak akses untuk mengunggah berkas Belanja Barang.',
            ], 403);
        }

        $validated = $request->validate([
            'jenis' => 'required|in:faktur,kuitansi',
            'file'  => 'required|file|mimes:pdf,jpg,jpeg,png|max:5120',
        ], [
            'jenis.required' => 'Jenis berkas tidak valid.',
            'jenis.in'       => 'Jenis berkas harus berupa faktur atau kuitansi.',
            'file.required'  => 'Silakan pilih file berkas untuk diunggah.',
            'file.mimes'     => 'Format file harus PDF, JPG, JPEG, atau PNG.',
            'file.max'       => 'Ukuran file maksimal 5 MB.',
        ]);

        $belanja = AstapBelanjaBarang::with(['astaps', 'astap'])
            ->where('is_deleted', 0)
            ->findOrFail($id);

        $jenis = $validated['jenis'];
        $column = $jenis === 'faktur' ? 'dokumen_faktur' : 'dokumen_kuitansi';
        $rawTgl = $belanja->getRawOriginal('tanggal_faktur');
        $tahun = $rawTgl ? (int) date('Y', strtotime($rawTgl)) : (int) date('Y');

        $oldPath = $belanja->{$column};
        $newPath = \App\Services\DocumentStorageService::storeUploadedFile(
            $request->file('file'),
            "belanja_barang/{$tahun}/{$jenis}"
        );

        DB::transaction(function () use ($belanja, $column, $newPath) {
            $belanja->update([$column => $newPath]);

            $astaps = $belanja->astaps;
            if ($astaps->isEmpty() && $belanja->astap) {
                $astaps = collect([$belanja->astap]);
            }

            foreach ($astaps as $astap) {
                $spec = is_array($astap->spesifikasi_json) ? $astap->spesifikasi_json : [];
                $spec[$column] = $newPath;
                $astap->update(['spesifikasi_json' => $spec]);
            }
        });

        if (!empty($oldPath) && $oldPath !== $newPath) {
            \App\Services\DocumentStorageService::deleteIfUnreferenced($oldPath);
        }

        $label = $jenis === 'faktur' ? 'Faktur / Nota Toko' : 'Kuitansi / Bukti Gudang';

        return response()->json([
            'success' => true,
            'jenis'   => $jenis,
            'url'     => asset('storage/' . $newPath),
            'name'    => basename($newPath),
            'message' => "Berkas {$label} berhasil diunggah!",
        ]);
    }

    /**
     * Cetak Lembar Berita Acara Serah Terima (BAST) Penerimaan Belanja Barang Resmi
     */
    public function cetak($id)
    {
        Carbon::setLocale('id');

        $belanja = AstapBelanjaBarang::with([
            'astaps.jenisAstap',
            'astaps.registers.unit',
            'user'
        ])->findOrFail($id);

        return view('pages.belanja_barang.cetak_bast', compact('belanja'));
    }
}
