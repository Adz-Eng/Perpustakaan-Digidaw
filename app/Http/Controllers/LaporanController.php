<?php

namespace App\Http\Controllers;

use App\Support\Sirkulasi;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class LaporanController extends Controller
{
    /** Ringkasan umum untuk satu periode. */
    public function index(Request $request)
    {
        [$dari, $sampai] = $this->periode($request);
        $hariIni = Carbon::today()->toDateString();

        $pinjamDasar = DB::table('peminjamans')->whereNull('deleted_at')->whereBetween('tanggal_pinjam', [$dari, $sampai]);

        $totalPinjam = (clone $pinjamDasar)->count();

        $bukuDipinjam = DB::table('detail_peminjamans as d')
            ->join('peminjamans as p', 'p.id', '=', 'd.peminjaman_id')
            ->whereNull('d.deleted_at')->whereNull('p.deleted_at')
            ->whereBetween('p.tanggal_pinjam', [$dari, $sampai])
            ->count();

        $totalKembali = DB::table('pengembalians')->whereNull('deleted_at')
            ->whereBetween('waktu_pengembalian', [$dari . ' 00:00:00', $sampai . ' 23:59:59'])->count();

        $denda = DB::table('dendas')->whereNull('deleted_at')
            ->whereBetween('created_at', [$dari . ' 00:00:00', $sampai . ' 23:59:59'])
            ->selectRaw('COALESCE(SUM(jumlah_denda), 0) as tagihan, COALESCE(SUM(jumlah_dibayar), 0) as dibayar')
            ->first();

        $terlambatSekarang = DB::table('peminjamans')->whereNull('deleted_at')
            ->where('status', 'Aktif')->where('tanggal_jatuh_tempo', '<', $hariIni)->count();

        $rekapDenda = DB::table('dendas')->whereNull('deleted_at')
            ->whereBetween('created_at', [$dari . ' 00:00:00', $sampai . ' 23:59:59'])
            ->groupBy('jenis_denda')
            ->selectRaw('jenis_denda, COUNT(*) as jumlah, SUM(jumlah_denda) as tagihan, SUM(jumlah_dibayar) as dibayar')
            ->get();

        $bukuTerpopuler = DB::table('detail_peminjamans as d')
            ->join('peminjamans as p', 'p.id', '=', 'd.peminjaman_id')
            ->join('eksemplar_bukus as e', 'e.id', '=', 'd.eksemplar_id')
            ->join('books as b', 'b.id', '=', 'e.buku_id')
            ->whereNull('d.deleted_at')->whereNull('p.deleted_at')
            ->whereBetween('p.tanggal_pinjam', [$dari, $sampai])
            ->groupBy('b.id', 'b.judul')
            ->orderByDesc('total')->orderBy('b.judul')
            ->limit(10)
            ->get(['b.id', 'b.judul', DB::raw('COUNT(*) as total')]);

        $anggotaTeraktif = DB::table('peminjamans as p')
            ->join('members as m', 'm.id', '=', 'p.member_id')
            ->join('users as u', 'u.id', '=', 'm.user_id')
            ->whereNull('p.deleted_at')
            ->whereBetween('p.tanggal_pinjam', [$dari, $sampai])
            ->groupBy('m.id', 'u.nama', 'm.no_kartu_member')
            ->orderByDesc('total')->orderBy('u.nama')
            ->limit(10)
            ->get(['m.id', 'u.nama', 'm.no_kartu_member', DB::raw('COUNT(*) as total')]);

        $daftarTerlambat = DB::table('peminjamans as p')
            ->join('members as m', 'm.id', '=', 'p.member_id')
            ->join('users as u', 'u.id', '=', 'm.user_id')
            ->whereNull('p.deleted_at')
            ->where('p.status', 'Aktif')
            ->where('p.tanggal_jatuh_tempo', '<', $hariIni)
            ->orderBy('p.tanggal_jatuh_tempo')
            ->limit(10)
            ->get(['p.id', 'p.kode_transaksi', 'p.tanggal_jatuh_tempo', 'u.nama as nama_anggota'])
            ->map(function ($r) {
                $r->hari = Sirkulasi::hariTerlambat($r->tanggal_jatuh_tempo);
                return $r;
            });

        $grafik = $this->grafikPeminjaman($dari, $sampai);

        return view('admin.laporan.index', compact(
            'dari', 'sampai', 'totalPinjam', 'bukuDipinjam', 'totalKembali', 'denda', 'terlambatSekarang',
            'rekapDenda', 'bukuTerpopuler', 'anggotaTeraktif', 'daftarTerlambat', 'grafik'
        ));
    }

    public function peminjaman(Request $request)
    {
        [$dari, $sampai] = $this->periode($request);
        $status = $request->input('status');

        $baris = $this->dataPeminjaman($dari, $sampai, $status);

        return view('admin.laporan.peminjaman', compact('dari', 'sampai', 'status', 'baris'));
    }

    public function denda(Request $request)
    {
        [$dari, $sampai] = $this->periode($request);
        $status = $request->input('status');

        $baris = $this->dataDenda($dari, $sampai, $status);

        $total = [
            'tagihan' => $baris->sum('jumlah_denda'),
            'dibayar' => $baris->sum('jumlah_dibayar'),
        ];

        return view('admin.laporan.denda', compact('dari', 'sampai', 'status', 'baris', 'total'));
    }

    /** Ekspor CSV (bisa dibuka di Excel). */
    public function export(Request $request, string $jenis)
    {
        abort_unless(in_array($jenis, ['peminjaman', 'denda'], true), 404);

        [$dari, $sampai] = $this->periode($request);
        $status = $request->input('status');
        $nama   = "laporan-{$jenis}-{$dari}-sd-{$sampai}.csv";

        return response()->streamDownload(function () use ($jenis, $dari, $sampai, $status) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // BOM agar Excel membaca UTF-8

            if ($jenis === 'peminjaman') {
                fputcsv($out, ['Kode Transaksi', 'Anggota', 'No. Kartu', 'Tanggal Pinjam', 'Jatuh Tempo', 'Tanggal Kembali', 'Status', 'Buku']);
                foreach ($this->dataPeminjaman($dari, $sampai, $status) as $r) {
                    fputcsv($out, [$r->kode_transaksi, $r->nama_anggota, $r->no_kartu_member, $r->tanggal_pinjam,
                        $r->tanggal_jatuh_tempo, $r->tanggal_kembali, $r->status_tampil, $r->buku]);
                }
            } else {
                fputcsv($out, ['Tanggal', 'Anggota', 'Kode Transaksi', 'Buku', 'Jenis', 'Jumlah Denda', 'Dibayar', 'Sisa', 'Status']);
                foreach ($this->dataDenda($dari, $sampai, $status) as $r) {
                    fputcsv($out, [Carbon::parse($r->created_at)->format('Y-m-d'), $r->nama_anggota, $r->kode_transaksi, $r->judul,
                        $r->jenis_denda, $r->jumlah_denda, $r->jumlah_dibayar, $r->jumlah_denda - $r->jumlah_dibayar, $r->status_pembayaran]);
                }
            }

            fclose($out);
        }, $nama, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function periode(Request $request): array
    {
        $request->validate([
            'dari'   => ['nullable', 'date'],
            'sampai' => ['nullable', 'date', 'after_or_equal:dari'],
        ], [
            'dari.date'             => 'Tanggal awal tidak valid.',
            'sampai.date'           => 'Tanggal akhir tidak valid.',
            'sampai.after_or_equal' => 'Tanggal akhir tidak boleh sebelum tanggal awal.',
        ]);

        $dari   = $request->filled('dari') ? Carbon::parse($request->dari) : Carbon::today()->startOfMonth();
        $sampai = $request->filled('sampai') ? Carbon::parse($request->sampai) : Carbon::today();

        return [$dari->toDateString(), $sampai->toDateString()];
    }

    private function dataPeminjaman(string $dari, string $sampai, ?string $status)
    {
        $hariIni = Carbon::today()->toDateString();

        $baris = DB::table('peminjamans as p')
            ->join('members as m', 'm.id', '=', 'p.member_id')
            ->join('users as u', 'u.id', '=', 'm.user_id')
            ->whereNull('p.deleted_at')
            ->whereBetween('p.tanggal_pinjam', [$dari, $sampai])
            ->when($status === 'Terlambat', fn ($q) => $q->where('p.status', 'Aktif')->where('p.tanggal_jatuh_tempo', '<', $hariIni))
            ->when(in_array($status, ['Aktif', 'Selesai'], true), fn ($q) => $q->where('p.status', $status))
            ->orderBy('p.tanggal_pinjam')
            ->orderBy('p.id')
            ->limit(2000)
            ->get(['p.id', 'p.kode_transaksi', 'p.tanggal_pinjam', 'p.tanggal_jatuh_tempo', 'p.tanggal_kembali', 'p.status',
                'u.nama as nama_anggota', 'm.no_kartu_member']);

        // Daftar judul per peminjaman diambil terpisah agar tidak bergantung pada fungsi khusus satu jenis database
        $judul = DB::table('detail_peminjamans as d')
            ->join('eksemplar_bukus as e', 'e.id', '=', 'd.eksemplar_id')
            ->join('books as b', 'b.id', '=', 'e.buku_id')
            ->whereIn('d.peminjaman_id', $baris->pluck('id'))
            ->whereNull('d.deleted_at')
            ->orderBy('b.judul')
            ->get(['d.peminjaman_id', 'b.judul'])
            ->groupBy('peminjaman_id');

        return $baris->map(function ($r) use ($judul, $hariIni) {
            $r->buku = ($judul[$r->id] ?? collect())->pluck('judul')->join('; ');
            $r->status_tampil = ($r->status === 'Aktif' && $r->tanggal_jatuh_tempo < $hariIni) ? 'Terlambat' : $r->status;
            return $r;
        });
    }

    private function dataDenda(string $dari, string $sampai, ?string $status)
    {
        return DB::table('dendas as d')
            ->join('detail_pengembalians as dg', 'dg.id', '=', 'd.detail_pengembalian_id')
            ->join('pengembalians as pg', 'pg.id', '=', 'dg.pengembalian_id')
            ->join('peminjamans as p', 'p.id', '=', 'pg.peminjaman_id')
            ->join('members as m', 'm.id', '=', 'p.member_id')
            ->join('users as u', 'u.id', '=', 'm.user_id')
            ->join('detail_peminjamans as dp', 'dp.id', '=', 'dg.detail_peminjaman_id')
            ->join('eksemplar_bukus as e', 'e.id', '=', 'dp.eksemplar_id')
            ->join('books as b', 'b.id', '=', 'e.buku_id')
            ->whereNull('d.deleted_at')
            ->whereBetween('d.created_at', [$dari . ' 00:00:00', $sampai . ' 23:59:59'])
            ->when(in_array($status, ['Belum Bayar', 'Sebagian', 'Lunas'], true), fn ($q) => $q->where('d.status_pembayaran', $status))
            ->orderBy('d.created_at')
            ->limit(2000)
            ->get(['d.id', 'd.jenis_denda', 'd.jumlah_denda', 'd.jumlah_dibayar', 'd.status_pembayaran', 'd.created_at',
                'u.nama as nama_anggota', 'p.kode_transaksi', 'b.judul']);
    }

    /** Jumlah peminjaman per hari (periode pendek) atau per bulan (periode panjang). */
    private function grafikPeminjaman(string $dari, string $sampai): array
    {
        $awal  = Carbon::parse($dari);
        $akhir = Carbon::parse($sampai);

        $perHari = DB::table('peminjamans')
            ->whereNull('deleted_at')
            ->whereBetween('tanggal_pinjam', [$dari, $sampai])
            ->groupBy('tanggal_pinjam')
            ->selectRaw('tanggal_pinjam as tgl, COUNT(*) as total')
            ->pluck('total', 'tgl');

        $label = [];
        $data  = [];
        $satuan = 'hari';

        if ($awal->diffInDays($akhir) <= 62) {
            for ($t = $awal->copy(); $t->lte($akhir); $t->addDay()) {
                $label[] = $t->format('d M');
                $data[]  = (int) ($perHari[$t->toDateString()] ?? 0);
            }
        } else {
            $satuan = 'bulan';
            $perBulan = [];
            foreach ($perHari as $tgl => $total) {
                $kunci = Carbon::parse($tgl)->format('Y-m');
                $perBulan[$kunci] = ($perBulan[$kunci] ?? 0) + $total;
            }
            for ($t = $awal->copy()->startOfMonth(); $t->lte($akhir); $t->addMonth()) {
                $label[] = $t->format('M Y');
                $data[]  = (int) ($perBulan[$t->format('Y-m')] ?? 0);
            }
        }

        return ['labels' => $label, 'data' => $data, 'satuan' => $satuan];
    }
}