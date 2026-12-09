<?php

use App\Http\Controllers\AuthorController;
use App\Http\Controllers\BookController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EbookController;
use App\Http\Controllers\EksemplarBukuController;
use App\Http\Controllers\MemberController;
use App\Http\Controllers\PetugasController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PublisherController;
use App\Http\Controllers\RakBukuController;
use App\Http\Middleware\EnsureRole;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/dashboard', [DashboardController::class, 'index'])->middleware(['auth', 'verified'])
    ->name('dashboard');

Route::middleware('auth')->group(function () {
    // Halaman sementara. Ganti dengan controller asli saat fiturnya dibuat.
    $halaman = [
        'peminjaman'   => 'Peminjaman',
        'pengembalian' => 'Pengembalian',
        'denda'        => 'Denda',
        'laporan'      => 'Laporan',
        'pengaturan'   => 'Pengaturan',
    ];

    foreach ($halaman as $slug => $judul) {
        Route::get("/{$slug}", fn() => view('placeholder', compact('judul')))
            ->name("{$slug}.index");
    }

    // Halaman Buku
    Route::get('/buku', [BookController::class, 'index'])->name('buku.index');
    Route::get('/buku/create', [BookController::class, 'create'])->name('buku.create');
    Route::post('/buku', [BookController::class, 'store'])->name('buku.store');
    Route::get('/buku/{id}', [BookController::class, 'show'])->name('buku.show');
    Route::get('/buku/{id}/edit', [BookController::class, 'edit'])->name('buku.edit');
    Route::put('/buku/{id}', [BookController::class, 'update'])->name('buku.update');
    Route::delete('/buku/{id}', [BookController::class, 'destroy'])->name('buku.destroy');
    Route::get('/buku/{id}/cover', [BookController::class, 'cover'])->name('buku.cover');

    // Data master: Penulis, Penerbit & Kategori
    Route::resource('penulis', AuthorController::class)
        ->parameters(['penulis' => 'author']);

    Route::resource('penerbit', PublisherController::class)
        ->parameters(['penerbit' => 'publisher']);

    Route::resource('kategori', CategoryController::class)
        ->parameters(['kategori' => 'category']);

    // Rak Buku & Eksemplar Buku
    Route::resource('rak-buku', RakBukuController::class)
        ->parameters(['rak-buku' => 'rak'])
        ->names('rak');

    Route::resource('eksemplar', EksemplarBukuController::class);

    // E-Book
    Route::get('/ebook/{ebook}/download', [EbookController::class, 'download'])->name('ebook.download');
    Route::resource('ebook', EbookController::class);

    // Anggota: Admin & Petugas
    Route::middleware(EnsureRole::class . ':Admin,Petugas')->group(function () {
        Route::resource('anggota', MemberController::class)
            ->parameters(['anggota' => 'member']);
    });

    // Petugas: hanya Admin
    Route::middleware(EnsureRole::class . ':Admin')->group(function () {
        Route::resource('petugas', PetugasController::class)
            ->parameters(['petugas' => 'petugas']);
    });

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__ . '/auth.php';