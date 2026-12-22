<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Nama rak boleh sama. Yang membedakan adalah kode rak (RAK-NOV-001, RAK-NOV-002, ...).
     */
    public function up(): void
    {
        if (Schema::hasIndex('rak_bukus', 'rak_bukus_nama_rak_unique')) {
            Schema::table('rak_bukus', function (Blueprint $table) {
                $table->dropUnique('rak_bukus_nama_rak_unique');
            });
        }
    }

    public function down(): void
    {
        // Indeks unik hanya bisa dipasang lagi jika tidak ada nama yang kembar
        $adaKembar = DB::table('rak_bukus')->select('nama_rak')->groupBy('nama_rak')->havingRaw('COUNT(*) > 1')->exists();

        if (! $adaKembar) {
            Schema::table('rak_bukus', function (Blueprint $table) {
                $table->unique('nama_rak');
            });
        }
    }
};