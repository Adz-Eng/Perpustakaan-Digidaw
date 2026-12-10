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
        Schema::create('eksemplar_bukus', function (Blueprint $table) {
            $table->id();
            $table->foreignId('buku_id')->constrained('books')->cascadeOnDelete()->cascadeOnUpdate();
            $table->foreignId('rak_id')->constrained('rak_bukus')->restrictOnDelete()->cascadeOnUpdate();
            $table->string('kode_barcode', 100)->unique();
            $table->enum('kondisi_fisik', ['Bagus', 'Rusak', 'Hilang'])->default('Bagus');
            $table->enum('status', ['Tersedia', 'Dipinjam', 'Perawatan', 'Hilang'])->default('Tersedia');
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('eksemplar_bukus');
    }
};
