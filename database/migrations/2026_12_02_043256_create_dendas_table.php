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
        Schema::create('dendas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('detail_pengembalian_id')->constrained('detail_pengembalians')->cascadeOnDelete()->cascadeOnUpdate();
            $table->enum('jenis_denda', ['Terlambat', 'Rusak', 'Hilang']);
            $table->decimal('jumlah_denda', 10, 2);
            $table->decimal('jumlah_dibayar', 10, 2)->default(0);
            $table->enum('status_pembayaran', ['Belum Bayar', 'Sebagian', 'Lunas'])->default('Belum Bayar');
            $table->timestamp('tanggal_bayar')->nullable();
            $table->text('keterangan')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('dendas');
    }
};
