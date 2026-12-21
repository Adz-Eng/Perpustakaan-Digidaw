<?php

namespace App\Http\Controllers;

use App\Models\Author;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class AuthorController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->q);

        $penulis = Author::withCount('books')
            ->when($q !== '', fn ($query) => $query->where(function ($w) use ($q) {
                $w->where('nama_penulis', 'like', "%{$q}%")->orWhere('biografi', 'like', "%{$q}%");
            }))
            ->orderBy('nama_penulis')
            ->paginate(10)
            ->withQueryString();

        return view('admin.authors.index', compact('penulis', 'q'));
    }

    public function create()
    {
        return view('admin.authors.create');
    }

    public function show(Author $author)
    {
        $buku = $author->books()->orderBy('judul')->get();

        return view('admin.authors.show', compact('author', 'buku'));
    }

    public function store(Request $request)
    {
        $data = $this->validasi($request);

        Author::create($data);

        return redirect()->route('penulis.index')
            ->with('success', 'Penulis "' . $data['nama_penulis'] . '" berhasil ditambahkan.');
    }

    public function edit(Author $author)
    {
        return view('admin.authors.edit', compact('author'));
    }

    public function update(Request $request, Author $author)
    {
        $data = $this->validasi($request, $author->id);

        $author->update($data);

        return redirect()->route('penulis.index')
            ->with('success', 'Penulis "' . $data['nama_penulis'] . '" berhasil diperbarui.');
    }

    public function destroy(Author $author)
    {
        if ($author->books()->exists()) {
            return redirect()->route('penulis.index')
                ->with('error', 'Penulis "' . $author->nama_penulis . '" tidak bisa dihapus karena masih terhubung dengan buku.');
        }

        $author->delete();

        return redirect()->route('penulis.index')
            ->with('success', 'Penulis "' . $author->nama_penulis . '" berhasil dihapus.');
    }

    /**
     * Nama penulis boleh sama selama biografinya berbeda.
     * Yang ditolak hanya kombinasi nama + biografi yang persis sama.
     */
    private function validasi(Request $request, ?int $ignoreId = null): array
    {
        $data = $request->validate([
            'nama_penulis' => ['required', 'string', 'max:100'],
            'biografi'     => ['nullable', 'string', 'max:2000'],
        ], [
            'nama_penulis.required' => 'Nama penulis wajib diisi.',
            'nama_penulis.max'      => 'Nama penulis maksimal 100 karakter.',
            'biografi.max'          => 'Biografi maksimal 2000 karakter.',
        ]);

        $biografi = $this->rapikan($data['biografi'] ?? '');
        $data['biografi'] = $biografi === '' ? null : trim((string) $data['biografi']);

        $kembar = Author::query()
            ->whereRaw('LOWER(nama_penulis) = ?', [mb_strtolower(trim($data['nama_penulis']))])
            ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
            ->get(['id', 'biografi'])
            ->contains(fn ($a) => $this->rapikan($a->biografi ?? '') === $biografi);

        if ($kembar) {
            throw ValidationException::withMessages([
                'biografi' => $biografi === ''
                    ? 'Penulis dengan nama ini sudah terdaftar. Isi biografi yang berbeda untuk membedakannya.'
                    : 'Penulis dengan nama dan biografi yang sama sudah terdaftar. Ubah biografi agar berbeda.',
            ]);
        }

        return $data;
    }

    /** Menyamakan spasi dan huruf besar/kecil sebelum dibandingkan. */
    private function rapikan(?string $teks): string
    {
        return mb_strtolower(trim(preg_replace('/\s+/', ' ', (string) $teks)));
    }
}