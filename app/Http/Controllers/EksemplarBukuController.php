<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\EksemplarBuku;
use App\Models\RakBuku;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Eksemplar selalu dikelola dari halaman detail sebuah buku:
 * /buku/{buku}/eksemplar/...  Setiap perubahan otomatis menghitung ulang
 * total_stok dan stok_tersedia pada buku tersebut.
 */
class EksemplarBukuController extends Controller
{
    /** Status yang boleh dipilih petugas. "Dipinjam" hanya diatur oleh proses peminjaman. */
    private const STATUS_FORM = ['Tersedia', 'Perawatan'];

    public function create(Book $buku)
    {
        return view('admin.eksemplar.create', $this->dataForm($buku));
    }

    public function store(Request $request, Book $buku)
    {
        $data = $this->validasi($request);

        $jumlah = empty($data['kode_barcode']) ? (int) ($data['jumlah'] ?? 1) : 1;

        DB::transaction(function () use ($data, $buku, $jumlah) {
            $kodeList = empty($data['kode_barcode'])
                ? $this->buatBarcode($buku->isbn, $jumlah)
                : [$data['kode_barcode']];

            foreach ($kodeList as $kode) {
                EksemplarBuku::create([
                    'buku_id'       => $buku->id,
                    'rak_id'        => $data['rak_id'],
                    'kode_barcode'  => $kode,
                    'kondisi_fisik' => $data['kondisi_fisik'],
                    'status'        => $data['status'],
                ]);
            }

            EksemplarBuku::sinkronStok($buku->id);
        });

        return $this->kembali($buku)->with('success', $jumlah . ' eksemplar berhasil ditambahkan. Stok buku diperbarui.');
    }

    public function edit(Book $buku, EksemplarBuku $eksemplar)
    {
        $this->pastikanMilikBuku($buku, $eksemplar);

        return view('admin.eksemplar.edit', $this->dataForm($buku) + ['eksemplar' => $eksemplar]);
    }

    public function update(Request $request, Book $buku, EksemplarBuku $eksemplar)
    {
        $this->pastikanMilikBuku($buku, $eksemplar);

        $dipinjam = $eksemplar->status === 'Dipinjam';
        $data = $this->validasi($request, $eksemplar->id, $dipinjam);

        DB::transaction(function () use ($eksemplar, $data, $buku, $dipinjam) {
            $eksemplar->update([
                'rak_id'        => $data['rak_id'],
                'kode_barcode'  => $data['kode_barcode'] ?: $eksemplar->kode_barcode,
                'kondisi_fisik' => $data['kondisi_fisik'],
                // Eksemplar yang sedang dipinjam tidak boleh diubah statusnya dari sini
                'status'        => $dipinjam ? 'Dipinjam' : $data['status'],
            ]);

            EksemplarBuku::sinkronStok($buku->id);
        });

        return $this->kembali($buku)->with('success', 'Eksemplar berhasil diperbarui. Stok buku diperbarui.');
    }

    public function destroy(Book $buku, EksemplarBuku $eksemplar)
    {
        $this->pastikanMilikBuku($buku, $eksemplar);

        if ($eksemplar->status === 'Dipinjam') {
            return $this->kembali($buku)->with('error', 'Eksemplar yang sedang dipinjam tidak bisa dihapus.');
        }

        $kode = $eksemplar->kode_barcode;

        DB::transaction(function () use ($eksemplar, $buku) {
            $eksemplar->delete();
            EksemplarBuku::sinkronStok($buku->id);
        });

        return $this->kembali($buku)->with('success', 'Eksemplar "' . $kode . '" berhasil dihapus. Stok buku diperbarui.');
    }

    private function kembali(Book $buku)
    {
        return redirect()->to(route('buku.show', $buku->id) . '#eksemplar');
    }

    private function pastikanMilikBuku(Book $buku, EksemplarBuku $eksemplar): void
    {
        abort_if((int) $eksemplar->buku_id !== (int) $buku->id, 404);
    }

    private function dataForm(Book $buku): array
    {
        return [
            'buku'        => $buku,
            'daftarRak'   => RakBuku::orderBy('nama_rak')->get(['id', 'nama_rak', 'kode_rak']),
            'kondisiList' => EksemplarBuku::KONDISI,
            'statusList'  => self::STATUS_FORM,
        ];
    }

    /** Barcode otomatis: BRC-{isbn}-{nomor urut berikutnya}. */
    private function buatBarcode(string $isbn, int $jumlah): array
    {
        $prefix = 'BRC-' . $isbn . '-';

        // Termasuk eksemplar yang sudah dihapus, karena kolom barcode bersifat unik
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

    private function validasi(Request $request, ?int $ignoreId = null, bool $abaikanStatus = false): array
    {
        $aturan = [
            'rak_id'        => ['required', Rule::exists('rak_bukus', 'id')->whereNull('deleted_at')],
            'kode_barcode'  => ['nullable', 'string', 'max:100', Rule::unique('eksemplar_bukus', 'kode_barcode')->ignore($ignoreId)],
            'jumlah'        => ['nullable', 'integer', 'min:1', 'max:100'],
            'kondisi_fisik' => ['required', Rule::in(EksemplarBuku::KONDISI)],
        ];

        if (! $abaikanStatus) {
            $aturan['status'] = ['required', Rule::in(self::STATUS_FORM)];
        }

        return $request->validate($aturan, [
            'rak_id.required'        => 'Rak wajib dipilih.',
            'rak_id.exists'          => 'Rak yang dipilih tidak valid.',
            'kode_barcode.unique'    => 'Kode barcode sudah dipakai.',
            'kode_barcode.max'       => 'Kode barcode maksimal 100 karakter.',
            'jumlah.min'             => 'Jumlah minimal 1.',
            'jumlah.max'             => 'Jumlah maksimal 100 sekali tambah.',
            'kondisi_fisik.required' => 'Kondisi fisik wajib dipilih.',
            'status.required'        => 'Status wajib dipilih.',
            'status.in'              => 'Status tidak valid.',
        ]);
    }
}