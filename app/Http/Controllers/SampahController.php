<?php

namespace App\Http\Controllers;

use App\Models\Author;
use App\Models\Book;
use App\Models\Category;
use App\Models\Denda;
use App\Models\DetailPeminjaman;
use App\Models\Ebook;
use App\Models\EksemplarBuku;
use App\Models\Member;
use App\Models\Peminjaman;
use App\Models\Publisher;
use App\Models\RakBuku;
use App\Models\Role;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Sampah (soft delete): data yang dihapus bisa dipulihkan atau dihapus permanen,
 * seperti album "Baru Dihapus" di galeri ponsel.
 */
class SampahController extends Controller
{
    /** kunci => [label, ikon] */
    public const JENIS = [
        'buku'       => ['Buku', 'bi-book-fill'],
        'penulis'    => ['Penulis', 'bi-person-lines-fill'],
        'penerbit'   => ['Penerbit', 'bi-building-fill'],
        'kategori'   => ['Kategori', 'bi-tags-fill'],
        'rak'        => ['Rak Buku', 'bi-bookshelf'],
        'eksemplar'  => ['Eksemplar', 'bi-upc-scan'],
        'ebook'      => ['E-Book', 'bi-tablet-fill'],
        'anggota'    => ['Anggota', 'bi-people-fill'],
        'petugas'    => ['Petugas', 'bi-person-badge-fill'],
        'peminjaman' => ['Peminjaman', 'bi-arrow-up-right-square-fill'],
        'denda'      => ['Denda', 'bi-cash-coin'],
    ];

    public function index(Request $request)
    {
        $jenis = $request->input('jenis', 'buku');
        if (! isset(self::JENIS[$jenis])) {
            $jenis = 'buku';
        }

        $jumlah = [];
        foreach (array_keys(self::JENIS) as $k) {
            $jumlah[$k] = $this->kueri($k)->count();
        }

        $baris = $this->kueri($jenis)
            ->orderByDesc('deleted_at')
            ->paginate(10)
            ->withQueryString();

        $baris->getCollection()->transform(function ($r) use ($jenis) {
            $r->info = $this->info($jenis, $r);
            $r->lalu = Carbon::parse($r->deleted_at)->locale('id')->diffForHumans();
            $r->waktu = Carbon::parse($r->deleted_at)->locale('id')->translatedFormat('d M Y, H:i');
            return $r;
        });

        return view('admin.sampah.index', [
            'jenis'     => $jenis,
            'daftar'    => self::JENIS,
            'jumlah'    => $jumlah,
            'baris'     => $baris,
            'total'     => array_sum($jumlah),
        ]);
    }

    public function pulihkan(string $jenis, int $id)
    {
        $this->pastikanJenis($jenis);

        [$ok, $pesan] = $this->pulihkanItem($jenis, $id);

        return $this->kembali($jenis)->with($ok ? 'success' : 'error', $pesan);
    }

    public function hapusPermanen(string $jenis, int $id)
    {
        $this->pastikanJenis($jenis);

        [$ok, $pesan] = $this->hapusItem($jenis, $id);

        return $this->kembali($jenis)->with($ok ? 'success' : 'error', $pesan);
    }

    /** Menghapus permanen semua isi sampah pada satu jenis; yang masih terhubung dengan data lain dilewati. */
    public function kosongkan(string $jenis)
    {
        $this->pastikanJenis($jenis);

        $berhasil = 0;
        $dilewati = 0;

        foreach ($this->kueri($jenis)->pluck('id') as $id) {
            [$ok] = $this->hapusItem($jenis, (int) $id);
            $ok ? $berhasil++ : $dilewati++;
        }

        $pesan = "{$berhasil} data dihapus permanen.";
        if ($dilewati > 0) {
            $pesan .= " {$dilewati} data dilewati karena masih terhubung dengan data lain.";
        }

        return $this->kembali($jenis)->with($berhasil > 0 || $dilewati === 0 ? 'success' : 'error', $pesan);
    }

    // ------------------------------------------------------------------
    // Daftar isi sampah
    // ------------------------------------------------------------------

