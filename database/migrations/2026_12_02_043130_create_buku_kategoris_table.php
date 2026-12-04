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
        Schema::create('buku_kategoris', function (Blueprint $table) {
            $table->id();
            $table->foreignId('buku_id')->constrained('books')->cascadeOnDelete()->cascadeOnUpdate();
            $table->foreignId('kategori_id')->constrained('categories')->cascadeOnDelete()->cascadeOnUpdate();

            $table->unique(['buku_id', 'kategori_id']);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('buku_kategoris');
    }
};
