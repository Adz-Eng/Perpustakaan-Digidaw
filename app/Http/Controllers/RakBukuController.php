<?php

namespace App\Http\Controllers;

use App\Models\RakBuku;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class RakBukuController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->q);

        $rak = RakBuku::withCount('eksemplar')
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($w) use ($q) {
                    $w->where('kode_rak', 'like', "%{$q}%")
                        ->orWhere('nama_rak', 'like', "%{$q}%")
                        ->orWhere('deskripsi_lokasi', 'like', "%{$q}%");
                });
            })
            ->orderBy('kode_rak')
            ->paginate(10)
            ->withQueryString();

        return view('admin.rak.index', compact('rak', 'q'));
    }

    public function create()
    {
        return view('admin.rak.create');
    }

    public function store(Request $request)
    {
        $data = $this->validasi($request);

        // Kode dibuat otomatis dari nama rak
        $data['kode_rak'] = RakBuku::buatKode($data['nama_rak']);

        RakBuku::create($data);

        return redirect()->route('rak.index')
            ->with('success', 'Rak "' . $data['nama_rak'] . '" berhasil ditambahkan.');
    }

    /** Pratinjau kode (JSON) untuk form tambah rak. */
    public function kode(Request $request)
    {
        $nama = trim((string) $request->query('nama'));

        return response()->json(['kode' => $nama === '' ? '' : RakBuku::buatKode($nama)]);
    }

    public function show(RakBuku $rak)
    {
        $eksemplar = $rak->eksemplar()->with('buku')->orderBy('kode_barcode')->paginate(10);

        return view('admin.rak.show', compact('rak', 'eksemplar'));
    }

    public function edit(RakBuku $rak)
    {
        return view('admin.rak.edit', compact('rak'));
    }

    public function update(Request $request, RakBuku $rak)
    {
        $data = $this->validasi($request, $rak->id);

        // Kode rak tidak pernah berubah, meskipun nama rak diganti
        $rak->update($data);

        return redirect()->route('rak.index')
            ->with('success', 'Rak "' . $data['nama_rak'] . '" berhasil diperbarui.');
    }

    public function destroy(RakBuku $rak)
    {
        if ($rak->eksemplar()->exists()) {
            return redirect()->route('rak.index')
                ->with('error', 'Rak "' . $rak->nama_rak . '" tidak bisa dihapus karena masih berisi eksemplar buku.');
        }

        $rak->delete();

        return redirect()->route('rak.index')
            ->with('success', 'Rak "' . $rak->nama_rak . '" berhasil dihapus.');
    }

    private function validasi(Request $request, ?int $ignoreId = null): array
    {
        return $request->validate([
            // Kolom nama_rak unik di level database (termasuk data yang sudah dihapus lunak)
            'nama_rak'         => ['required', 'string', 'max:100', Rule::unique('rak_bukus', 'nama_rak')->ignore($ignoreId)],
            'deskripsi_lokasi' => ['nullable', 'string', 'max:1000'],
        ], [
            'nama_rak.required' => 'Nama rak wajib diisi.',
            'nama_rak.max'      => 'Nama rak maksimal 100 karakter.',
            'nama_rak.unique'   => 'Nama rak sudah dipakai.',
            'deskripsi_lokasi.max' => 'Deskripsi lokasi maksimal 1000 karakter.',
        ]);
    }
}