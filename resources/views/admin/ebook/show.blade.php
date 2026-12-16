@extends('layouts.app')

@section('title', 'Detail E-Book - Perpustakaan Digital')

@section('content')
    <div class="mb-3">
        <a href="{{ route('ebook.index') }}" class="text-decoration-none small">
            <i class="bi bi-arrow-left me-1"></i>Kembali ke Data E-Book
        </a>
    </div>

    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
        <h1 class="h3 fw-bold mb-0"><i class="bi bi-tablet-fill text-primary me-2"></i>{{ $ebook->book?->judul ?? '(buku dihapus)' }}</h1>
        <div class="d-flex gap-2">
            <a href="{{ route('ebook.download', $ebook->id) }}" class="btn btn-success"@if ($ebook->isLink()) target="_blank" rel="noopener"@endif>
                <i class="bi {{ $ebook->isLink() ? 'bi-box-arrow-up-right' : 'bi-download' }} me-1"></i>{{ $ebook->isLink() ? 'Buka Link' : 'Unduh' }}
            </a>
            <a href="{{ route('ebook.edit', $ebook->id) }}" class="btn btn-primary">
                <i class="bi bi-pencil-square me-1"></i>Edit
            </a>
            <form method="POST" action="{{ route('ebook.destroy', $ebook->id) }}" data-confirm="Hapus e-book ini?">
                @csrf @method('DELETE')
                <button class="btn btn-outline-danger"><i class="bi bi-trash me-1"></i>Hapus</button>
            </form>
        </div>
    </div>


    <div class="card card-soft" style="max-width:640px">
        <div class="card-body">
            <h6 class="fw-bold mb-3">Informasi E-Book</h6>
            <dl class="mb-0">
                <dt class="small text-muted">Buku</dt>
                <dd>
                    @if ($ebook->book)
                        <a href="{{ route('buku.show', $ebook->book->id) }}" class="text-decoration-none">{{ $ebook->book->judul }}</a>
                        @if ($ebook->book->isbn)<span class="text-muted small">({{ $ebook->book->isbn }})</span>@endif
                    @else
                        -
                    @endif
                </dd>

                <dt class="small text-muted">Sumber</dt>
                <dd>
                    @if ($ebook->isLink())
                        <span class="badge text-bg-warning">Link</span>
                        <a href="{{ $ebook->link_url }}" target="_blank" rel="noopener" class="small text-break ms-1">{{ $ebook->link_url }}</a>
                    @else
                        <span class="badge text-bg-secondary">Upload File</span>
                    @endif
                </dd>

                <dt class="small text-muted">Format</dt>
                <dd><span class="badge text-bg-info">{{ $ebook->format_file }}</span></dd>

                <dt class="small text-muted">Ukuran</dt>
                <dd>{{ number_format($ebook->ukuran, 2, ',', '.') }} MB</dd>

                <dt class="small text-muted">Ditambahkan</dt>
                <dd>{{ $ebook->created_at?->format('d M Y H:i') ?? '-' }}</dd>

                <dt class="small text-muted">Terakhir diperbarui</dt>
                <dd class="mb-0">{{ $ebook->updated_at?->format('d M Y H:i') ?? '-' }}</dd>
            </dl>
        </div>
    </div>
@endsection