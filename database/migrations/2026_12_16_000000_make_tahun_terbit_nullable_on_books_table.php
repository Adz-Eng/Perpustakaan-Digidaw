<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tahun terbit pada buku dibuat opsional.
     */
    public function up(): void
    {
        Schema::table('books', function (Blueprint $table) {
            $table->year('tahun_terbit')->nullable()->change();
        });
    }

    public function down(): void
    {
        if (! DB::table('books')->whereNull('tahun_terbit')->exists()) {
            Schema::table('books', function (Blueprint $table) {
                $table->year('tahun_terbit')->nullable(false)->change();
            });
        }
    }
};