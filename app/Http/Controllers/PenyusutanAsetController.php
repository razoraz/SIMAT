<?php

namespace App\Http\Controllers;

use App\Models\Astap;
use App\Models\AstapKemitraan;
use App\Models\AstapReklas;
use App\Models\JenisAstap;
use App\Models\PenyusutanAsetSetting;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PenyusutanAsetController extends Controller
{
    /**
     * Tampilkan halaman Penyusutan Aset Tetap (1.3.7), Amortisasi ATB (1.5.5), & Aset Lainnya (1.5.6).
     */
    public function index(Request $request)
    {
        return view('pages.penyusutan_aset.index', $this->collectDepreciationData($request));
    }

    private function collectDepreciationData(Request $request): array
    {
        $tahunParam = (string) $request->query('tahun', (string) date('Y'));
        $isAllYears = ($tahunParam === 'all' || trim($tahunParam) === '');
        $selectedTahun = $isAllYears ? 'all' : (int) $tahunParam;
        $calcYear = $isAllYears ? (int) date('Y') : (int) $tahunParam;
        $selectedTw = $this->normalizeTriwulan((string) $request->query('triwulan', 'all'));
        $twInt = $selectedTw === 'all' ? null : (int) $selectedTw;

        $settings = PenyusutanAsetSetting::ensureDefaults()->keyBy('kode_akumulasi');

        // 1. Kemitraan (1.5.2 -> 1.5.6.01.01.01) & catat objek_astap_id agar tidak double counting di 1.3.7
        $kemitraans = AstapKemitraan::with(['astap.jenisAstap', 'objekAstap.jenisAstap'])
            ->where('is_deleted', 0)
            ->where(function ($q) {
                $q->whereNull('status_konsesi')
                  ->orWhereNotIn('status_konsesi', ['Dibatalkan', 'Batal']);
            })
            ->get();

        $activeKemitraanAstapIds = [];
        foreach ($kemitraans as $km) {
            $status = strtoupper(trim((string) ($km->status_konsesi ?? '')));
            if (!in_array($status, ['BERAKHIR', 'TERMINASI', 'SELESAI', 'DIBATALKAN', 'BATAL'], true)) {
                if ($km->objek_astap_id) {
                    $activeKemitraanAstapIds[(int) $km->objek_astap_id] = true;
                } elseif ($km->astap_id) {
                    $activeKemitraanAstapIds[(int) $km->astap_id] = true;
                }
            }
        }

        // 2. Aset ASTAP (1.3.2-1.3.5 -> 1.3.7, 1.5.3 -> 1.5.5, 1.5.2/1.5.4 -> 1.5.6)
        $allAssets = Astap::with(['jenisAstap', 'registers'])
            ->where(function ($q) {
                $q->where('is_deleted', 0)
                  ->orWhere(function ($q2) {
                      $q2->where('is_deleted', 1)->where('tipe_hapus', 'sk_penghapusan');
                  });
            })
            ->get()
            ->filter(function ($a) use ($activeKemitraanAstapIds) {
                $cat = (string) ($a->category ?? '');
                $kode = (string) ($a->kode_108 ?? '');
                if (isset($activeKemitraanAstapIds[(int) $a->id]) && PenyusutanAsetSetting::isDepreciableFixedAsset($kode, $cat)) {
                    return false;
                }
                return PenyusutanAsetSetting::isDepreciableFixedAsset($kode, $cat)
                    || PenyusutanAsetSetting::isAtb($kode, $cat)
                    || PenyusutanAsetSetting::isKemitraan($kode, $cat)
                    || PenyusutanAsetSetting::isAsetLain($kode, $cat);
            })
            ->values();

        // 3. Reklasifikasi ke Aset Lain-lain (1.5.4 -> 1.5.6.01.01.02)
        $reklasAsetLain = AstapReklas::with(['astap', 'jenisReklasTujuan'])
            ->where('is_deleted', 0)
            ->get()
            ->filter(function ($rk) {
                $tujuanKode = trim((string) ($rk->tujuan_kode ?: $rk->jenisReklasTujuan?->kode_prefix ?: ''));
                $tujuanKib = strtoupper(trim((string) ($rk->tujuan_kib ?? '')));
                return str_starts_with($tujuanKode, '1.5.4')
                    || str_contains($tujuanKib, 'ASET LAIN');
            })
            ->values();

        // Daftar tahun untuk dropdown filter
        $tahunList = collect()
            ->merge($allAssets->pluck('tahun_perolehan'))
            ->merge($kemitraans->pluck('tahun'))
            ->merge($reklasAsetLain->pluck('tahun'))
            ->filter(fn($y) => is_numeric($y) && (int) $y > 1900)
            ->map(fn($y) => (int) $y)
            ->push((int) date('Y'))
            ->unique()
            ->sortDesc()
            ->values()
            ->all();

        // Master sub-rincian 1.3.7 untuk dropdown berjenjang di modal Atur Tarif
        $masterSub137 = JenisAstap::where('sub_sub_rincian_objek', 'like', '1.3.7.%')
            ->get(['sub_rincian_objek', 'uraian_sub_rincian', 'sub_sub_rincian_objek'])
            ->keyBy('sub_sub_rincian_objek');

        $rekapMap = [];
        $subRincianMap = [];
        foreach ($settings as $kodeAkum => $set) {
            $groupKind = PenyusutanAsetSetting::getGroupKind($kodeAkum);
            $kibGroup = PenyusutanAsetSetting::getKibGroupCode($kodeAkum);
            $subKode = '';
            $subNama = '';
            if ($groupKind === 'tetap') {
                $mRow = $masterSub137->get($kodeAkum);
                if ($mRow && $mRow->sub_rincian_objek) {
                    $subKode = trim((string) $mRow->sub_rincian_objek);
                    $subNama = trim((string) $mRow->uraian_sub_rincian);
                } else {
                    $subKode = '1.3.7.04';
                    $subNama = 'AKUMULASI PENYUSUTAN ASET TETAP LAINNYA';
                }
                if (!isset($subRincianMap[$subKode])) {
                    $subRincianMap[$subKode] = [
                        'kode'      => $subKode,
                        'nama'      => $subNama,
                        'kib_group' => $kibGroup,
                    ];
                }
            }

            $rekapMap[$kodeAkum] = [
                'kode_akumulasi'   => $kodeAkum,
                'group_kind'       => $groupKind,
                'kib_group'        => $kibGroup,
                'sub_rincian_kode' => $subKode,
                'sub_rincian_nama' => $subNama,
                'kode_aset_prefix' => $set->kode_aset_prefix,
                'nama_jenis'       => $set->nama_jenis,
                'persen_tahunan'   => (float) $set->persen_tahunan,
                'jumlah_item'      => 0,
                'nilai_perolehan'  => 0.0,
                'akum_awal'        => 0.0,
                'beban_tahun_ini'  => 0.0,
                'akum_akhir'       => 0.0,
                'nilai_buku'       => 0.0,
            ];
        }
        ksort($subRincianMap);

        $rows = [];
        $totals = [
            'nilai_perolehan'  => 0.0,
            'saldo_awal'       => 0.0,
            'penambahan'       => 0.0,
            'pengurangan'      => 0.0,
            'akum_awal'        => 0.0,
            'beban_tahun_ini'  => 0.0,
            'akum_akhir'       => 0.0,
            'nilai_buku'       => 0.0,
        ];

        // Proses Aset ASTAP
        foreach ($allAssets as $a) {
            $thnPerolehan = (int) ($a->tahun_perolehan ?: $calcYear);
            if (!$this->matchesPeriode($thnPerolehan, $a->triwulan, $calcYear, $isAllYears, $twInt)) {
                continue;
            }
            $isDeleted = (int) $a->is_deleted === 1;
            $deletedYear = $a->deleted_at ? (int) Carbon::parse($a->deleted_at)->year : null;
            if (!$isAllYears && $isDeleted && $deletedYear !== null && $deletedYear < $calcYear) {
                continue;
            }

            $cat = strtoupper(trim((string) ($a->category ?? '')));
            $kode108 = trim((string) ($a->kode_108 ?: ($a->jenisAstap?->sub_sub_rincian_objek ?: '')));
            $kodeAkum = PenyusutanAsetSetting::resolveKodeAkumulasi($kode108, $cat, $settings);
            $sumberLabel = match ($a->sumber_dana) {
                'hibah'            => 'Hibah',
                'mutasi_eksternal',
                'pelimpahan_skpd'  => 'Mutasi Masuk',
                'belanja_barang'   => 'Belanja Barang',
                default            => 'Belanja Modal',
            };

            $row = $this->buildDepreciationRow([
                'id'              => 'astap_' . $a->id,
                'nama_barang'     => $a->nama_barang ?: 'Aset Tetap / ATB',
                'kode_108'        => $kode108 ?: '-',
                'kode_akumulasi'  => $kodeAkum,
                'tahun_perolehan' => $thnPerolehan,
                'triwulan'        => $a->triwulan ?: 'TW I',
                'sumber_dana'     => $sumberLabel,
                'jumlah_volume'   => (int) ($a->jumlah_volume ?: 1),
                'satuan'          => $a->satuan ?: 'Unit',
                'nilai'           => (float) ($a->total_realisasi ?: ($a->jumlah_anggaran ?: 0)),
                'is_deleted'      => $isDeleted,
                'deleted_year'    => $deletedYear,
            ], $settings, $calcYear);

            $this->appendRow($row, $rows, $rekapMap, $totals);
        }

        // Proses Kemitraan (1.5.2 -> 1.5.6.01.01.01)
        foreach ($kemitraans as $km) {
            $thnPerolehan = (int) ($km->tahun ?: ($km->tanggal_mulai ? Carbon::parse($km->tanggal_mulai)->year : $calcYear));
            if (!$this->matchesPeriode($thnPerolehan, $km->triwulan, $calcYear, $isAllYears, $twInt)) {
                continue;
            }
            $objek = $km->objekAstap ?? $km->astap;
            $kodeObjek = trim((string) ($objek?->kode_108 ?: ''));
            // Tanah tidak disusutkan
            if (str_starts_with($kodeObjek, '1.3.1') || str_ends_with($kodeObjek, '.001') && str_starts_with($kodeObjek, '1.5.2')) {
                continue;
            }
            $kodeAkum = PenyusutanAsetSetting::resolveKemitraanKodeAkum($km->skema_kemitraan ?: $km->tipe_kemitraan);
            $prefixAset = $settings->get($kodeAkum)?->kode_aset_prefix ?? '1.5.2.01.01.01';
            $kode108 = $kodeObjek ?: ($prefixAset . '.002');
            $namaBarang = trim((string) ($objek?->nama_barang ?: 'Aset Kemitraan')) . ($km->mitra_nama ? " ({$km->mitra_nama})" : '');

            $row = $this->buildDepreciationRow([
                'id'              => 'km_' . $km->id,
                'nama_barang'     => $namaBarang,
                'kode_108'        => $kode108,
                'kode_akumulasi'  => $kodeAkum,
                'tahun_perolehan' => $thnPerolehan,
                'triwulan'        => $km->triwulan ?: 'TW I',
                'sumber_dana'     => 'Kemitraan (' . ($km->skema_kemitraan ?: 'PKS') . ')',
                'jumlah_volume'   => (int) ($km->jumlah_volume ?: 1),
                'satuan'          => $km->satuan ?: 'Unit',
                'nilai'           => (float) ($km->nilai_aset ?: ($objek?->total_realisasi ?: 0)),
                'is_deleted'      => false,
                'deleted_year'    => null,
            ], $settings, $calcYear);

            $this->appendRow($row, $rows, $rekapMap, $totals);
        }

        // Proses Reklas Aset Lain-lain (1.5.4 -> 1.5.6.01.01.02)
        foreach ($reklasAsetLain as $rk) {
            $thnPerolehan = (int) ($rk->tahun ?: ($rk->tanggal_reklas ? Carbon::parse($rk->tanggal_reklas)->year : $calcYear));
            if (!$this->matchesPeriode($thnPerolehan, $rk->triwulan, $calcYear, $isAllYears, $twInt)) {
                continue;
            }
            $tujuanKode = trim((string) ($rk->tujuan_kode ?: $rk->jenisReklasTujuan?->kode_prefix ?: '1.5.4.01.01.03.001'));
            $kodeAkum = PenyusutanAsetSetting::resolveKodeAkumulasi($tujuanKode, 'ASET LAIN-LAIN');
            $namaBarang = trim((string) ($rk->astap?->nama_barang ?: ($rk->tujuan_nama ?: 'Aset Lain-lain')));

            $row = $this->buildDepreciationRow([
                'id'              => 'rk_' . $rk->id,
                'nama_barang'     => $namaBarang,
                'kode_108'        => $tujuanKode,
                'kode_akumulasi'  => $kodeAkum,
                'tahun_perolehan' => $thnPerolehan,
                'triwulan'        => $rk->triwulan ?: 'TW I',
                'sumber_dana'     => 'Reklas Aset Lain-lain',
                'jumlah_volume'   => (int) ($rk->astap?->jumlah_volume ?: 1),
                'satuan'          => $rk->astap?->satuan ?: 'Unit',
                'nilai'           => (float) ($rk->nilai_reklas ?: 0),
                'is_deleted'      => false,
                'deleted_year'    => null,
            ], $settings, $calcYear);

            $this->appendRow($row, $rows, $rekapMap, $totals);
        }

        return [
            'rows'           => $rows,
            'totals'         => $totals,
            'rekapPerJenis'  => array_values($rekapMap),
            'subRincianList' => array_values($subRincianMap),
            'tahunList'      => $tahunList,
            'selectedTahun'  => $selectedTahun,
            'calcYear'       => $calcYear,
            'selectedTw'     => $selectedTw,
        ];
    }

    /**
     * Simpan pengaturan persentase tarif penyusutan/amortisasi tahunan (1.3.7, 1.5.5, 1.5.6).
     */
    public function updateRates(Request $request)
    {
        $validated = $request->validate([
            'rates'                    => 'required|array|min:1',
            'rates.*.kode_akumulasi'   => 'required|string|max:32',
            'rates.*.persen_tahunan'   => 'required|numeric|min:0|max:100',
        ]);

        PenyusutanAsetSetting::ensureDefaults();

        DB::transaction(function () use ($validated) {
            foreach ($validated['rates'] as $item) {
                PenyusutanAsetSetting::where('kode_akumulasi', $item['kode_akumulasi'])
                    ->update([
                        'persen_tahunan' => round((float) $item['persen_tahunan'], 2),
                    ]);
            }
        });

        return response()->json([
            'success' => true,
            'message' => 'Tarif persentase penyusutan (1.3.7), amortisasi (1.5.5), & aset lainnya (1.5.6) berhasil disimpan.',
        ]);
    }

    private function buildDepreciationRow(array $item, $settings, int $calcYear): array
    {
        $kodeAkum = $item['kode_akumulasi'];
        $kode108 = $item['kode_108'];
        $groupKind = PenyusutanAsetSetting::getGroupKind($kodeAkum);
        $detailKodeAkum = PenyusutanAsetSetting::formatDetailAkumCode($kode108, $kodeAkum);
        $setting = $settings->get($kodeAkum);
        $namaJenisAkum = $setting?->nama_jenis ?? 'Akumulasi Penyusutan / Amortisasi';
        $ratePercent = max(0.0, min(100.0, (float) ($setting?->persen_tahunan ?? 0.0)));
        $rateRatio = $ratePercent / 100.0;

        $kibLabel = match (PenyusutanAsetSetting::getKibGroupCode($kodeAkum)) {
            '1.3.7.01' => 'KIB B',
            '1.3.7.02' => 'KIB C',
            '1.3.7.03' => 'KIB D',
            '1.3.7.04' => 'KIB E',
            '1.5.6'    => $groupKind === 'kemitraan' ? 'Kemitraan' : 'Aset Lain',
            default    => 'ATB',
        };

        $val = (float) $item['nilai'];
        $thnPerolehan = (int) $item['tahun_perolehan'];
        $isDeleted = (bool) $item['is_deleted'];
        $deletedYear = $item['deleted_year'];

        $saldoAwal = $thnPerolehan < $calcYear ? $val : 0.0;
        $penambahan = $thnPerolehan === $calcYear ? $val : 0.0;
        $pengurangan = ($isDeleted && ($deletedYear === null || $deletedYear === $calcYear)) ? $val : 0.0;
        $nilaiAkhir = max(0.0, $saldoAwal + $penambahan - $pengurangan);
        $umurBerjalan = max(0, $calcYear - $thnPerolehan);

        $jadwal = [];
        if ($rateRatio <= 0.0) {
            $masaManfaatTahun = 0;
            $akumAwal = 0.0;
            $bebanTahunIni = 0.0;
            $akumAkhir = 0.0;
            $nilaiBuku = $nilaiAkhir;
            $tahunKe = 0;
            $sisaTahun = 0;
            $persenTeramortisasi = 0;
            $statusKey = $isDeleted ? 'deleted' : 'non_amortisasi';
        } else {
            $masaManfaatTahun = (int) ceil(100.0 / $ratePercent);
            $akumAwal = $umurBerjalan > 0
                ? round($val * min(1.0, $umurBerjalan * $rateRatio), 2)
                : 0.0;

            $masihAktif = !$isDeleted && $akumAwal < $nilaiAkhir;
            $bebanTahunIni = $masihAktif
                ? round(min(max(0.0, $nilaiAkhir - $akumAwal), $nilaiAkhir * $rateRatio), 2)
                : 0.0;
            $akumAkhir = $isDeleted ? 0.0 : min($nilaiAkhir, round($akumAwal + $bebanTahunIni, 2));
            $nilaiBuku = max(0.0, round($nilaiAkhir - $akumAkhir, 2));

            $tahunKe = min($masaManfaatTahun, $umurBerjalan + 1);
            $sisaTahun = $isDeleted ? 0 : max(0, $masaManfaatTahun - $tahunKe);
            $persenTeramortisasi = $nilaiAkhir > 0
                ? min(100, (int) round(($akumAkhir / $nilaiAkhir) * 100))
                : ($isDeleted ? 0 : 100);
            $statusKey = $isDeleted ? 'deleted' : ($masihAktif ? 'aktif' : 'habis');

            $akumSim = 0.0;
            $bebanTahunan = $val > 0 ? round($val * $rateRatio, 2) : 0.0;
            for ($k = 1; $k <= $masaManfaatTahun; $k++) {
                $thnJadwal = $thnPerolehan + ($k - 1);
                $bebanK = ($k === $masaManfaatTahun || ($akumSim + $bebanTahunan) >= $val)
                    ? max(0.0, round($val - $akumSim, 2))
                    : $bebanTahunan;
                $akumSim = round($akumSim + $bebanK, 2);
                $jadwal[] = [
                    'tahun_ke'   => $k,
                    'tahun'      => $thnJadwal,
                    'beban'      => $bebanK,
                    'akumulasi'  => $akumSim,
                    'nilai_buku' => max(0.0, round($val - $akumSim, 2)),
                    'is_current' => ($thnJadwal === $calcYear),
                ];
            }
        }

        return [
            'id'                   => $item['id'],
            'nama_barang'          => $item['nama_barang'],
            'kode_108'             => $kode108,
            'kode_akumulasi'       => $kodeAkum,
            'detail_kode_akum'     => $detailKodeAkum,
            'group_kind'           => $groupKind,
            'kib_label'            => $kibLabel,
            'nama_jenis_akum'      => $namaJenisAkum,
            'persen_tahunan'       => $ratePercent,
            'masa_manfaat_tahun'   => $masaManfaatTahun,
            'tahun_perolehan'      => $thnPerolehan,
            'triwulan'             => $item['triwulan'],
            'sumber_dana'          => $item['sumber_dana'],
            'jumlah_volume'        => $item['jumlah_volume'],
            'satuan'               => $item['satuan'],
            'nilai_perolehan'      => $val,
            'saldo_awal'           => $saldoAwal,
            'penambahan'           => $penambahan,
            'pengurangan'          => $pengurangan,
            'nilai_akhir'          => $nilaiAkhir,
            'akum_awal'            => $akumAwal,
            'beban_tahun_ini'      => $bebanTahunIni,
            'akum_akhir'           => $akumAkhir,
            'nilai_buku'           => $nilaiBuku,
            'tahun_ke'             => $tahunKe,
            'sisa_tahun'           => $sisaTahun,
            'persen_teramortisasi' => $persenTeramortisasi,
            'status_key'           => $statusKey,
            'jadwal'               => $jadwal,
        ];
    }

    private function appendRow(array $row, array &$rows, array &$rekapMap, array &$totals): void
    {
        $rows[] = $row;
        $kodeAkum = $row['kode_akumulasi'];

        if (isset($rekapMap[$kodeAkum])) {
            $rekapMap[$kodeAkum]['jumlah_item'] += 1;
            $rekapMap[$kodeAkum]['nilai_perolehan'] += $row['nilai_akhir'];
            $rekapMap[$kodeAkum]['akum_awal'] += $row['akum_awal'];
            $rekapMap[$kodeAkum]['beban_tahun_ini'] += $row['beban_tahun_ini'];
            $rekapMap[$kodeAkum]['akum_akhir'] += $row['akum_akhir'];
            $rekapMap[$kodeAkum]['nilai_buku'] += $row['nilai_buku'];
        }

        $totals['nilai_perolehan'] += $row['nilai_akhir'];
        $totals['saldo_awal'] += $row['saldo_awal'];
        $totals['penambahan'] += $row['penambahan'];
        $totals['pengurangan'] += $row['pengurangan'];
        $totals['akum_awal'] += $row['akum_awal'];
        $totals['beban_tahun_ini'] += $row['beban_tahun_ini'];
        $totals['akum_akhir'] += $row['akum_akhir'];
        $totals['nilai_buku'] += $row['nilai_buku'];
    }

    private function matchesPeriode(int $thnPerolehan, ?string $triwulan, int $calcYear, bool $isAllYears, ?int $twInt): bool
    {
        if (!$isAllYears && $thnPerolehan > $calcYear) {
            return false;
        }
        if ($twInt !== null && ($isAllYears || $thnPerolehan === $calcYear)) {
            $itemTw = $this->parseTriwulanInt($triwulan);
            if ($itemTw !== null && $itemTw > $twInt) {
                return false;
            }
        }
        return true;
    }

    private function normalizeTriwulan(string $raw): string
    {
        $parsed = $this->parseTriwulanInt($raw);
        return $parsed ? (string) $parsed : 'all';
    }

    private function parseTriwulanInt(?string $triwulan): ?int
    {
        if ($triwulan === null) {
            return null;
        }
        $norm = strtoupper((string) preg_replace('/[\s_\-]+/', '', trim($triwulan)));
        if ($norm === '' || $norm === 'ALL' || $norm === 'TAHUNAN') {
            return null;
        }

        return match ($norm) {
            '1', 'TWI', 'TW1', 'TRIWULANI', 'TRIWULAN1', 'Q1', 'I'     => 1,
            '2', 'TWII', 'TW2', 'TRIWULANII', 'TRIWULAN2', 'Q2', 'II'  => 2,
            '3', 'TWIII', 'TW3', 'TRIWULANIII', 'TRIWULAN3', 'Q3', 'III' => 3,
            '4', 'TWIV', 'TW4', 'TRIWULANIV', 'TRIWULAN4', 'Q4', 'IV'  => 4,
            default => null,
        };
    }
}
