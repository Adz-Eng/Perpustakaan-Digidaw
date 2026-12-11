<?php

namespace App\Http\Controllers;

use App\Models\Denda;
use App\Models\DetailPeminjaman;
use App\Models\DetailPengembalian;
use App\Models\EksemplarBuku;
use App\Models\Pengembalian;
use App\Support\Sirkulasi;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PengembalianController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->input('q'));

        $pengembalian = DB::table('pengembalians as pg')
            ->join('peminjamans as p', 'p.id', '=', 'pg.peminjaman_id')
            ->join('members as m', 'm.id', '=', 'p.member_id')
            ->join('users as u', 'u.id', '=', 'm.user_id')
            ->whereNull('pg.deleted_at')
            ->select(
                'pg.*',
                'p.kode_transaksi',
                'u.nama as nama_anggota',
                DB::raw('(SELECT COUNT(*) FROM detail_pengembalians x WHERE x.pengembalian_id = pg.id AND x.deleted_at IS NULL) as jumlah_buku'),
                DB::raw('(SELECT COALESCE(SUM(dn.jumlah_denda), 0) FROM dendas dn
                          JOIN detail_pengembalians x ON x.id = dn.detail_pengembalian_id
                          WHERE x.pengembalian_id = pg.id AND dn.deleted_at IS NULL) as total_denda')
            )
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($w) use ($q) {
                    $w->where('pg.kode_pengembalian', 'like', "%{$q}%")
                        ->orWhere('p.kode_transaksi', 'like', "%{$q}%")
                        ->orWhere('u.nama', 'like', "%{$q}%");
                });
            })
            ->orderByDesc('pg.waktu_pengembalian')
            ->orderByDesc('pg.id')
            ->paginate(10)
            ->withQueryString();

        return view('admin.pengembalian.index', compact('pengembalian', 'q'));
    }

    public function create(Request $request)
    {
        $aktif = DB::table('peminjamans as p')
            ->join('members as m', 'm.id', '=', 'p.member_id')
            ->join('users as u', 'u.id', '=', 'm.user_id')
            ->whereNull('p.deleted_at')
            ->where('p.status', 'Aktif')
            ->orderBy('p.tanggal_jatuh_tempo')
            ->get(['p.id', 'p.kode_transaksi', 'p.tanggal_jatuh_tempo', 'u.nama as nama_anggota']);

        $peminjaman = null;
        $items = collect();
        $hariTerlambat = 0;

        if ($id = $request->input('peminjaman_id')) {
            $peminjaman = DB::table('peminjamans as p')
                ->join('members as m', 'm.id', '=', 'p.member_id')
                ->join('users as u', 'u.id', '=', 'm.user_id')
                ->where('p.id', $id)
                ->whereNull('p.deleted_at')
                ->where('p.status', 'Aktif')
                ->select('p.*', 'u.nama as nama_anggota', 'm.no_kartu_member')
                ->first();

            if (! $peminjaman) {
                return redirect()->route('pengembalian.create')
                    ->with('error', 'Peminjaman tidak ditemukan atau sudah selesai.');
            }

            $items = DB::table('detail_peminjamans as d')
                ->join('eksemplar_bukus as e', 'e.id', '=', 'd.eksemplar_id')
                ->join('books as b', 'b.id', '=', 'e.buku_id')
                ->where('d.peminjaman_id', $id)
                ->whereNull('d.deleted_at')
                ->where('d.status', 'Dipinjam')
                ->orderBy('b.judul')
                ->get(['d.id', 'e.kode_barcode', 'b.judul', 'b.harga']);

            $hariTerlambat = Sirkulasi::hariTerlambat($peminjaman->tanggal_jatuh_tempo);
        }

        return view('admin.pengembalian.create', [
            'aktif'         => $aktif,
            'peminjaman'    => $peminjaman,
            'items'         => $items,
            'hariTerlambat' => $hariTerlambat,
            'dendaPerHari'  => (int) config('perpustakaan.denda_per_hari'),
            'dendaRusak'    => (int) config('perpustakaan.denda_rusak'),
            'dendaHilang'   => (int) config('perpustakaan.denda_hilang'),
            'pakaiHarga'    => (bool) config('perpustakaan.denda_hilang_pakai_harga'),
            'statusList'    => DetailPengembalian::STATUS,
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'peminjaman_id'  => ['required', Rule::exists('peminjamans', 'id')->whereNull('deleted_at')],
            'item'           => ['required', 'array'],
            'item.*.status'  => ['nullable', Rule::in(DetailPengembalian::STATUS)],
            'item.*.catatan' => ['nullable', 'string', 'max:500'],
            'item.*.denda'   => ['nullable', 'numeric', 'min:0', 'max:99999999'],
        ], [
            'peminjaman_id.required' => 'Peminjaman wajib dipilih.',
            'item.required'          => 'Pilih minimal satu buku yang dikembalikan.',
            'item.*.status.in'       => 'Status pengembalian tidak valid.',
            'item.*.catatan.max'     => 'Catatan maksimal 500 karakter.',
            'item.*.denda.numeric'   => 'Denda harus berupa angka.',
            'item.*.denda.min'       => 'Denda tidak boleh negatif.',
        ]);

        $dipilih = collect($request->input('item'))->filter(fn ($i) => ! empty($i['ikut']));

        if ($dipilih->isEmpty()) {
            $this->gagal('item', 'Pilih minimal satu buku yang dikembalikan.');
        }

        foreach ($dipilih as $i) {
            if (empty($i['status'])) {
                $this->gagal('item', 'Tentukan kondisi untuk setiap buku yang dikembalikan.');
            }
        }

        $peminjamanId = (int) $request->input('peminjaman_id');

        $pengembalian = DB::transaction(function () use ($peminjamanId, $dipilih) {
            $peminjaman = DB::table('peminjamans')
                ->where('id', $peminjamanId)
                ->whereNull('deleted_at')
                ->lockForUpdate()
                ->first();

            if (! $peminjaman || $peminjaman->status !== 'Aktif') {
                $this->gagal('peminjaman_id', 'Peminjaman ini sudah selesai atau tidak ditemukan.');
            }

            $ids = $dipilih->keys()->map(fn ($k) => (int) $k)->all();

            $details = DetailPeminjaman::where('peminjaman_id', $peminjamanId)
                ->where('status', 'Dipinjam')
                ->whereIn('id', $ids)
                ->with('eksemplar.buku')
                ->get()
                ->keyBy('id');

            if ($details->count() !== count($ids)) {
                $this->gagal('item', 'Sebagian buku sudah dikembalikan atau bukan bagian dari peminjaman ini.');
            }

            $hariTerlambat = Sirkulasi::hariTerlambat($peminjaman->tanggal_jatuh_tempo);
            $dendaPerHari  = (int) config('perpustakaan.denda_per_hari');

            $pengembalian = Pengembalian::create([
                'kode_pengembalian'  => Sirkulasi::kodeBaru('pengembalians', 'kode_pengembalian', 'KMB'),
                'petugas_id'         => auth()->id(),
                'peminjaman_id'      => $peminjamanId,
                'waktu_pengembalian' => now(),
            ]);

            $bukuIds = [];

            foreach ($details as $detailId => $detail) {
                $input  = $dipilih[$detailId];
                $status = $input['status'];

                $dp = DetailPengembalian::create([
                    'pengembalian_id'      => $pengembalian->id,
                    'detail_peminjaman_id' => $detail->id,
                    'status_penyelesaian'  => $status,
                    'catatan_kondisi'      => $input['catatan'] ?? null,
                ]);

                $detail->update(['status' => 'Dikembalikan']);

                // Kondisi dan status eksemplar setelah dikembalikan
                $eksemplar = $detail->eksemplar;
                $eksemplar->update(match ($status) {
                    'Dikembalikan Bagus' => ['kondisi_fisik' => 'Bagus', 'status' => 'Tersedia'],
                    'Dikembalikan Rusak' => ['kondisi_fisik' => 'Rusak', 'status' => 'Perawatan'],
                    default              => ['kondisi_fisik' => 'Hilang', 'status' => 'Perawatan'],
                });
                $bukuIds[$eksemplar->buku_id] = true;

                // Denda keterlambatan (per buku per hari)
                if ($hariTerlambat > 0 && $dendaPerHari > 0) {
                    Denda::create([
                        'detail_pengembalian_id' => $dp->id,
                        'jenis_denda'            => 'Terlambat',
                        'jumlah_denda'           => $hariTerlambat * $dendaPerHari,
                        'jumlah_dibayar'         => 0,
                        'status_pembayaran'      => 'Belum Bayar',
                        'keterangan'             => "Terlambat {$hariTerlambat} hari × " . Sirkulasi::rupiah($dendaPerHari),
                    ]);
                }

                // Denda kerusakan / kehilangan
                if ($status !== 'Dikembalikan Bagus') {
                    $rusak   = $status === 'Dikembalikan Rusak';
                    $bawaan  = (int) config($rusak ? 'perpustakaan.denda_rusak' : 'perpustakaan.denda_hilang');

                    // Buku hilang: pakai harga buku bila terisi dan pengaturannya aktif
                    if (! $rusak && config('perpustakaan.denda_hilang_pakai_harga')) {
                        $harga = (float) ($eksemplar->buku->harga ?? 0);
                        if ($harga > 0) {
                            $bawaan = $harga;
                        }
                    }
                    $jumlah  = ($input['denda'] ?? '') === '' ? $bawaan : (float) $input['denda'];

                    if ($jumlah > 0) {
                        Denda::create([
                            'detail_pengembalian_id' => $dp->id,
                            'jenis_denda'            => $rusak ? 'Rusak' : 'Hilang',
                            'jumlah_denda'           => $jumlah,
                            'jumlah_dibayar'         => 0,
                            'status_pembayaran'      => 'Belum Bayar',
                            'keterangan'             => $input['catatan'] ?? null,
                        ]);
                    }
                }
            }

            // Peminjaman selesai jika semua buku sudah kembali
            $masihAda = DetailPeminjaman::where('peminjaman_id', $peminjamanId)->where('status', 'Dipinjam')->exists();
            if (! $masihAda) {
                DB::table('peminjamans')->where('id', $peminjamanId)->update([
                    'status'          => 'Selesai',
                    'tanggal_kembali' => Carbon::today()->toDateString(),
                    'updated_at'      => now(),
                ]);
            }

            foreach (array_keys($bukuIds) as $bukuId) {
                EksemplarBuku::sinkronStok((int) $bukuId);
            }

            return $pengembalian;
        });

        $totalDenda = DB::table('dendas as d')
            ->join('detail_pengembalians as dg', 'dg.id', '=', 'd.detail_pengembalian_id')
            ->where('dg.pengembalian_id', $pengembalian->id)
            ->whereNull('d.deleted_at')
            ->sum('d.jumlah_denda');

        $pesan = 'Pengembalian ' . $pengembalian->kode_pengembalian . ' berhasil dicatat.';
        if ($totalDenda > 0) {
            $pesan .= ' Total denda: ' . Sirkulasi::rupiah($totalDenda) . '.';
        }

        return redirect()->route('pengembalian.show', $pengembalian->id)->with('success', $pesan);
    }

    public function show($id)
    {
        $pengembalian = DB::table('pengembalians as pg')
            ->join('peminjamans as p', 'p.id', '=', 'pg.peminjaman_id')
            ->join('members as m', 'm.id', '=', 'p.member_id')
            ->join('users as u', 'u.id', '=', 'm.user_id')
            ->leftJoin('users as pt', 'pt.id', '=', 'pg.petugas_id')
            ->where('pg.id', $id)
            ->whereNull('pg.deleted_at')
            ->select('pg.*', 'p.id as peminjaman_id', 'p.kode_transaksi', 'p.tanggal_jatuh_tempo',
                'u.nama as nama_anggota', 'm.no_kartu_member', 'pt.nama as nama_petugas')
            ->first();

        abort_if(! $pengembalian, 404);

        $items = DB::table('detail_pengembalians as dg')
            ->join('detail_peminjamans as dp', 'dp.id', '=', 'dg.detail_peminjaman_id')
            ->join('eksemplar_bukus as e', 'e.id', '=', 'dp.eksemplar_id')
            ->join('books as b', 'b.id', '=', 'e.buku_id')
            ->where('dg.pengembalian_id', $id)
            ->whereNull('dg.deleted_at')
            ->orderBy('b.judul')
            ->get(['dg.id', 'dg.status_penyelesaian', 'dg.catatan_kondisi', 'e.kode_barcode', 'b.id as buku_id', 'b.judul']);

        $dendas = DB::table('dendas as d')
            ->join('detail_pengembalians as dg', 'dg.id', '=', 'd.detail_pengembalian_id')
            ->where('dg.pengembalian_id', $id)
            ->whereNull('d.deleted_at')
            ->get(['d.id', 'd.detail_pengembalian_id', 'd.jenis_denda', 'd.jumlah_denda', 'd.jumlah_dibayar', 'd.status_pembayaran'])
            ->groupBy('detail_pengembalian_id');

        return view('admin.pengembalian.show', compact('pengembalian', 'items', 'dendas'));
    }

    private function gagal(string $field, string $pesan): never
    {
        throw ValidationException::withMessages([$field => $pesan]);
    }
}