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
            ->leftJoin(self::T_PENERBIT . ' as pb', 'pb.id', '=', 'b.penerbit_id')
            ->whereNull('b.deleted_at')
            ->select(
                'b.id',
                'b.isbn',
                'b.judul',
                'b.cover_image',
                'b.total_stok',
                'b.stok_tersedia',
                'b.harga',
                'pb.nama_penerbit',
                DB::raw('(SELECT GROUP_CONCAT(p.nama_penulis SEPARATOR ", ")
                          FROM ' . self::PIVOT_PENULIS . ' bp
                          JOIN ' . self::T_PENULIS . ' p ON p.id = bp.penulis_id
                          WHERE bp.buku_id = b.id AND p.deleted_at IS NULL) as penulis'),
                DB::raw('(SELECT GROUP_CONCAT(k.nama_kategori SEPARATOR ", ")
                          FROM ' . self::PIVOT_KATEGORI . ' bk
                          JOIN ' . self::T_KATEGORI . ' k ON k.id = bk.kategori_id
                          WHERE bk.buku_id = b.id AND k.deleted_at IS NULL) as kategori')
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
            ->paginate(10)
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
        $daftarPenulis  = DB::table(self::T_PENULIS)->whereNull('deleted_at')->orderBy('nama_penulis')->get();

        return view('admin.buku.create', compact('daftarPenerbit', 'daftarKategori', 'daftarRak', 'daftarPenulis'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'isbn'           => ['required', 'string', 'max:13', 'unique:' . self::T_BUKU . ',isbn'],
            'judul'          => ['required', 'string', 'max:100'],
            'penulis_id'     => ['required', 'array', 'min:1'],
            'penulis_id.*'   => ['integer', 'distinct', Rule::exists(self::T_PENULIS, 'id')->whereNull('deleted_at')],
            'penerbit_id'    => ['required', 'integer', 'exists:' . self::T_PENERBIT . ',id'],
            'kategori'       => ['nullable', 'array'],
            'kategori.*'     => ['integer', 'exists:' . self::T_KATEGORI . ',id'],
            'tahun_terbit'   => ['required', 'integer', 'between:1900,' . date('Y')],
            'jumlah_halaman' => ['required', 'integer', 'min:1'],
            'bahasa'         => ['nullable', 'string', 'max:50'],
            'edisi'          => ['nullable', 'string', 'max:100'],
            'sinopsis'       => ['nullable', 'string'],
            'harga'          => ['required', 'numeric', 'min:0', 'max:9999999999'],
            'total_stok'     => ['required', 'integer', 'min:1', 'max:500'],
            'rak_id'         => ['required', 'integer', 'exists:' . self::T_RAK . ',id'],
            'cover_image'    => ['required', 'image', 'max:2048'],
        ], $this->pesan(), $this->atribut());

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
                    'harga'          => $data['harga'],
                    'penerbit_id'    => $data['penerbit_id'],
                    'total_stok'     => $data['total_stok'],
                    'stok_tersedia'  => $data['total_stok'],
                    'created_at'     => $now,
                    'updated_at'     => $now,
                ]);

                $this->simpanPenulis($bukuId, $data['penulis_id']);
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

        $penulisDipilih = DB::table(self::PIVOT_PENULIS)->where('buku_id', $id)->pluck('penulis_id')->all();

        $kategoriDipilih = DB::table(self::PIVOT_KATEGORI)->where('buku_id', $id)->pluck('kategori_id')->all();

        $daftarPenerbit = DB::table(self::T_PENERBIT)->whereNull('deleted_at')->orderBy('nama_penerbit')->get();
        $daftarKategori = DB::table(self::T_KATEGORI)->whereNull('deleted_at')->orderBy('nama_kategori')->get();

        $daftarPenulis = DB::table(self::T_PENULIS)->whereNull('deleted_at')->orderBy('nama_penulis')->get();

        return view('admin.buku.edit', compact('buku', 'penulisDipilih', 'kategoriDipilih', 'daftarPenerbit', 'daftarKategori', 'daftarPenulis'));
    }

    public function update(Request $request, $id)
    {
        $buku = $this->cariBuku($id);

        $data = $request->validate([
            'isbn'           => ['required', 'string', 'max:13', Rule::unique(self::T_BUKU, 'isbn')->ignore($id)],
            'judul'          => ['required', 'string', 'max:100'],
            'penulis_id'     => ['required', 'array', 'min:1'],
            'penulis_id.*'   => ['integer', 'distinct', Rule::exists(self::T_PENULIS, 'id')->whereNull('deleted_at')],
            'penerbit_id'    => ['required', 'integer', 'exists:' . self::T_PENERBIT . ',id'],
            'kategori'       => ['nullable', 'array'],
            'kategori.*'     => ['integer', 'exists:' . self::T_KATEGORI . ',id'],
            'tahun_terbit'   => ['required', 'integer', 'between:1900,' . date('Y')],
            'jumlah_halaman' => ['required', 'integer', 'min:1'],
            'bahasa'         => ['nullable', 'string', 'max:50'],
            'edisi'          => ['nullable', 'string', 'max:100'],
            'sinopsis'       => ['nullable', 'string'],
            'harga'          => ['required', 'numeric', 'min:0', 'max:9999999999'],
            'cover_image'    => ['nullable', 'image', 'max:2048'],
        ], $this->pesan(), $this->atribut());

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
                    'harga'          => $data['harga'],
                    'updated_at'     => now(),
                ];

                if ($coverBaru) {
                    $update['cover_image'] = $coverBaru;
                }

                DB::table(self::T_BUKU)->where('id', $id)->update($update);

                DB::table(self::PIVOT_PENULIS)->where('buku_id', $id)->delete();
                DB::table(self::PIVOT_KATEGORI)->where('buku_id', $id)->delete();

                $this->simpanPenulis((int) $id, $data['penulis_id']);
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

    /** Menyimpan penulis yang dipilih dari tabel authors (boleh lebih dari satu). */
    private function simpanPenulis(int $bukuId, array $penulisIds): void
    {
        foreach (array_unique($penulisIds) as $penulisId) {
            DB::table(self::PIVOT_PENULIS)->insert(['buku_id' => $bukuId, 'penulis_id' => $penulisId]);
        }
    }

    private function simpanKategori(int $bukuId, array $kategoriIds): void
    {
        foreach (array_unique($kategoriIds) as $kategoriId) {
            DB::table(self::PIVOT_KATEGORI)->insert(['buku_id' => $bukuId, 'kategori_id' => $kategoriId]);
        }
    }

    private function pesan(): array
    {
        return [
            'required'           => ':attribute wajib diisi.',
            'penulis_id.required' => 'Pilih minimal satu penulis.',
            'penulis_id.min'      => 'Pilih minimal satu penulis.',
            'penulis_id.*.exists' => 'Penulis yang dipilih tidak valid.',
            'penulis_id.*.distinct' => 'Penulis tidak boleh dipilih dua kali.',
            'isbn.unique'         => 'ISBN sudah terdaftar.',
            'isbn.max'            => 'ISBN maksimal 13 karakter.',
            'judul.max'           => 'Judul maksimal 100 karakter.',
            'integer'             => ':attribute harus berupa bilangan bulat.',
            'numeric'             => ':attribute harus berupa angka.',
            'min'                 => ':attribute minimal :min.',
            'max'                 => ':attribute maksimal :max.',
            'between'             => ':attribute harus antara :min dan :max.',
            'image'               => ':attribute harus berupa gambar (JPG/PNG).',
            'cover_image.max'     => 'Ukuran cover maksimal 2 MB.',
            'exists'              => ':attribute yang dipilih tidak valid.',
        ];
    }

    private function atribut(): array
    {
        return [
            'isbn'           => 'ISBN',
            'judul'          => 'Judul',
            'penulis_id'     => 'Penulis',
            'penerbit_id'    => 'Penerbit',
            'kategori'       => 'Kategori',
            'tahun_terbit'   => 'Tahun terbit',
            'jumlah_halaman' => 'Jumlah halaman',
            'bahasa'         => 'Bahasa',
            'edisi'          => 'Edisi',
            'sinopsis'       => 'Sinopsis',
            'harga'          => 'Harga',
            'total_stok'     => 'Jumlah stok',
            'rak_id'         => 'Rak',
            'cover_image'    => 'Cover',
        ];
    }
}