    /** Setiap kueri menghasilkan: id, judul, k1, k2, deleted_at. */
    private function kueri(string $jenis)
    {
        return match ($jenis) {
            'buku' => DB::table('books as x')->whereNotNull('x.deleted_at')
                ->select('x.id', 'x.judul', 'x.isbn as k1', DB::raw('NULL as k2'), 'x.deleted_at'),

            'penulis' => DB::table('authors as x')->whereNotNull('x.deleted_at')
                ->select('x.id', 'x.nama_penulis as judul', 'x.biografi as k1', DB::raw('NULL as k2'), 'x.deleted_at'),

            'penerbit' => DB::table('publishers as x')->whereNotNull('x.deleted_at')
                ->select('x.id', 'x.nama_penerbit as judul', 'x.alamat as k1', DB::raw('NULL as k2'), 'x.deleted_at'),

            'kategori' => DB::table('categories as x')->whereNotNull('x.deleted_at')
                ->select('x.id', 'x.nama_kategori as judul', DB::raw('NULL as k1'), DB::raw('NULL as k2'), 'x.deleted_at'),

            'rak' => DB::table('rak_bukus as x')->whereNotNull('x.deleted_at')
                ->select('x.id', 'x.nama_rak as judul', 'x.kode_rak as k1', DB::raw('NULL as k2'), 'x.deleted_at'),

            'eksemplar' => DB::table('eksemplar_bukus as x')
                ->join('books as b', 'b.id', '=', 'x.buku_id')
                ->whereNotNull('x.deleted_at')
                ->select('x.id', 'x.kode_barcode as judul', 'b.judul as k1', 'b.deleted_at as k2', 'x.deleted_at'),

            'ebook' => DB::table('ebooks as x')
                ->join('books as b', 'b.id', '=', 'x.buku_id')
                ->whereNotNull('x.deleted_at')
                ->select('x.id', 'b.judul as judul', 'x.format_file as k1', 'x.sumber as k2', 'x.deleted_at'),

            'anggota' => DB::table('members as x')
                ->join('users as u', 'u.id', '=', 'x.user_id')
                ->whereNotNull('x.deleted_at')
                ->select('x.id', 'u.nama as judul', 'x.no_kartu_member as k1', 'u.email as k2', 'x.deleted_at'),

            'petugas' => DB::table('users as x')
                ->where('x.role_id', $this->roleId('Petugas'))
                ->whereNotNull('x.deleted_at')
                ->select('x.id', 'x.nama as judul', 'x.email as k1', DB::raw('NULL as k2'), 'x.deleted_at'),

            'peminjaman' => DB::table('peminjamans as x')
                ->join('members as m', 'm.id', '=', 'x.member_id')
                ->join('users as u', 'u.id', '=', 'm.user_id')
                ->whereNotNull('x.deleted_at')
                ->select('x.id', 'x.kode_transaksi as judul', 'u.nama as k1', 'x.tanggal_pinjam as k2', 'x.deleted_at'),

            'denda' => DB::table('dendas as x')
                ->join('detail_pengembalians as dg', 'dg.id', '=', 'x.detail_pengembalian_id')
                ->join('pengembalians as pg', 'pg.id', '=', 'dg.pengembalian_id')
                ->join('peminjamans as p', 'p.id', '=', 'pg.peminjaman_id')
                ->join('members as m', 'm.id', '=', 'p.member_id')
                ->join('users as u', 'u.id', '=', 'm.user_id')
                ->whereNotNull('x.deleted_at')
                ->select('x.id', 'x.jenis_denda as judul', 'u.nama as k1', 'x.jumlah_denda as k2', 'x.deleted_at'),
        };
    }

    private function info(string $jenis, object $r): string
    {
        return match ($jenis) {
            'buku'       => $r->k1 ? 'ISBN ' . $r->k1 : 'Tanpa ISBN',
            'penulis'    => $r->k1 ? Str::limit($r->k1, 90) : 'Tanpa biografi',
            'penerbit'   => $r->k1 ? Str::limit($r->k1, 90) : '-',
            'rak'        => 'Kode ' . $r->k1,
            'eksemplar'  => 'Buku: ' . $r->k1 . ($r->k2 ? ' (buku ini juga ada di Sampah)' : ''),
            'ebook'      => $r->k1 . ' · ' . ($r->k2 === 'link' ? 'Link' : 'File'),
            'anggota'    => $r->k1 . ' · ' . $r->k2,
            'petugas'    => (string) $r->k1,
            'peminjaman' => 'Anggota: ' . $r->k1 . ' · Pinjam ' . Carbon::parse($r->k2)->locale('id')->translatedFormat('d M Y'),
            'denda'      => 'Anggota: ' . $r->k1 . ' · Rp ' . number_format((float) $r->k2, 0, ',', '.'),
            default      => '',
        };
    }

