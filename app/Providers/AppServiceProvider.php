<?php

namespace App\Providers;

use App\Models\Pengaturan;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Paginator::useBootstrapFive();

        // Pengaturan dari halaman admin menimpa nilai bawaan di config/perpustakaan.php
        try {
            $tersimpan = Pengaturan::semua();

            if ($tersimpan) {
                config(['perpustakaan' => array_merge(config('perpustakaan', []), $tersimpan)]);
            }
        } catch (\Throwable $e) {
            // Tabel belum dimigrasi atau cache belum siap: pakai nilai bawaan
        }
    }
}