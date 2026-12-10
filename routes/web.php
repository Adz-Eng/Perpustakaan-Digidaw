<?php

use App\Http\Controllers\AuthorController;
use App\Http\Controllers\BookController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EbookController;
use App\Http\Controllers\DendaController;
use App\Http\Controllers\EksemplarBukuController;
use App\Http\Controllers\LaporanController;
use App\Http\Controllers\MemberController;
use App\Http\Controllers\PeminjamanController;
use App\Http\Controllers\PengaturanController;
use App\Http\Controllers\PengembalianController;
use App\Http\Controllers\PetugasController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PublisherController;
use App\Http\Controllers\RakBukuController;
use App\Http\Middleware\EnsureRole;
use App\Http\Middleware\PreventDuplicateSubmission;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/dashboard', [DashboardController::class, 'index'])->middleware(['auth', 'verified'])
    ->name('dashboard');

Route::middleware(['auth', PreventDuplicateSubmission::class])->group(function () {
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

    // Sirkulasi (peminjaman, pengembalian, denda) dan laporan: Admin & Petugas
    Route::middleware(EnsureRole::class . ':Admin,Petugas')->group(function () {
        Route::resource('peminjaman', PeminjamanController::class)
            ->only(['index', 'create', 'store', 'show', 'destroy'])
            ->parameters(['peminjaman' => 'peminjaman']);
        Route::patch('/peminjaman/{peminjaman}/perpanjang', [PeminjamanController::class, 'perpanjang'])
            ->name('peminjaman.perpanjang');

        Route::resource('pengembalian', PengembalianController::class)
            ->only(['index', 'create', 'store', 'show'])
            ->parameters(['pengembalian' => 'pengembalian']);

        Route::resource('denda', DendaController::class)
            ->only(['index', 'show', 'edit', 'update', 'destroy'])
            ->parameters(['denda' => 'denda']);
        Route::post('/denda/{denda}/bayar', [DendaController::class, 'bayar'])->name('denda.bayar');

        Route::get('/laporan', [LaporanController::class, 'index'])->name('laporan.index');
        Route::get('/laporan/peminjaman', [LaporanController::class, 'peminjaman'])->name('laporan.peminjaman');
        Route::get('/laporan/denda', [LaporanController::class, 'denda'])->name('laporan.denda');
        Route::get('/laporan/export/{jenis}', [LaporanController::class, 'export'])->name('laporan.export');
    });

    // Anggota: Admin & Petugas
    Route::middleware(EnsureRole::class . ':Admin,Petugas')->group(function () {
        Route::resource('anggota', MemberController::class)
            ->parameters(['anggota' => 'member']);
    });

    // Petugas: hanya Admin
    Route::middleware(EnsureRole::class . ':Admin')->group(function () {
        Route::get('/pengaturan', [PengaturanController::class, 'index'])->name('pengaturan.index');
        Route::put('/pengaturan', [PengaturanController::class, 'update'])->name('pengaturan.update');
        Route::delete('/pengaturan', [PengaturanController::class, 'reset'])->name('pengaturan.reset');

        Route::resource('petugas', PetugasController::class)
            ->parameters(['petugas' => 'petugas']);
    });

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__ . '/auth.php';