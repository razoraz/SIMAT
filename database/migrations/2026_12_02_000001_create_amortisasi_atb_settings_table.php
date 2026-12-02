<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('amortisasi_atb_settings', function (Blueprint $table) {
            $table->id();
            $table->string('kode_akumulasi', 32)->unique();
            $table->string('kode_aset_prefix', 32)->nullable();
            $table->string('nama_jenis', 150);
            $table->decimal('persen_tahunan', 6, 2)->default(5.00);
            $table->timestamps();
        });

        $now = now();
        $defaults = [
            ['kode_akumulasi' => '1.5.5.01.01.01.001', 'kode_aset_prefix' => '1.5.3.01.01.01', 'nama_jenis' => 'Akumulasi Amortisasi Goodwill'],
            ['kode_akumulasi' => '1.5.5.01.01.01.002', 'kode_aset_prefix' => '1.5.3.01.01.02', 'nama_jenis' => 'Akumulasi Amortisasi Lisensi dan Frenchise'],
            ['kode_akumulasi' => '1.5.5.01.01.01.003', 'kode_aset_prefix' => '1.5.3.01.01.03', 'nama_jenis' => 'Akumulasi Amortisasi Hak Cipta'],
            ['kode_akumulasi' => '1.5.5.01.01.01.004', 'kode_aset_prefix' => '1.5.3.01.01.04', 'nama_jenis' => 'Akumulasi Amortisasi Hak Paten'],
            ['kode_akumulasi' => '1.5.5.01.01.01.005', 'kode_aset_prefix' => '1.5.3.01.01.05', 'nama_jenis' => 'Akumulasi Amortisasi Software'],
            ['kode_akumulasi' => '1.5.5.01.01.01.006', 'kode_aset_prefix' => '1.5.3.01.01.06', 'nama_jenis' => 'Akumulasi Amortisasi Kajian'],
            ['kode_akumulasi' => '1.5.5.01.01.01.007', 'kode_aset_prefix' => '1.5.3.01.01.07', 'nama_jenis' => 'Akumulasi Amortisasi Yang Mempunyai Nilai Sejarah/Budaya'],
            ['kode_akumulasi' => '1.5.5.01.01.01.008', 'kode_aset_prefix' => '1.5.3.01.01.08', 'nama_jenis' => 'Akumulasi Amortisasi Aset Tak Berwujud Lainnya'],
        ];

        foreach ($defaults as $row) {
            DB::table('amortisasi_atb_settings')->insert(array_merge($row, [
                'persen_tahunan' => 5.00,
                'created_at'     => $now,
                'updated_at'     => $now,
            ]));
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('amortisasi_atb_settings');
    }
};
