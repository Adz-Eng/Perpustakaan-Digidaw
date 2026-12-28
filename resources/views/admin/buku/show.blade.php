@extends('layouts.app')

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
            ['Stok',           'bi-boxes',              ($buku->stok_tersedia ?? 0) . ' tersedia dari ' . ($buku->total_stok ?? 0) . ' eksemplar'],
        ];
    @endphp

    <a href="{{ route('buku.index') }}" class="text-decoration-none small">
        <i class="bi bi-arrow-left me-1"></i>Kembali ke data buku
    </a>

    <div class="card card-soft overflow-hidden mt-3">
        <div class="row g-0">
            {{-- Cover memenuhi tinggi kartu --}}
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
                    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-3">
                        <div style="min-width:0">
                            <h1 class="h3 fw-bold mb-1"><i class="bi bi-book-fill text-primary me-2"></i>{{ $buku->judul }}</h1>
                            <div class="text-muted"><i class="bi bi-person me-1"></i>{{ $penulis->isNotEmpty() ? $penulis->join(', ') : 'Penulis tidak diketahui' }}</div>
                        </div>
                        <div class="d-flex gap-2">
                            <a href="{{ route('buku.edit', $buku->id) }}" class="btn btn-primary">
                                <i class="bi bi-pencil-square me-1"></i>Edit
                            </a>
                            <form method="POST" action="{{ route('buku.destroy', $buku->id) }}"
                                  data-confirm="Hapus buku ini?" data-confirm-text="Eksemplar dan e-book milik buku ini juga akan ikut dihapus.">
                                @csrf @method('DELETE')
                                <button class="btn btn-outline-danger"><i class="bi bi-trash me-1"></i>Hapus</button>
                            </form>
                        </div>
                    </div>

                    <div class="d-flex flex-wrap gap-2 mb-4">
                        @foreach ($kategori as $k)
                            <span class="badge text-bg-primary-subtle text-primary-emphasis rounded-pill px-3 py-2">{{ $k }}</span>
                        @endforeach
                        @if (($buku->stok_tersedia ?? 0) > 0)
                            <span class="badge rounded-pill px-3 py-2" style="background:#d1fae5;color:#047857"><i class="bi bi-check-circle-fill me-1"></i>Tersedia</span>
                        @else
                            <span class="badge rounded-pill text-bg-danger px-3 py-2">
                                <i class="bi bi-x-circle-fill me-1"></i>{{ ($buku->total_stok ?? 0) > 0 ? 'Semua eksemplar dipinjam' : 'Belum ada eksemplar' }}
                            </span>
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
                    <p class="sinopsis mb-0">{{ $buku->sinopsis ?: 'Belum ada sinopsis.' }}</p>
                </div>
            </div>
        </div>
    </div>

    {{-- Eksemplar --}}
    <div class="card card-soft mt-4" id="eksemplar">
        <div class="card-body p-3 p-md-4">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <div>
                    <h6 class="fw-bold mb-0"><i class="bi bi-upc-scan text-primary me-1"></i>Eksemplar ({{ $eksemplar->count() }})</h6>
                    <div class="small text-muted">Stok buku dihitung otomatis dari eksemplar di bawah ini.</div>
                </div>
                <div class="d-flex gap-2">
                    <a href="{{ route('sampah.index', ['jenis' => 'eksemplar']) }}" class="btn btn-sm btn-outline-secondary">
                        <i class="bi bi-trash3 me-1"></i>Sampah
                    </a>
                    <a href="{{ route('buku.eksemplar.create', $buku->id) }}" class="btn btn-sm btn-primary">
                        <i class="bi bi-plus-lg me-1"></i>Tambah Eksemplar
                    </a>
                </div>
            </div>

            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th style="width:50px">No</th>
                            <th>Barcode</th>
                            <th>Rak</th>
                            <th>Kondisi</th>
                            <th>Status</th>
                            <th class="text-end" style="width:110px">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($eksemplar as $e)
                            <tr>
                                <td>{{ $loop->iteration }}</td>
                                <td><code>{{ $e->kode_barcode }}</code></td>
                                <td>{{ $e->nama_rak }} <div class="small text-muted">{{ $e->kode_rak }}</div></td>
                                <td><span class="badge text-bg-{{ ['Bagus' => 'success', 'Rusak' => 'warning', 'Hilang' => 'danger'][$e->kondisi_fisik] ?? 'secondary' }}">{{ $e->kondisi_fisik }}</span></td>
                                <td><span class="badge text-bg-{{ ['Tersedia' => 'success', 'Dipinjam' => 'primary', 'Perawatan' => 'warning'][$e->status] ?? 'secondary' }}">{{ $e->status }}</span></td>
                                <td class="text-end text-nowrap">
                                    <a href="{{ route('buku.eksemplar.edit', [$buku->id, $e->id]) }}" class="btn btn-sm btn-outline-primary" title="Edit"><i class="bi bi-pencil-square"></i></a>
                                    <form method="POST" action="{{ route('buku.eksemplar.destroy', [$buku->id, $e->id]) }}" class="d-inline"
                                          data-confirm="Hapus eksemplar {{ $e->kode_barcode }}?" data-confirm-text="Stok buku akan diperbarui.">
                                        @csrf @method('DELETE')
                                        <button class="btn btn-sm btn-outline-danger" title="Hapus" @disabled($e->status === 'Dipinjam')><i class="bi bi-trash"></i></button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center text-muted py-4">Belum ada eksemplar. Tambahkan eksemplar agar buku ini bisa dipinjam.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection