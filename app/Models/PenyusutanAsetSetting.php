<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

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

    public const DEFAULT_DEFINITIONS = [
        // =====================================================
        // A. AKUMULASI PENYUSUTAN ASET TETAP (1.3.7.01 - 1.3.7.04)
        // =====================================================
        // KIB B - Peralatan & Mesin (1.3.2.01 - 1.3.2.19 -> 1.3.7.01.01 - 1.3.7.01.19)
        '1.3.7.01.01' => ['kode_aset_prefix' => '1.3.2.01', 'nama_jenis' => 'Akumulasi Penyusutan Alat Besar', 'persen_tahunan' => 20.0],
        '1.3.7.01.02' => ['kode_aset_prefix' => '1.3.2.02', 'nama_jenis' => 'Akumulasi Penyusutan Alat Angkutan', 'persen_tahunan' => 20.0],
        '1.3.7.01.03' => ['kode_aset_prefix' => '1.3.2.03', 'nama_jenis' => 'Akumulasi Penyusutan Alat Bengkel & Alat Ukur', 'persen_tahunan' => 20.0],
        '1.3.7.01.04' => ['kode_aset_prefix' => '1.3.2.04', 'nama_jenis' => 'Akumulasi Penyusutan Alat Pertanian', 'persen_tahunan' => 20.0],
        '1.3.7.01.05' => ['kode_aset_prefix' => '1.3.2.05', 'nama_jenis' => 'Akumulasi Penyusutan Alat Kantor & Rumah Tangga', 'persen_tahunan' => 20.0],
        '1.3.7.01.06' => ['kode_aset_prefix' => '1.3.2.06', 'nama_jenis' => 'Akumulasi Penyusutan Alat Studio, Komunikasi & Pemancar', 'persen_tahunan' => 20.0],
        '1.3.7.01.07' => ['kode_aset_prefix' => '1.3.2.07', 'nama_jenis' => 'Akumulasi Penyusutan Alat Kedokteran & Kesehatan', 'persen_tahunan' => 20.0],
        '1.3.7.01.08' => ['kode_aset_prefix' => '1.3.2.08', 'nama_jenis' => 'Akumulasi Penyusutan Alat Laboratorium', 'persen_tahunan' => 20.0],
        '1.3.7.01.09' => ['kode_aset_prefix' => '1.3.2.09', 'nama_jenis' => 'Akumulasi Penyusutan Alat Persenjataan', 'persen_tahunan' => 20.0],
        '1.3.7.01.10' => ['kode_aset_prefix' => '1.3.2.10', 'nama_jenis' => 'Akumulasi Penyusutan Komputer', 'persen_tahunan' => 20.0],
        '1.3.7.01.11' => ['kode_aset_prefix' => '1.3.2.11', 'nama_jenis' => 'Akumulasi Penyusutan Alat Eksplorasi', 'persen_tahunan' => 20.0],
        '1.3.7.01.12' => ['kode_aset_prefix' => '1.3.2.12', 'nama_jenis' => 'Akumulasi Penyusutan Alat Pengeboran', 'persen_tahunan' => 20.0],
        '1.3.7.01.13' => ['kode_aset_prefix' => '1.3.2.13', 'nama_jenis' => 'Akumulasi Penyusutan Alat Produksi, Pengolahan & Pemurnian', 'persen_tahunan' => 20.0],
        '1.3.7.01.14' => ['kode_aset_prefix' => '1.3.2.14', 'nama_jenis' => 'Akumulasi Penyusutan Alat Bantu Eksplorasi', 'persen_tahunan' => 20.0],
        '1.3.7.01.15' => ['kode_aset_prefix' => '1.3.2.15', 'nama_jenis' => 'Akumulasi Penyusutan Alat Keselamatan Kerja', 'persen_tahunan' => 20.0],
        '1.3.7.01.16' => ['kode_aset_prefix' => '1.3.2.16', 'nama_jenis' => 'Akumulasi Penyusutan Alat Peraga', 'persen_tahunan' => 20.0],
        '1.3.7.01.17' => ['kode_aset_prefix' => '1.3.2.17', 'nama_jenis' => 'Akumulasi Penyusutan Peralatan Proses/Produksi', 'persen_tahunan' => 20.0],
        '1.3.7.01.18' => ['kode_aset_prefix' => '1.3.2.18', 'nama_jenis' => 'Akumulasi Penyusutan Rambu-Rambu', 'persen_tahunan' => 20.0],
        '1.3.7.01.19' => ['kode_aset_prefix' => '1.3.2.19', 'nama_jenis' => 'Akumulasi Penyusutan Peralatan Olah Raga', 'persen_tahunan' => 20.0],

        // KIB C - Gedung & Bangunan (1.3.3.01 - 1.3.3.04 -> 1.3.7.02.01 - 1.3.7.02.04)
        '1.3.7.02.01' => ['kode_aset_prefix' => '1.3.3.01', 'nama_jenis' => 'Akumulasi Penyusutan Bangunan Gedung', 'persen_tahunan' => 2.0],
        '1.3.7.02.02' => ['kode_aset_prefix' => '1.3.3.02', 'nama_jenis' => 'Akumulasi Penyusutan Monumen', 'persen_tahunan' => 2.0],
        '1.3.7.02.03' => ['kode_aset_prefix' => '1.3.3.03', 'nama_jenis' => 'Akumulasi Penyusutan Bangunan Menara', 'persen_tahunan' => 2.0],
        '1.3.7.02.04' => ['kode_aset_prefix' => '1.3.3.04', 'nama_jenis' => 'Akumulasi Penyusutan Tugu Titik Kontrol/Pasti', 'persen_tahunan' => 2.0],

        // KIB D - Jalan, Irigasi & Jaringan (1.3.4.01 - 1.3.4.04 -> 1.3.7.03.01 - 1.3.7.03.04)
        '1.3.7.03.01' => ['kode_aset_prefix' => '1.3.4.01', 'nama_jenis' => 'Akumulasi Penyusutan Jalan & Jembatan', 'persen_tahunan' => 5.0],
        '1.3.7.03.02' => ['kode_aset_prefix' => '1.3.4.02', 'nama_jenis' => 'Akumulasi Penyusutan Bangunan Air', 'persen_tahunan' => 5.0],
        '1.3.7.03.03' => ['kode_aset_prefix' => '1.3.4.03', 'nama_jenis' => 'Akumulasi Penyusutan Instalasi', 'persen_tahunan' => 5.0],
        '1.3.7.03.04' => ['kode_aset_prefix' => '1.3.4.04', 'nama_jenis' => 'Akumulasi Penyusutan Jaringan', 'persen_tahunan' => 5.0],

        // KIB E - Aset Tetap Lainnya (1.3.5.01 - 1.3.5.07 -> 1.3.7.04.01 - 1.3.7.04.07)
        '1.3.7.04.01' => ['kode_aset_prefix' => '1.3.5.01', 'nama_jenis' => 'Akumulasi Penyusutan Bahan Perpustakaan', 'persen_tahunan' => 20.0],
        '1.3.7.04.02' => ['kode_aset_prefix' => '1.3.5.02', 'nama_jenis' => 'Akumulasi Penyusutan Barang Bercorak Kesenian/Kebudayaan/Olahraga', 'persen_tahunan' => 20.0],
        '1.3.7.04.03' => ['kode_aset_prefix' => '1.3.5.03', 'nama_jenis' => 'Akumulasi Penyusutan Hewan', 'persen_tahunan' => 20.0],
        '1.3.7.04.04' => ['kode_aset_prefix' => '1.3.5.04', 'nama_jenis' => 'Akumulasi Penyusutan Biota Perairan', 'persen_tahunan' => 20.0],
        '1.3.7.04.05' => ['kode_aset_prefix' => '1.3.5.05', 'nama_jenis' => 'Akumulasi Penyusutan Tanaman', 'persen_tahunan' => 20.0],
        '1.3.7.04.06' => ['kode_aset_prefix' => '1.3.5.06', 'nama_jenis' => 'Akumulasi Penyusutan Barang Koleksi Non Budaya', 'persen_tahunan' => 20.0],
        '1.3.7.04.07' => ['kode_aset_prefix' => '1.3.5.07', 'nama_jenis' => 'Akumulasi Penyusutan Aset Tetap dalam Renovasi', 'persen_tahunan' => 20.0],

        // =====================================================
        // B. AKUMULASI AMORTISASI ATB (1.5.5.01.01.01.001 - 008)
        // =====================================================
        '1.5.5.01.01.01.001' => ['kode_aset_prefix' => '1.5.3.01.01.01', 'nama_jenis' => 'Akumulasi Amortisasi Goodwill', 'persen_tahunan' => 5.0],
        '1.5.5.01.01.01.002' => ['kode_aset_prefix' => '1.5.3.01.01.02', 'nama_jenis' => 'Akumulasi Amortisasi Lisensi dan Frenchise', 'persen_tahunan' => 5.0],
        '1.5.5.01.01.01.003' => ['kode_aset_prefix' => '1.5.3.01.01.03', 'nama_jenis' => 'Akumulasi Amortisasi Hak Cipta', 'persen_tahunan' => 5.0],
        '1.5.5.01.01.01.004' => ['kode_aset_prefix' => '1.5.3.01.01.04', 'nama_jenis' => 'Akumulasi Amortisasi Hak Paten', 'persen_tahunan' => 5.0],
        '1.5.5.01.01.01.005' => ['kode_aset_prefix' => '1.5.3.01.01.05', 'nama_jenis' => 'Akumulasi Amortisasi Software', 'persen_tahunan' => 5.0],
        '1.5.5.01.01.01.006' => ['kode_aset_prefix' => '1.5.3.01.01.06', 'nama_jenis' => 'Akumulasi Amortisasi Kajian', 'persen_tahunan' => 5.0],
        '1.5.5.01.01.01.007' => ['kode_aset_prefix' => '1.5.3.01.01.07', 'nama_jenis' => 'Akumulasi Amortisasi Yang Mempunyai Nilai Sejarah/Budaya', 'persen_tahunan' => 5.0],
        '1.5.5.01.01.01.008' => ['kode_aset_prefix' => '1.5.3.01.01.08', 'nama_jenis' => 'Akumulasi Amortisasi Aset Tak Berwujud Lainnya', 'persen_tahunan' => 5.0],

        // =====================================================
        // C. AKUMULASI PENYUSUTAN ASET LAINNYA (1.5.6.01.01)
        //    1) Kemitraan Pihak Ketiga (1.5.2 -> 1.5.6.01.01.01)
        //    2) Aset Lain-lain (1.5.4 -> 1.5.6.01.01.02)
        // =====================================================
        '1.5.6.01.01.01.001' => ['kode_aset_prefix' => '1.5.2.01.01.01', 'nama_jenis' => 'Akumulasi Penyusutan Sewa', 'persen_tahunan' => 5.0],
        '1.5.6.01.01.01.002' => ['kode_aset_prefix' => '1.5.2.01.01.02', 'nama_jenis' => 'Akumulasi Penyusutan Kerja Sama Pemanfaatan', 'persen_tahunan' => 5.0],
        '1.5.6.01.01.01.003' => ['kode_aset_prefix' => '1.5.2.01.01.03', 'nama_jenis' => 'Akumulasi Penyusutan Bangun Serah Guna (BSG)', 'persen_tahunan' => 5.0],
        '1.5.6.01.01.01.004' => ['kode_aset_prefix' => '1.5.2.01.01.04', 'nama_jenis' => 'Akumulasi Penyusutan Kerja Sama Penyediaan Infrastruktur', 'persen_tahunan' => 5.0],
        '1.5.6.01.01.02.001' => ['kode_aset_prefix' => '1.5.4.01.01.01', 'nama_jenis' => 'Akumulasi Penyusutan Aset Rusak Berat/Usang', 'persen_tahunan' => 0.0],
        '1.5.6.01.01.02.002' => ['kode_aset_prefix' => '1.5.4.01.01.02', 'nama_jenis' => 'Akumulasi Penyusutan Aset Tetap Tidak Digunakan Operasional', 'persen_tahunan' => 0.0],
        '1.5.6.01.01.02.003' => ['kode_aset_prefix' => '1.5.4.01.01.03', 'nama_jenis' => 'Akumulasi Penyusutan Aset Lain-lain Lainnya', 'persen_tahunan' => 0.0],
    ];

    /**
     * Pastikan seluruh 42 definisi akun 1.3.7 (34) & 1.5.5 (8) tersedia,
     * bersihkan baris ringkas 1.3.7.01..04 lama jika masih ada, dan kembalikan berurutan.
     */
    public static function ensureDefaults()
    {
        static::whereIn('kode_akumulasi', ['1.3.7.01', '1.3.7.02', '1.3.7.03', '1.3.7.04'])->delete();

        $existing = static::orderBy('kode_akumulasi')->get()->keyBy('kode_akumulasi');

        foreach (self::DEFAULT_DEFINITIONS as $kode => $def) {
            if (!$existing->has($kode)) {
                $created = static::create([
                    'kode_akumulasi'   => $kode,
                    'kode_aset_prefix' => $def['kode_aset_prefix'],
                    'nama_jenis'       => $def['nama_jenis'],
                    'persen_tahunan'   => $def['persen_tahunan'],
                ]);
                $existing->put($kode, $created);
            }
        }

        return $existing->sortKeys()->values();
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
     * Petakan kode aset (1.3.2-1.3.5 / 1.5.3) & kategori ke kode kelompok Akumulasi (1.3.7.01.01-1.3.7.04.07 / 1.5.5.01.01.01.001-008).
     */
    public static function resolveKodeAkumulasi(?string $kode108, ?string $category = null): string
    {
        $clean = trim((string) $kode108);
        $cat = strtoupper(trim((string) $category));

        foreach (self::DEFAULT_DEFINITIONS as $kodeAkum => $def) {
            if ($kodeAkum === '1.5.5.01.01.01.008') {
                continue;
            }
            if ($clean !== '' && str_starts_with($clean, $def['kode_aset_prefix'])) {
                return $kodeAkum;
            }
        }

        if (str_starts_with($clean, '1.3.2') || $cat === 'KIB B') {
            return '1.3.7.01.01';
        }
        if (str_starts_with($clean, '1.3.3') || $cat === 'KIB C') {
            return '1.3.7.02.01';
        }
        if (str_starts_with($clean, '1.3.4') || $cat === 'KIB D') {
            return '1.3.7.03.01';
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
     * Bentuk kode akun akumulasi rinci untuk ditampilkan di tabel (tanpa mengubah kode_108 / NIBAR aset).
     */
    public static function formatDetailAkumCode(string $kode108, string $groupCode): string
    {
        $clean = trim($kode108);
        if ($clean === '') {
            return $groupCode;
        }

        if (str_starts_with($groupCode, '1.3.7')) {
            $objAkum = substr($groupCode, 0, 8); // e.g. 1.3.7.01
            foreach (['1.3.2', '1.3.3', '1.3.4', '1.3.5'] as $prefix) {
                if (str_starts_with($clean, $prefix)) {
                    return $objAkum . substr($clean, strlen($prefix));
                }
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
