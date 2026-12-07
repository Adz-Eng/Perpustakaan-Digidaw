<?php

namespace App\Http\Controllers;

use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CategoryController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->q);

        $kategori = Category::withCount('books')
            ->when($q !== '', fn ($query) => $query->where('nama_kategori', 'like', "%{$q}%"))
            ->orderBy('nama_kategori')
            ->paginate(5)
            ->withQueryString();

        return view('admin.categories.index', compact('kategori', 'q'));
    }

    public function create()
    {
        return view('admin.categories.create');
    }

    public function show(Category $category)
    {
        $buku = $category->books()->orderBy('judul')->get();

        return view('admin.categories.show', compact('category', 'buku'));
    }

    public function store(Request $request)
    {
        $data = $this->validasi($request);

        Category::create($data);

        return redirect()->route('kategori.index')
            ->with('success', 'Kategori "' . $data['nama_kategori'] . '" berhasil ditambahkan.');
    }

    public function edit(Category $category)
    {
        return view('admin.categories.edit', compact('category'));
    }

    public function update(Request $request, Category $category)
    {
        $data = $this->validasi($request, $category->id);

        $category->update($data);

        return redirect()->route('kategori.index')
            ->with('success', 'Kategori "' . $data['nama_kategori'] . '" berhasil diperbarui.');
    }

    public function destroy(Category $category)
    {
        if ($category->books()->exists()) {
            return redirect()->route('kategori.index')
                ->with('error', 'Kategori "' . $category->nama_kategori . '" tidak bisa dihapus karena masih terhubung dengan buku.');
        }

        $category->delete();

        return redirect()->route('kategori.index')
            ->with('success', 'Kategori "' . $category->nama_kategori . '" berhasil dihapus.');
    }

    private function validasi(Request $request, ?int $ignoreId = null): array
    {
        return $request->validate([
            'nama_kategori' => [
                'required', 'string', 'max:100',
                Rule::unique('categories', 'nama_kategori')->whereNull('deleted_at')->ignore($ignoreId),
            ],
        ], [
            'nama_kategori.required' => 'Nama kategori wajib diisi.',
            'nama_kategori.max'      => 'Nama kategori maksimal 100 karakter.',
            'nama_kategori.unique'   => 'Nama kategori sudah terdaftar.',
        ]);
    }
}