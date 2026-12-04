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
        Schema::create('buku_penulis', function (Blueprint $table) {
            $table->id();
            $table->foreignId('buku_id')->constrained('books')->cascadeOnDelete()->cascadeOnUpdate();
            $table->foreignId('penulis_id')->constrained('authors')->cascadeOnDelete()->cascadeOnUpdate();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('buku_penulis');
    }
};
