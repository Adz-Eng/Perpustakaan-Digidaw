@extends('layouts.app')

@section('title', $buku->judul . ' - Perpustakaan Digital')

@section('content')
    <a href="{{ route('buku.index') }}" class="text-decoration-none small">
        <i class="bi bi-arrow-left me-1"></i>Kembali ke katalog
    </a>

    <div class="mt-3"><x-flash /></div>

    <div class="card card-soft">
        <div class="card-body p-3 p-md-4">
            <div class="row g-4">
                <div class="col-8 col-sm-5 col-md-4 col-lg-3 mx-auto mx-md-0">
                    <div class="rounded-3 overflow-hidden position-relative d-flex align-items-center justify-content-center"
                         style="aspect-ratio:2/3;background:#dbe5f7;color:#6b86b8;font-size:3rem">
                        <i class="bi bi-book"></i>
                        @if ($buku->cover_image)
                            <img src="{{ route('buku.cover', $buku->id) }}?v={{ substr(md5($buku->cover_image), 0, 8) }}"
                                 alt="Cover {{ $buku->judul }}"
                                 class="position-absolute top-0 start-0 w-100 h-100 object-fit-cover"
                                 onerror="this.style.display='none'">
                        @endif
                    </div>
                </div>

                <div class="col-12 col-md-8 col-lg-9">
                    <div class="d-flex flex-wrap justify-content-between align-items-start gap-2">
                        <div style="min-width:0">
                            <h1 class="h3 fw-bold mb-1">{{ $buku->judul }}</h1>
                            <p class="text-muted mb-3">{{ $penulis->isNotEmpty() ? $penulis->join(', ') : 'Penulis tidak diketahui' }}</p>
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

                    <div class="mb-3 d-flex flex-wrap gap-2">
                        @foreach ($kategori as $k)
                            <span class="badge text-bg-primary-subtle text-primary-emphasis rounded-pill">{{ $k }}</span>
                        @endforeach
                        @if ($buku->stok_tersedia > 0)
                            <span class="badge rounded-pill" style="background:#d1fae5;color:#047857">Tersedia: {{ $buku->stok_tersedia }} dari {{ $buku->total_stok }} eksemplar</span>
                        @else
                            <span class="badge rounded-pill text-bg-danger">{{ $buku->total_stok > 0 ? "Semua eksemplar dipinjam" : "Belum ada eksemplar" }}</span>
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

                        <dt class="col-sm-4 col-lg-3 text-muted fw-normal">Harga</dt>
                        <dd class="col-sm-8 col-lg-9">{{ ($buku->harga ?? 0) > 0 ? 'Rp ' . number_format($buku->harga, 0, ',', '.') : '-' }}</dd>
                    </dl>

                    <h6 class="fw-bold">Sinopsis</h6>
                    <p class="text-secondary mb-0" style="white-space:pre-line">{{ $buku->sinopsis ?: 'Belum ada sinopsis.' }}</p>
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
                <a href="{{ route('buku.eksemplar.create', $buku->id) }}" class="btn btn-sm btn-primary">
                    <i class="bi bi-plus-lg me-1"></i>Tambah Eksemplar
                </a>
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
                                <td>{{ $e->nama_rak }}</td>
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