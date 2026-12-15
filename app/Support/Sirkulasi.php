<?php

namespace App\Support;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/** Fungsi bantu untuk peminjaman, pengembalian, dan denda. */
class Sirkulasi
{
    /** Jumlah hari keterlambatan (0 jika belum lewat jatuh tempo). */
    public static function hariTerlambat($jatuhTempo, $pembanding = null): int
    {
        $jatuh = Carbon::parse($jatuhTempo)->startOfDay();
        $hari  = ($pembanding ? Carbon::parse($pembanding) : Carbon::today())->startOfDay();

        return max(0, (int) round(($hari->timestamp - $jatuh->timestamp) / 86400));
    }

    /** Jumlah buku yang sedang dipinjam anggota. */
    public static function itemAktif(int $memberId): int
    {
        return DB::table('detail_peminjamans as d')
            ->join('peminjamans as p', 'p.id', '=', 'd.peminjaman_id')
            ->where('p.member_id', $memberId)
            ->whereNull('p.deleted_at')
            ->whereNull('d.deleted_at')
            ->where('d.status', 'Dipinjam')
            ->count();
    }

    /** Sisa denda yang belum dibayar anggota. */
    public static function dendaBelumLunas(int $memberId): float
    {
        return (float) DB::table('dendas as d')
            ->join('detail_pengembalians as dg', 'dg.id', '=', 'd.detail_pengembalian_id')
            ->join('pengembalians as pg', 'pg.id', '=', 'dg.pengembalian_id')
            ->join('peminjamans as p', 'p.id', '=', 'pg.peminjaman_id')
            ->where('p.member_id', $memberId)
            ->whereNull('d.deleted_at')
            ->where('d.status_pembayaran', '!=', 'Lunas')
            ->sum(DB::raw('d.jumlah_denda - d.jumlah_dibayar'));
    }

    /** Apakah anggota punya peminjaman aktif yang sudah lewat jatuh tempo. */
    public static function punyaTerlambat(int $memberId): bool
    {
        return DB::table('peminjamans')
            ->where('member_id', $memberId)
            ->whereNull('deleted_at')
            ->where('status', 'Aktif')
            ->where('tanggal_jatuh_tempo', '<', Carbon::today()->toDateString())
            ->exists();
    }

    /** Kode berurutan per hari, misalnya PJM-20261209-001. */
    public static function kodeBaru(string $tabel, string $kolom, string $prefix): string
    {
        $awal = $prefix . '-' . now()->format('Ymd') . '-';

        // Semua baris dihitung (termasuk yang dihapus) karena kolom bersifat unik
        $terakhir = DB::table($tabel)->where($kolom, 'like', $awal . '%')->max($kolom);
        $nomor = $terakhir ? (int) substr($terakhir, strlen($awal)) : 0;

        return $awal . str_pad((string) ($nomor + 1), 3, '0', STR_PAD_LEFT);
    }

    /** Tanggal berbahasa Indonesia, misalnya "11 Des 2026". */
    public static function tanggal($waktu, string $format = 'd M Y'): string
    {
        return Carbon::parse($waktu)->locale('id')->translatedFormat($format);
    }

    /** Tanggal dan jam, misalnya "27 Nov 2026 • 10:24 WIB". */
    public static function waktu($waktu): string
    {
        return Carbon::parse($waktu)->locale('id')->translatedFormat('d M Y • H:i') . ' WIB';
    }

    public static function rupiah($nilai): string
    {
        return 'Rp ' . number_format((float) $nilai, 0, ',', '.');
    }
}