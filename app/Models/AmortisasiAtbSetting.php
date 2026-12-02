<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AmortisasiAtbSetting extends Model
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
        '1.3.7.01' => [
            'kode_aset_prefix' => '1.3.2',
            'nama_jenis'       => 'Akumulasi Penyusutan Peralatan & Mesin (KIB B)',
            'persen_tahunan'   => 20.0,
        ],
        '1.3.7.02' => [
            'kode_aset_prefix' => '1.3.3',
            'nama_jenis'       => 'Akumulasi Penyusutan Gedung & Bangunan (KIB C)',
            'persen_tahunan'   => 2.0,
        ],
        '1.3.7.03' => [
            'kode_aset_prefix' => '1.3.4',
            'nama_jenis'       => 'Akumulasi Penyusutan Jalan, Irigasi & Jaringan (KIB D)',
            'persen_tahunan'   => 5.0,
        ],
        '1.3.7.04' => [
            'kode_aset_prefix' => '1.3.5',
            'nama_jenis'       => 'Akumulasi Penyusutan Aset Tetap Lainnya (KIB E)',
            'persen_tahunan'   => 20.0,
        ],
        '1.5.5.01.01.01.001' => [
            'kode_aset_prefix' => '1.5.3.01.01.01',
            'nama_jenis'       => 'Akumulasi Amortisasi Goodwill',
            'persen_tahunan'   => 5.0,
        ],
        '1.5.5.01.01.01.002' => [
            'kode_aset_prefix' => '1.5.3.01.01.02',
            'nama_jenis'       => 'Akumulasi Amortisasi Lisensi dan Frenchise',
            'persen_tahunan'   => 5.0,
        ],
        '1.5.5.01.01.01.003' => [
            'kode_aset_prefix' => '1.5.3.01.01.03',
            'nama_jenis'       => 'Akumulasi Amortisasi Hak Cipta',
            'persen_tahunan'   => 5.0,
        ],
        '1.5.5.01.01.01.004' => [
            'kode_aset_prefix' => '1.5.3.01.01.04',
            'nama_jenis'       => 'Akumulasi Amortisasi Hak Paten',
            'persen_tahunan'   => 5.0,
        ],
        '1.5.5.01.01.01.005' => [
            'kode_aset_prefix' => '1.5.3.01.01.05',
            'nama_jenis'       => 'Akumulasi Amortisasi Software',
            'persen_tahunan'   => 5.0,
        ],
        '1.5.5.01.01.01.006' => [
            'kode_aset_prefix' => '1.5.3.01.01.06',
            'nama_jenis'       => 'Akumulasi Amortisasi Kajian',
            'persen_tahunan'   => 5.0,
        ],
        '1.5.5.01.01.01.007' => [
            'kode_aset_prefix' => '1.5.3.01.01.07',
            'nama_jenis'       => 'Akumulasi Amortisasi Yang Mempunyai Nilai Sejarah/Budaya',
            'persen_tahunan'   => 5.0,
        ],
        '1.5.5.01.01.01.008' => [
            'kode_aset_prefix' => '1.5.3.01.01.08',
            'nama_jenis'       => 'Akumulasi Amortisasi Aset Tak Berwujud Lainnya',
            'persen_tahunan'   => 5.0,
        ],
    ];

    /**
     * Pastikan 8 definisi akun 1.5.5 tersedia dan kembalikan berurutan per kode_akumulasi.
     */
    public static function ensureDefaults()
    {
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
     * Petakan kode aset (1.3.2-1.3.5 / 1.5.3) & kategori ke kode kelompok Akumulasi (1.3.7.01-04 / 1.5.5.01.01.01.001-008).
     */
    public static function resolveKodeAkumulasi(?string $kode108, ?string $category = null): string
    {
        $clean = trim((string) $kode108);
        $cat = strtoupper(trim((string) $category));

        if (str_starts_with($clean, '1.3.2') || $cat === 'KIB B') {
            return '1.3.7.01';
        }
        if (str_starts_with($clean, '1.3.3') || $cat === 'KIB C') {
            return '1.3.7.02';
        }
        if (str_starts_with($clean, '1.3.4') || $cat === 'KIB D') {
            return '1.3.7.03';
        }
        if (str_starts_with($clean, '1.3.5') || $cat === 'KIB E') {
            return '1.3.7.04';
        }

        foreach (self::DEFAULT_DEFINITIONS as $kodeAkum => $def) {
            if (!str_starts_with($kodeAkum, '1.5.5') || $kodeAkum === '1.5.5.01.01.01.008') {
                continue;
            }
            if ($clean !== '' && str_starts_with($clean, $def['kode_aset_prefix'])) {
                return $kodeAkum;
            }
        }

        return '1.5.5.01.01.01.008';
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
            foreach (['1.3.2', '1.3.3', '1.3.4', '1.3.5'] as $prefix) {
                if (str_starts_with($clean, $prefix)) {
                    $suffix = substr($clean, strlen($prefix));
                    return $groupCode . $suffix;
                }
            }
            return $groupCode;
        }

        if (str_starts_with($clean, '1.5.3')) {
            return '1.5.5' . substr($clean, strlen('1.5.3'));
        }

        return $groupCode;
    }

    /**
     * Kelompok besar akun akumulasi ('tetap' = 1.3.7, 'atb' = 1.5.5).
     */
    public static function getGroupKind(string $kodeAkum): string
    {
        return str_starts_with($kodeAkum, '1.3.7') ? 'tetap' : 'atb';
    }
}
