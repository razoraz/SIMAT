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
     * Petakan kode aset 1.5.3 (atau ATB lain) ke kode akun Akumulasi Amortisasi 1.5.5.01.01.01.001..008.
     */
    public static function resolveKodeAkumulasi(?string $kode108): string
    {
        $clean = trim((string) $kode108);

        foreach (self::DEFAULT_DEFINITIONS as $kodeAkum => $def) {
            if ($kodeAkum === '1.5.5.01.01.01.008') {
                continue;
            }
            if ($clean !== '' && str_starts_with($clean, $def['kode_aset_prefix'])) {
                return $kodeAkum;
            }
        }

        return '1.5.5.01.01.01.008';
    }
}
