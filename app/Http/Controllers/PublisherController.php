<?php

namespace App\Http\Controllers;

use App\Models\Publisher;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PublisherController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $q = trim((string) $request->q);

        $penerbit = Publisher::withCount('books')
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($w) use ($q) {
                    $w->where('nama_penerbit', 'like', "%{$q}%")
                        ->orWhere('alamat', 'like', "%{$q}%");
                });
            })
            ->orderBy('nama_penerbit')
            ->paginate(10)
            ->withQueryString();

        return view('admin.penerbit.index', compact('penerbit', 'q'));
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

        Publisher::create($data);

        return redirect()->route('penerbit.index')
            ->with('success', 'Penerbit "' . $data['nama_penerbit'] . '" berhasil ditambahkan.');
    }

    /**
     * Display the specified resource.
     */
    public function show(Publisher $publisher)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Publisher $publisher)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Publisher $publisher)
    {
        $data = $this->validasi($request, $publisher->id);

        $publisher->update($data);

        return redirect()->route('penerbit.index')
            ->with('success', 'Penerbit "' . $data['nama_penerbit'] . '" berhasil diperbarui.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Publisher $publisher)
    {
        if ($publisher->books()->exists()) {
            return redirect()->route('penerbit.index')
                ->with('error', 'Penerbit "' . $publisher->nama_penerbit . '" tidak bisa dihapus karena masih memiliki buku.');
        }

        $publisher->delete();

        return redirect()->route('penerbit.index')
            ->with('success', 'Penerbit "' . $publisher->nama_penerbit . '" berhasil dihapus.');
    }

    private function validasi(Request $request, ?int $ignoreId = null): array
    {
        return $request->validate([
            'nama_penerbit' => [
                'required',
                'string',
                'max:100',
                Rule::unique('publishers', 'nama_penerbit')->whereNull('deleted_at')->ignore($ignoreId),
            ],
            'alamat' => ['required', 'string', 'max:1000'],
        ], [
            'nama_penerbit.required' => 'Nama penerbit wajib diisi.',
            'nama_penerbit.max'      => 'Nama penerbit maksimal 100 karakter.',
            'nama_penerbit.unique'   => 'Nama penerbit sudah terdaftar.',
            'alamat.required'        => 'Alamat wajib diisi.',
            'alamat.max'             => 'Alamat maksimal 1000 karakter.',
        ]);
    }
}
