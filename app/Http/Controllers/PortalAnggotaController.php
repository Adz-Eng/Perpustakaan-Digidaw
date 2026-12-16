<?php

namespace App\Http\Controllers;

use App\Support\Sirkulasi;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** Halaman untuk pengguna dengan role Anggota. Semua data dibatasi pada anggota yang sedang login. */
class PortalAnggotaController extends Controller
{
    public function dashboard()
    {
        $anggota = $this->anggota();

        $aktif = DB::table('peminjamans')
            ->where('member_id', $anggota->id)
            ->whereNull('deleted_at')
            ->where('status', 'Aktif')
            ->orderBy('tanggal_jatuh_tempo')
            ->get(['id', 'kode_transaksi', 'tanggal_pinjam', 'tanggal_jatuh_tempo']);

        $judul = DB::table('detail_peminjamans as d')
            ->join('eksemplar_bukus as e', 'e.id', '=', 'd.eksemplar_id')
            ->join('books as b', 'b.id', '=', 'e.buku_id')
            ->whereIn('d.peminjaman_id', $aktif->pluck('id'))
            ->whereNull('d.deleted_at')
            ->where('d.status', 'Dipinjam')
            ->orderBy('b.judul')
            ->get(['d.peminjaman_id', 'b.id as buku_id', 'b.judul'])
            ->groupBy('peminjaman_id');

        $hariIni = Carbon::today()->timestamp;

        $aktif = $aktif->map(function ($p) use ($judul, $hariIni) {
            $p->buku = $judul[$p->id] ?? collect();
            $p->hari_terlambat = Sirkulasi::hariTerlambat($p->tanggal_jatuh_tempo);
            $p->sisa_hari = (int) round((Carbon::parse($p->tanggal_jatuh_tempo)->startOfDay()->timestamp - $hariIni) / 86400);
            return $p;
        });

        // Satu baris per buku yang sedang dipinjam
        $barisAktif = $aktif->flatMap(function ($p) {
            return $p->buku->map(fn ($b) => (object) [
                'peminjaman_id'  => $p->id,
                'buku_id'        => $b->buku_id,
                'judul'          => $b->judul,
                'tanggal_pinjam' => $p->tanggal_pinjam,
                'jatuh_tempo'    => $p->tanggal_jatuh_tempo,
                'terlambat'      => $p->hari_terlambat,
            ]);
        })->values();

        $itemAktif = Sirkulasi::itemAktif($anggota->id);

        return view('portal.dashboard', [
            'anggota'     => $anggota,
            'namaDepan'   => Str::of($anggota->nama)->explode(' ')->first(),
            'aktif'       => $aktif,
            'barisAktif'  => $barisAktif,
            'terdekat'    => $aktif->first(),
            'itemAktif'   => $itemAktif,
            'sisaKuota'   => max(0, $anggota->limit_pinjam - $itemAktif),
            'dendaSisa'   => Sirkulasi::dendaBelumLunas($anggota->id),
            'terlambat'   => $aktif->where('hari_terlambat', '>', 0)->count(),
            'rekomendasi' => $this->rekomendasiBuku(),
            'aktivitas'   => $this->aktivitasTerbaru($anggota->id),
            'blokirDenda' => (bool) config('perpustakaan.blokir_jika_ada_denda'),
            'blokirTelat' => (bool) config('perpustakaan.blokir_jika_ada_terlambat'),
        ]);
    }

    /** Buku yang paling sering dipinjam (yang baru ditambahkan sebagai pembanding). */
    private function rekomendasiBuku()
    {
        return DB::table('books as b')
            ->whereNull('b.deleted_at')
            ->select(
                'b.id', 'b.judul', 'b.cover_image', 'b.stok_tersedia',
                DB::raw('(SELECT COUNT(*) FROM detail_peminjamans d
                          JOIN eksemplar_bukus e ON e.id = d.eksemplar_id
                          WHERE e.buku_id = b.id AND d.deleted_at IS NULL) as dipinjam'),
                DB::raw('(SELECT GROUP_CONCAT(p.nama_penulis SEPARATOR ", ")
                          FROM buku_penulis bp
                          JOIN authors p ON p.id = bp.penulis_id
                          WHERE bp.buku_id = b.id AND p.deleted_at IS NULL) as penulis')
            )
            ->orderByDesc('dipinjam')
            ->orderByDesc('b.created_at')
            ->limit(4)
            ->get();
    }

