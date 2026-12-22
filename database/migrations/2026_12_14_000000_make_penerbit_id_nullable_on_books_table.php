<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Penerbit pada buku dibuat opsional.
     */
    public function up(): void
    {
        Schema::table('books', function (Blueprint $table) {
            $table->unsignedBigInteger('penerbit_id')->nullable()->change();
        });
    }

    public function down(): void
    {
        // Hanya dikembalikan ke NOT NULL jika semua buku sudah memiliki penerbit
        if (! DB::table('books')->whereNull('penerbit_id')->exists()) {
            Schema::table('books', function (Blueprint $table) {
                $table->unsignedBigInteger('penerbit_id')->nullable(false)->change();
            });
        }
    }
};