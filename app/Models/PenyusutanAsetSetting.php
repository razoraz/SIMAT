<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class PenyusutanAsetSetting extends Model
{
    protected $table = 'amortisasi_atb_settings';

    protected $fillable = [
        'kode_akumulasi',
        'kode_aset_prefix',
        'nama_jenis',
        'persen_tahunan',
    ];

    protected $casts = [
        'persen_tahunan' => 'float',
    ];

    /**
     * Fallback & definisi statis:
     * - KIB E (1.3.5.01..07) hanya memiliki 1 baris 1.3.7.04 di master jenis_astaps, sehingga fallback 1.3.7.04.01..07 tetap disediakan.
     * - ATB (1.5.5) 8 jenis akun.
     * - Aset Lainnya (1.5.6) 7 jenis akun (Kemitraan & Aset Lain-lain).
     */
    public const DEFAULT_DEFINITIONS = [
        // Fallback KIB E - Aset Tetap Lainnya (1.3.5.01 - 1.3.5.07)
        '1.3.7.04.01' => ['kode_aset_prefix' => '1.3.5.01', 'nama_jenis' => 'Akumulasi Penyusutan Bahan Perpustakaan', 'persen_tahunan' => 20.0],
        '1.3.7.04.02' => ['kode_aset_prefix' => '1.3.5.02', 'nama_jenis' => 'Akumulasi Penyusutan Barang Bercorak Kesenian/Kebudayaan/Olahraga', 'persen_tahunan' => 20.0],
        '1.3.7.04.03' => ['kode_aset_prefix' => '1.3.5.03', 'nama_jenis' => 'Akumulasi Penyusutan Hewan', 'persen_tahunan' => 20.0],
        '1.3.7.04.04' => ['kode_aset_prefix' => '1.3.5.04', 'nama_jenis' => 'Akumulasi Penyusutan Biota Perairan', 'persen_tahunan' => 20.0],
        '1.3.7.04.05' => ['kode_aset_prefix' => '1.3.5.05', 'nama_jenis' => 'Akumulasi Penyusutan Tanaman', 'persen_tahunan' => 20.0],
        '1.3.7.04.06' => ['kode_aset_prefix' => '1.3.5.06', 'nama_jenis' => 'Akumulasi Penyusutan Barang Koleksi Non Budaya', 'persen_tahunan' => 20.0],
        '1.3.7.04.07' => ['kode_aset_prefix' => '1.3.5.07', 'nama_jenis' => 'Akumulasi Penyusutan Aset Tetap dalam Renovasi', 'persen_tahunan' => 20.0],

        // B. AKUMULASI AMORTISASI ATB (1.5.5.01.01.01.001 - 008)
        '1.5.5.01.01.01.001' => ['kode_aset_prefix' => '1.5.3.01.01.01', 'nama_jenis' => 'Akumulasi Amortisasi Goodwill', 'persen_tahunan' => 5.0],
        '1.5.5.01.01.01.002' => ['kode_aset_prefix' => '1.5.3.01.01.02', 'nama_jenis' => 'Akumulasi Amortisasi Lisensi dan Frenchise', 'persen_tahunan' => 5.0],
        '1.5.5.01.01.01.003' => ['kode_aset_prefix' => '1.5.3.01.01.03', 'nama_jenis' => 'Akumulasi Amortisasi Hak Cipta', 'persen_tahunan' => 5.0],
        '1.5.5.01.01.01.004' => ['kode_aset_prefix' => '1.5.3.01.01.04', 'nama_jenis' => 'Akumulasi Amortisasi Hak Paten', 'persen_tahunan' => 5.0],
        '1.5.5.01.01.01.005' => ['kode_aset_prefix' => '1.5.3.01.01.05', 'nama_jenis' => 'Akumulasi Amortisasi Software', 'persen_tahunan' => 5.0],
        '1.5.5.01.01.01.006' => ['kode_aset_prefix' => '1.5.3.01.01.06', 'nama_jenis' => 'Akumulasi Amortisasi Kajian', 'persen_tahunan' => 5.0],
        '1.5.5.01.01.01.007' => ['kode_aset_prefix' => '1.5.3.01.01.07', 'nama_jenis' => 'Akumulasi Amortisasi Yang Mempunyai Nilai Sejarah/Budaya', 'persen_tahunan' => 5.0],
        '1.5.5.01.01.01.008' => ['kode_aset_prefix' => '1.5.3.01.01.08', 'nama_jenis' => 'Akumulasi Amortisasi Aset Tak Berwujud Lainnya', 'persen_tahunan' => 5.0],

        // C. AKUMULASI PENYUSUTAN ASET LAINNYA (1.5.6.01.01)
        '1.5.6.01.01.01.001' => ['kode_aset_prefix' => '1.5.2.01.01.01', 'nama_jenis' => 'Akumulasi Penyusutan Sewa', 'persen_tahunan' => 5.0],
        '1.5.6.01.01.01.002' => ['kode_aset_prefix' => '1.5.2.01.01.02', 'nama_jenis' => 'Akumulasi Penyusutan Kerja Sama Pemanfaatan', 'persen_tahunan' => 5.0],
        '1.5.6.01.01.01.003' => ['kode_aset_prefix' => '1.5.2.01.01.03', 'nama_jenis' => 'Akumulasi Penyusutan Bangun Serah Guna (BSG)', 'persen_tahunan' => 5.0],
        '1.5.6.01.01.01.004' => ['kode_aset_prefix' => '1.5.2.01.01.04', 'nama_jenis' => 'Akumulasi Penyusutan Kerja Sama Penyediaan Infrastruktur', 'persen_tahunan' => 5.0],
        '1.5.6.01.01.02.001' => ['kode_aset_prefix' => '1.5.4.01.01.01', 'nama_jenis' => 'Akumulasi Penyusutan Aset Rusak Berat/Usang', 'persen_tahunan' => 0.0],
        '1.5.6.01.01.02.002' => ['kode_aset_prefix' => '1.5.4.01.01.02', 'nama_jenis' => 'Akumulasi Penyusutan Aset Tetap Tidak Digunakan Operasional', 'persen_tahunan' => 0.0],
        '1.5.6.01.01.02.003' => ['kode_aset_prefix' => '1.5.4.01.01.03', 'nama_jenis' => 'Akumulasi Penyusutan Aset Lain-lain Lainnya', 'persen_tahunan' => 0.0],
    ];

    /**
     * Sinkronkan seluruh sub-sub rincian 1.3.7 (710 akun dari jenis_astaps) + fallback KIB E + 1.5.5 + 1.5.6.
     */
    public static function ensureDefaults()
    {
        // Hapus baris ringkas 4-segmen atau 5-segmen lama (1.3.7.01..03.xx) agar digantikan 710 sub-sub rincian 7-segmen
        static::where('kode_akumulasi', 'like', '1.3.7.01.%')
            ->whereRaw("length(kode_akumulasi) <= 11")
            ->delete();
        static::where('kode_akumulasi', 'like', '1.3.7.02.%')
            ->whereRaw("length(kode_akumulasi) <= 11")
            ->delete();
        static::where('kode_akumulasi', 'like', '1.3.7.03.%')
            ->whereRaw("length(kode_akumulasi) <= 11")
            ->delete();
        static::whereIn('kode_akumulasi', ['1.3.7.01', '1.3.7.02', '1.3.7.03', '1.3.7.04', '1.3.7.04.01.01.001'])->delete();

        $existingKodes = static::pluck('kode_akumulasi')->flip();
        $now = now()->toDateTimeString();
        $toInsert = [];

        // 1. Ambil sub-sub rincian 1.3.7 dari master jenis_astaps (kecuali 1.3.7.04.01.01.001 yang digantikan 1.3.7.04.01..07)
        $master137 = JenisAstap::where('sub_sub_rincian_objek', 'like', '1.3.7.%')
            ->where('sub_sub_rincian_objek', '!=', '1.3.7.04.01.01.001')
            ->orderBy('sub_sub_rincian_objek')
            ->get(['sub_sub_rincian_objek', 'uraian_sub_sub_rincian']);

        foreach ($master137 as $row) {
            $kodeAkum = trim((string) $row->sub_sub_rincian_objek);
            if ($kodeAkum === '' || $existingKodes->has($kodeAkum)) {
                continue;
            }
            $existingKodes->put($kodeAkum, true);
            $toInsert[] = [
                'kode_akumulasi'   => $kodeAkum,
                'kode_aset_prefix' => self::deriveSubRincianAsetPrefix($kodeAkum),
                'nama_jenis'       => trim((string) ($row->uraian_sub_sub_rincian ?: 'Akumulasi Penyusutan')),
                'persen_tahunan'   => self::defaultRateFor137($kodeAkum),
                'created_at'       => $now,
                'updated_at'       => $now,
            ];
        }

        // 2. Tambahkan definisi statis (fallback KIB E, 1.5.5 ATB, 1.5.6 Aset Lainnya)
        foreach (self::DEFAULT_DEFINITIONS as $kode => $def) {
            if ($existingKodes->has($kode)) {
                continue;
            }
            $existingKodes->put($kode, true);
            $toInsert[] = [
                'kode_akumulasi'   => $kode,
                'kode_aset_prefix' => $def['kode_aset_prefix'],
                'nama_jenis'       => $def['nama_jenis'],
                'persen_tahunan'   => $def['persen_tahunan'],
                'created_at'       => $now,
                'updated_at'       => $now,
            ];
        }

        if (!empty($toInsert)) {
            foreach (array_chunk($toInsert, 100) as $chunk) {
                DB::table('amortisasi_atb_settings')->insert($chunk);
            }
        }

        return static::orderBy('kode_akumulasi')->get();
    }

    /**
     * Ubah kode akun akumulasi 1.3.7 (7 segmen, misal 1.3.7.01.09.04.008)
     * menjadi pasangan kode sub-rincian aset tetap (6 segmen, misal 1.3.2.09.04.08).
     */
    public static function deriveSubRincianAsetPrefix(string $kode137): string
    {
        $parts = explode('.', trim($kode137));
        if (count($parts) < 7) {
            return $kode137;
        }
        $asetObj = match ($parts[3]) {
            '01' => '1.3.2',
            '02' => '1.3.3',
            '03' => '1.3.4',
            '04' => '1.3.5',
            default => '1.3.2',
        };
        $seg6 = ctype_digit($parts[6]) ? str_pad((string) ((int) $parts[6]), 2, '0', STR_PAD_LEFT) : $parts[6];
        return "{$asetObj}.{$parts[4]}.{$parts[5]}.{$seg6}";
    }

    public static function defaultRateFor137(string $kodeAkum): float
    {
        if (str_starts_with($kodeAkum, '1.3.7.02')) {
            return 2.0;
        }
        if (str_starts_with($kodeAkum, '1.3.7.03')) {
            return 5.0;
        }
        return 20.0;
    }

    /**
     * Apakah aset termasuk Aset Tetap yang disusutkan (KIB B-E / 1.3.2-1.3.5),
     * mengecualikan KIB A (Tanah), KIB F (KDP), dan EXTRACOM.
     */
    public static function isDepreciableFixedAsset(?string $kode108, ?string $category): bool
    {
        $cat = strtoupper(trim((string) $category));
        $clean = trim((string) $kode108);

        if ($cat === 'EXTRACOM' || $cat === 'ATB' || str_starts_with($clean, '1.3.1') || str_starts_with($clean, '1.3.6')) {
            return false;
        }

        if (in_array($cat, ['KIB B', 'KIB C', 'KIB D', 'KIB E'], true)) {
            return true;
        }

        foreach (['1.3.2', '1.3.3', '1.3.4', '1.3.5'] as $prefix) {
            if ($clean !== '' && str_starts_with($clean, $prefix)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Apakah aset termasuk Aset Tidak Berwujud (ATB / 1.5.3).
     */
    public static function isAtb(?string $kode108, ?string $category): bool
    {
        $cat = strtoupper(trim((string) $category));
        $clean = trim((string) $kode108);
        return $cat === 'ATB' || ($clean !== '' && str_starts_with($clean, '1.5.3'));
    }

    /**
     * Petakan kode aset (1.3.2-1.3.5 / 1.5.3 / 1.5.2 / 1.5.4) ke kode akun Akumulasi pasangan.
     * Bila $settingsMap diberikan, otomatis mencocokkan sub-rincian aset tetap (6 segmen) ke 710 sub-sub rincian 1.3.7 (7 segmen).
     */
    public static function resolveKodeAkumulasi(?string $kode108, ?string $category = null, $settingsMap = null): string
    {
        $clean = trim((string) $kode108);
        $cat = strtoupper(trim((string) $category));

        // 1. Cek langsung sub-sub rincian 1.3.7 (7 segmen) pasangan sub-rincian aset tetap (6 segmen)
        if ($clean !== '' && preg_match('/^1\.3\.[2-5]\./', $clean)) {
            $candidate = self::formatDetailAkumCode($clean, '1.3.7');
            if ($settingsMap && $settingsMap->has($candidate)) {
                return $candidate;
            }
            // Fallback ke KIB E 1.3.7.04.01..07 jika ada
            $parts = explode('.', $clean);
            if (count($parts) >= 4 && $parts[2] === '5') {
                $kibECand = '1.3.7.04.' . str_pad($parts[3], 2, '0', STR_PAD_LEFT);
                if (!$settingsMap || $settingsMap->has($kibECand)) {
                    return $kibECand;
                }
            }
        }

        foreach (self::DEFAULT_DEFINITIONS as $kodeAkum => $def) {
            if ($kodeAkum === '1.5.5.01.01.01.008') {
                continue;
            }
            if ($clean !== '' && str_starts_with($clean, $def['kode_aset_prefix'])) {
                return $kodeAkum;
            }
        }

        if (str_starts_with($clean, '1.3.2') || $cat === 'KIB B') {
            return '1.3.7.01.01.01.001';
        }
        if (str_starts_with($clean, '1.3.3') || $cat === 'KIB C') {
            return '1.3.7.02.01.01.001';
        }
        if (str_starts_with($clean, '1.3.4') || $cat === 'KIB D') {
            return '1.3.7.03.01.01.001';
        }
        if (str_starts_with($clean, '1.3.5') || $cat === 'KIB E') {
            return '1.3.7.04.01';
        }
        if (str_starts_with($clean, '1.5.2') || $cat === 'KEMITRAAN') {
            return '1.5.6.01.01.01.001';
        }
        if (str_starts_with($clean, '1.5.4') || $cat === 'ASET LAIN-LAIN') {
            return '1.5.6.01.01.02.003';
        }

        return '1.5.5.01.01.01.008';
    }

    /**
     * Apakah aset termasuk Kemitraan (1.5.2).
     */
    public static function isKemitraan(?string $kode108, ?string $category): bool
    {
        $cat = strtoupper(trim((string) $category));
        $clean = trim((string) $kode108);
        return $cat === 'KEMITRAAN' || ($clean !== '' && str_starts_with($clean, '1.5.2'));
    }

    /**
     * Apakah aset termasuk Aset Lain-lain (1.5.4).
     */
    public static function isAsetLain(?string $kode108, ?string $category): bool
    {
        $cat = strtoupper(trim((string) $category));
        $clean = trim((string) $kode108);
        return $cat === 'ASET LAIN-LAIN' || ($clean !== '' && str_starts_with($clean, '1.5.4'));
    }

    /**
     * Petakan skema kemitraan ke kode akun Akumulasi 1.5.6.01.01.01.001..004.
     */
    public static function resolveKemitraanKodeAkum(?string $skema): string
    {
        $norm = strtoupper(trim((string) $skema));
        if (str_contains($norm, 'INFRASTRUKTUR') || str_contains($norm, 'KSPI')) {
            return '1.5.6.01.01.01.004';
        }
        if (str_contains($norm, 'BSG') || str_contains($norm, 'BGS') || str_contains($norm, 'BANGUN')) {
            return '1.5.6.01.01.01.003';
        }
        if (str_contains($norm, 'KSP') || str_contains($norm, 'KERJA SAMA PEMANFAATAN') || str_contains($norm, 'KERJASAMA')) {
            return '1.5.6.01.01.01.002';
        }
        return '1.5.6.01.01.01.001';
    }

    /**
     * Bentuk kode akun akumulasi resmi 7 segmen Permendagri 108 (tanpa mengubah kode_108 / NIBAR aset).
     * Contoh: 1.3.2.09.04.08.001 -> 1.3.7.01.09.04.008
     */
    public static function formatDetailAkumCode(string $kode108, string $groupCode): string
    {
        $clean = trim($kode108);
        if ($clean === '') {
            return $groupCode;
        }

        if (str_starts_with($groupCode, '1.3.7')) {
            $parts = explode('.', $clean);
            if (count($parts) >= 6 && $parts[0] === '1' && $parts[1] === '3') {
                $objAkum = match ($parts[2]) {
                    '2' => '1.3.7.01',
                    '3' => '1.3.7.02',
                    '4' => '1.3.7.03',
                    '5' => '1.3.7.04',
                    default => substr($groupCode, 0, 8),
                };
                $seg7 = str_pad($parts[5], 3, '0', STR_PAD_LEFT);
                return "{$objAkum}.{$parts[3]}.{$parts[4]}.{$seg7}";
            }
            return $groupCode;
        }

        if (str_starts_with($clean, '1.5.3')) {
            return '1.5.5' . substr($clean, strlen('1.5.3'));
        }

        if (str_starts_with($clean, '1.5.2') || str_starts_with($clean, '1.5.4')) {
            return '1.5.6' . substr($clean, strlen('1.5.2'));
        }

        return $groupCode;
    }

    /**
     * Kelompok besar akun akumulasi ('tetap' = 1.3.7, 'atb' = 1.5.5, 'kemitraan' = 1.5.6.01.01.01, 'aset_lain' = 1.5.6.01.01.02).
     */
    public static function getGroupKind(string $kodeAkum): string
    {
        if (str_starts_with($kodeAkum, '1.3.7')) {
            return 'tetap';
        }
        if (str_starts_with($kodeAkum, '1.5.6.01.01.01')) {
            return 'kemitraan';
        }
        if (str_starts_with($kodeAkum, '1.5.6.01.01.02')) {
            return 'aset_lain';
        }
        return 'atb';
    }

    /**
     * Kode KIB / sub-kelompok ringkas ('1.3.7.01'..'1.3.7.04', '1.5.5', atau '1.5.6').
     */
    public static function getKibGroupCode(string $kodeAkum): string
    {
        if (str_starts_with($kodeAkum, '1.3.7.01')) {
            return '1.3.7.01';
        }
        if (str_starts_with($kodeAkum, '1.3.7.02')) {
            return '1.3.7.02';
        }
        if (str_starts_with($kodeAkum, '1.3.7.03')) {
            return '1.3.7.03';
        }
        if (str_starts_with($kodeAkum, '1.3.7.04')) {
            return '1.3.7.04';
        }
        if (str_starts_with($kodeAkum, '1.5.6')) {
            return '1.5.6';
        }
        return '1.5.5';
    }
}
