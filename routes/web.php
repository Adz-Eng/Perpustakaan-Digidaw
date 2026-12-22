<?php

use App\Http\Controllers\AuthorController;
use App\Http\Controllers\BookController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DendaController;
use App\Http\Controllers\EbookController;
use App\Http\Controllers\EksemplarBukuController;
use App\Http\Controllers\LaporanController;
use App\Http\Controllers\MemberController;
use App\Http\Controllers\PeminjamanController;
use App\Http\Controllers\PengaturanController;
use App\Http\Controllers\PengembalianController;
use App\Http\Controllers\PetugasController;
use App\Http\Controllers\PortalAnggotaController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PublisherController;
use App\Http\Controllers\RakBukuController;
use App\Http\Controllers\SampahController;
use App\Http\Middleware\EnsureRole;
use App\Http\Middleware\PreventDuplicateSubmission;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

// Anggota otomatis diarahkan ke portal anggota (lihat DashboardController)
Route::get('/dashboard', [DashboardController::class, 'index'])->middleware(['auth', 'verified'])
    ->name('dashboard');

Route::middleware(['auth', PreventDuplicateSubmission::class])->group(function () {

    // ---------------------------------------------------------------
    // Semua peran
    // ---------------------------------------------------------------
    Route::get('/buku/{id}/cover', [BookController::class, 'cover'])->name('buku.cover');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password');

    // ---------------------------------------------------------------
    // Portal Anggota (hanya role Anggota)
    // ---------------------------------------------------------------
    Route::middleware(EnsureRole::class . ':Anggota')->prefix('portal')->name('member.')->group(function () {
        Route::get('/', [PortalAnggotaController::class, 'dashboard'])->name('dashboard');
        Route::get('/katalog', [PortalAnggotaController::class, 'katalog'])->name('katalog');
        Route::get('/katalog/{id}', [PortalAnggotaController::class, 'buku'])->name('buku');

        Route::get('/peminjaman', [PortalAnggotaController::class, 'peminjaman'])->name('peminjaman.index');
        Route::get('/peminjaman/{id}', [PortalAnggotaController::class, 'peminjamanShow'])->name('peminjaman.show');

        Route::get('/denda', [PortalAnggotaController::class, 'denda'])->name('denda');

        Route::get('/ebook', [PortalAnggotaController::class, 'ebook'])->name('ebook');
        Route::get('/ebook/{id}/unduh', [PortalAnggotaController::class, 'ebookDownload'])->name('ebook.download');

        Route::get('/profil', [PortalAnggotaController::class, 'profil'])->name('profil');
        Route::put('/profil', [PortalAnggotaController::class, 'profilUpdate'])->name('profil.update');
        Route::put('/profil/password', [PortalAnggotaController::class, 'passwordUpdate'])->name('profil.password');
    });

    // ---------------------------------------------------------------
    // Area Staf (Admin & Petugas)
    // ---------------------------------------------------------------
    Route::middleware(EnsureRole::class . ':Admin,Petugas')->group(function () {

        // Buku
        Route::get('/buku', [BookController::class, 'index'])->name('buku.index');
        Route::get('/buku/create', [BookController::class, 'create'])->name('buku.create');
        Route::post('/buku', [BookController::class, 'store'])->name('buku.store');
        Route::get('/buku/{id}', [BookController::class, 'show'])->name('buku.show');
        Route::get('/buku/{id}/edit', [BookController::class, 'edit'])->name('buku.edit');
        Route::put('/buku/{id}', [BookController::class, 'update'])->name('buku.update');
        Route::delete('/buku/{id}', [BookController::class, 'destroy'])->name('buku.destroy');

        // Eksemplar dikelola dari detail buku: /buku/{buku}/eksemplar/...
        Route::resource('buku.eksemplar', EksemplarBukuController::class)->except(['index', 'show']);

        // Data master: Penulis, Penerbit & Kategori
        Route::resource('penulis', AuthorController::class)->parameters(['penulis' => 'author']);
        Route::resource('penerbit', PublisherController::class)->parameters(['penerbit' => 'publisher']);
        Route::resource('kategori', CategoryController::class)->parameters(['kategori' => 'category']);

        // Rak Buku
        Route::get('rak-buku/kode', [RakBukuController::class, 'kode'])->name('rak.kode');
        Route::resource('rak-buku', RakBukuController::class)
            ->parameters(['rak-buku' => 'rak'])
            ->names('rak');

        // E-Book
        Route::get('/ebook/{ebook}/download', [EbookController::class, 'download'])->name('ebook.download');
        Route::resource('ebook', EbookController::class);

        // Sirkulasi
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

        // Laporan
        Route::get('/laporan', [LaporanController::class, 'index'])->name('laporan.index');
        Route::get('/laporan/peminjaman', [LaporanController::class, 'peminjaman'])->name('laporan.peminjaman');
        Route::get('/laporan/denda', [LaporanController::class, 'denda'])->name('laporan.denda');
        Route::get('/laporan/export/{jenis}', [LaporanController::class, 'export'])->name('laporan.export');

        // Anggota
        Route::resource('anggota', MemberController::class)->parameters(['anggota' => 'member']);

        // Sampah: pulihkan atau hapus permanen data yang dihapus
        Route::get('/sampah', [SampahController::class, 'index'])->name('sampah.index');
        Route::post('/sampah/{jenis}/{id}/pulihkan', [SampahController::class, 'pulihkan'])->whereNumber('id')->name('sampah.pulihkan');
        Route::delete('/sampah/{jenis}/{id}', [SampahController::class, 'hapusPermanen'])->whereNumber('id')->name('sampah.hapus');
        Route::delete('/sampah/{jenis}', [SampahController::class, 'kosongkan'])->name('sampah.kosongkan');

        // Petugas & Pengaturan (Admin dan Petugas sama-sama punya akses penuh)
        Route::resource('petugas', PetugasController::class)->parameters(['petugas' => 'petugas']);

        Route::get('/pengaturan', [PengaturanController::class, 'index'])->name('pengaturan.index');
        Route::put('/pengaturan', [PengaturanController::class, 'update'])->name('pengaturan.update');
        Route::delete('/pengaturan', [PengaturanController::class, 'reset'])->name('pengaturan.reset');
    });
});

require __DIR__ . '/auth.php';