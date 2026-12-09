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
        $file = $request->file('file');

        $format = strtoupper($file->getClientOriginalExtension());

        if ($this->sudahAda((int) $data['buku_id'], $format)) {
            return back()->withInput()
                ->withErrors(['file' => "Buku ini sudah memiliki e-book berformat {$format}."]);
        }

        $ukuran = round($file->getSize() / 1048576, 2);
        $path = $file->store('ebooks', 'local');

        Ebook::create([
            'buku_id'     => $data['buku_id'],
            'file_path'   => $path,
            'format_file' => $format,
            'ukuran'      => $ukuran,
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
        $data = $this->validasi($request, true);
        $file = $request->file('file');

        $format = $file ? strtoupper($file->getClientOriginalExtension()) : $ebook->format_file;

        if ($this->sudahAda((int) $data['buku_id'], $format, $ebook->id)) {
            return back()->withInput()
                ->withErrors(['buku_id' => "Buku ini sudah memiliki e-book berformat {$format}."]);
        }

        $update = ['buku_id' => $data['buku_id']];

        if ($file) {
            $update['ukuran'] = round($file->getSize() / 1048576, 2);
            $update['file_path'] = $file->store('ebooks', 'local');
            $update['format_file'] = $format;

            Storage::disk('local')->delete($ebook->file_path);
        }

        $ebook->update($update);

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
        if (! Storage::disk('local')->exists($ebook->file_path)) {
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

    private function validasi(Request $request, bool $isUpdate = false): array
    {
        return $request->validate([
            'buku_id' => ['required', Rule::exists('books', 'id')->whereNull('deleted_at')],
            'file'    => [
                $isUpdate ? 'nullable' : 'required',
                'file',
                'max:20480', // 20 MB
                function ($attribute, $value, $fail) {
                    $ext = strtolower($value->getClientOriginalExtension());
                    if (! in_array($ext, ['pdf', 'epub', 'mobi'], true)) {
                        $fail('Format file harus PDF, EPUB, atau MOBI.');
                    }
                },
            ],
        ], [
            'buku_id.required' => 'Buku wajib dipilih.',
            'buku_id.exists'   => 'Buku yang dipilih tidak valid.',
            'file.required'    => 'File e-book wajib diunggah.',
            'file.file'        => 'File e-book tidak valid.',
            'file.max'         => 'Ukuran file maksimal 20 MB.',
            'file.uploaded'    => 'File gagal diunggah. Periksa batas upload_max_filesize di php.ini.',
        ]);
    }
}