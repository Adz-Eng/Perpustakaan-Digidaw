<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * E-book bisa berasal dari file yang diunggah (<= 10 MB) atau tautan (> 10 MB).
     */
    public function up(): void
    {
        Schema::table('ebooks', function (Blueprint $table) {
            $table->string('sumber', 10)->default('file')->after('buku_id');
            $table->text('link_url')->nullable()->after('file_path');
            $table->string('file_path')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('ebooks', function (Blueprint $table) {
            $table->dropColumn(['sumber', 'link_url']);
            $table->string('file_path')->nullable(false)->change();
        });
    }
};