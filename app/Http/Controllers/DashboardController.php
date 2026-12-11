<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index()
    {
        // Anggota memakai halaman portal sendiri
        if (auth()->user()?->role?->role === 'Anggota') {
            return redirect()->route('member.dashboard');
        }

        $today          = Carbon::today();
        $awalBulan      = $today->copy()->startOfMonth();
        $awalBulanLalu  = $awalBulan->copy()->subMonth();
        $akhirBulanLalu = $awalBulan->copy()->subSecond();

        // ---------- Kartu statistik ----------
        $totalBuku  = DB::table('books')->whereNull('deleted_at')->count();
        $bukuLalu   = DB::table('books')->whereNull('deleted_at')
            ->where('created_at', '<=', $akhirBulanLalu)->count();

        $totalAnggota = DB::table('members')->whereNull('deleted_at')->count();
        $anggotaLalu  = DB::table('members')->whereNull('deleted_at')
            ->where('created_at', '<=', $akhirBulanLalu)->count();

        $pinjamAktif = DB::table('peminjamans')->whereNull('deleted_at')
            ->where('status', 'Aktif')->count();
        $pinjamBulanIni = DB::table('peminjamans')->whereNull('deleted_at')
            ->whereBetween('tanggal_pinjam', [$awalBulan->toDateString(), $today->toDateString()])->count();
        $pinjamBulanLalu = DB::table('peminjamans')->whereNull('deleted_at')
            ->whereBetween('tanggal_pinjam', [$awalBulanLalu->toDateString(), $akhirBulanLalu->toDateString()])->count();

        $dendaPending = (float) DB::table('dendas')->whereNull('deleted_at')
            ->where('status_pembayaran', '!=', 'Lunas')
            ->sum(DB::raw('jumlah_denda - jumlah_dibayar'));
        $dendaBulanIni = (float) DB::table('dendas')->whereNull('deleted_at')
            ->where('created_at', '>=', $awalBulan)->sum('jumlah_denda');
        $dendaBulanLalu = (float) DB::table('dendas')->whereNull('deleted_at')
            ->whereBetween('created_at', [$awalBulanLalu, $akhirBulanLalu])->sum('jumlah_denda');

        $stats = [
            'buku'    => ['nilai' => $totalBuku,    'tren' => $this->persen($totalBuku, $bukuLalu)],
            'anggota' => ['nilai' => $totalAnggota, 'tren' => $this->persen($totalAnggota, $anggotaLalu)],
            'pinjam'  => ['nilai' => $pinjamAktif,  'tren' => $this->persen($pinjamBulanIni, $pinjamBulanLalu)],
            'denda'   => ['nilai' => $dendaPending, 'tren' => $this->persen($dendaBulanIni, $dendaBulanLalu)],
        ];

        // ---------- Grafik peminjaman 6 bulan ----------
        $bulan = collect(range(5, 0))->map(fn ($i) => $awalBulan->copy()->subMonths($i));

        $perBulan = DB::table('peminjamans')
            ->whereNull('deleted_at')
            ->where('tanggal_pinjam', '>=', $bulan->first()->toDateString())
            ->selectRaw("DATE_FORMAT(tanggal_pinjam, '%Y-%m') as bln, COUNT(*) as total")
            ->groupBy('bln')
            ->pluck('total', 'bln');

        $grafik = [
            'labels' => $bulan->map(fn ($d) => $d->translatedFormat('M'))->all(),
            'data'   => $bulan->map(fn ($d) => (int) ($perBulan[$d->format('Y-m')] ?? 0))->all(),
        ];

        // ---------- Buku terpopuler ----------
        $bukuPopuler = DB::table('detail_peminjamans as dp')
            ->join('eksemplar_bukus as e', 'e.id', '=', 'dp.eksemplar_id')
            ->join('books as b', 'b.id', '=', 'e.buku_id')
            ->whereNull('dp.deleted_at')
            ->select('b.id', 'b.judul', 'b.cover_image', DB::raw('COUNT(*) as total'))
            ->groupBy('b.id', 'b.judul', 'b.cover_image')
            ->orderByDesc('total')
            ->limit(5)
            ->get();

        return view('dashboard', compact('stats', 'grafik', 'bukuPopuler', 'today'));
    }

    // Persentase perubahan; null jika tidak ada pembanding
    private function persen($sekarang, $sebelumnya): ?float
    {
        if ($sebelumnya == 0) {
            return $sekarang > 0 ? 100.0 : null;
        }

        return round(($sekarang - $sebelumnya) / $sebelumnya * 100, 1);
    }
}