<?php

namespace App\Services;

use App\Models\Astap;
use App\Models\AstapBastTriwulan;
use App\Models\AstapReklas;
use App\Models\PenyusutanAsetSetting;
use Carbon\Carbon;
use RuntimeException;
use Symfony\Component\Process\Process;

class LampiranAtbExportService
{
    /**
     * Bangun file .xlsx Lampiran ATB 7 sheet secara dinamis dari database
     * menggunakan script Python (openpyxl) dan kembalikan path file sementara.
     */
    public function generateXlsxFile(string $tahun = 'all', string $triwulan = 'all'): string
    {
        $isAllYears = ($tahun === 'all' || trim($tahun) === '');
        $yearInt = $isAllYears ? (int) date('Y') : (int) $tahun;
        $yearLabel = $isAllYears ? 'Semua Tahun' : (string) $yearInt;
        $prevYearLabel = (string) ($yearInt - 1);
        $twInt = $this->parseTriwulanInt($triwulan);
        $twShort = $twInt ? ([1 => 'TW.I', 2 => 'TW.II', 3 => 'TW.III', 4 => 'TW.IV'][$twInt] ?? 'TW.II') : 'Tahunan';
        $periodeTitle = $isAllYears
            ? ($twInt ? "SEMUA TAHUN ANGGARAN — TRIWULAN {$this->toRoman($twInt)}" : 'SEMUA TAHUN ANGGARAN')
            : ($twInt ? "TRIWULAN {$this->toRoman($twInt)} TAHUN ANGGARAN {$yearLabel}" : "TAHUN ANGGARAN {$yearLabel}");

        $atbData = $this->fetchAtbItems($yearInt, $twInt, $isAllYears);

        $payload = [
            'isAllYears'    => $isAllYears,
            'yearInt'       => $yearInt,
            'yearLabel'     => $yearLabel,
            'prevYearLabel' => $prevYearLabel,
            'twShort'       => $twShort,
            'periodeTitle'  => $periodeTitle,
            'endDateLabel'  => $this->resolveEndDateLabel($yearInt, $twInt),
            'signDate'      => $this->resolveSignatureDate($yearInt, $twInt),
            'signatories'   => $this->resolveSignatories($yearInt, $twInt),
            'mainItems'     => $atbData['main'],
            'otherItems'    => $atbData['other'],
        ];

        $scriptPath = app_path('Scripts/generate_lampiran_atb.py');
        if (!is_file($scriptPath)) {
            throw new RuntimeException('Script generator Lampiran ATB tidak ditemukan.');
        }

        $tmpDir = storage_path('app/temp');
        if (!is_dir($tmpDir)) {
            @mkdir($tmpDir, 0775, true);
        }
        $outPath = $tmpDir . DIRECTORY_SEPARATOR . 'lampiran_atb_' . uniqid('', true) . '.xlsx';

        $pythonBin = $this->resolvePythonBinary();
        $env = array_merge($_ENV, $_SERVER, [
            'PYTHONPATH'       => 'C:\\Users\\Windows\\AppData\\Roaming\\Python\\Python314\\site-packages',
            'PYTHONIOENCODING' => 'utf-8',
            'PYTHONUTF8'       => '1',
        ]);
        $process = new Process([$pythonBin, $scriptPath, $outPath], null, $env);
        $process->setInput(json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
        $process->setTimeout(60);
        $process->run();

        if (!$process->isSuccessful() || !is_file($outPath)) {
            throw new RuntimeException('Gagal menghasilkan file Excel Lampiran ATB: ' . ($process->getErrorOutput() ?: $process->getOutput()));
        }

        return $outPath;
    }

    public function parseTriwulanInt(?string $triwulan): ?int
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

    private function toRoman(int $n): string
    {
        return [1 => 'I', 2 => 'II', 3 => 'III', 4 => 'IV'][$n] ?? 'II';
    }

    private function resolvePythonBinary(): string
    {
        if (is_file('C:\\Python314\\python.exe')) {
            return 'C:\\Python314\\python.exe';
        }
        foreach (['python', 'python3', 'py'] as $candidate) {
            $check = new Process([$candidate, '-c', 'import openpyxl']);
            $check->setTimeout(5);
            $check->run();
            if ($check->isSuccessful()) {
                return $candidate;
            }
        }
        return 'python';
    }

    private function fetchAtbItems(int $yearInt, ?int $twInt, bool $isAllYears = false): array
    {
        // 1. Ambil transaksi reklasifikasi menuju 1.5.4.01.01.03.030 (Aset Lain-lain Lainnya Tidak Berwujud)
        $reklasToAtbLain = AstapReklas::active()
            ->with(['astap.jenisAstap', 'jenisReklasTujuan'])
            ->get()
            ->filter(function ($rk) {
                $tujuanKode = trim((string) ($rk->tujuan_kode ?: $rk->jenisReklasTujuan?->kode_prefix ?: ''));
                $tujuanNama = strtoupper(trim((string) ($rk->tujuan_nama ?: $rk->jenisReklasTujuan?->jenis ?: '')));
                $tujuanKib = strtoupper(trim((string) ($rk->tujuan_kib ?? '')));
                return str_starts_with($tujuanKode, '1.5.4.01.01.03.030')
                    || (str_contains($tujuanKib, 'ASET LAIN') && str_contains($tujuanNama, 'TIDAK BERWUJUD'));
            })
            ->values();

        // Hitung pengurangan pada ATB asal jika direklas ke 1.5.4.01.01.03.030 pada tahun berjalan
        $reklasOutByAstap = [];
        $other = [];
        foreach ($reklasToAtbLain as $rk) {
            $rkYear = (int) ($rk->tahun ?: $yearInt);
            $rkTw = $rk->triwulan ? (int) $rk->triwulan : null;
            if (!$isAllYears && $rkYear > $yearInt) {
                continue;
            }
            if ($twInt !== null && ($isAllYears || $rkYear === $yearInt) && $rkTw !== null && $rkTw > $twInt) {
                continue;
            }
            $rkVal = (float) ($rk->nilai_reklas ?: 0);
            if ($rkVal <= 0) {
                continue;
            }
            if ($rk->astap_id) {
                $reklasOutByAstap[(int) $rk->astap_id] = ($reklasOutByAstap[(int) $rk->astap_id] ?? 0.0) + $rkVal;
            }

            $parent = $rk->astap;
            $uraianLain = trim((string) ($parent?->nama_barang ?: ($rk->asal_nama ?: 'Aset Lain-lain Tidak Berwujud')));
            if ($isAllYears && $rkYear) {
                $uraianLain .= " (Reklas {$rkYear})";
            }
            $other[] = [
                'id'          => 'rk_' . $rk->id,
                'uraian'      => $uraianLain,
                'kode_108'    => trim((string) ($rk->tujuan_kode ?: '1.5.4.01.01.03.030')),
                'tahun'       => $rkYear,
                'saldo_awal'  => $rkYear < $yearInt ? $rkVal : 0.0,
                'penambahan'  => $rkYear === $yearInt ? $rkVal : 0.0,
                'pengurangan' => 0.0,
                'masih_aktif' => true,
                'sumber_dana' => (string) ($parent?->sumber_dana ?: 'belanja_modal'),
            ];
        }

        // 2. Ambil seluruh ATB (1.5.3) aktif atau dihapus resmi via SK Penghapusan (abaikan hapus salah input)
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

        $settings = PenyusutanAsetSetting::ensureDefaults()->keyBy('kode_akumulasi');
        $main = [];

        foreach ($allAtbs as $a) {
            $thnPerolehan = (int) ($a->tahun_perolehan ?: $yearInt);
            if (!$isAllYears && $thnPerolehan > $yearInt) {
                continue;
            }
            if ($twInt !== null && ($isAllYears || $thnPerolehan === $yearInt)) {
                $itemTw = $this->parseTriwulanInt($a->triwulan);
                if ($itemTw !== null && $itemTw > $twInt) {
                    continue;
                }
            }

            $val = (float) ($a->total_realisasi ?: ($a->jumlah_anggaran ?: 0));
            $isDeletedInYear = (int) $a->is_deleted === 1;
            $deletedYear = $a->deleted_at ? (int) Carbon::parse($a->deleted_at)->year : null;

            if (!$isAllYears && $isDeletedInYear && $deletedYear !== null && $deletedYear < $yearInt) {
                continue;
            }

            $reklasOutVal = (float) ($reklasOutByAstap[(int) $a->id] ?? 0.0);
            $valAsal = $val + $reklasOutVal;
            $saldoAwal = $thnPerolehan < $yearInt ? $valAsal : 0.0;
            $penambahan = $thnPerolehan === $yearInt ? $valAsal : 0.0;
            $pengurangan = (($isDeletedInYear && ($deletedYear === null || $deletedYear === $yearInt)) ? $val : 0.0) + $reklasOutVal;

            $kode = trim((string) ($a->kode_108 ?: ($a->jenisAstap?->sub_sub_rincian_objek ?: '1.5.3.01.01.01.001')));
            $kodeAkum = PenyusutanAsetSetting::resolveKodeAkumulasi($kode, 'ATB');
            $ratePercent = max(0.0, min(100.0, (float) ($settings->get($kodeAkum)?->persen_tahunan ?? 5.0)));
            $rateRatio = $ratePercent / 100.0;

            $uraian = trim((string) ($a->nama_barang ?: 'Aset Tidak Berwujud'));
            if ($isAllYears && $a->tahun_perolehan) {
                $uraian .= " (T.A. {$a->tahun_perolehan})";
            }

            $ageYears = max(0, $yearInt - $thnPerolehan);
            $nilaiAkhir = max(0.0, $saldoAwal + $penambahan - $pengurangan);
            $akumPrev = ($rateRatio > 0 && $ageYears > 0)
                ? round(($saldoAwal + $penambahan) * min(1.0, $ageYears * $rateRatio), 2)
                : 0.0;
            $masihAktif = !$isDeletedInYear && $rateRatio > 0 && $nilaiAkhir > 0 && $akumPrev < $nilaiAkhir;

            $entry = [
                'id'           => $a->id,
                'uraian'       => $uraian,
                'kode_108'     => $kode,
                'tahun'        => $thnPerolehan,
                'saldo_awal'   => $saldoAwal,
                'penambahan'   => $penambahan,
                'pengurangan'  => $pengurangan,
                'rate_percent' => $ratePercent,
                'masih_aktif'  => $masihAktif,
                'sumber_dana'  => (string) ($a->sumber_dana ?: 'belanja_modal'),
            ];

            $main[] = $entry;
        }

        return ['main' => $main, 'other' => $other];
    }

    private function resolveEndDateLabel(int $yearInt, ?int $twInt): string
    {
        return match ($twInt) {
            1 => "31 MARET {$yearInt}",
            2 => "30 JUNI {$yearInt}",
            3 => "30 SEPTEMBER {$yearInt}",
            default => "31 DESEMBER {$yearInt}",
        };
    }

    private function resolveSignatureDate(int $yearInt, ?int $twInt): string
    {
        return match ($twInt) {
            1 => "Bondowoso, 31 Maret {$yearInt}",
            2 => "Bondowoso, 30 Juni {$yearInt}",
            3 => "Bondowoso, 30 September {$yearInt}",
            default => "Bondowoso, 31 Desember {$yearInt}",
        };
    }

    private function resolveSignatories(int $yearInt, ?int $twInt): array
    {
        $bast = AstapBastTriwulan::where('tahun', $yearInt)
            ->when($twInt !== null, fn($q) => $q->where('triwulan', $twInt))
            ->latest('id')
            ->first();

        return [
            'direktur_nama'    => $bast?->direktur_nama ?: 'dr. YUSPRIANSYAH, Sp.B',
            'direktur_pangkat' => 'Pembina Utama Muda',
            'direktur_nip'     => $bast?->direktur_nip ?: '19700101 200003 1 001',
            'pengurus_nama'    => $bast?->ppk_nama ?: 'BUDI HARTONO, S.Sos',
            'pengurus_nip'     => $bast?->ppk_nip ?: '19760229 200801 1 010',
        ];
    }
}
