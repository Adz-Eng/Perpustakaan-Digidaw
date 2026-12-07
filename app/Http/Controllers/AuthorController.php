<?php

namespace App\Http\Controllers;

use App\Models\Author;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AuthorController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $q = trim((string) $request->q);

        $penulis = Author::withCount('books')
            ->when($q !== '', fn($query) => $query->where('nama_penulis', 'like', "%{$q}%"))
            ->orderBy('nama_penulis')
            ->paginate(10)
            ->withQueryString();

        return view('admin.penulis.index', compact('penulis', 'q'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $data = $this->validasi($request);

        Author::create($data);

        return redirect()->route('penulis.index')
            ->with('success', 'Penulis "' . $data['nama_penulis'] . '" berhasil ditambahkan.');
    }

    /**
     * Display the specified resource.
     */
    public function show(Author $author)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Author $author)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Author $author)
    {
        $data = $this->validasi($request, $author->id);

        $author->update($data);

        return redirect()->route('penulis.index')
            ->with('success', 'Penulis "' . $data['nama_penulis'] . '" berhasil diperbarui.');
    }

    /**
     * Remove the specified resource from storage.
     */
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
