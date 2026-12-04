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
        Schema::create('detail_pengembalians', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pengembalian_id')->constrained('pengembalians')->cascadeOnDelete()->cascadeOnUpdate();
            $table->foreignId('detail_peminjaman_id')->constrained('detail_peminjamans')->restrictOnDelete()->cascadeOnUpdate();
            $table->enum('status_penyelesaian', ['Dikembalikan Bagus', 'Dikembalikan Rusak', 'Dinyatakan Hilang']);
            $table->text('catatan_kondisi')->nullable();
            $table->timestamps();
            $table->softDeletes();

        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('detail_pengembalians');
    }
};