    // ------------------------------------------------------------------
    // Memulihkan
    // ------------------------------------------------------------------

    private function pulihkanItem(string $jenis, int $id): array
    {
        return match ($jenis) {
            'buku'       => $this->pulihkanBuku($id),
            'penulis'    => $this->pulihkanPenulis($id),
            'penerbit'   => $this->pulihkanNamaUnik(Publisher::class, 'nama_penerbit', $id, 'Penerbit'),
            'kategori'   => $this->pulihkanNamaUnik(Category::class, 'nama_kategori', $id, 'Kategori'),
            'rak'        => $this->pulihkanSederhana(RakBuku::class, 'nama_rak', $id, 'Rak'),
            'eksemplar'  => $this->pulihkanEksemplar($id),
            'ebook'      => $this->pulihkanEbook($id),
            'anggota'    => $this->pulihkanAnggota($id),
            'petugas'    => $this->pulihkanPetugas($id),
            'peminjaman' => $this->pulihkanPeminjaman($id),
            'denda'      => $this->pulihkanSederhana(Denda::class, 'jenis_denda', $id, 'Denda'),
        };
    }

    private function pulihkanSederhana(string $model, string $kolomNama, int $id, string $label): array
    {
        $data = $model::onlyTrashed()->find($id);
        if (! $data) {
            return [false, 'Data tidak ditemukan di Sampah.'];
        }

        $data->restore();

        return [true, "{$label} \"{$data->$kolomNama}\" berhasil dipulihkan."];
    }

    /** Penerbit/Kategori: tidak boleh ada dua nama yang sama (huruf besar/kecil diabaikan). */
    private function pulihkanNamaUnik(string $model, string $kolomNama, int $id, string $label): array
    {
        $data = $model::onlyTrashed()->find($id);
        if (! $data) {
            return [false, 'Data tidak ditemukan di Sampah.'];
        }

        $kembar = $model::query()
            ->whereRaw("LOWER(TRIM({$kolomNama})) = ?", [mb_strtolower(trim($data->$kolomNama))])
            ->exists();

        if ($kembar) {
            return [false, "{$label} \"{$data->$kolomNama}\" tidak bisa dipulihkan karena sudah ada data aktif dengan nama yang sama."];
        }

        $data->restore();

        return [true, "{$label} \"{$data->$kolomNama}\" berhasil dipulihkan."];
    }

    private function pulihkanPenulis(int $id): array
    {
        $a = Author::onlyTrashed()->find($id);
        if (! $a) {
            return [false, 'Data tidak ditemukan di Sampah.'];
        }

        $rapikan = fn ($t) => mb_strtolower(trim(preg_replace('/\s+/', ' ', (string) $t)));

        $kembar = Author::query()
            ->whereRaw('LOWER(nama_penulis) = ?', [mb_strtolower(trim($a->nama_penulis))])
            ->get(['biografi'])
            ->contains(fn ($x) => $rapikan($x->biografi) === $rapikan($a->biografi));

        if ($kembar) {
            return [false, "Penulis \"{$a->nama_penulis}\" tidak bisa dipulihkan karena sudah ada penulis aktif dengan nama dan biografi yang sama."];
        }

        $a->restore();

        return [true, "Penulis \"{$a->nama_penulis}\" berhasil dipulihkan."];
    }

    private function pulihkanBuku(int $id): array
    {
        $buku = Book::onlyTrashed()->find($id);
        if (! $buku) {
            return [false, 'Data tidak ditemukan di Sampah.'];
        }

        DB::transaction(function () use ($buku) {
            $waktu = $buku->deleted_at;

            $buku->restore();

            // Eksemplar dan e-book yang ikut terhapus bersama buku ikut dipulihkan
            EksemplarBuku::onlyTrashed()->where('buku_id', $buku->id)->where('deleted_at', $waktu)->restore();
            Ebook::onlyTrashed()->where('buku_id', $buku->id)->where('deleted_at', $waktu)->restore();

            EksemplarBuku::sinkronStok((int) $buku->id);
        });

        return [true, "Buku \"{$buku->judul}\" berhasil dipulihkan beserta eksemplar dan e-booknya."];
    }

