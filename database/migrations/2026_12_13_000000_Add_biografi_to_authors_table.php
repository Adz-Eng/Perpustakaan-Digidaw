<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Biografi singkat untuk membedakan penulis yang bernama sama.
     */
    public function up(): void
    {
        Schema::table('authors', function (Blueprint $table) {
            $table->text('biografi')->nullable()->after('nama_penulis');
        });
    }

    public function down(): void
    {
        Schema::table('authors', function (Blueprint $table) {
            $table->dropColumn('biografi');
        });
    }
};