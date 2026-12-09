@extends('layouts.app')

@section('title', 'Katalog Buku - Perpustakaan Digital')

@push('styles')
    <style>
        .book-card { border: 0; border-radius: 1rem; box-shadow: 0 2px 10px rgba(30, 64, 120, .08); transition: transform .15s, box-shadow .15s; }
        .book-card:hover { transform: translateY(-3px); box-shadow: 0 8px 20px rgba(30, 64, 120, .14); }
        .book-cover { aspect-ratio: 2 / 3; border-radius: .75rem; background: #dbe5f7; overflow: hidden; position: relative; display: flex; align-items: center; justify-content: center; color: #6b86b8; font-size: 2.5rem; }
        .book-cover img { position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover; }
        .stok-pill { display: inline-block; font-size: .75rem; font-weight: 600; padding: .2rem .7rem; border-radius: 999px; }
        .stok-ok { background: #d1fae5; color: #047857; }
        .stok-habis { background: #fee2e2; color: #b91c1c; }
        .btn-detail { background: #0f2f66; color: #fff; font-weight: 600; font-size: .85rem; border-radius: .6rem; }
        .btn-detail:hover { background: #14438c; color: #fff; }
    </style>
@endpush

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-3">
        <div>
            <h1 class="h3 fw-bold mb-1"><i class="bi bi-book-half text-primary me-2"></i>Katalog Buku</h1>
            <p class="text-muted mb-0">Temukan buku favoritmu di sini</p>
        </div>
        <a href="{{ route('buku.create') }}" class="btn btn-primary fw-semibold shadow-sm">
            <i class="bi bi-plus-lg me-1"></i>Tambah Buku
        </a>
    </div>

    <x-flash />

    {{-- Pencarian & filter --}}
    @php $filterAktif = $q !== '' || $kategori; @endphp
    <form method="GET" action="{{ route('buku.index') }}" class="card card-soft mb-3">
        <div class="card-body p-3">
            <div class="row g-2 align-items-end">
                <div class="col-12 col-md">
                    <label for="filterQ" class="form-label small fw-semibold text-muted mb-1">Cari buku</label>
                    <div class="input-group">
                        <span class="input-group-text bg-white"><i class="bi bi-search text-secondary"></i></span>
                        <input type="text" id="filterQ" name="q" value="{{ $q }}" class="form-control"
                               placeholder="Judul, ISBN, atau penulis">
                    </div>
                </div>

                <div class="col-12 col-sm-6 col-md-4 col-lg-3">
                    <label for="filterKategori" class="form-label small fw-semibold text-muted mb-1">Kategori</label>
                    <select id="filterKategori" name="kategori" class="form-select" onchange="this.form.submit()">
                        <option value="">Semua Kategori</option>
                        @foreach ($daftarKategori as $k)
                            <option value="{{ $k->id }}" @selected((string) $kategori === (string) $k->id)>{{ $k->nama_kategori }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="col-12 col-sm-6 col-md-auto d-flex gap-2">
                    <button type="submit" class="btn btn-primary flex-fill">
                        <i class="bi bi-funnel me-1"></i>Terapkan
                    </button>
                    @if ($filterAktif)
                        <a href="{{ route('buku.index') }}" class="btn btn-outline-secondary flex-fill">
                            <i class="bi bi-x-circle me-1"></i>Reset
                        </a>
                    @endif
                </div>
            </div>
        </div>
    </form>

    @if ($filterAktif)
        <p class="small text-muted mb-3">
            Menampilkan <strong>{{ $buku->total() }}</strong> buku
            @if ($q !== '') untuk "<strong>{{ $q }}</strong>" @endif
            @if ($kategori)
                @php $namaKategori = $daftarKategori->firstWhere('id', (int) $kategori)->nama_kategori ?? null; @endphp
                @if ($namaKategori) dalam kategori <strong>{{ $namaKategori }}</strong> @endif
            @endif
        </p>
    @endif

    <div class="row g-3">
        @forelse ($buku as $b)
            <div class="col-6 col-md-4 col-xl-3">
                <div class="card book-card h-100">
                    <div class="card-body d-flex flex-column p-2 p-sm-3">
                        <a href="{{ route('buku.show', $b->id) }}" class="text-decoration-none">
                            <div class="book-cover mb-3">
                                <i class="bi bi-book"></i>
                                @if ($b->cover_image)
                                    <img src="{{ route('buku.cover', $b->id) }}?v={{ substr(md5($b->cover_image), 0, 8) }}"
                                         alt="Cover {{ $b->judul }}" loading="lazy"
                                         onerror="this.style.display='none'">
                                @endif
                            </div>
                        </a>

                        <div class="fw-bold text-dark text-truncate" title="{{ $b->judul }}">{{ $b->judul }}</div>
                        <div class="small text-muted text-truncate mb-2" title="{{ $b->penulis }}">{{ $b->penulis ?: '-' }}</div>

                        <div class="mb-3">
                            @if ($b->stok_tersedia > 0)
                                <span class="stok-pill stok-ok">Stok: {{ number_format($b->stok_tersedia, 0, ',', '.') }}</span>
                            @else
                                <span class="stok-pill stok-habis">Stok habis</span>
                            @endif
                        </div>

                        <div class="d-flex gap-2 mt-auto">
                            <a href="{{ route('buku.show', $b->id) }}" class="btn btn-detail flex-grow-1">
                                Detail <i class="bi bi-arrow-right ms-1"></i>
                            </a>
                            <a href="{{ route('buku.edit', $b->id) }}" class="btn btn-outline-primary" title="Edit buku">
                                <i class="bi bi-pencil-square"></i>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        @empty
            <div class="col-12">
                <div class="card card-soft">
                    <div class="card-body text-center text-muted py-5">
                        <i class="bi bi-search fs-1 d-block mb-2"></i>
                        Buku tidak ditemukan.
                    </div>
                </div>
            </div>
        @endforelse
    </div>

    @if ($buku->hasPages())
        <div class="d-flex justify-content-center mt-4">
            {{ $buku->links('pagination::bootstrap-5') }}
        </div>
    @endif
@endsection