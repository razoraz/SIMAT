<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['astaps', 'astap_registers'] as $tableName) {
            if (Schema::hasTable($tableName) && !Schema::hasColumn($tableName, 'alasan_sk_penghapusan')) {
                Schema::table($tableName, function (Blueprint $table) {
                    $table->text('alasan_sk_penghapusan')->nullable()->comment('Alasan resmi penghapusan BMD berdasarkan SK Penghapusan');
                });
            }
        }
    }

    public function down(): void
    {
        foreach (['astaps', 'astap_registers'] as $tableName) {
            if (Schema::hasTable($tableName) && Schema::hasColumn($tableName, 'alasan_sk_penghapusan')) {
                Schema::table($tableName, function (Blueprint $table) {
                    $table->dropColumn('alasan_sk_penghapusan');
                });
            }
        }
    }
};
