<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rak_bukus', function (Blueprint $table) {
            $table->id();
            $table->string('kode_rak', 100)->index();
            $table->string('nama_rak', 100)->unique();
            $table->text('deskripsi_lokasi')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rak_bukus');
    }
};