    private function pulihkanEksemplar(int $id): array
    {
        $e = EksemplarBuku::onlyTrashed()->find($id);
        if (! $e) {
            return [false, 'Data tidak ditemukan di Sampah.'];
        }

        $buku = Book::withTrashed()->find($e->buku_id);
        if (! $buku || $buku->trashed()) {
            return [false, 'Pulihkan bukunya terlebih dahulu' . ($buku ? " (\"{$buku->judul}\")" : '') . ', baru eksemplar ini.'];
        }

        DB::transaction(function () use ($e) {
            $e->restore();
            EksemplarBuku::sinkronStok((int) $e->buku_id);
        });

        return [true, "Eksemplar \"{$e->kode_barcode}\" berhasil dipulihkan. Stok buku diperbarui."];
    }

    private function pulihkanEbook(int $id): array
    {
        $eb = Ebook::onlyTrashed()->find($id);
        if (! $eb) {
            return [false, 'Data tidak ditemukan di Sampah.'];
        }

        $buku = Book::withTrashed()->find($eb->buku_id);
        if (! $buku || $buku->trashed()) {
            return [false, 'Pulihkan bukunya terlebih dahulu' . ($buku ? " (\"{$buku->judul}\")" : '') . ', baru e-book ini.'];
        }

        if (Ebook::where('buku_id', $eb->buku_id)->where('format_file', $eb->format_file)->exists()) {
            return [false, "Buku ini sudah memiliki e-book berformat {$eb->format_file}, jadi e-book ini tidak dipulihkan."];
        }

        $eb->restore();

        return [true, "E-book \"{$buku->judul}\" ({$eb->format_file}) berhasil dipulihkan."];
    }

    private function pulihkanAnggota(int $id): array
    {
        $m = Member::onlyTrashed()->find($id);
        if (! $m) {
            return [false, 'Data tidak ditemukan di Sampah.'];
        }

        $user = User::withTrashed()->find($m->user_id);

        DB::transaction(function () use ($m, $user) {
            $user?->restore();
            $m->restore();
        });

        return [true, 'Anggota "' . ($user?->nama ?? $m->no_kartu_member) . '" berhasil dipulihkan.'];
    }

    private function pulihkanPetugas(int $id): array
    {
        $u = User::onlyTrashed()->where('role_id', $this->roleId('Petugas'))->find($id);
        if (! $u) {
            return [false, 'Data tidak ditemukan di Sampah.'];
        }

        $u->restore();

        return [true, "Petugas \"{$u->nama}\" berhasil dipulihkan."];
    }

    /** Peminjaman yang dibatalkan dipulihkan hanya jika semua bukunya masih bisa dipinjamkan. */
    private function pulihkanPeminjaman(int $id): array
    {
        $p = Peminjaman::onlyTrashed()->find($id);
        if (! $p) {
            return [false, 'Data tidak ditemukan di Sampah.'];
        }

        $anggota = Member::find($p->member_id);
        $akunAktif = $anggota && User::whereKey($anggota->user_id)->where('status', 'Aktif')->exists();
        if (! $akunAktif) {
            return [false, 'Peminjaman tidak bisa dipulihkan karena anggotanya tidak aktif atau berada di Sampah.'];
        }

        $detail = DetailPeminjaman::onlyTrashed()->where('peminjaman_id', $id)->get();
        $eksemplar = EksemplarBuku::whereIn('id', $detail->pluck('eksemplar_id'))->get();

        $siap = $detail->isNotEmpty()
            && $eksemplar->count() === $detail->count()
            && $eksemplar->every(fn ($e) => $e->status === 'Tersedia' && $e->kondisi_fisik === 'Bagus');

        if (! $siap) {
            return [false, 'Peminjaman tidak bisa dipulihkan karena sebagian bukunya sudah tidak tersedia (sedang dipinjam, rusak, atau dihapus).'];
        }

        DB::transaction(function () use ($p, $eksemplar) {
            foreach ($eksemplar as $e) {
                $e->update(['status' => 'Dipinjam']);
            }

            DetailPeminjaman::onlyTrashed()->where('peminjaman_id', $p->id)->restore();
            $p->restore();

            foreach ($eksemplar->pluck('buku_id')->unique() as $bukuId) {
                EksemplarBuku::sinkronStok((int) $bukuId);
            }
        });

        return [true, "Peminjaman {$p->kode_transaksi} berhasil dipulihkan dan stok buku diperbarui."];
    }

