<?php

namespace App\Http\Controllers;

use App\Models\DetailPeminjaman;
use App\Models\EksemplarBuku;
use App\Models\Peminjaman;
use App\Support\Sirkulasi;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PeminjamanController extends Controller
{
    public function index(Request $request)
    {
        $q       = trim((string) $request->input('q'));
        $status  = $request->input('status');
        $hariIni = Carbon::today()->toDateString();

        $peminjaman = DB::table('peminjamans as p')
            ->join('members as m', 'm.id', '=', 'p.member_id')
            ->join('users as u', 'u.id', '=', 'm.user_id')
            ->whereNull('p.deleted_at')
            ->select(
                'p.*',
                'u.nama as nama_anggota',
                'm.no_kartu_member',
                DB::raw('(SELECT COUNT(*) FROM detail_peminjamans d WHERE d.peminjaman_id = p.id AND d.deleted_at IS NULL) as jumlah_buku')
            )
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($w) use ($q) {
                    $w->where('p.kode_transaksi', 'like', "%{$q}%")
                        ->orWhere('u.nama', 'like', "%{$q}%")
                        ->orWhere('m.no_kartu_member', 'like', "%{$q}%");
                });
            })
            ->when($status === 'Terlambat', fn ($query) => $query->where('p.status', 'Aktif')->where('p.tanggal_jatuh_tempo', '<', $hariIni))
            ->when(in_array($status, ['Aktif', 'Selesai'], true), fn ($query) => $query->where('p.status', $status))
            ->orderByDesc('p.tanggal_pinjam')
            ->orderByDesc('p.id')
            ->paginate(10)
            ->withQueryString();

        $dasar = DB::table('peminjamans')->whereNull('deleted_at');
        $ringkasan = [
            'aktif'     => (clone $dasar)->where('status', 'Aktif')->count(),
            'terlambat' => (clone $dasar)->where('status', 'Aktif')->where('tanggal_jatuh_tempo', '<', $hariIni)->count(),
            'selesai'   => (clone $dasar)->where('status', 'Selesai')->count(),
        ];

        return view('admin.peminjaman.index', compact('peminjaman', 'q', 'status', 'ringkasan', 'hariIni'));
    }

    public function create(Request $request)
    {
        $anggota = DB::table('members as m')
            ->join('users as u', 'u.id', '=', 'm.user_id')
            ->whereNull('m.deleted_at')
            ->whereNull('u.deleted_at')
            ->where('u.status', 'Aktif')
            ->orderBy('u.nama')
            ->get(['m.id', 'm.no_kartu_member', 'm.limit_pinjam', 'u.nama'])
            ->map(function ($a) {
                $a->aktif = Sirkulasi::itemAktif($a->id);
                return $a;
            });

        $eksemplarTersedia = DB::table('eksemplar_bukus as e')
            ->join('books as b', 'b.id', '=', 'e.buku_id')
            ->join('rak_bukus as r', 'r.id', '=', 'e.rak_id')
            ->whereNull('e.deleted_at')
            ->whereNull('b.deleted_at')
            ->where('e.status', 'Tersedia')
            ->where('e.kondisi_fisik', 'Bagus')
            ->orderBy('b.judul')
            ->orderBy('e.kode_barcode')
            ->get(['e.id', 'e.buku_id', 'e.kode_barcode as barcode', 'b.judul', 'r.nama_rak as rak', 'r.kode_rak'])
            ->map(function ($e) {
                $e->rak .= ' (' . $e->kode_rak . ')';
                return $e;
            });

        // Semua judul bisa dipilih, termasuk yang belum punya eksemplar
        $daftarBuku = DB::table('books')
            ->whereNull('deleted_at')
            ->orderBy('judul')
            ->get(['id', 'judul', 'total_stok']);

        return view('admin.peminjaman.create', [
            'daftarBuku'        => $daftarBuku,
            'anggota'           => $anggota,
            'eksemplarTersedia' => $eksemplarTersedia,
            'lamaBawaan'        => config('perpustakaan.lama_pinjam_hari'),
            'lamaMaks'          => config('perpustakaan.maks_lama_pinjam'),
            'memberDipilih'     => $request->input('member_id'),
        ]);
    }

    public function store(Request $request)
    {
        $lamaMaks = (int) config('perpustakaan.maks_lama_pinjam');

        $data = $request->validate([
            'member_id'      => ['required', Rule::exists('members', 'id')->whereNull('deleted_at')],
            'lama_pinjam'    => ['required', 'integer', 'min:1', 'max:' . $lamaMaks],
            'eksemplar_id'   => ['required', 'array', 'min:1', 'max:20'],
            'eksemplar_id.*' => ['integer', 'distinct', Rule::exists('eksemplar_bukus', 'id')->whereNull('deleted_at')],
        ], [
            'member_id.required'      => 'Anggota wajib dipilih.',
            'member_id.exists'        => 'Anggota tidak valid.',
            'lama_pinjam.required'    => 'Lama pinjam wajib diisi.',
            'lama_pinjam.min'         => 'Lama pinjam minimal 1 hari.',
            'lama_pinjam.max'         => "Lama pinjam maksimal {$lamaMaks} hari.",
            'eksemplar_id.required'   => 'Pilih minimal satu buku yang dipinjam.',
            'eksemplar_id.min'        => 'Pilih minimal satu buku yang dipinjam.',
            'eksemplar_id.max'        => 'Maksimal 20 buku dalam satu transaksi.',
            'eksemplar_id.*.distinct' => 'Ada eksemplar yang dipilih lebih dari sekali.',
        ]);

        $peminjaman = DB::transaction(function () use ($data) {
            $anggota = DB::table('members as m')
                ->join('users as u', 'u.id', '=', 'm.user_id')
                ->where('m.id', $data['member_id'])
                ->lockForUpdate()
                ->select('m.id', 'm.limit_pinjam', 'u.nama', 'u.status')
                ->first();

            if (! $anggota || $anggota->status !== 'Aktif') {
                $this->gagal('member_id', 'Akun anggota tidak aktif.');
            }

            if (config('perpustakaan.blokir_jika_ada_terlambat') && Sirkulasi::punyaTerlambat($anggota->id)) {
                $this->gagal('member_id', "{$anggota->nama} masih memiliki peminjaman yang terlambat dikembalikan.");
            }

            if (config('perpustakaan.blokir_jika_ada_denda') && ($sisa = Sirkulasi::dendaBelumLunas($anggota->id)) > 0) {
                $this->gagal('member_id', "{$anggota->nama} masih memiliki denda belum lunas sebesar " . Sirkulasi::rupiah($sisa) . '.');
            }

            $jumlahBaru = count($data['eksemplar_id']);
            $sisaKuota  = $anggota->limit_pinjam - Sirkulasi::itemAktif($anggota->id);

            if ($jumlahBaru > $sisaKuota) {
                $this->gagal('eksemplar_id', "Batas pinjam {$anggota->nama} adalah {$anggota->limit_pinjam} buku (sisa kuota: " . max(0, $sisaKuota) . ').');
            }

            $eksemplar = EksemplarBuku::whereIn('id', $data['eksemplar_id'])->lockForUpdate()->get();

            foreach ($eksemplar as $e) {
                if ($e->status !== 'Tersedia' || $e->kondisi_fisik !== 'Bagus') {
                    $this->gagal('eksemplar_id', "Eksemplar {$e->kode_barcode} sedang tidak tersedia untuk dipinjam.");
                }
            }

            $tanggal = Carbon::today();

            $peminjaman = Peminjaman::create([
                'kode_transaksi'      => Sirkulasi::kodeBaru('peminjamans', 'kode_transaksi', 'PJM'),
                'member_id'           => $anggota->id,
                'petugas_id'          => auth()->id(),
                'status'              => 'Aktif',
                'tanggal_pinjam'      => $tanggal->toDateString(),
                'tanggal_jatuh_tempo' => $tanggal->copy()->addDays((int) $data['lama_pinjam'])->toDateString(),
            ]);

            foreach ($eksemplar as $e) {
                DetailPeminjaman::create([
                    'peminjaman_id' => $peminjaman->id,
                    'eksemplar_id'  => $e->id,
                    'status'        => 'Dipinjam',
                ]);
                $e->update(['status' => 'Dipinjam']);
            }

            foreach ($eksemplar->pluck('buku_id')->unique() as $bukuId) {
                EksemplarBuku::sinkronStok((int) $bukuId);
            }

            return $peminjaman;
        });

        return redirect()->route('peminjaman.show', $peminjaman->id)
            ->with('success', 'Peminjaman ' . $peminjaman->kode_transaksi . ' berhasil dicatat. Jatuh tempo: ' . Carbon::parse($peminjaman->tanggal_jatuh_tempo)->format('d M Y') . '.');
    }

    public function show($id)
    {
        $peminjaman = $this->cari($id);

        $items = DB::table('detail_peminjamans as d')
            ->join('eksemplar_bukus as e', 'e.id', '=', 'd.eksemplar_id')
            ->join('books as b', 'b.id', '=', 'e.buku_id')
            ->join('rak_bukus as r', 'r.id', '=', 'e.rak_id')
            ->where('d.peminjaman_id', $id)
            ->whereNull('d.deleted_at')
            ->orderBy('b.judul')
            ->get(['d.id', 'd.status', 'e.kode_barcode', 'b.id as buku_id', 'b.judul', 'r.nama_rak', 'r.kode_rak']);

        $pengembalian = DB::table('pengembalians')
            ->where('peminjaman_id', $id)
            ->whereNull('deleted_at')
            ->orderBy('waktu_pengembalian')
            ->get(['id', 'kode_pengembalian', 'waktu_pengembalian']);

        $denda = DB::table('dendas as d')
            ->join('detail_pengembalians as dg', 'dg.id', '=', 'd.detail_pengembalian_id')
            ->join('pengembalians as pg', 'pg.id', '=', 'dg.pengembalian_id')
            ->where('pg.peminjaman_id', $id)
            ->whereNull('d.deleted_at')
            ->selectRaw('COALESCE(SUM(d.jumlah_denda), 0) as total, COALESCE(SUM(d.jumlah_dibayar), 0) as dibayar')
            ->first();

        $hariTerlambat = $peminjaman->status === 'Aktif' ? Sirkulasi::hariTerlambat($peminjaman->tanggal_jatuh_tempo) : 0;
        $bisaBatal     = $peminjaman->status === 'Aktif' && $pengembalian->isEmpty();

        return view('admin.peminjaman.show', [
            'peminjaman'    => $peminjaman,
            'items'         => $items,
            'pengembalian'  => $pengembalian,
            'denda'         => $denda,
            'hariTerlambat' => $hariTerlambat,
            'bisaBatal'     => $bisaBatal,
            'lamaMaks'      => config('perpustakaan.maks_lama_pinjam'),
        ]);
    }

    /** Memperpanjang jatuh tempo (hanya jika belum terlambat). */
    public function perpanjang(Request $request, $id)
    {
        $peminjaman = $this->cari($id);

        if ($peminjaman->status !== 'Aktif') {
            return back()->with('error', 'Peminjaman yang sudah selesai tidak bisa diperpanjang.');
        }

        if (Sirkulasi::hariTerlambat($peminjaman->tanggal_jatuh_tempo) > 0) {
            return back()->with('error', 'Peminjaman yang sudah terlambat tidak bisa diperpanjang. Proses pengembalian terlebih dahulu.');
        }

        $batas = Carbon::today()->addDays((int) config('perpustakaan.maks_lama_pinjam'))->toDateString();

        $data = $request->validate([
            'tanggal_jatuh_tempo' => ['required', 'date', 'after:' . $peminjaman->tanggal_jatuh_tempo, 'before_or_equal:' . $batas],
        ], [
            'tanggal_jatuh_tempo.required'        => 'Tanggal jatuh tempo baru wajib diisi.',
            'tanggal_jatuh_tempo.date'            => 'Tanggal tidak valid.',
            'tanggal_jatuh_tempo.after'           => 'Tanggal baru harus setelah jatuh tempo saat ini.',
            'tanggal_jatuh_tempo.before_or_equal' => 'Jatuh tempo maksimal ' . Carbon::parse($batas)->format('d M Y') . '.',
        ]);

        DB::table('peminjamans')->where('id', $id)->update([
            'tanggal_jatuh_tempo' => $data['tanggal_jatuh_tempo'],
            'updated_at'          => now(),
        ]);

        return redirect()->route('peminjaman.show', $id)
            ->with('success', 'Jatuh tempo diperpanjang sampai ' . Carbon::parse($data['tanggal_jatuh_tempo'])->format('d M Y') . '.');
    }

    /** Membatalkan peminjaman yang belum ada pengembalian sama sekali. */
    public function destroy($id)
    {
        $peminjaman = $this->cari($id);

        $sudahDikembalikan = DB::table('pengembalians')->where('peminjaman_id', $id)->whereNull('deleted_at')->exists();

        if ($sudahDikembalikan || $peminjaman->status !== 'Aktif') {
            return redirect()->route('peminjaman.show', $id)
                ->with('error', 'Peminjaman yang sudah memiliki pengembalian tidak bisa dihapus.');
        }

        DB::transaction(function () use ($id) {
            $eksemplarIds = DB::table('detail_peminjamans')
                ->where('peminjaman_id', $id)->whereNull('deleted_at')->pluck('eksemplar_id');

            EksemplarBuku::whereIn('id', $eksemplarIds)->where('status', 'Dipinjam')->update(['status' => 'Tersedia']);

            $now = now();
            DB::table('detail_peminjamans')->where('peminjaman_id', $id)->whereNull('deleted_at')
                ->update(['deleted_at' => $now, 'updated_at' => $now]);
            DB::table('peminjamans')->where('id', $id)
                ->update(['deleted_at' => $now, 'updated_at' => $now]);

            $bukuIds = EksemplarBuku::withTrashed()->whereIn('id', $eksemplarIds)->pluck('buku_id')->unique();
            foreach ($bukuIds as $bukuId) {
                EksemplarBuku::sinkronStok((int) $bukuId);
            }
        });

        return redirect()->route('peminjaman.index')
            ->with('success', 'Peminjaman ' . $peminjaman->kode_transaksi . ' dibatalkan dan stok dikembalikan.');
    }

    private function cari($id): object
    {
        $peminjaman = DB::table('peminjamans as p')
            ->join('members as m', 'm.id', '=', 'p.member_id')
            ->join('users as u', 'u.id', '=', 'm.user_id')
            ->leftJoin('users as pt', 'pt.id', '=', 'p.petugas_id')
            ->where('p.id', $id)
            ->whereNull('p.deleted_at')
            ->select('p.*', 'u.nama as nama_anggota', 'm.no_kartu_member', 'pt.nama as nama_petugas')
            ->first();

        abort_if(! $peminjaman, 404);

        return $peminjaman;
    }

    private function gagal(string $field, string $pesan): never
    {
        throw ValidationException::withMessages([$field => $pesan]);
    }
}