    /** Gabungan peminjaman, pengembalian, dan pembayaran denda milik anggota. */
    private function aktivitasTerbaru(int $memberId)
    {
        $aktivitas = collect();

        $pinjam = DB::table('peminjamans')
            ->where('member_id', $memberId)->whereNull('deleted_at')
            ->orderByDesc('created_at')->limit(5)
            ->get(['id', 'created_at']);

        $judul = DB::table('detail_peminjamans as d')
            ->join('eksemplar_bukus as e', 'e.id', '=', 'd.eksemplar_id')
            ->join('books as b', 'b.id', '=', 'e.buku_id')
            ->whereIn('d.peminjaman_id', $pinjam->pluck('id'))
            ->whereNull('d.deleted_at')
            ->orderBy('b.judul')
            ->get(['d.peminjaman_id', 'b.judul'])
            ->groupBy('peminjaman_id');

        foreach ($pinjam as $p) {
            $daftar = $judul[$p->id] ?? collect();
            $teks = 'Anda meminjam buku ' . ($daftar->first()->judul ?? '-');
            if ($daftar->count() > 1) {
                $teks .= ' dan ' . ($daftar->count() - 1) . ' buku lainnya';
            }
            $aktivitas->push([
                'waktu' => Carbon::parse($p->created_at), 'ikon' => 'bi-book-fill', 'warna' => 'primary',
                'teks'  => $teks, 'url' => route('member.peminjaman.show', $p->id),
            ]);
        }

        $kembali = DB::table('pengembalians as pg')
            ->join('peminjamans as p', 'p.id', '=', 'pg.peminjaman_id')
            ->where('p.member_id', $memberId)->whereNull('pg.deleted_at')
            ->orderByDesc('pg.waktu_pengembalian')->limit(5)
            ->get(['pg.waktu_pengembalian', 'p.id as peminjaman_id']);

        foreach ($kembali as $k) {
            $aktivitas->push([
                'waktu' => Carbon::parse($k->waktu_pengembalian), 'ikon' => 'bi-check-circle-fill', 'warna' => 'success',
                'teks'  => 'Buku berhasil dikembalikan', 'url' => route('member.peminjaman.show', $k->peminjaman_id),
            ]);
        }

        $bayar = DB::table('dendas as d')
            ->join('detail_pengembalians as dg', 'dg.id', '=', 'd.detail_pengembalian_id')
            ->join('pengembalians as pg', 'pg.id', '=', 'dg.pengembalian_id')
            ->join('peminjamans as p', 'p.id', '=', 'pg.peminjaman_id')
            ->where('p.member_id', $memberId)->whereNull('d.deleted_at')->whereNotNull('d.tanggal_bayar')
            ->orderByDesc('d.tanggal_bayar')->limit(5)
            ->get(['d.tanggal_bayar', 'd.status_pembayaran']);

        foreach ($bayar as $b) {
            $aktivitas->push([
                'waktu' => Carbon::parse($b->tanggal_bayar), 'ikon' => 'bi-info-circle-fill', 'warna' => 'info',
                'teks'  => $b->status_pembayaran === 'Lunas' ? 'Denda Anda telah dibayar' : 'Pembayaran sebagian denda diterima',
                'url'   => route('member.denda'),
            ]);
        }

        return $aktivitas->sortByDesc('waktu')->take(5)->values();
    }

