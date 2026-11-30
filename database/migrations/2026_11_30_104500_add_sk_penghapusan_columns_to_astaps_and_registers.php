<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        foreach (['astaps', 'astap_registers'] as $tableName) {
            if (Schema::hasTable($tableName)) {
                Schema::table($tableName, function (Blueprint $table) use ($tableName) {
                    if (!Schema::hasColumn($tableName, 'tipe_hapus')) {
                        $table->string('tipe_hapus', 50)->nullable()->index()->comment('null/salah_input = hapus biasa, sk_penghapusan = penghapusan resmi berdasarkan SK');
                    }
                    if (!Schema::hasColumn($tableName, 'nomor_sk_penghapusan')) {
                        $table->string('nomor_sk_penghapusan')->nullable()->comment('Nomor SK Penghapusan BMD resmi');
                    }
                    if (!Schema::hasColumn($tableName, 'tanggal_sk_penghapusan')) {
                        $table->date('tanggal_sk_penghapusan')->nullable()->index()->comment('Tanggal SK Penghapusan BMD resmi');
                    }
                });
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        foreach (['astaps', 'astap_registers'] as $tableName) {
            if (Schema::hasTable($tableName)) {
                Schema::table($tableName, function (Blueprint $table) use ($tableName) {
                    $cols = [];
                    foreach (['tipe_hapus', 'nomor_sk_penghapusan', 'tanggal_sk_penghapusan'] as $col) {
                        if (Schema::hasColumn($tableName, $col)) {
                            $cols[] = $col;
                        }
                    }
                    if (!empty($cols)) {
                        $table->dropColumn($cols);
                    }
                });
            }
        }
    }
};
