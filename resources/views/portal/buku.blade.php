@extends('layouts.member')

@section('title', $buku->judul . ' - Perpustakaan Digital')

@push('styles')
    <style>
        /* Cover ditampilkan utuh (tidak dipotong), mengikuti lebar kolom */
        .cover-fill { position: relative; height: 100%; background: #eef2f9; color: #6b86b8; display: flex; align-items: flex-start; justify-content: center; padding: 1.25rem; }
        .cover-bingkai { position: relative; width: 100%; max-width: 320px; }
        .cover-bingkai img { display: block; width: 100%; height: auto; border-radius: .6rem; box-shadow: 0 6px 18px rgba(30, 64, 120, .18); }
        .cover-kosong { width: 100%; aspect-ratio: 2 / 3; border-radius: .6rem; background: #dbe5f7; display: flex; align-items: center; justify-content: center; font-size: 3.5rem; }
        .fakta { background: #f4f7fd; border-radius: .75rem; padding: .7rem .9rem; height: 100%; }
        .fakta .label { font-size: .7rem; letter-spacing: .05em; text-transform: uppercase; color: #6b7a99; font-weight: 600; }
        .fakta .nilai { font-weight: 600; color: #1f2a44; word-break: break-word; }
        .judul-bagian { font-size: .78rem; letter-spacing: .06em; text-transform: uppercase; color: #6b7a99; font-weight: 700; margin-bottom: .75rem; }
        .sinopsis { line-height: 1.8; color: #4a5670; max-width: 75ch; white-space: pre-line; }
    </style>
@endpush

@section('content')
    @php
        $fakta = [
            ['ISBN',           'bi-upc',                $buku->isbn ?: '-'],
            ['Penerbit',       'bi-building',           $buku->nama_penerbit ?? '-'],
            ['Tahun Terbit',   'bi-calendar3',          $buku->tahun_terbit ?: '-'],
            ['Jumlah Halaman', 'bi-file-earmark-text',  number_format($buku->jumlah_halaman, 0, ',', '.') . ' halaman'],
            ['Bahasa',         'bi-translate',          $buku->bahasa ?: '-'],
            ['Edisi',          'bi-journal-bookmark',   $buku->edisi ?: '-'],
            ['Harga',          'bi-tag',                ($buku->harga ?? 0) > 0 ? 'Rp ' . number_format($buku->harga, 0, ',', '.') : '-'],
            ['Ketersediaan',   'bi-boxes',              ($buku->stok_tersedia ?? 0) . ' dari ' . ($buku->total_stok ?? 0) . ' eksemplar'],
        ];
    @endphp

    <a href="{{ route('member.katalog') }}" class="text-decoration-none small"><i class="bi bi-arrow-left me-1"></i>Kembali ke katalog</a>

    <div class="card card-soft overflow-hidden mt-3">
        <div class="row g-0">
            <div class="col-md-4 col-xl-3">
                <div class="cover-fill">
                    <div class="cover-bingkai">
                        @if ($buku->cover_image)
                            <img src="{{ route('buku.cover', $buku->id) }}?v={{ substr(md5($buku->cover_image), 0, 8) }}"
                                 alt="Cover {{ $buku->judul }}"
                                 onerror="this.style.display='none'; this.nextElementSibling.style.display='flex'">
                            <div class="cover-kosong" style="display:none"><i class="bi bi-book"></i></div>
                        @else
                            <div class="cover-kosong"><i class="bi bi-book"></i></div>
                        @endif
                    </div>
                </div>
            </div>

            <div class="col-md-8 col-xl-9">
                <div class="p-3 p-md-4 p-xl-5">
                    <h1 class="h3 fw-bold mb-1"><i class="bi bi-book-fill text-primary me-2"></i>{{ $buku->judul }}</h1>
                    <div class="text-muted mb-3"><i class="bi bi-person me-1"></i>{{ $penulis->isNotEmpty() ? $penulis->join(', ') : 'Penulis tidak diketahui' }}</div>

                    <div class="d-flex flex-wrap gap-2 mb-4">
                        @foreach ($kategori as $k)
                            <span class="badge text-bg-primary-subtle text-primary-emphasis rounded-pill px-3 py-2">{{ $k }}</span>
                        @endforeach
                        @if (($buku->stok_tersedia ?? 0) > 0)
                            <span class="badge rounded-pill px-3 py-2" style="background:#d1fae5;color:#047857"><i class="bi bi-check-circle-fill me-1"></i>Tersedia</span>
                        @else
                            <span class="badge rounded-pill text-bg-danger px-3 py-2"><i class="bi bi-x-circle-fill me-1"></i>{{ ($buku->total_stok ?? 0) > 0 ? 'Sedang dipinjam' : 'Belum ada eksemplar' }}</span>
                        @endif
                        @if ($sedangDipinjam)
                            <span class="badge rounded-pill text-bg-info px-3 py-2"><i class="bi bi-bookmark-check-fill me-1"></i>Sedang Anda pinjam</span>
                        @endif
                    </div>

                    <div class="judul-bagian">Informasi Buku</div>
                    <div class="row row-cols-2 row-cols-xl-4 g-3 mb-4">
                        @foreach ($fakta as [$label, $ikon, $nilai])
                            <div class="col">
                                <div class="fakta">
                                    <div class="label"><i class="bi {{ $ikon }} me-1"></i>{{ $label }}</div>
                                    <div class="nilai">{{ $nilai }}</div>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <div class="judul-bagian">Sinopsis</div>
                    <p class="sinopsis">{{ $buku->sinopsis ?: 'Belum ada sinopsis.' }}</p>

                    @if ($ebooks->isNotEmpty())
                        <div class="border rounded-3 p-3 mt-4">
                            <div class="fw-semibold mb-2"><i class="bi bi-tablet-fill text-primary me-1"></i>E-Book tersedia</div>
                            <div class="d-flex flex-wrap gap-2">
                                @foreach ($ebooks as $e)
                                    <a href="{{ route('member.ebook.download', $e->id) }}" class="btn btn-outline-primary btn-sm"
                                       @if (($e->sumber ?? 'file') === 'link') target="_blank" rel="noopener" @endif data-no-loading>
                                        <i class="bi {{ ($e->sumber ?? 'file') === 'link' ? 'bi-box-arrow-up-right' : 'bi-download' }} me-1"></i>
                                        {{ ($e->sumber ?? 'file') === 'link' ? 'Buka' : 'Unduh' }} {{ $e->format_file }} ({{ number_format($e->ukuran, 1, ',', '.') }} MB)
                                    </a>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    <div class="alert alert-light border mt-4 mb-0 small">
                        <i class="bi bi-info-circle me-1"></i>Untuk meminjam buku fisik, datang ke perpustakaan dengan menunjukkan kartu anggota Anda kepada petugas.
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection