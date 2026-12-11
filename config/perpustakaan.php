<?php

/*
 | Aturan sirkulasi perpustakaan. Semua nilai bisa diubah lewat file .env, contoh:
 | PERPUS_LAMA_PINJAM=14
 | PERPUS_DENDA_PER_HARI=2000
 */
return [
    // Lama peminjaman bawaan dan batas maksimal (hari)
    'lama_pinjam_hari'  => (int) env('PERPUS_LAMA_PINJAM', 7),
    'maks_lama_pinjam'  => (int) env('PERPUS_MAKS_LAMA_PINJAM', 30),

    // Denda keterlambatan per buku per hari (Rp)
    'denda_per_hari'    => (int) env('PERPUS_DENDA_PER_HARI', 1000),

    // Denda bawaan saat buku dikembalikan rusak / dinyatakan hilang (Rp). Bisa diubah petugas saat pengembalian.
    'denda_rusak'       => (int) env('PERPUS_DENDA_RUSAK', 25000),
    'denda_hilang'      => (int) env('PERPUS_DENDA_HILANG', 100000),

    // Jika true dan harga buku terisi, denda buku hilang = harga buku (bukan nominal tetap di atas)
    'denda_hilang_pakai_harga' => (bool) env('PERPUS_DENDA_HILANG_HARGA', true),

    // Anggota tidak boleh meminjam jika masih punya denda belum lunas / peminjaman terlambat
    'blokir_jika_ada_denda'     => (bool) env('PERPUS_BLOKIR_DENDA', true),
    'blokir_jika_ada_terlambat' => (bool) env('PERPUS_BLOKIR_TERLAMBAT', true),
];