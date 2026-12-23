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
        $prefix = $this->prefixBarcode($buku);

        return view('admin.eksemplar.create', $this->dataForm($buku) + [
            'prefixBarcode' => $prefix,
            'nomorAwal'     => $this->nomorTerakhir($prefix) + 1,
        ]);
    }

    public function store(Request $request, Book $buku)
    {
        $data = $this->validasi($request);

        $jumlah = (int) ($data['jumlah'] ?? 1);

        // Awalan yang sama dengan yang tampil di form
        $kodeList = $this->buatBarcode($this->prefixBarcode($buku), $jumlah);

        DB::transaction(function () use ($data, $buku, $kodeList) {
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

        session()->forget('prefix_barcode.' . $buku->id);

        $rentang = $jumlah > 1 ? $kodeList[0] . ' s/d ' . end($kodeList) : $kodeList[0];

        return $this->kembali($buku)->with('success', $jumlah . ' eksemplar berhasil ditambahkan (' . $rentang . '). Stok buku diperbarui.');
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
    private function buatBarcode(string $prefix, int $jumlah): array
    {
        $terakhir = $this->nomorTerakhir($prefix);

        $hasil = [];
        for ($i = 1; $i <= $jumlah; $i++) {
            $hasil[] = sprintf('%s-%03d', $prefix, $terakhir + $i);
        }

        return $hasil;
    }

    /** Nomor urut terbesar untuk sebuah awalan (termasuk yang di Sampah, karena barcode unik). */
    private function nomorTerakhir(string $prefix): int
    {
        return EksemplarBuku::withTrashed()
            ->where('kode_barcode', 'like', $prefix . '-%')
            ->pluck('kode_barcode')
            ->map(fn ($k) => (int) substr($k, strlen($prefix) + 1))
            ->max() ?? 0;
    }

    /**
     * Awalan kode: 3 huruf pertama judul + 3 angka acak dari ISBN.
     * - Buku yang sudah punya eksemplar memakai awalan yang sama terus.
     * - Buku baru: awalan dibuat saat form dibuka dan disimpan di session,
     *   supaya kode yang tampil di form sama persis dengan yang disimpan.
     */
    private function prefixBarcode(Book $buku): string
    {
        $kodeLama = EksemplarBuku::withTrashed()->where('buku_id', $buku->id)->orderBy('id')->pluck('kode_barcode');
        foreach ($kodeLama as $kode) {
            if (preg_match('/^([A-Z]{3}-\d{3})-\d{3}$/', $kode, $m)) {
                return $m[1];
            }
        }

        $kunci = 'prefix_barcode.' . $buku->id;
        $huruf = $this->hurufJudul($buku);
        $prefix = session($kunci);

        if (! $prefix || ! str_starts_with($prefix, $huruf . '-')) {
            $prefix = $huruf . '-' . $this->angkaDariIsbn($buku);
            session([$kunci => $prefix]);
        }

        return $prefix;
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