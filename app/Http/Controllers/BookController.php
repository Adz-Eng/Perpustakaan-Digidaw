<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class BookController extends Controller
{
    // Sesuaikan dengan nama tabel di database Anda
    private const T_BUKU           = 'books';
    private const T_KATEGORI       = 'categories';
    private const T_PENULIS        = 'authors';
    private const T_PENERBIT       = 'publishers';
    private const PIVOT_KATEGORI   = 'buku_kategoris';
    private const PIVOT_PENULIS    = 'buku_penulis';
    private const T_RAK            = 'rak_bukus';
    private const T_EKSEMPLAR      = 'eksemplar_bukus';
    private const T_EBOOK          = 'ebooks';

    public function index(Request $request)
    {
        $q        = trim((string) $request->q);
        $kategori = $request->kategori;

        $buku = DB::table(self::T_BUKU . ' as b')
            ->whereNull('b.deleted_at')
            ->select(
                'b.id',
                'b.judul',
                'b.cover_image',
                'b.stok_tersedia',
                DB::raw('(SELECT GROUP_CONCAT(p.nama_penulis SEPARATOR ", ")
                          FROM ' . self::PIVOT_PENULIS . ' bp
                          JOIN ' . self::T_PENULIS . ' p ON p.id = bp.penulis_id
                          WHERE bp.buku_id = b.id AND p.deleted_at IS NULL) as penulis')
            )
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($w) use ($q) {
                    $w->where('b.judul', 'like', "%{$q}%")
                        ->orWhere('b.isbn', 'like', "%{$q}%")
                        ->orWhereExists(function ($sub) use ($q) {
                            $sub->select(DB::raw(1))
                                ->from(self::PIVOT_PENULIS . ' as bp')
                                ->join(self::T_PENULIS . ' as p', 'p.id', '=', 'bp.penulis_id')
                                ->whereColumn('bp.buku_id', 'b.id')
                                ->where('p.nama_penulis', 'like', "%{$q}%");
                        });
                });
            })
            ->when($kategori, function ($query, $kategori) {
                $query->whereExists(function ($sub) use ($kategori) {
                    $sub->select(DB::raw(1))
                        ->from(self::PIVOT_KATEGORI . ' as bk')
                        ->whereColumn('bk.buku_id', 'b.id')
                        ->where('bk.kategori_id', $kategori);
                });
            })
            ->orderBy('b.judul')
            ->paginate(12)
            ->withQueryString();

        $daftarKategori = DB::table(self::T_KATEGORI)
            ->whereNull('deleted_at')
            ->orderBy('nama_kategori')
            ->get();

        return view('admin.buku.index', compact('buku', 'daftarKategori', 'q', 'kategori'));
    }

    public function create()
    {
        $daftarPenerbit = DB::table(self::T_PENERBIT)->whereNull('deleted_at')->orderBy('nama_penerbit')->get();
        $daftarKategori = DB::table(self::T_KATEGORI)->whereNull('deleted_at')->orderBy('nama_kategori')->get();
        $daftarRak      = DB::table(self::T_RAK)->whereNull('deleted_at')->orderBy('nama_rak')->get();

        return view('admin.buku.create', compact('daftarPenerbit', 'daftarKategori', 'daftarRak'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'isbn'           => ['required', 'string', 'max:13', 'unique:' . self::T_BUKU . ',isbn'],
            'judul'          => ['required', 'string', 'max:100'],
            'penulis'        => ['required', 'string', 'max:255'],
            'penerbit_id'    => ['required', 'integer', 'exists:' . self::T_PENERBIT . ',id'],
            'kategori'       => ['nullable', 'array'],
            'kategori.*'     => ['integer', 'exists:' . self::T_KATEGORI . ',id'],
            'tahun_terbit'   => ['required', 'integer', 'between:1900,' . date('Y')],
            'jumlah_halaman' => ['required', 'integer', 'min:1'],
            'bahasa'         => ['nullable', 'string', 'max:50'],
            'edisi'          => ['nullable', 'string', 'max:100'],
            'sinopsis'       => ['nullable', 'string'],
            'harga'          => ['nullable', 'numeric', 'min:0', 'max:9999999999'],
            'total_stok'     => ['required', 'integer', 'min:1', 'max:500'],
            'rak_id'         => ['required', 'integer', 'exists:' . self::T_RAK . ',id'],
            'cover_image'    => ['required', 'image', 'max:2048'],
        ]);

        $path = $request->file('cover_image')->store('covers', 'public');

        try {
            DB::transaction(function () use ($data, $path) {
                $now = now();

                $bukuId = DB::table(self::T_BUKU)->insertGetId([
                    'isbn'           => $data['isbn'],
                    'judul'          => $data['judul'],
                    'jumlah_halaman' => $data['jumlah_halaman'],
                    'bahasa'         => $data['bahasa'] ?? null,
                    'edisi'          => $data['edisi'] ?? null,
                    'tahun_terbit'   => $data['tahun_terbit'],
                    'sinopsis'       => $data['sinopsis'] ?? null,
                    'cover_image'    => $path,
                    'harga'          => $data['harga'] ?? 0,
                    'penerbit_id'    => $data['penerbit_id'],
                    'total_stok'     => $data['total_stok'],
                    'stok_tersedia'  => $data['total_stok'],
                    'created_at'     => $now,
                    'updated_at'     => $now,
                ]);

                $this->simpanPenulis($bukuId, $data['penulis']);
                $this->simpanKategori($bukuId, $data['kategori'] ?? []);

                // Satu eksemplar per stok, supaya bisa dipinjam dan muncul di statistik
                $eksemplar = [];
                for ($i = 1; $i <= $data['total_stok']; $i++) {
                    $eksemplar[] = [
                        'buku_id'      => $bukuId,
                        'rak_id'       => $data['rak_id'],
                        'kode_barcode' => sprintf('BRC-%s-%03d', $data['isbn'], $i),
                        'created_at'   => $now,
                        'updated_at'   => $now,
                    ];
                }
                DB::table(self::T_EKSEMPLAR)->insert($eksemplar);
            });
        } catch (\Throwable $e) {
            Storage::disk('public')->delete($path); // jangan tinggalkan file yatim
            throw $e;
        }

        return redirect()->route('buku.index')->with('success', 'Buku "' . $data['judul'] . '" berhasil ditambahkan.');
    }

    public function show($id)
    {
        $buku = DB::table(self::T_BUKU . ' as b')
            ->leftJoin(self::T_PENERBIT . ' as pb', 'pb.id', '=', 'b.penerbit_id')
            ->whereNull('b.deleted_at')
            ->where('b.id', $id)
            ->select('b.*', 'pb.nama_penerbit')
            ->first();

        abort_if(! $buku, 404);

        $penulis = DB::table(self::PIVOT_PENULIS . ' as bp')
            ->join(self::T_PENULIS . ' as p', 'p.id', '=', 'bp.penulis_id')
            ->where('bp.buku_id', $id)
            ->whereNull('p.deleted_at')
            ->pluck('p.nama_penulis');

        $kategori = DB::table(self::PIVOT_KATEGORI . ' as bk')
            ->join(self::T_KATEGORI . ' as k', 'k.id', '=', 'bk.kategori_id')
            ->where('bk.buku_id', $id)
            ->whereNull('k.deleted_at')
            ->pluck('k.nama_kategori');

        $eksemplar = DB::table(self::T_EKSEMPLAR . ' as e')
            ->join(self::T_RAK . ' as r', 'r.id', '=', 'e.rak_id')
            ->whereNull('e.deleted_at')
            ->where('e.buku_id', $id)
            ->orderBy('e.kode_barcode')
            ->select('e.id', 'e.kode_barcode', 'e.kondisi_fisik', 'e.status', 'r.nama_rak')
            ->get();

        return view('admin.buku.show', compact('buku', 'penulis', 'kategori', 'eksemplar'));
    }

    public function edit($id)
    {
        $buku = $this->cariBuku($id);

        $penulis = DB::table(self::PIVOT_PENULIS . ' as bp')
            ->join(self::T_PENULIS . ' as p', 'p.id', '=', 'bp.penulis_id')
            ->where('bp.buku_id', $id)
            ->whereNull('p.deleted_at')
            ->pluck('p.nama_penulis')
            ->join(', ');

        $kategoriDipilih = DB::table(self::PIVOT_KATEGORI)->where('buku_id', $id)->pluck('kategori_id')->all();

        $daftarPenerbit = DB::table(self::T_PENERBIT)->whereNull('deleted_at')->orderBy('nama_penerbit')->get();
        $daftarKategori = DB::table(self::T_KATEGORI)->whereNull('deleted_at')->orderBy('nama_kategori')->get();

        return view('admin.buku.edit', compact('buku', 'penulis', 'kategoriDipilih', 'daftarPenerbit', 'daftarKategori'));
    }

    public function update(Request $request, $id)
    {
        $buku = $this->cariBuku($id);

        $data = $request->validate([
            'isbn'           => ['required', 'string', 'max:13', Rule::unique(self::T_BUKU, 'isbn')->ignore($id)],
            'judul'          => ['required', 'string', 'max:100'],
            'penulis'        => ['required', 'string', 'max:255'],
            'penerbit_id'    => ['required', 'integer', 'exists:' . self::T_PENERBIT . ',id'],
            'kategori'       => ['nullable', 'array'],
            'kategori.*'     => ['integer', 'exists:' . self::T_KATEGORI . ',id'],
            'tahun_terbit'   => ['required', 'integer', 'between:1900,' . date('Y')],
            'jumlah_halaman' => ['required', 'integer', 'min:1'],
            'bahasa'         => ['nullable', 'string', 'max:50'],
            'edisi'          => ['nullable', 'string', 'max:100'],
            'sinopsis'       => ['nullable', 'string'],
            'harga'          => ['nullable', 'numeric', 'min:0', 'max:9999999999'],
            'cover_image'    => ['nullable', 'image', 'max:2048'],
        ]);

        $coverBaru = $request->hasFile('cover_image')
            ? $request->file('cover_image')->store('covers', 'public')
            : null;

        try {
            DB::transaction(function () use ($id, $data, $coverBaru) {
                $update = [
                    'isbn'           => $data['isbn'],
                    'judul'          => $data['judul'],
                    'jumlah_halaman' => $data['jumlah_halaman'],
                    'bahasa'         => $data['bahasa'] ?? null,
                    'edisi'          => $data['edisi'] ?? null,
                    'tahun_terbit'   => $data['tahun_terbit'],
                    'sinopsis'       => $data['sinopsis'] ?? null,
                    'penerbit_id'    => $data['penerbit_id'],
                    'harga'          => $data['harga'] ?? 0,
                    'updated_at'     => now(),
                ];

                if ($coverBaru) {
                    $update['cover_image'] = $coverBaru;
                }

                DB::table(self::T_BUKU)->where('id', $id)->update($update);

                DB::table(self::PIVOT_PENULIS)->where('buku_id', $id)->delete();
                DB::table(self::PIVOT_KATEGORI)->where('buku_id', $id)->delete();

                $this->simpanPenulis((int) $id, $data['penulis']);
                $this->simpanKategori((int) $id, $data['kategori'] ?? []);
            });
        } catch (\Throwable $e) {
            if ($coverBaru) {
                Storage::disk('public')->delete($coverBaru);
            }
            throw $e;
        }

        // Cover lama dibuang setelah transaksi berhasil
        if ($coverBaru && $buku->cover_image) {
            Storage::disk('public')->delete($buku->cover_image);
        }

        return redirect()->route('buku.show', $id)
            ->with('success', 'Buku "' . $data['judul'] . '" berhasil diperbarui.');
    }

    public function destroy($id)
    {
        $buku = $this->cariBuku($id);

        $sedangDipinjam = DB::table(self::T_EKSEMPLAR)
            ->where('buku_id', $id)
            ->whereNull('deleted_at')
            ->where('status', 'Dipinjam')
            ->exists();

        if ($sedangDipinjam) {
            return redirect()->route('buku.show', $id)
                ->with('error', 'Buku tidak bisa dihapus karena masih ada eksemplar yang sedang dipinjam.');
        }

        DB::transaction(function () use ($id) {
            $now = now();

            // Soft delete: eksemplar dan e-book ikut disembunyikan, file tetap tersimpan
            DB::table(self::T_EKSEMPLAR)->where('buku_id', $id)->whereNull('deleted_at')
                ->update(['deleted_at' => $now, 'updated_at' => $now]);
            DB::table(self::T_EBOOK)->where('buku_id', $id)->whereNull('deleted_at')
                ->update(['deleted_at' => $now, 'updated_at' => $now]);
            DB::table(self::T_BUKU)->where('id', $id)
                ->update(['deleted_at' => $now, 'updated_at' => $now]);
        });

        return redirect()->route('buku.index')
            ->with('success', 'Buku "' . $buku->judul . '" berhasil dihapus.');
    }

    /**
     * Menampilkan cover lewat route, jadi tidak bergantung pada `php artisan storage:link`.
     */
    public function cover($id)
    {
        $path = DB::table(self::T_BUKU)->where('id', $id)->whereNull('deleted_at')->value('cover_image');

        abort_if(! $path || ! Storage::disk('public')->exists($path), 404);

        return Storage::disk('public')->response($path, null, ['Cache-Control' => 'public, max-age=86400']);
    }

    private function cariBuku($id): object
    {
        $buku = DB::table(self::T_BUKU)->where('id', $id)->whereNull('deleted_at')->first();

        abort_if(! $buku, 404);

        return $buku;
    }

    /** Penulis dipisahkan koma; dibuat baru jika belum ada. */
    private function simpanPenulis(int $bukuId, string $daftar): void
    {
        $now = now();

        $nama = collect(explode(',', $daftar))->map(fn ($n) => trim($n))->filter()->unique();

        foreach ($nama as $n) {
            $penulisId = DB::table(self::T_PENULIS)->where('nama_penulis', $n)->whereNull('deleted_at')->value('id')
                ?? DB::table(self::T_PENULIS)->insertGetId([
                    'nama_penulis' => $n,
                    'created_at'   => $now,
                    'updated_at'   => $now,
                ]);

            DB::table(self::PIVOT_PENULIS)->insert(['buku_id' => $bukuId, 'penulis_id' => $penulisId]);
        }
    }

    private function simpanKategori(int $bukuId, array $kategoriIds): void
    {
        foreach (array_unique($kategoriIds) as $kategoriId) {
            DB::table(self::PIVOT_KATEGORI)->insert(['buku_id' => $bukuId, 'kategori_id' => $kategoriId]);
        }
    }
}