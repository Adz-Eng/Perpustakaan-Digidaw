<?php

namespace App\Http\Controllers;

use App\Models\Author;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AuthorController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->q);

        $penulis = Author::withCount('books')
            ->when($q !== '', fn ($query) => $query->where('nama_penulis', 'like', "%{$q}%"))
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

    private function validasi(Request $request, ?int $ignoreId = null): array
    {
        return $request->validate([
            'nama_penulis' => [
                'required', 'string', 'max:100',
                Rule::unique('authors', 'nama_penulis')->whereNull('deleted_at')->ignore($ignoreId),
            ],
        ], [
            'nama_penulis.required' => 'Nama penulis wajib diisi.',
            'nama_penulis.max'      => 'Nama penulis maksimal 100 karakter.',
            'nama_penulis.unique'   => 'Nama penulis sudah terdaftar.',
        ]);
    }
}