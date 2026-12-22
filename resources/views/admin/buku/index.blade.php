@extends('layouts.app')

@section('title', 'Data Buku - Perpustakaan Digital')

@push('styles')
    <style>
        .thumb { width: 40px; height: 56px; border-radius: .35rem; background: #dbe5f7; color: #6b86b8; position: relative; overflow: hidden; display: flex; align-items: center; justify-content: center; flex-shrink: 0; }
        .thumb img { position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover; }
    </style>
@endpush

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-3">
        <div>
            <h1 class="h3 fw-bold mb-1"><i class="bi bi-book-half text-primary me-2"></i>Data Buku</h1>
            <p class="text-muted mb-0">Kelola data buku perpustakaan</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('sampah.index', ['jenis' => 'buku']) }}" class="btn btn-outline-secondary">
                <i class="bi bi-trash3 me-1"></i>Sampah
            </a>
            <a href="{{ route('buku.create') }}" class="btn btn-primary fw-semibold shadow-sm">
                <i class="bi bi-plus-lg me-1"></i>Tambah Buku
            </a>
        </div>
    </div>

    @php $filterAktif = $q !== '' || $kategori; @endphp
    <form method="GET" action="{{ route('buku.index') }}" class="card card-soft mb-3">
        <div class="card-body p-3">
            <div class="row g-2 align-items-end">
                <div class="col-12 col-md">
                    <label for="filterQ" class="form-label small fw-semibold text-muted mb-1">Cari buku</label>
                    <div class="input-group">
                        <span class="input-group-text bg-white"><i class="bi bi-search text-secondary"></i></span>
                        <input type="text" id="filterQ" name="q" value="{{ $q }}" class="form-control" placeholder="Judul, ISBN, atau penulis">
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
                    <button type="submit" class="btn btn-primary flex-fill"><i class="bi bi-funnel me-1"></i>Terapkan</button>
                    @if ($filterAktif)
                        <a href="{{ route('buku.index') }}" class="btn btn-outline-secondary flex-fill"><i class="bi bi-x-circle me-1"></i>Reset</a>
                    @endif
                </div>
            </div>
        </div>
    </form>

    <div class="card card-soft">
        <div class="card-body">
            <div class="small text-muted mb-2">{{ $buku->total() }} buku</div>

            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th style="width:50px">No</th>
                            <th>Buku</th>
                            <th class="d-none d-lg-table-cell">ISBN</th>
                            <th class="d-none d-xl-table-cell">Penerbit</th>
                            <th class="d-none d-xl-table-cell">Kategori</th>
                            <th class="text-center">Stok</th>
                            <th class="text-end d-none d-md-table-cell">Harga</th>
                            <th class="text-end" style="width:170px">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($buku as $b)
                            <tr>
                                <td>{{ $buku->firstItem() + $loop->index }}</td>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <div class="thumb">
                                            <i class="bi bi-book"></i>
                                            @if ($b->cover_image)
                                                <img src="{{ route('buku.cover', $b->id) }}?v={{ substr(md5($b->cover_image), 0, 8) }}"
                                                     alt="Cover {{ $b->judul }}" loading="lazy" onerror="this.style.display='none'">
                                            @endif
                                        </div>
                                        <div style="min-width:0">
                                            <a href="{{ route('buku.show', $b->id) }}" class="fw-semibold text-decoration-none">{{ $b->judul }}</a>
                                            <div class="small text-muted">{{ $b->penulis ?: '-' }}</div>
                                        </div>
                                    </div>
                                </td>
                                <td class="d-none d-lg-table-cell">@if ($b->isbn)<code>{{ $b->isbn }}</code>@else<span class="text-muted">-</span>@endif</td>
                                <td class="d-none d-xl-table-cell">{{ $b->nama_penerbit ?? '-' }}</td>
                                <td class="d-none d-xl-table-cell small">{{ $b->kategori ?: '-' }}</td>
                                <td class="text-center text-nowrap">
                                    <span class="badge {{ $b->stok_tersedia > 0 ? 'text-bg-success' : 'text-bg-danger' }}">{{ $b->stok_tersedia }}</span>
                                    <span class="text-muted small">/ {{ $b->total_stok }}</span>
                                </td>
                                <td class="text-end d-none d-md-table-cell text-nowrap">{{ ($b->harga ?? 0) > 0 ? 'Rp ' . number_format($b->harga, 0, ',', '.') : '-' }}</td>
                                <td class="text-end text-nowrap">
                                    <a href="{{ route('buku.show', $b->id) }}" class="btn btn-sm btn-outline-secondary" title="Detail"><i class="bi bi-eye"></i></a>
                                    <a href="{{ route('buku.show', $b->id) }}#eksemplar" class="btn btn-sm btn-outline-success" title="Kelola eksemplar"><i class="bi bi-upc-scan"></i></a>
                                    <a href="{{ route('buku.edit', $b->id) }}" class="btn btn-sm btn-outline-primary" title="Edit"><i class="bi bi-pencil-square"></i></a>
                                    <form method="POST" action="{{ route('buku.destroy', $b->id) }}" class="d-inline"
                                          data-confirm="Hapus buku ini?" data-confirm-text="Eksemplar dan e-book milik buku ini juga akan ikut dihapus.">
                                        @csrf @method('DELETE')
                                        <button class="btn btn-sm btn-outline-danger" title="Hapus"><i class="bi bi-trash"></i></button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="text-center text-muted py-5"><i class="bi bi-search fs-1 d-block mb-2"></i>Buku tidak ditemukan.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mt-3">{{ $buku->links('pagination::bootstrap-5') }}</div>
        </div>
    </div>
@endsection