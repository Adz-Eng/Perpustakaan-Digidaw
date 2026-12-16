<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\Ebook;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class EbookController extends Controller
{
    private const FORMAT = ['PDF', 'EPUB', 'MOBI'];

    public function index(Request $request)
    {
        $q = trim((string) $request->input('q'));
        $format = $request->input('format');

        $ebooks = Ebook::with('book')
            ->when($q !== '', function ($query) use ($q) {
                $query->whereHas('book', function ($b) use ($q) {
                    $b->withTrashed()->where(function ($w) use ($q) {
                        $w->where('judul', 'like', "%{$q}%")->orWhere('isbn', 'like', "%{$q}%");
                    });
                });
            })
            ->when(in_array($format, self::FORMAT, true), fn ($query) => $query->where('format_file', $format))
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('admin.ebook.index', ['ebooks' => $ebooks, 'q' => $q, 'format' => $format, 'formatList' => self::FORMAT]);
    }

    public function create(Request $request)
    {
        return view('admin.ebook.create', ['books' => $this->daftarBuku()]);
    }

    public function store(Request $request)
    {
        $data = $this->validasi($request);
        $link = $data['sumber'] === 'link';
        $file = $request->file('file');

        $format = $link ? $data['format_link'] : strtoupper($file->getClientOriginalExtension());

        if ($this->sudahAda((int) $data['buku_id'], $format)) {
            return back()->withInput()
                ->withErrors([$link ? 'format_link' : 'file' => "Buku ini sudah memiliki e-book berformat {$format}."]);
        }

        Ebook::create([
            'buku_id'     => $data['buku_id'],
            'sumber'      => $data['sumber'],
            'file_path'   => $link ? null : $file->store('ebooks', 'local'),
            'link_url'    => $link ? $data['link_url'] : null,
            'format_file' => $format,
            'ukuran'      => $link ? $data['ukuran_link'] : round($file->getSize() / 1048576, 2),
        ]);

        return redirect()->route('ebook.index')->with('success', 'E-book berhasil ditambahkan.');
    }

    public function show(Ebook $ebook)
    {
        $ebook->load('book');

        return view('admin.ebook.show', compact('ebook'));
    }

    public function edit(Ebook $ebook)
    {
        return view('admin.ebook.edit', ['ebook' => $ebook, 'books' => $this->daftarBuku()]);
    }

    public function update(Request $request, Ebook $ebook)
    {
        // Pindah dari tautan ke file mengharuskan file baru diunggah
        $data = $this->validasi($request, $ebook->isLink());
        $link = $data['sumber'] === 'link';
        $file = $request->file('file');

        $format = $link
            ? $data['format_link']
            : ($file ? strtoupper($file->getClientOriginalExtension()) : $ebook->format_file);

        if ($this->sudahAda((int) $data['buku_id'], $format, $ebook->id)) {
            return back()->withInput()
                ->withErrors([$link ? 'format_link' : 'buku_id' => "Buku ini sudah memiliki e-book berformat {$format}."]);
        }

        $update = ['buku_id' => $data['buku_id'], 'sumber' => $data['sumber'], 'format_file' => $format];
        $hapusFileLama = null;

        if ($link) {
            $update['link_url'] = $data['link_url'];
            $update['ukuran'] = $data['ukuran_link'];
            $update['file_path'] = null;
            $hapusFileLama = $ebook->file_path;
        } elseif ($file) {
            $update['file_path'] = $file->store('ebooks', 'local');
            $update['ukuran'] = round($file->getSize() / 1048576, 2);
            $update['link_url'] = null;
            $hapusFileLama = $ebook->file_path;
        }

        $ebook->update($update);

        if ($hapusFileLama) {
            Storage::disk('local')->delete($hapusFileLama);
        }

        return redirect()->route('ebook.index')->with('success', 'E-book berhasil diperbarui.');
    }

    public function destroy(Ebook $ebook)
    {
        // Soft delete: file tetap tersimpan agar data bisa dipulihkan
        $ebook->delete();

        return redirect()->route('ebook.index')->with('success', 'E-book berhasil dihapus.');
    }

    public function download(Ebook $ebook)
    {
        // E-book berukuran besar disimpan sebagai tautan
        if ($ebook->isLink()) {
            return redirect()->away($ebook->link_url);
        }

        if (! $ebook->file_path || ! Storage::disk('local')->exists($ebook->file_path)) {
            return back()->with('error', 'File e-book tidak ditemukan di server.');
        }

        $judul = Str::slug($ebook->book?->judul ?? 'ebook');

        return Storage::disk('local')->download($ebook->file_path, $judul . '.' . strtolower($ebook->format_file));
    }

    private function daftarBuku()
    {
        return Book::orderBy('judul')->get(['id', 'judul', 'isbn']);
    }

    private function sudahAda(int $bukuId, string $format, ?int $ignoreId = null): bool
    {
        return Ebook::where('buku_id', $bukuId)
            ->where('format_file', $format)
            ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
            ->exists();
    }

    /**
     * @param bool $wajibFile true jika file wajib diunggah saat sumber = file
     *                        (tambah baru, atau edit dari e-book berbentuk tautan)
     */
    private function validasi(Request $request, bool $wajibFile = true): array
    {
        $batas = Ebook::BATAS_UPLOAD_MB;

        return $request->validate([
            'buku_id'     => ['required', Rule::exists('books', 'id')->whereNull('deleted_at')],
            'sumber'      => ['required', Rule::in(['file', 'link'])],

            // Sumber: file (maksimal 10 MB)
            'file'        => [
                Rule::requiredIf(fn () => $wajibFile && $request->input('sumber') === 'file'),
                'nullable',
                'file',
                'max:' . ($batas * 1024),
                function ($attribute, $value, $fail) {
                    $ext = strtolower($value->getClientOriginalExtension());
                    if (! in_array($ext, ['pdf', 'epub', 'mobi'], true)) {
                        $fail('Format file harus PDF, EPUB, atau MOBI.');
                    }
                },
            ],

            // Sumber: tautan (untuk file di atas 10 MB)
            'link_url'    => ['required_if:sumber,link', 'nullable', 'url:http,https', 'max:2000'],
            'format_link' => ['required_if:sumber,link', 'nullable', Rule::in(self::FORMAT)],
            'ukuran_link' => ['required_if:sumber,link', 'nullable', 'numeric', 'gt:' . $batas, 'max:99999999'],
        ], [
            'buku_id.required'        => 'Buku wajib dipilih.',
            'buku_id.exists'          => 'Buku yang dipilih tidak valid.',
            'sumber.required'         => 'Pilih jenis input: file atau link.',
            'file.required'           => 'File e-book wajib diunggah.',
            'file.file'               => 'File e-book tidak valid.',
            'file.max'                => "Ukuran file maksimal {$batas} MB. Untuk file lebih besar, gunakan link.",
            'file.uploaded'           => 'File gagal diunggah. Periksa batas upload_max_filesize di php.ini.',
            'link_url.required_if'    => 'Link e-book wajib diisi.',
            'link_url.url'            => 'Link harus berupa alamat http:// atau https:// yang valid.',
            'format_link.required_if' => 'Format file wajib dipilih.',
            'format_link.in'          => 'Format file tidak valid.',
            'ukuran_link.required_if' => 'Ukuran file wajib diisi.',
            'ukuran_link.numeric'     => 'Ukuran file harus berupa angka (MB).',
            'ukuran_link.gt'          => "Link dipakai untuk file lebih dari {$batas} MB. Untuk file {$batas} MB atau kurang, gunakan upload file.",
        ]);
    }
}