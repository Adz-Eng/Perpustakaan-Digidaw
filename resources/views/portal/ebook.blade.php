@extends('layouts.member')

@section('title', 'E-Book - Perpustakaan Digital')

@push('styles')
    <style>
        .eb-card { border: 0; border-radius: 1rem; box-shadow: 0 2px 10px rgba(30, 64, 120, .08); }
        .eb-cover { aspect-ratio: 2 / 3; border-radius: .75rem; background: #dbe5f7; overflow: hidden; position: relative; display: flex; align-items: center; justify-content: center; color: #6b86b8; font-size: 2.5rem; }
        .eb-cover img { position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover; }
    </style>
@endpush

@section('content')
    <div class="mb-3">
        <h1 class="h3 fw-bold mb-1"><i class="bi bi-tablet-fill text-primary me-2"></i>E-Book</h1>
        <p class="text-muted mb-0">Unduh buku digital kapan saja</p>
    </div>

    <form method="GET" action="{{ route('member.ebook') }}" class="d-flex gap-2 mb-3">
        <input type="text" name="q" value="{{ $q }}" class="form-control" style="max-width:380px" placeholder="Cari judul atau ISBN...">
        <button class="btn btn-outline-primary"><i class="bi bi-search"></i></button>
        @if ($q !== '') <a href="{{ route('member.ebook') }}" class="btn btn-light">Reset</a> @endif
    </form>

    <div class="row g-3">
        @forelse ($ebooks as $e)
            <div class="col-6 col-md-4 col-xl-3">
                <div class="card eb-card h-100"><div class="card-body d-flex flex-column p-2 p-sm-3">
                    <a href="{{ route('member.buku', $e->buku_id) }}" class="text-decoration-none">
                        <div class="eb-cover mb-3">
                            <i class="bi bi-book"></i>
                            @if ($e->cover_image)
                                <img src="{{ route('buku.cover', $e->buku_id) }}?v={{ substr(md5($e->cover_image), 0, 8) }}" alt="Cover {{ $e->judul }}" loading="lazy" onerror="this.style.display='none'">
                            @endif
                        </div>
                    </a>
                    <div class="fw-bold text-truncate" title="{{ $e->judul }}">{{ $e->judul }}</div>
                    <div class="small text-muted mb-3"><span class="badge text-bg-info">{{ $e->format_file }}</span> {{ number_format($e->ukuran, 1, ',', '.') }} MB</div>
                    <a href="{{ route('member.ebook.download', $e->id) }}" class="btn btn-primary btn-sm mt-auto" data-no-loading
                       @if ($e->sumber === 'link') target="_blank" rel="noopener" @endif>
                        <i class="bi {{ $e->sumber === 'link' ? 'bi-box-arrow-up-right' : 'bi-download' }} me-1"></i>{{ $e->sumber === 'link' ? 'Buka Link' : 'Unduh' }}
                    </a>
                </div></div>
            </div>
        @empty
            <div class="col-12"><div class="card card-soft"><div class="card-body text-center text-muted py-5">
                <i class="bi bi-tablet fs-1 d-block mb-2"></i>E-book belum tersedia.
            </div></div></div>
        @endforelse
    </div>

    @if ($ebooks->hasPages())
        <div class="d-flex justify-content-center mt-4">{{ $ebooks->links('pagination::bootstrap-5') }}</div>
    @endif
@endsection