<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\BookController;
use App\Http\Controllers\AuthorController;
use App\Http\Controllers\PublisherController;
use App\Http\Controllers\CategoryController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/dashboard', [DashboardController::class, 'index'])->middleware(['auth', 'verified'])
    ->name('dashboard');

Route::middleware('auth')->group(function () {
    // Halaman sementara. Ganti dengan controller asli saat fiturnya dibuat.
    $halaman = [
        'anggota'      => 'Data Anggota',
        'petugas'      => 'Data Petugas',
        'peminjaman'   => 'Peminjaman',
        'pengembalian' => 'Pengembalian',
        'denda'        => 'Denda',
        'ebook'        => 'E-Book',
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

    // Data master: Penulis, Penerbit & Kategori
    Route::resource('penulis', AuthorController::class)
        ->parameters(['penulis' => 'author']);

    Route::resource('penerbit', PublisherController::class)
        ->parameters(['penerbit' => 'publisher']);

    Route::resource('kategori', CategoryController::class)
        ->parameters(['kategori' => 'category']);

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__ . '/auth.php';