    // ------------------------------------------------------------------
    // Hapus permanen
    // ------------------------------------------------------------------

    private function hapusItem(string $jenis, int $id): array
    {
        return match ($jenis) {
            'buku'       => $this->hapusBuku($id),
            'penulis'    => $this->hapusPenulis($id),
            'penerbit'   => $this->hapusPenerbit($id),
            'kategori'   => $this->hapusKategori($id),
            'rak'        => $this->hapusRak($id),
            'eksemplar'  => $this->hapusEksemplar($id),
            'ebook'      => $this->hapusEbook($id),
            'anggota'    => $this->hapusAnggota($id),
            'petugas'    => $this->hapusPetugas($id),
            'peminjaman' => $this->hapusPeminjaman($id),
            'denda'      => $this->hapusDenda($id),
        };
    }

    private function hapusBuku(int $id): array
    {
        $buku = Book::onlyTrashed()->find($id);
        if (! $buku) {
            return [false, 'Data tidak ditemukan di Sampah.'];
        }

        $eksemplarIds = EksemplarBuku::withTrashed()->where('buku_id', $id)->pluck('id');

        if (DB::table('detail_peminjamans')->whereIn('eksemplar_id', $eksemplarIds)->exists()) {
            return [false, "Buku \"{$buku->judul}\" memiliki riwayat peminjaman sehingga tidak dapat dihapus permanen."];
        }

        $cover = $buku->cover_image;

        DB::transaction(function () use ($buku, $id) {
            foreach (Ebook::withTrashed()->where('buku_id', $id)->get() as $eb) {
                if ($eb->sumber !== 'link' && $eb->file_path) {
                    Storage::disk('local')->delete($eb->file_path);
                }
            }

            Ebook::withTrashed()->where('buku_id', $id)->forceDelete();
            EksemplarBuku::withTrashed()->where('buku_id', $id)->forceDelete();
            DB::table('buku_penulis')->where('buku_id', $id)->delete();
            DB::table('buku_kategoris')->where('buku_id', $id)->delete();
            $buku->forceDelete();
        });

        if ($cover) {
            Storage::disk('public')->delete($cover);
        }

        return [true, "Buku \"{$buku->judul}\" dihapus permanen."];
    }

    private function hapusPenulis(int $id): array
    {
        $a = Author::onlyTrashed()->find($id);
        if (! $a) {
            return [false, 'Data tidak ditemukan di Sampah.'];
        }

        if (DB::table('buku_penulis')->where('penulis_id', $id)->exists()) {
            return [false, "Penulis \"{$a->nama_penulis}\" masih terhubung dengan buku (termasuk buku di Sampah)."];
        }

        $a->forceDelete();

        return [true, "Penulis \"{$a->nama_penulis}\" dihapus permanen."];
    }

    private function hapusPenerbit(int $id): array
    {
        $p = Publisher::onlyTrashed()->find($id);
        if (! $p) {
            return [false, 'Data tidak ditemukan di Sampah.'];
        }

        if (DB::table('books')->where('penerbit_id', $id)->exists()) {
            return [false, "Penerbit \"{$p->nama_penerbit}\" masih terhubung dengan buku (termasuk buku di Sampah)."];
        }

        $p->forceDelete();

        return [true, "Penerbit \"{$p->nama_penerbit}\" dihapus permanen."];
    }

    private function hapusKategori(int $id): array
    {
        $k = Category::onlyTrashed()->find($id);
        if (! $k) {
            return [false, 'Data tidak ditemukan di Sampah.'];
        }

        DB::transaction(function () use ($k, $id) {
            DB::table('buku_kategoris')->where('kategori_id', $id)->delete();
            $k->forceDelete();
        });

        return [true, "Kategori \"{$k->nama_kategori}\" dihapus permanen."];
    }

