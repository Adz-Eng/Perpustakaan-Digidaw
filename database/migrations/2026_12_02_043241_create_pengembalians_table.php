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
        Schema::create('pengembalians', function (Blueprint $table) {
            $table->id();
            $table->string('kode_pengembalian', 50)->unique();
            $table->foreignId('petugas_id')->constrained('users')->restrictOnDelete()->cascadeOnUpdate();
            $table->foreignId('peminjaman_id')->constrained('peminjamans')->restrictOnDelete()->cascadeOnUpdate();
            $table->timestamp('waktu_pengembalian')->useCurrent();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pengembalians');
    }
};
