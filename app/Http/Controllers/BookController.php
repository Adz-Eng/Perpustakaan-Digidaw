<?php

namespace App\Http\Controllers;

use App\Models\Book;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class BookController extends Controller
{
    // Sesuaikan dengan nama tabel di database Anda
    private const T_BUKU           = 'books';
    private const T_KATEGORI       = 'categories';
    private const T_PENULIS        = 'authors';
    private const T_PENERBIT       = 'publishers';
    private const PIVOT_KATEGORI   = 'buku_kategoris';
    private const PIVOT_PENULIS    = 'buku_penulis';
    private const T_RAK       = 'rak_bukus';
    private const T_EKSEMPLAR = 'eksemplar_bukus';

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

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $daftarPenerbit = DB::table(self::T_PENERBIT)->whereNull('deleted_at')->orderBy('nama_penerbit')->get();
        $daftarKategori = DB::table(self::T_KATEGORI)->whereNull('deleted_at')->orderBy('nama_kategori')->get();
        $daftarRak      = DB::table(self::T_RAK)->whereNull('deleted_at')->orderBy('nama_rak')->get();

        return view('admin.buku.create', compact('daftarPenerbit', 'daftarKategori', 'daftarRak'));
    }


    /**
     * Store a newly created resource in storage.
     */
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
                    'penerbit_id'    => $data['penerbit_id'],
                    'total_stok'     => $data['total_stok'],
                    'stok_tersedia'  => $data['total_stok'],
                    'created_at'     => $now,
                    'updated_at'     => $now,
                ]);

                // Penulis: pisahkan dengan koma, buat baru jika belum ada
                $namaPenulis = collect(explode(',', $data['penulis']))
                    ->map(fn($n) => trim($n))->filter()->unique();

                foreach ($namaPenulis as $nama) {
                    $penulisId = DB::table(self::T_PENULIS)
                        ->where('nama_penulis', $nama)->whereNull('deleted_at')->value('id')
                        ?? DB::table(self::T_PENULIS)->insertGetId([
                            'nama_penulis' => $nama,
                            'created_at' => $now,
                            'updated_at' => $now,
                        ]);

                    DB::table(self::PIVOT_PENULIS)->insert(['buku_id' => $bukuId, 'penulis_id' => $penulisId]);
                }

                foreach ($data['kategori'] ?? [] as $kategoriId) {
                    DB::table(self::PIVOT_KATEGORI)->insert(['buku_id' => $bukuId, 'kategori_id' => $kategoriId]);
                }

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

    /**
     * Display the specified resource.
     */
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
            ->pluck('p.nama_penulis');

        $kategori = DB::table(self::PIVOT_KATEGORI . ' as bk')
            ->join(self::T_KATEGORI . ' as k', 'k.id', '=', 'bk.kategori_id')
            ->where('bk.buku_id', $id)
            ->pluck('k.nama_kategori');

        return view('buku.show', compact('buku', 'penulis', 'kategori'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Book $book)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Book $book)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Book $book)
    {
        //
    }
}