    private function hapusRak(int $id): array
    {
        $r = RakBuku::onlyTrashed()->find($id);
        if (! $r) {
            return [false, 'Data tidak ditemukan di Sampah.'];
        }

        if (DB::table('eksemplar_bukus')->where('rak_id', $id)->exists()) {
            return [false, "Rak \"{$r->nama_rak}\" masih dipakai oleh eksemplar buku (termasuk yang ada di Sampah)."];
        }

        $r->forceDelete();

        return [true, "Rak \"{$r->nama_rak}\" dihapus permanen."];
    }

    private function hapusEksemplar(int $id): array
    {
        $e = EksemplarBuku::onlyTrashed()->find($id);
        if (! $e) {
            return [false, 'Data tidak ditemukan di Sampah.'];
        }

        if (DB::table('detail_peminjamans')->where('eksemplar_id', $id)->exists()) {
            return [false, "Eksemplar \"{$e->kode_barcode}\" memiliki riwayat peminjaman sehingga tidak dapat dihapus permanen."];
        }

        $e->forceDelete();

        return [true, "Eksemplar \"{$e->kode_barcode}\" dihapus permanen."];
    }

    private function hapusEbook(int $id): array
    {
        $eb = Ebook::onlyTrashed()->find($id);
        if (! $eb) {
            return [false, 'Data tidak ditemukan di Sampah.'];
        }

        if ($eb->sumber !== 'link' && $eb->file_path) {
            Storage::disk('local')->delete($eb->file_path);
        }

        $eb->forceDelete();

        return [true, 'E-book dihapus permanen.'];
    }

    private function hapusAnggota(int $id): array
    {
        $m = Member::onlyTrashed()->find($id);
        if (! $m) {
            return [false, 'Data tidak ditemukan di Sampah.'];
        }

        $user = User::withTrashed()->find($m->user_id);
        $nama = $user?->nama ?? $m->no_kartu_member;

        if (DB::table('peminjamans')->where('member_id', $id)->exists()) {
            return [false, "Anggota \"{$nama}\" memiliki riwayat peminjaman sehingga tidak dapat dihapus permanen."];
        }

        DB::transaction(function () use ($m, $user) {
            $m->forceDelete();
            $user?->forceDelete();
        });

        return [true, "Anggota \"{$nama}\" dihapus permanen."];
    }

    private function hapusPetugas(int $id): array
    {
        $u = User::onlyTrashed()->where('role_id', $this->roleId('Petugas'))->find($id);
        if (! $u) {
            return [false, 'Data tidak ditemukan di Sampah.'];
        }

        $punyaRiwayat = DB::table('peminjamans')->where('petugas_id', $id)->exists()
            || DB::table('pengembalians')->where('petugas_id', $id)->exists();

        if ($punyaRiwayat) {
            return [false, "Petugas \"{$u->nama}\" memiliki riwayat transaksi sehingga tidak dapat dihapus permanen."];
        }

        $u->forceDelete();

        return [true, "Petugas \"{$u->nama}\" dihapus permanen."];
    }

    private function hapusPeminjaman(int $id): array
    {
        $p = Peminjaman::onlyTrashed()->find($id);
        if (! $p) {
            return [false, 'Data tidak ditemukan di Sampah.'];
        }

        if (DB::table('pengembalians')->where('peminjaman_id', $id)->exists()) {
            return [false, "Peminjaman {$p->kode_transaksi} memiliki data pengembalian sehingga tidak dapat dihapus permanen."];
        }

        DB::transaction(function () use ($p, $id) {
            DetailPeminjaman::withTrashed()->where('peminjaman_id', $id)->forceDelete();
            $p->forceDelete();
        });

        return [true, "Peminjaman {$p->kode_transaksi} dihapus permanen."];
    }

    private function hapusDenda(int $id): array
    {
        $d = Denda::onlyTrashed()->find($id);
        if (! $d) {
            return [false, 'Data tidak ditemukan di Sampah.'];
        }

        $d->forceDelete();

        return [true, 'Denda dihapus permanen.'];
    }

    // ------------------------------------------------------------------

    private function pastikanJenis(string $jenis): void
    {
        abort_unless(isset(self::JENIS[$jenis]), 404);
    }

    private function kembali(string $jenis)
    {
        return redirect()->route('sampah.index', ['jenis' => $jenis]);
    }

    private function roleId(string $nama): ?int
    {
        return Role::where('role', $nama)->value('id');
    }
}