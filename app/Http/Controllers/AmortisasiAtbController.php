<?php

namespace App\Http\Controllers;

use App\Models\Astap;
use Carbon\Carbon;
use Illuminate\Http\Request;

class AmortisasiAtbController extends Controller
{
    private const MASA_MANFAAT_TAHUN = 5;

    /**
     * Tampilkan halaman Audit & Perhitungan Amortisasi Aset Tidak Berwujud (ATB / 1.5.3).
     */
    public function index(Request $request)
    {
        $tahunParam = (string) $request->query('tahun', (string) date('Y'));
        $isAllYears = ($tahunParam === 'all' || trim($tahunParam) === '');
        $selectedTahun = $isAllYears ? 'all' : (int) $tahunParam;
        $calcYear = $isAllYears ? (int) date('Y') : (int) $tahunParam;
        $selectedTw = $this->normalizeTriwulan((string) $request->query('triwulan', 'all'));
        $twInt = $selectedTw === 'all' ? null : (int) $selectedTw;

        $allAtbs = Astap::with(['jenisAstap', 'registers'])
            ->where(function ($q) {
                $q->where('is_deleted', 0)
                  ->orWhere(function ($q2) {
                      $q2->where('is_deleted', 1)->where('tipe_hapus', 'sk_penghapusan');
                  });
            })
            ->get()
            ->filter(function ($a) {
                $cat = strtoupper((string) ($a->category ?? ''));
                $kode = trim((string) ($a->kode_108 ?? ''));
                return $cat === 'ATB' || str_starts_with($kode, '1.5.3');
            })
            ->values();

        // Daftar tahun yang tersedia untuk dropdown filter
        $tahunList = $allAtbs->pluck('tahun_perolehan')
            ->filter(fn($y) => is_numeric($y) && (int) $y > 1900)
            ->map(fn($y) => (int) $y)
            ->push((int) date('Y'))
            ->unique()
            ->sortDesc()
            ->values()
            ->all();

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

        foreach ($allAtbs as $a) {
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

            $saldoAwal = $thnPerolehan < $calcYear ? $val : 0.0;
            $penambahan = $thnPerolehan === $calcYear ? $val : 0.0;
            $pengurangan = ($isDeleted && ($deletedYear === null || $deletedYear === $calcYear)) ? $val : 0.0;
            $nilaiAkhir = max(0.0, $saldoAwal + $penambahan - $pengurangan);

            $umurBerjalan = max(0, $calcYear - $thnPerolehan);
            $masihAktif = !$isDeleted && $umurBerjalan < self::MASA_MANFAAT_TAHUN;

            // Akumulasi s.d. akhir tahun sebelumnya (garis lurus 5 tahun)
            $akumAwal = $umurBerjalan > 0
                ? round($val * min(1.0, $umurBerjalan / self::MASA_MANFAAT_TAHUN), 2)
                : 0.0;

            // Beban amortisasi tahun berjalan
            $bebanTahunIni = $masihAktif ? round($nilaiAkhir / self::MASA_MANFAAT_TAHUN, 2) : 0.0;
            $akumAkhir = min($nilaiAkhir, $akumAwal + $bebanTahunIni);
            if ($isDeleted) {
                $akumAkhir = 0.0;
            }
            $nilaiBuku = max(0.0, $nilaiAkhir - $akumAkhir);

            $tahunKe = min(self::MASA_MANFAAT_TAHUN, $umurBerjalan + 1);
            $sisaTahun = $isDeleted ? 0 : max(0, self::MASA_MANFAAT_TAHUN - $tahunKe);
            $persenTeramortisasi = $nilaiAkhir > 0
                ? min(100, (int) round(($akumAkhir / $nilaiAkhir) * 100))
                : ($isDeleted ? 0 : 100);

            $statusKey = $isDeleted ? 'deleted' : ($masihAktif ? 'aktif' : 'habis');

            // Jadwal amortisasi 5 tahun untuk modal detail
            $jadwal = [];
            $akumSim = 0.0;
            $bebanTahunan = $val > 0 ? round($val / self::MASA_MANFAAT_TAHUN, 2) : 0.0;
            for ($k = 1; $k <= self::MASA_MANFAAT_TAHUN; $k++) {
                $thnJadwal = $thnPerolehan + ($k - 1);
                $bebanK = ($k === self::MASA_MANFAAT_TAHUN) ? max(0.0, $val - $akumSim) : $bebanTahunan;
                $akumSim += $bebanK;
                $jadwal[] = [
                    'tahun_ke'   => $k,
                    'tahun'      => $thnJadwal,
                    'beban'      => $bebanK,
                    'akumulasi'  => $akumSim,
                    'nilai_buku' => max(0.0, $val - $akumSim),
                    'is_current' => ($thnJadwal === $calcYear),
                ];
            }

            $kode108 = trim((string) ($a->kode_108 ?: ($a->jenisAstap?->sub_sub_rincian_objek ?: '1.5.3.01.01.01.001')));
            $sumberLabel = match ($a->sumber_dana) {
                'hibah'            => 'Hibah',
                'mutasi_eksternal',
                'pelimpahan_skpd'  => 'Mutasi Masuk',
                'belanja_barang'   => 'Belanja Barang',
                default            => 'Belanja Modal',
            };

            $rows[] = [
                'id'                   => $a->id,
                'nama_barang'          => $a->nama_barang ?: 'Aset Tidak Berwujud',
                'kode_108'             => $kode108,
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
            'tahunList'     => $tahunList,
            'selectedTahun' => $selectedTahun,
            'calcYear'      => $calcYear,
            'selectedTw'    => $selectedTw,
            'masaManfaat'   => self::MASA_MANFAAT_TAHUN,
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
