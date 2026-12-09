<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\EksemplarBuku;
use App\Models\RakBuku;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class EksemplarBukuController extends Controller
{
    public function index(Request $request)
    {
        $q       = trim((string) $request->input('q'));
        $rakId   = $request->input('rak');
        $kondisi = $request->input('kondisi');
        $status  = $request->input('status');

        $eksemplar = EksemplarBuku::with(['buku', 'rak'])
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($w) use ($q) {
                    $w->where('kode_barcode', 'like', "%{$q}%")
                        ->orWhereHas('buku', function ($b) use ($q) {
                            $b->where('judul', 'like', "%{$q}%")->orWhere('isbn', 'like', "%{$q}%");
                        });
                });
            })
            ->when($rakId, fn ($query) => $query->where('rak_id', $rakId))
            ->when(in_array($kondisi, EksemplarBuku::KONDISI, true), fn ($query) => $query->where('kondisi_fisik', $kondisi))
            ->when(in_array($status, EksemplarBuku::STATUS, true), fn ($query) => $query->where('status', $status))
            ->orderBy('kode_barcode')
            ->paginate(15)
            ->withQueryString();

        return view('admin.eksemplar.index', [
            'eksemplar'   => $eksemplar,
            'daftarRak'   => RakBuku::orderBy('nama_rak')->get(['id', 'nama_rak']),
            'kondisiList' => EksemplarBuku::KONDISI,
            'statusList'  => EksemplarBuku::STATUS,
            'q' => $q, 'rakId' => $rakId, 'kondisi' => $kondisi, 'status' => $status,
        ]);
    }

    public function create()
    {
        return view('admin.eksemplar.create', $this->dataForm());
    }

    public function store(Request $request)
    {
        $data = $this->validasi($request);

        $buku = Book::findOrFail($data['buku_id']);
        $jumlah = empty($data['kode_barcode']) ? (int) ($data['jumlah'] ?? 1) : 1;

        DB::transaction(function () use ($data, $buku, $jumlah) {
            $kodeList = empty($data['kode_barcode'])
                ? $this->buatBarcode($buku->isbn, $jumlah)
                : [$data['kode_barcode']];

            foreach ($kodeList as $kode) {
                EksemplarBuku::create([
                    'buku_id'       => $data['buku_id'],
                    'rak_id'        => $data['rak_id'],
                    'kode_barcode'  => $kode,
                    'kondisi_fisik' => $data['kondisi_fisik'],
                    'status'        => $data['status'],
                ]);
            }

            EksemplarBuku::sinkronStok((int) $data['buku_id']);
        });

        return redirect()->route('buku.show', $data['buku_id'])
            ->with('success', $jumlah . ' eksemplar berhasil ditambahkan.');
    }

    public function show(EksemplarBuku $eksemplar)
    {
        $eksemplar->load(['buku', 'rak']);

        return view('admin.eksemplar.show', compact('eksemplar'));
    }

    public function edit(EksemplarBuku $eksemplar)
    {
        return view('admin.eksemplar.edit', $this->dataForm() + ['eksemplar' => $eksemplar]);
    }

    public function update(Request $request, EksemplarBuku $eksemplar)
    {
        $data = $this->validasi($request, $eksemplar->id);

        $bukuLama = (int) $eksemplar->buku_id;

        DB::transaction(function () use ($eksemplar, $data, $bukuLama) {
            $eksemplar->update([
                'buku_id'       => $data['buku_id'],
                'rak_id'        => $data['rak_id'],
                'kode_barcode'  => $data['kode_barcode'] ?: $eksemplar->kode_barcode,
                'kondisi_fisik' => $data['kondisi_fisik'],
                'status'        => $data['status'],
            ]);

            EksemplarBuku::sinkronStok((int) $data['buku_id']);
            if ($bukuLama !== (int) $data['buku_id']) {
                EksemplarBuku::sinkronStok($bukuLama);
            }
        });

        return redirect()->route('eksemplar.show', $eksemplar->id)
            ->with('success', 'Eksemplar berhasil diperbarui.');
    }

    public function destroy(EksemplarBuku $eksemplar)
    {
        if ($eksemplar->status === 'Dipinjam') {
            return redirect()->route('eksemplar.show', $eksemplar->id)
                ->with('error', 'Eksemplar yang sedang dipinjam tidak bisa dihapus.');
        }

        $bukuId = (int) $eksemplar->buku_id;
        $kode = $eksemplar->kode_barcode;

        DB::transaction(function () use ($eksemplar, $bukuId) {
            $eksemplar->delete();
            EksemplarBuku::sinkronStok($bukuId);
        });

        return redirect()->route('eksemplar.index')
            ->with('success', 'Eksemplar "' . $kode . '" berhasil dihapus.');
    }

    private function dataForm(): array
    {
        return [
            'books'       => Book::orderBy('judul')->get(['id', 'judul', 'isbn']),
            'daftarRak'   => RakBuku::orderBy('nama_rak')->get(['id', 'nama_rak', 'kode_rak']),
            'kondisiList' => EksemplarBuku::KONDISI,
            'statusList'  => EksemplarBuku::STATUS,
        ];
    }

    /** Barcode otomatis: BRC-{isbn}-{nomor urut berikutnya}. */
    private function buatBarcode(string $isbn, int $jumlah): array
    {
        $prefix = 'BRC-' . $isbn . '-';

        $terakhir = EksemplarBuku::withTrashed()
            ->where('kode_barcode', 'like', $prefix . '%')
            ->pluck('kode_barcode')
            ->map(fn ($k) => (int) substr($k, strlen($prefix)))
            ->max() ?? 0;

        $hasil = [];
        for ($i = 1; $i <= $jumlah; $i++) {
            $hasil[] = sprintf('%s%03d', $prefix, $terakhir + $i);
        }

        return $hasil;
    }

    private function validasi(Request $request, ?int $ignoreId = null): array
    {
        return $request->validate([
            'buku_id'       => ['required', Rule::exists('books', 'id')->whereNull('deleted_at')],
            'rak_id'        => ['required', Rule::exists('rak_bukus', 'id')->whereNull('deleted_at')],
            'kode_barcode'  => ['nullable', 'string', 'max:100', Rule::unique('eksemplar_bukus', 'kode_barcode')->ignore($ignoreId)],
            'jumlah'        => ['nullable', 'integer', 'min:1', 'max:100'],
            'kondisi_fisik' => ['required', Rule::in(EksemplarBuku::KONDISI)],
            'status'        => ['required', Rule::in(EksemplarBuku::STATUS)],
        ], [
            'buku_id.required'       => 'Buku wajib dipilih.',
            'buku_id.exists'         => 'Buku yang dipilih tidak valid.',
            'rak_id.required'        => 'Rak wajib dipilih.',
            'rak_id.exists'          => 'Rak yang dipilih tidak valid.',
            'kode_barcode.unique'    => 'Kode barcode sudah dipakai.',
            'kode_barcode.max'       => 'Kode barcode maksimal 100 karakter.',
            'jumlah.min'             => 'Jumlah minimal 1.',
            'jumlah.max'             => 'Jumlah maksimal 100 sekali tambah.',
            'kondisi_fisik.required' => 'Kondisi fisik wajib dipilih.',
            'status.required'        => 'Status wajib dipilih.',
        ]);
    }
}