    public function katalog(Request $request)
    {
        $this->anggota();

        $q        = trim((string) $request->input('q'));
        $kategori = $request->input('kategori');
        $tersedia = $request->boolean('tersedia');

        $buku = DB::table('books as b')
            ->whereNull('b.deleted_at')
            ->select(
                'b.id', 'b.judul', 'b.cover_image', 'b.stok_tersedia',
                DB::raw('(SELECT GROUP_CONCAT(p.nama_penulis SEPARATOR ", ")
                          FROM buku_penulis bp
                          JOIN authors p ON p.id = bp.penulis_id
                          WHERE bp.buku_id = b.id AND p.deleted_at IS NULL) as penulis')
            )
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($w) use ($q) {
                    $w->where('b.judul', 'like', "%{$q}%")
                        ->orWhere('b.isbn', 'like', "%{$q}%")
                        ->orWhereExists(function ($sub) use ($q) {
                            $sub->select(DB::raw(1))
                                ->from('buku_penulis as bp')
                                ->join('authors as p', 'p.id', '=', 'bp.penulis_id')
                                ->whereColumn('bp.buku_id', 'b.id')
                                ->where('p.nama_penulis', 'like', "%{$q}%");
                        })
                        ->orWhereExists(function ($sub) use ($q) {
                            $sub->select(DB::raw(1))
                                ->from('buku_kategoris as bk')
                                ->join('categories as k', 'k.id', '=', 'bk.kategori_id')
                                ->whereColumn('bk.buku_id', 'b.id')
                                ->where('k.nama_kategori', 'like', "%{$q}%");
                        });
                });
            })
            ->when($kategori, function ($query, $kategori) {
                $query->whereExists(function ($sub) use ($kategori) {
                    $sub->select(DB::raw(1))
                        ->from('buku_kategoris as bk')
                        ->whereColumn('bk.buku_id', 'b.id')
                        ->where('bk.kategori_id', $kategori);
                });
            })
            ->when($tersedia, fn ($query) => $query->where('b.stok_tersedia', '>', 0))
            ->orderBy('b.judul')
            ->paginate(12)
            ->withQueryString();

        $daftarKategori = DB::table('categories')->whereNull('deleted_at')->orderBy('nama_kategori')->get();

        return view('portal.katalog', compact('buku', 'daftarKategori', 'q', 'kategori', 'tersedia'));
    }

    public function buku($id)
    {
        $anggota = $this->anggota();

        $buku = DB::table('books as b')
            ->leftJoin('publishers as pb', 'pb.id', '=', 'b.penerbit_id')
            ->whereNull('b.deleted_at')
            ->where('b.id', $id)
            ->select('b.*', 'pb.nama_penerbit')
            ->first();

        abort_if(! $buku, 404);

        $penulis = DB::table('buku_penulis as bp')
            ->join('authors as p', 'p.id', '=', 'bp.penulis_id')
            ->where('bp.buku_id', $id)->whereNull('p.deleted_at')
            ->pluck('p.nama_penulis');

        $kategori = DB::table('buku_kategoris as bk')
            ->join('categories as k', 'k.id', '=', 'bk.kategori_id')
            ->where('bk.buku_id', $id)->whereNull('k.deleted_at')
            ->pluck('k.nama_kategori');

        $ebooks = DB::table('ebooks')
            ->where('buku_id', $id)->whereNull('deleted_at')
            ->get(['id', 'format_file', 'ukuran', 'sumber']);

        $sedangDipinjam = DB::table('detail_peminjamans as d')
            ->join('peminjamans as p', 'p.id', '=', 'd.peminjaman_id')
            ->join('eksemplar_bukus as e', 'e.id', '=', 'd.eksemplar_id')
            ->where('p.member_id', $anggota->id)
            ->where('e.buku_id', $id)
            ->where('d.status', 'Dipinjam')
            ->whereNull('d.deleted_at')->whereNull('p.deleted_at')
            ->exists();

        return view('portal.buku', compact('buku', 'penulis', 'kategori', 'ebooks', 'sedangDipinjam'));
    }

    public function peminjaman(Request $request)
    {
        $anggota = $this->anggota();
        $status  = $request->input('status');
        $hariIni = Carbon::today()->toDateString();

        $peminjaman = DB::table('peminjamans as p')
            ->where('p.member_id', $anggota->id)
            ->whereNull('p.deleted_at')
            ->select('p.*', DB::raw('(SELECT COUNT(*) FROM detail_peminjamans d WHERE d.peminjaman_id = p.id AND d.deleted_at IS NULL) as jumlah_buku'))
            ->when($status === 'Terlambat', fn ($q) => $q->where('p.status', 'Aktif')->where('p.tanggal_jatuh_tempo', '<', $hariIni))
            ->when(in_array($status, ['Aktif', 'Selesai'], true), fn ($q) => $q->where('p.status', $status))
            ->orderByDesc('p.tanggal_pinjam')
            ->orderByDesc('p.id')
            ->paginate(10)
            ->withQueryString();

        return view('portal.peminjaman', compact('peminjaman', 'status', 'hariIni'));
    }

    public function peminjamanShow($id)
    {
        $anggota = $this->anggota();

        $peminjaman = DB::table('peminjamans')
            ->where('id', $id)
            ->where('member_id', $anggota->id) // hanya milik sendiri
            ->whereNull('deleted_at')
            ->first();

        abort_if(! $peminjaman, 404);

        $items = DB::table('detail_peminjamans as d')
            ->join('eksemplar_bukus as e', 'e.id', '=', 'd.eksemplar_id')
            ->join('books as b', 'b.id', '=', 'e.buku_id')
            ->where('d.peminjaman_id', $id)
            ->whereNull('d.deleted_at')
            ->orderBy('b.judul')
            ->get(['d.status', 'e.kode_barcode', 'b.id as buku_id', 'b.judul']);

        $dendas = DB::table('dendas as dn')
            ->join('detail_pengembalians as dg', 'dg.id', '=', 'dn.detail_pengembalian_id')
            ->join('pengembalians as pg', 'pg.id', '=', 'dg.pengembalian_id')
            ->join('detail_peminjamans as dp', 'dp.id', '=', 'dg.detail_peminjaman_id')
            ->join('eksemplar_bukus as e', 'e.id', '=', 'dp.eksemplar_id')
            ->join('books as b', 'b.id', '=', 'e.buku_id')
            ->where('pg.peminjaman_id', $id)
            ->whereNull('dn.deleted_at')
            ->get(['dn.jenis_denda', 'dn.jumlah_denda', 'dn.jumlah_dibayar', 'dn.status_pembayaran', 'b.judul']);

        $hariTerlambat = $peminjaman->status === 'Aktif' ? Sirkulasi::hariTerlambat($peminjaman->tanggal_jatuh_tempo) : 0;

        return view('portal.peminjaman-detail', compact('peminjaman', 'items', 'dendas', 'hariTerlambat'));
    }

    public function denda(Request $request)
    {
        $anggota = $this->anggota();
        $status  = $request->input('status');

        $dasar = DB::table('dendas as d')
            ->join('detail_pengembalians as dg', 'dg.id', '=', 'd.detail_pengembalian_id')
            ->join('pengembalians as pg', 'pg.id', '=', 'dg.pengembalian_id')
            ->join('peminjamans as p', 'p.id', '=', 'pg.peminjaman_id')
            ->join('detail_peminjamans as dp', 'dp.id', '=', 'dg.detail_peminjaman_id')
            ->join('eksemplar_bukus as e', 'e.id', '=', 'dp.eksemplar_id')
            ->join('books as b', 'b.id', '=', 'e.buku_id')
            ->where('p.member_id', $anggota->id)
            ->whereNull('d.deleted_at');

        $total = (clone $dasar)
            ->selectRaw('COALESCE(SUM(d.jumlah_denda), 0) as tagihan, COALESCE(SUM(d.jumlah_dibayar), 0) as dibayar')
            ->first();

        $denda = (clone $dasar)
            ->when(in_array($status, ['Belum Bayar', 'Sebagian', 'Lunas'], true), fn ($q) => $q->where('d.status_pembayaran', $status))
            ->orderByRaw("CASE d.status_pembayaran WHEN 'Lunas' THEN 1 ELSE 0 END")
            ->orderByDesc('d.created_at')
            ->select('d.*', 'b.judul', 'p.id as peminjaman_id', 'p.kode_transaksi')
            ->paginate(10)
            ->withQueryString();

        return view('portal.denda', [
            'denda'   => $denda,
            'status'  => $status,
            'tagihan' => (float) $total->tagihan,
            'dibayar' => (float) $total->dibayar,
        ]);
    }

    public function ebook(Request $request)
    {
        $this->anggota();

        $q = trim((string) $request->input('q'));

        $ebooks = DB::table('ebooks as eb')
            ->join('books as b', 'b.id', '=', 'eb.buku_id')
            ->whereNull('eb.deleted_at')
            ->whereNull('b.deleted_at')
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($w) use ($q) {
                    $w->where('b.judul', 'like', "%{$q}%")->orWhere('b.isbn', 'like', "%{$q}%");
                });
            })
            ->orderBy('b.judul')
            ->select('eb.id', 'eb.sumber', 'eb.format_file', 'eb.ukuran', 'b.id as buku_id', 'b.judul', 'b.cover_image')
            ->paginate(12)
            ->withQueryString();

        return view('portal.ebook', compact('ebooks', 'q'));
    }

    public function ebookDownload($id)
    {
        $this->anggota();

        $ebook = DB::table('ebooks as eb')
            ->join('books as b', 'b.id', '=', 'eb.buku_id')
            ->where('eb.id', $id)
            ->whereNull('eb.deleted_at')
            ->whereNull('b.deleted_at')
            ->first(['eb.sumber', 'eb.link_url', 'eb.file_path', 'eb.format_file', 'b.judul']);

        abort_if(! $ebook, 404);

        // E-book berukuran besar disimpan sebagai tautan
        if ($ebook->sumber === 'link') {
            return redirect()->away($ebook->link_url);
        }

        if (! $ebook->file_path || ! Storage::disk('local')->exists($ebook->file_path)) {
            return back()->with('error', 'File e-book tidak ditemukan. Silakan hubungi petugas perpustakaan.');
        }

        return Storage::disk('local')->download($ebook->file_path, Str::slug($ebook->judul) . '.' . strtolower($ebook->format_file));
    }

    public function profil()
    {
        return view('portal.profile', ['anggota' => $this->anggota()]);
    }

    public function profilUpdate(Request $request)
    {
        $anggota = $this->anggota();

        $data = $request->validate([
            'nama'       => ['required', 'string', 'max:255'],
            'email'      => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore(auth()->id())],
            'no_telepon' => ['nullable', 'regex:/^[0-9+\-\s]{6,15}$/'],
            'alamat'     => ['required', 'string', 'max:1000'],
        ], [
            'nama.required'    => 'Nama wajib diisi.',
            'email.required'   => 'Email wajib diisi.',
            'email.email'      => 'Format email tidak valid.',
            'email.unique'     => 'Email sudah dipakai.',
            'no_telepon.regex' => 'No. telepon hanya boleh angka, +, -, spasi (6–15 karakter).',
            'alamat.required'  => 'Alamat wajib diisi.',
        ]);

        DB::transaction(function () use ($data, $anggota) {
            DB::table('users')->where('id', auth()->id())->update([
                'nama'       => $data['nama'],
                'email'      => $data['email'],
                'updated_at' => now(),
            ]);

            DB::table('members')->where('id', $anggota->id)->update([
                'no_telepon' => $data['no_telepon'] ?? null,
                'alamat'     => $data['alamat'],
                'updated_at' => now(),
            ]);
        });

        return redirect()->route('member.profil')->with('success', 'Profil berhasil diperbarui.');
    }

    public function passwordUpdate(Request $request)
    {
        $this->anggota();

        $request->validateWithBag('password', [
            'password_lama' => ['required', 'current_password'],
            'password'      => ['required', 'string', 'min:8', 'confirmed', 'different:password_lama'],
        ], [
            'password_lama.required'         => 'Password lama wajib diisi.',
            'password_lama.current_password' => 'Password lama tidak sesuai.',
            'password.required'              => 'Password baru wajib diisi.',
            'password.min'                   => 'Password baru minimal 8 karakter.',
            'password.confirmed'             => 'Konfirmasi password tidak cocok.',
            'password.different'             => 'Password baru harus berbeda dari password lama.',
        ]);

        $user = $request->user();
        $user->password = $request->input('password'); // di-hash otomatis oleh cast pada model User
        $user->save();

        return redirect()->route('member.profil')->with('success', 'Password berhasil diganti.');
    }

    /** Data anggota yang sedang login (gabungan tabel members dan users). */
    private function anggota(): object
    {
        $anggota = DB::table('members as m')
            ->join('users as u', 'u.id', '=', 'm.user_id')
            ->where('m.user_id', auth()->id())
            ->whereNull('m.deleted_at')
            ->select('m.*', 'u.nama', 'u.email', 'u.status')
            ->first();

        abort_if(! $anggota, 403, 'Akun Anda belum terdaftar sebagai anggota. Silakan hubungi petugas perpustakaan.');

        return $anggota;
    }
}