<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\EksemplarBuku;
use App\Models\RakBuku;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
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
        return view('admin.eksemplar.create', $this->dataForm($buku) + ['kodeBerikutnya' => $this->pratinjauKode($buku)]);
    }

    public function store(Request $request, Book $buku)
    {
        $data = $this->validasi($request);

        $jumlah = (int) ($data['jumlah'] ?? 1);

        DB::transaction(function () use ($data, $buku, $jumlah) {
            // Kode barcode selalu dibuat otomatis
            foreach ($this->buatBarcode($buku, $jumlah) as $kode) {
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

    /**
     * Kode barcode otomatis: {3 huruf judul}-{3 angka dari ISBN}-{urutan 001, 002, ...}
     * Contoh: SEJ-482-001
     */
    private function buatBarcode(Book $buku, int $jumlah): array
    {
        $prefix = $this->prefixBarcode($buku);

        // Termasuk eksemplar yang sudah dihapus, karena kolom barcode bersifat unik
        $terakhir = EksemplarBuku::withTrashed()
            ->where('kode_barcode', 'like', $prefix . '-%')
            ->pluck('kode_barcode')
            ->map(fn ($k) => (int) substr($k, strlen($prefix) + 1))
            ->max() ?? 0;

        $hasil = [];
        for ($i = 1; $i <= $jumlah; $i++) {
            $hasil[] = sprintf('%s-%03d', $prefix, $terakhir + $i);
        }

        return $hasil;
    }

    /**
     * Awalan kode: 3 huruf pertama judul + 3 angka acak yang diambil dari ISBN.
     * Setelah eksemplar pertama dibuat, awalan yang sama dipakai terus untuk buku itu
     * supaya semua eksemplarnya seragam.
     */
    private function prefixBarcode(Book $buku): string
    {
        $kodeLama = EksemplarBuku::withTrashed()->where('buku_id', $buku->id)->orderBy('id')->pluck('kode_barcode');
        foreach ($kodeLama as $kode) {
            if (preg_match('/^([A-Z]{3}-\d{3})-\d{3}$/', $kode, $m)) {
                return $m[1];
            }
        }

        return $this->hurufJudul($buku) . '-' . $this->angkaDariIsbn($buku);
    }

    private function hurufJudul(Book $buku): string
    {
        $huruf = strtoupper(preg_replace('/[^A-Za-z]/', '', Str::ascii((string) $buku->judul)));

        return str_pad(substr($huruf, 0, 3), 3, 'X');
    }

    /**
     * Mengambil 3 angka acak dari ISBN.
     * Jika buku tidak punya ISBN (atau digitnya kurang dari 3), ketiga angka diambil acak dari 0-9.
     */
    private function angkaDariIsbn(Book $buku): string
    {
        $digit = preg_replace('/\D/', '', (string) $buku->isbn);

        if (strlen($digit) >= 3) {
            $angka = '';
            foreach ((array) array_rand(str_split($digit), 3) as $posisi) {
                $angka .= $digit[$posisi];
            }

            return $angka;
        }

        return random_int(0, 9) . random_int(0, 9) . random_int(0, 9);
    }

    /** Kode berikutnya untuk ditampilkan di form (berupa contoh jika buku belum punya eksemplar). */
    private function pratinjauKode(Book $buku): string
    {
        $sudahPunyaKode = EksemplarBuku::withTrashed()
            ->where('buku_id', $buku->id)
            ->pluck('kode_barcode')
            ->contains(fn ($kode) => preg_match('/^[A-Z]{3}-\d{3}-\d{3}$/', $kode));

        return $sudahPunyaKode
            ? $this->buatBarcode($buku, 1)[0]
            : $this->hurufJudul($buku) . '-xxx-001';
    }

    private function validasi(Request $request, ?int $ignoreId = null, bool $abaikanStatus = false): array
    {
        $aturan = [
            'rak_id'        => ['required', Rule::exists('rak_bukus', 'id')->whereNull('deleted_at')],
            'jumlah'        => ['nullable', 'integer', 'min:1', 'max:100'],
            'kondisi_fisik' => ['required', Rule::in(EksemplarBuku::KONDISI)],
        ];

        if (! $abaikanStatus) {
            $aturan['status'] = ['required', Rule::in(self::STATUS_FORM)];
        }

        return $request->validate($aturan, [
            'rak_id.required'        => 'Rak wajib dipilih.',
            'rak_id.exists'          => 'Rak yang dipilih tidak valid.',
            'jumlah.min'             => 'Jumlah minimal 1.',
            'jumlah.max'             => 'Jumlah maksimal 100 sekali tambah.',
            'kondisi_fisik.required' => 'Kondisi fisik wajib dipilih.',
            'status.required'        => 'Status wajib dipilih.',
            'status.in'              => 'Status tidak valid.',
        ]);
    }
}