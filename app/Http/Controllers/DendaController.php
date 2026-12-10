<?php

namespace App\Http\Controllers;

use App\Models\Denda;
use App\Support\Sirkulasi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DendaController extends Controller
{
    private const STATUS = ['Belum Bayar', 'Sebagian', 'Lunas'];
    private const JENIS  = ['Terlambat', 'Rusak', 'Hilang'];

    public function index(Request $request)
    {
        $q      = trim((string) $request->input('q'));
        $status = $request->input('status');
        $jenis  = $request->input('jenis');

        $denda = $this->queryDasar()
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($w) use ($q) {
                    $w->where('u.nama', 'like', "%{$q}%")
                        ->orWhere('m.no_kartu_member', 'like', "%{$q}%")
                        ->orWhere('p.kode_transaksi', 'like', "%{$q}%")
                        ->orWhere('b.judul', 'like', "%{$q}%");
                });
            })
            ->when(in_array($status, self::STATUS, true), fn ($query) => $query->where('d.status_pembayaran', $status))
            ->when(in_array($jenis, self::JENIS, true), fn ($query) => $query->where('d.jenis_denda', $jenis))
            ->orderByRaw("CASE d.status_pembayaran WHEN 'Lunas' THEN 1 ELSE 0 END")
            ->orderByDesc('d.created_at')
            ->paginate(10)
            ->withQueryString();

        $total = DB::table('dendas')->whereNull('deleted_at')
            ->selectRaw('COALESCE(SUM(jumlah_denda), 0) as tagihan, COALESCE(SUM(jumlah_dibayar), 0) as dibayar')
            ->first();

        return view('admin.denda.index', [
            'denda'      => $denda,
            'q'          => $q,
            'status'     => $status,
            'jenis'      => $jenis,
            'statusList' => self::STATUS,
            'jenisList'  => self::JENIS,
            'tagihan'    => (float) $total->tagihan,
            'dibayar'    => (float) $total->dibayar,
        ]);
    }

    public function show($id)
    {
        $denda = $this->cari($id);

        return view('admin.denda.show', compact('denda'));
    }

    public function edit($id)
    {
        $denda = $this->cari($id);

        return view('admin.denda.edit', compact('denda'));
    }

    /** Mengubah nominal / keterangan denda (misalnya keringanan). */
    public function update(Request $request, $id)
    {
        $denda = $this->cari($id);

        $data = $request->validate([
            'jumlah_denda' => ['required', 'numeric', 'min:0', 'max:99999999', 'gte:' . (float) $denda->jumlah_dibayar],
            'keterangan'   => ['nullable', 'string', 'max:1000'],
        ], [
            'jumlah_denda.required' => 'Jumlah denda wajib diisi.',
            'jumlah_denda.numeric'  => 'Jumlah denda harus berupa angka.',
            'jumlah_denda.gte'      => 'Jumlah denda tidak boleh lebih kecil dari yang sudah dibayar (' . Sirkulasi::rupiah($denda->jumlah_dibayar) . ').',
        ]);

        $jumlah  = (float) $data['jumlah_denda'];
        $dibayar = (float) $denda->jumlah_dibayar;

        DB::table('dendas')->where('id', $id)->update([
            'jumlah_denda'      => $jumlah,
            'keterangan'        => $data['keterangan'] ?? null,
            'status_pembayaran' => $this->statusBayar($jumlah, $dibayar),
            'updated_at'        => now(),
        ]);

        return redirect()->route('denda.show', $id)->with('success', 'Denda berhasil diperbarui.');
    }

    /** Mencatat pembayaran (cicilan atau pelunasan). */
    public function bayar(Request $request, $id)
    {
        $denda = $this->cari($id);

        $sisa = max(0, (float) $denda->jumlah_denda - (float) $denda->jumlah_dibayar);

        if ($sisa <= 0) {
            return back()->with('error', 'Denda ini sudah lunas.');
        }

        $jumlahBayar = $request->boolean('lunasi')
            ? $sisa
            : (float) $request->validate([
                'jumlah_bayar' => ['required', 'numeric', 'min:1', 'max:' . $sisa],
            ], [
                'jumlah_bayar.required' => 'Jumlah pembayaran wajib diisi.',
                'jumlah_bayar.numeric'  => 'Jumlah pembayaran harus berupa angka.',
                'jumlah_bayar.min'      => 'Jumlah pembayaran minimal Rp 1.',
                'jumlah_bayar.max'      => 'Pembayaran melebihi sisa denda (' . Sirkulasi::rupiah($sisa) . ').',
            ])['jumlah_bayar'];

        $dibayarBaru = (float) $denda->jumlah_dibayar + $jumlahBayar;

        DB::table('dendas')->where('id', $id)->update([
            'jumlah_dibayar'    => $dibayarBaru,
            'status_pembayaran' => $this->statusBayar((float) $denda->jumlah_denda, $dibayarBaru),
            'tanggal_bayar'     => now(),
            'updated_at'        => now(),
        ]);

        return redirect()->route('denda.show', $id)
            ->with('success', 'Pembayaran ' . Sirkulasi::rupiah($jumlahBayar) . ' berhasil dicatat.');
    }

    /** Membebaskan denda (soft delete), hanya jika belum ada pembayaran. */
    public function destroy($id)
    {
        $denda = $this->cari($id);

        if ((float) $denda->jumlah_dibayar > 0) {
            return redirect()->route('denda.show', $id)
                ->with('error', 'Denda yang sudah ada pembayarannya tidak bisa dihapus.');
        }

        Denda::whereKey($id)->first()?->delete();

        return redirect()->route('denda.index')->with('success', 'Denda berhasil dihapus.');
    }

    private function statusBayar(float $jumlah, float $dibayar): string
    {
        if ($dibayar >= $jumlah && $jumlah > 0) {
            return 'Lunas';
        }

        return $dibayar > 0 ? 'Sebagian' : 'Belum Bayar';
    }

    private function queryDasar()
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
            ->select(
                'd.*',
                'u.nama as nama_anggota',
                'm.no_kartu_member',
                'p.id as peminjaman_id',
                'p.kode_transaksi',
                'pg.id as pengembalian_id',
                'pg.kode_pengembalian',
                'b.judul',
                'e.kode_barcode'
            );
    }

    private function cari($id): object
    {
        $denda = $this->queryDasar()->where('d.id', $id)->first();

        abort_if(! $denda, 404);

        return $denda;
    }
}