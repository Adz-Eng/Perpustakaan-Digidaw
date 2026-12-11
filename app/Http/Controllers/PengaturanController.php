<?php

namespace App\Http\Controllers;

use App\Models\Pengaturan;
use Illuminate\Http\Request;

class PengaturanController extends Controller
{
    public function index()
    {
        return view('admin.pengaturan.index', ['p' => config('perpustakaan')]);
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'maks_lama_pinjam' => ['required', 'integer', 'min:1', 'max:365'],
            'lama_pinjam_hari' => ['required', 'integer', 'min:1', 'lte:maks_lama_pinjam'],
            'denda_per_hari'   => ['required', 'integer', 'min:0', 'max:10000000'],
            'denda_rusak'      => ['required', 'integer', 'min:0', 'max:100000000'],
            'denda_hilang'     => ['required', 'integer', 'min:0', 'max:100000000'],
        ], [
            'required'                    => ':attribute wajib diisi.',
            'integer'                     => ':attribute harus berupa bilangan bulat.',
            'min'                         => ':attribute minimal :min.',
            'max'                         => ':attribute maksimal :max.',
            'lama_pinjam_hari.lte'        => 'Lama pinjam bawaan tidak boleh melebihi batas maksimal.',
        ], [
            'maks_lama_pinjam' => 'Batas maksimal lama pinjam',
            'lama_pinjam_hari' => 'Lama pinjam bawaan',
            'denda_per_hari'   => 'Denda keterlambatan',
            'denda_rusak'      => 'Denda buku rusak',
            'denda_hilang'     => 'Denda buku hilang',
        ]);

        // Checkbox yang tidak dicentang tidak dikirim browser, jadi dibaca sebagai false
        $data['denda_hilang_pakai_harga']  = $request->boolean('denda_hilang_pakai_harga');
        $data['blokir_jika_ada_denda']     = $request->boolean('blokir_jika_ada_denda');
        $data['blokir_jika_ada_terlambat'] = $request->boolean('blokir_jika_ada_terlambat');

        Pengaturan::simpan($data);

        return redirect()->route('pengaturan.index')->with('success', 'Pengaturan berhasil disimpan.');
    }

    public function reset()
    {
        Pengaturan::reset();

        return redirect()->route('pengaturan.index')
            ->with('success', 'Pengaturan dikembalikan ke nilai bawaan (config/.env).');
    }
}