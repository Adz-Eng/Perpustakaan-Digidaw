@extends('layouts.member')

@section('title', $buku->judul . ' - Perpustakaan Digital')

@section('content')
    <a href="{{ route('member.katalog') }}" class="text-decoration-none small"><i class="bi bi-arrow-left me-1"></i>Kembali ke katalog</a>

    <div class="card card-soft mt-3">
        <div class="card-body p-3 p-md-4">
            <div class="row g-4">
                <div class="col-8 col-sm-5 col-md-4 col-lg-3 mx-auto mx-md-0">
                    <div class="rounded-3 overflow-hidden position-relative d-flex align-items-center justify-content-center"
                         style="aspect-ratio:2/3;background:#dbe5f7;color:#6b86b8;font-size:3rem">
                        <i class="bi bi-book"></i>
                        @if ($buku->cover_image)
                            <img src="{{ route('buku.cover', $buku->id) }}?v={{ substr(md5($buku->cover_image), 0, 8) }}" alt="Cover {{ $buku->judul }}"
                                 class="position-absolute top-0 start-0 w-100 h-100 object-fit-cover" onerror="this.style.display='none'">
                        @endif
                    </div>
                </div>

                <div class="col-12 col-md-8 col-lg-9">
                    <h1 class="h3 fw-bold mb-1">{{ $buku->judul }}</h1>
                    <p class="text-muted mb-3">{{ $penulis->isNotEmpty() ? $penulis->join(', ') : 'Penulis tidak diketahui' }}</p>

                    <div class="mb-3 d-flex flex-wrap gap-2">
                        @foreach ($kategori as $k)
                            <span class="badge text-bg-primary-subtle text-primary-emphasis rounded-pill">{{ $k }}</span>
                        @endforeach
                        @if ($buku->stok_tersedia > 0)
                            <span class="badge rounded-pill" style="background:#d1fae5;color:#047857">Tersedia {{ $buku->stok_tersedia }} dari {{ $buku->total_stok }} eksemplar</span>
                        @else
                            <span class="badge rounded-pill text-bg-danger">Semua eksemplar sedang dipinjam</span>
                        @endif
                        @if ($sedangDipinjam)
                            <span class="badge rounded-pill text-bg-info">Sedang Anda pinjam</span>
                        @endif
                    </div>

                    <dl class="row small mb-4">
                        <dt class="col-sm-4 col-lg-3 text-muted fw-normal">ISBN</dt><dd class="col-sm-8 col-lg-9">{{ $buku->isbn }}</dd>
                        <dt class="col-sm-4 col-lg-3 text-muted fw-normal">Penerbit</dt><dd class="col-sm-8 col-lg-9">{{ $buku->nama_penerbit ?? '-' }}</dd>
                        <dt class="col-sm-4 col-lg-3 text-muted fw-normal">Tahun Terbit</dt><dd class="col-sm-8 col-lg-9">{{ $buku->tahun_terbit }}</dd>
                        <dt class="col-sm-4 col-lg-3 text-muted fw-normal">Jumlah Halaman</dt><dd class="col-sm-8 col-lg-9">{{ number_format($buku->jumlah_halaman, 0, ',', '.') }}</dd>
                        <dt class="col-sm-4 col-lg-3 text-muted fw-normal">Bahasa</dt><dd class="col-sm-8 col-lg-9">{{ $buku->bahasa ?: '-' }}</dd>
                        <dt class="col-sm-4 col-lg-3 text-muted fw-normal">Edisi</dt><dd class="col-sm-8 col-lg-9">{{ $buku->edisi ?: '-' }}</dd>
                        <dt class="col-sm-4 col-lg-3 text-muted fw-normal">Harga</dt>
                        <dd class="col-sm-8 col-lg-9">{{ ($buku->harga ?? 0) > 0 ? 'Rp ' . number_format($buku->harga, 0, ',', '.') : '-' }}</dd>
                    </dl>

                    <h6 class="fw-bold">Sinopsis</h6>
                    <p class="text-secondary" style="white-space:pre-line">{{ $buku->sinopsis ?: 'Belum ada sinopsis.' }}</p>

                    @if ($ebooks->isNotEmpty())
                        <div class="border rounded-3 p-3 mt-3">
                            <div class="fw-semibold mb-2"><i class="bi bi-tablet-fill text-primary me-1"></i>E-Book tersedia</div>
                            <div class="d-flex flex-wrap gap-2">
                                @foreach ($ebooks as $e)
                                    <a href="{{ route('member.ebook.download', $e->id) }}" class="btn btn-outline-primary btn-sm" data-no-loading>
                                        <i class="bi bi-download me-1"></i>Unduh {{ $e->format_file }} ({{ number_format($e->ukuran, 1, ',', '.') }} MB)
                                    </a>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    <div class="alert alert-light border mt-3 mb-0 small">
                        <i class="bi bi-info-circle me-1"></i>Untuk meminjam buku fisik, datang ke perpustakaan dengan menunjukkan kartu anggota Anda kepada petugas.
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection