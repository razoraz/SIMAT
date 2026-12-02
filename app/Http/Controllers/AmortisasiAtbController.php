<?php

namespace App\Http\Controllers;

use App\Models\AmortisasiAtbSetting;
use App\Models\Astap;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AmortisasiAtbController extends Controller
{
    /**
     * Tampilkan halaman Audit & Perhitungan Penyusutan Aset Tetap (1.3.7) & Amortisasi ATB (1.5.5).
     */
    public function index(Request $request)
    {
        $tahunParam = (string) $request->query('tahun', (string) date('Y'));
        $isAllYears = ($tahunParam === 'all' || trim($tahunParam) === '');
        $selectedTahun = $isAllYears ? 'all' : (int) $tahunParam;
        $calcYear = $isAllYears ? (int) date('Y') : (int) $tahunParam;
        $selectedTw = $this->normalizeTriwulan((string) $request->query('triwulan', 'all'));
        $twInt = $selectedTw === 'all' ? null : (int) $selectedTw;

        $settings = AmortisasiAtbSetting::ensureDefaults()->keyBy('kode_akumulasi');

        $allAssets = Astap::with(['jenisAstap', 'registers'])
            ->where(function ($q) {
                $q->where('is_deleted', 0)
                  ->orWhere(function ($q2) {
                      $q2->where('is_deleted', 1)->where('tipe_hapus', 'sk_penghapusan');
                  });
            })
            ->get()
            ->filter(function ($a) {
                $cat = (string) ($a->category ?? '');
                $kode = (string) ($a->kode_108 ?? '');
                return AmortisasiAtbSetting::isDepreciableFixedAsset($kode, $cat)
                    || AmortisasiAtbSetting::isAtb($kode, $cat);
            })
            ->values();

        // Daftar tahun yang tersedia untuk dropdown filter
        $tahunList = $allAssets->pluck('tahun_perolehan')
            ->filter(fn($y) => is_numeric($y) && (int) $y > 1900)
            ->map(fn($y) => (int) $y)
            ->push((int) date('Y'))
            ->unique()
            ->sortDesc()
            ->values()
            ->all();

        // Inisialisasi 12 kelompok akun Akumulasi (4 x 1.3.7.xx + 8 x 1.5.5.xx)
        $rekapMap = [];
        foreach ($settings as $kodeAkum => $set) {
            $rekapMap[$kodeAkum] = [
                'kode_akumulasi'   => $kodeAkum,
                'group_kind'       => AmortisasiAtbSetting::getGroupKind($kodeAkum),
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

        foreach ($allAssets as $a) {
            $thnPerolehan = (int) ($a->tahun_perolehan ?: $calcYear);
            if (!$isAllYears && $thnPerolehan > $calcYear) {
                continue;
            }
            if ($twInt !== null && ($isAllYears || $thnPerolehan === $calcYear)) {
                $itemTw = $this->parseTriwulanInt($a->triwulan);
                if ($itemTw !== null && $itemTw > $twInt) {
                    continue;
                }
            }

            $val = (float) ($a->total_realisasi ?: ($a->jumlah_anggaran ?: 0));
            $isDeleted = (int) $a->is_deleted === 1;
            $deletedYear = $a->deleted_at ? (int) Carbon::parse($a->deleted_at)->year : null;

            if (!$isAllYears && $isDeleted && $deletedYear !== null && $deletedYear < $calcYear) {
                continue;
            }

            // Kode aset & NIBAR tetap memakai 1.3.2-1.3.5 / 1.5.3; 1.3.7 & 1.5.5 hanya untuk akun akumulasi
            $cat = strtoupper(trim((string) ($a->category ?? '')));
            $kode108 = trim((string) ($a->kode_108 ?: ($a->jenisAstap?->sub_sub_rincian_objek ?: '')));
            $kodeAkum = AmortisasiAtbSetting::resolveKodeAkumulasi($kode108, $cat);
            $groupKind = AmortisasiAtbSetting::getGroupKind($kodeAkum);
            $detailKodeAkum = AmortisasiAtbSetting::formatDetailAkumCode($kode108, $kodeAkum);
            $setting = $settings->get($kodeAkum);
            $namaJenisAkum = $setting?->nama_jenis ?? 'Akumulasi Penyusutan / Amortisasi';
            $ratePercent = max(0.0, min(100.0, (float) ($setting?->persen_tahunan ?? ($groupKind === 'tetap' ? 20.0 : 5.0))));
            $rateRatio = $ratePercent / 100.0;
            $kibLabel = match ($kodeAkum) {
                '1.3.7.01' => 'KIB B',
                '1.3.7.02' => 'KIB C',
                '1.3.7.03' => 'KIB D',
                '1.3.7.04' => 'KIB E',
                default    => 'ATB',
            };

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

            $sumberLabel = match ($a->sumber_dana) {
                'hibah'            => 'Hibah',
                'mutasi_eksternal',
                'pelimpahan_skpd'  => 'Mutasi Masuk',
                'belanja_barang'   => 'Belanja Barang',
                default            => 'Belanja Modal',
            };

            $rows[] = [
                'id'                   => $a->id,
                'nama_barang'          => $a->nama_barang ?: 'Aset Tetap / ATB',
                'kode_108'             => $kode108 ?: '-',
                'kode_akumulasi'       => $kodeAkum,
                'detail_kode_akum'     => $detailKodeAkum,
                'group_kind'           => $groupKind,
                'kib_label'            => $kibLabel,
                'nama_jenis_akum'      => $namaJenisAkum,
                'persen_tahunan'       => $ratePercent,
                'masa_manfaat_tahun'   => $masaManfaatTahun,
                'tahun_perolehan'      => $thnPerolehan,
                'triwulan'             => $a->triwulan ?: 'TW I',
                'sumber_dana'          => $sumberLabel,
                'jumlah_volume'        => (int) ($a->jumlah_volume ?: 1),
                'satuan'               => $a->satuan ?: 'Unit',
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

            if (isset($rekapMap[$kodeAkum])) {
                $rekapMap[$kodeAkum]['jumlah_item'] += 1;
                $rekapMap[$kodeAkum]['nilai_perolehan'] += $nilaiAkhir;
                $rekapMap[$kodeAkum]['akum_awal'] += $akumAwal;
                $rekapMap[$kodeAkum]['beban_tahun_ini'] += $bebanTahunIni;
                $rekapMap[$kodeAkum]['akum_akhir'] += $akumAkhir;
                $rekapMap[$kodeAkum]['nilai_buku'] += $nilaiBuku;
            }

            $totals['nilai_perolehan'] += $nilaiAkhir;
            $totals['saldo_awal'] += $saldoAwal;
            $totals['penambahan'] += $penambahan;
            $totals['pengurangan'] += $pengurangan;
            $totals['akum_awal'] += $akumAwal;
            $totals['beban_tahun_ini'] += $bebanTahunIni;
            $totals['akum_akhir'] += $akumAkhir;
            $totals['nilai_buku'] += $nilaiBuku;
        }

        return view('pages.amortisasi_atb.index', [
            'rows'          => $rows,
            'totals'        => $totals,
            'rekapPerJenis' => array_values($rekapMap),
            'tahunList'     => $tahunList,
            'selectedTahun' => $selectedTahun,
            'calcYear'      => $calcYear,
            'selectedTw'    => $selectedTw,
        ]);
    }

    /**
     * Simpan pengaturan persentase amortisasi tahunan per jenis akun Akumulasi 1.5.5.
     */
    public function updateRates(Request $request)
    {
        $validated = $request->validate([
            'rates'                    => 'required|array|min:1',
            'rates.*.kode_akumulasi'   => 'required|string|max:32',
            'rates.*.persen_tahunan'   => 'required|numeric|min:0|max:100',
        ]);

        AmortisasiAtbSetting::ensureDefaults();

        DB::transaction(function () use ($validated) {
            foreach ($validated['rates'] as $item) {
                AmortisasiAtbSetting::where('kode_akumulasi', $item['kode_akumulasi'])
                    ->update([
                        'persen_tahunan' => round((float) $item['persen_tahunan'], 2),
                    ]);
            }
        });

        return response()->json([
            'success' => true,
            'message' => 'Tarif persentase penyusutan (1.3.7) & amortisasi (1.5.5) berhasil disimpan.',
        ]);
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
