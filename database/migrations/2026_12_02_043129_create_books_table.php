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
        Schema::create('books', function (Blueprint $table) {
            $table->id();
            $table->string('isbn', 13)->unique();
            $table->string('judul', 100);
            $table->integer('jumlah_halaman');
            $table->string('bahasa', 50)->nullable();
            $table->string('edisi', 100)->nullable();
            $table->year('tahun_terbit');
            $table->text('sinopsis')->nullable();
            $table->string('cover_image');
            $table->foreignId('penerbit_id')->constrained('publishers')->restrictOnDelete()->cascadeOnUpdate();
            $table->integer('total_stok');
            $table->integer('stok_tersedia');
            $table->integer('harga');
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('books');
    }
};
