@extends('layouts.app')

@section('title', 'Data E-Book - Perpustakaan Digital')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
        <div>
            <h1 class="h3 fw-bold mb-1"><i class="bi bi-tablet-fill text-primary me-2"></i>Data E-Book</h1>
            <p class="text-muted mb-0">Kelola file buku digital (PDF, EPUB, MOBI)</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('sampah.index', ['jenis' => 'ebook']) }}" class="btn btn-outline-secondary">
                <i class="bi bi-trash3 me-1"></i>Sampah
            </a>
            <a href="{{ route('ebook.create') }}" class="btn btn-primary rounded-3 px-4">
                <i class="bi bi-plus-lg me-1"></i>Tambah E-Book
            </a>
        </div>
    </div>


    <div class="card card-soft">
        <div class="card-body">
            <form method="GET" action="{{ route('ebook.index') }}" class="d-flex flex-wrap gap-2 mb-3">
                <input type="text" name="q" value="{{ $q }}" class="form-control" style="max-width:320px"
                       placeholder="Cari judul atau ISBN buku...">
                <select name="format" class="form-select" style="max-width:160px">
                    <option value="">Semua format</option>
                    @foreach ($formatList as $f)
                        <option value="{{ $f }}" @selected($format === $f)>{{ $f }}</option>
                    @endforeach
                </select>
                <button class="btn btn-outline-primary"><i class="bi bi-search"></i></button>
                @if ($q !== '' || $format)
                    <a href="{{ route('ebook.index') }}" class="btn btn-light">Reset</a>
                @endif
            </form>

            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th style="width:60px">No</th>
                            <th>Judul Buku</th>
                            <th>Format</th>
                            <th>Ukuran</th>
                            <th class="d-none d-md-table-cell">Ditambahkan</th>
                            <th class="text-end" style="width:210px">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($ebooks as $row)
                            <tr>
                                <td>{{ $ebooks->firstItem() + $loop->index }}</td>
                                <td class="fw-medium">
                                    <a href="{{ route('ebook.show', $row->id) }}" class="text-decoration-none">{{ $row->book?->judul ?? '(buku dihapus)' }}</a>
                                </td>
                                <td><span class="badge text-bg-info">{{ $row->format_file }}</span> <span class="badge text-bg-{{ $row->isLink() ? 'warning' : 'secondary' }}">{{ $row->isLink() ? 'Link' : 'File' }}</span></td>
                                <td>{{ number_format($row->ukuran, 2, ',', '.') }} MB</td>
                                <td class="text-secondary d-none d-md-table-cell">{{ $row->created_at?->format('d M Y') }}</td>
                                <td class="text-end text-nowrap">
                                    <a href="{{ route('ebook.download', $row->id) }}" class="btn btn-sm btn-outline-success" title="{{ $row->isLink() ? 'Buka link' : 'Unduh' }}"@if ($row->isLink()) target="_blank" rel="noopener"@endif>
                                        <i class="bi {{ $row->isLink() ? 'bi-box-arrow-up-right' : 'bi-download' }}"></i>
                                    </a>
                                    <a href="{{ route('ebook.show', $row->id) }}" class="btn btn-sm btn-outline-secondary" title="Detail">
                                        <i class="bi bi-eye"></i>
                                    </a>
                                    <a href="{{ route('ebook.edit', $row->id) }}" class="btn btn-sm btn-outline-primary" title="Edit">
                                        <i class="bi bi-pencil-square"></i>
                                    </a>
                                    <form method="POST" action="{{ route('ebook.destroy', $row->id) }}" class="d-inline"
                                          data-confirm="Hapus e-book ini?">
                                        @csrf @method('DELETE')
                                        <button class="btn btn-sm btn-outline-danger" title="Hapus"><i class="bi bi-trash"></i></button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center text-muted py-5">Belum ada data e-book.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mt-3">{{ $ebooks->links('pagination::bootstrap-5') }}</div>
        </div>
    </div>
@endsection