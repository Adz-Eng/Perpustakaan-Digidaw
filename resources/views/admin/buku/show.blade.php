@extends('layouts.perpus')

@section('title', $buku->judul . ' - Perpustakaan Digital')

@section('content')
    <a href="{{ route('buku.index') }}" class="text-decoration-none small">
        <i class="bi bi-arrow-left me-1"></i>Kembali ke katalog
    </a>

    <div class="card card-soft mt-3">
        <div class="card-body p-4">
            <div class="row g-4">
                <div class="col-md-4 col-lg-3">
                    <div class="rounded-3 overflow-hidden position-relative d-flex align-items-center justify-content-center"
                         style="aspect-ratio:2/3;background:#dbe5f7;color:#6b86b8;font-size:3rem">
                        <i class="bi bi-book"></i>
                        @if ($buku->cover_image)
                            <img src="{{ asset('storage/' . $buku->cover_image) }}" alt="Cover {{ $buku->judul }}"
                                 class="position-absolute top-0 start-0 w-100 h-100 object-fit-cover"
                                 onerror="this.style.display='none'">
                        @endif
                    </div>
                </div>

                <div class="col-md-8 col-lg-9">
                    <h1 class="h3 fw-bold mb-1">{{ $buku->judul }}</h1>
                    <p class="text-muted mb-3">{{ $penulis->isNotEmpty() ? $penulis->join(', ') : 'Penulis tidak diketahui' }}</p>

                    <div class="mb-3 d-flex flex-wrap gap-2">
                        @foreach ($kategori as $k)
                            <span class="badge text-bg-primary-subtle text-primary-emphasis rounded-pill">{{ $k }}</span>
                        @endforeach
                        @if ($buku->stok_tersedia > 0)
                            <span class="badge rounded-pill" style="background:#d1fae5;color:#047857">Tersedia: {{ $buku->stok_tersedia }} dari {{ $buku->total_stok }}</span>
                        @else
                            <span class="badge rounded-pill text-bg-danger">Stok habis</span>
                        @endif
                    </div>

                    <dl class="row small mb-4">
                        <dt class="col-sm-4 col-lg-3 text-muted fw-normal">ISBN</dt>
                        <dd class="col-sm-8 col-lg-9">{{ $buku->isbn }}</dd>

                        <dt class="col-sm-4 col-lg-3 text-muted fw-normal">Penerbit</dt>
                        <dd class="col-sm-8 col-lg-9">{{ $buku->nama_penerbit ?? '-' }}</dd>

                        <dt class="col-sm-4 col-lg-3 text-muted fw-normal">Tahun Terbit</dt>
                        <dd class="col-sm-8 col-lg-9">{{ $buku->tahun_terbit }}</dd>

                        <dt class="col-sm-4 col-lg-3 text-muted fw-normal">Jumlah Halaman</dt>
                        <dd class="col-sm-8 col-lg-9">{{ number_format($buku->jumlah_halaman, 0, ',', '.') }}</dd>

                        <dt class="col-sm-4 col-lg-3 text-muted fw-normal">Bahasa</dt>
                        <dd class="col-sm-8 col-lg-9">{{ $buku->bahasa ?: '-' }}</dd>

                        <dt class="col-sm-4 col-lg-3 text-muted fw-normal">Edisi</dt>
                        <dd class="col-sm-8 col-lg-9">{{ $buku->edisi ?: '-' }}</dd>
                    </dl>

                    <h6 class="fw-bold">Sinopsis</h6>
                    <p class="text-secondary" style="white-space:pre-line">{{ $buku->sinopsis ?: 'Belum ada sinopsis.' }}</p>
                </div>
            </div>
        </div>
    </div>
@endsection