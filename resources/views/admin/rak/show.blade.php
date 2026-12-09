@extends('layouts.app')

@section('title', 'Detail Rak Buku - Perpustakaan Digital')

@section('content')
    <div class="mb-3">
        <a href="{{ route('rak.index') }}" class="text-decoration-none small">
            <i class="bi bi-arrow-left me-1"></i>Kembali ke Data Rak Buku
        </a>
    </div>

    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
        <h1 class="h3 fw-bold mb-0"><i class="bi bi-bookshelf text-primary me-2"></i>{{ $rak->nama_rak }}</h1>
        <div class="d-flex gap-2">
            <a href="{{ route('rak.edit', $rak->id) }}" class="btn btn-primary">
                <i class="bi bi-pencil-square me-1"></i>Edit
            </a>
            <form method="POST" action="{{ route('rak.destroy', $rak->id) }}" onsubmit="return confirm('Hapus rak ini?')">
                @csrf @method('DELETE')
                <button class="btn btn-outline-danger" @if ($eksemplar->total() > 0) disabled title="Masih berisi eksemplar buku" @endif>
                    <i class="bi bi-trash me-1"></i>Hapus
                </button>
            </form>
        </div>
    </div>

    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
        </div>
    @endif
    @if (session('error'))
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
        </div>
    @endif

    <div class="row g-4">
        <div class="col-lg-4">
            <div class="card card-soft">
                <div class="card-body">
                    <h6 class="fw-bold mb-3">Informasi</h6>
                    <dl class="mb-0">
                        <dt class="small text-muted">Kode Rak</dt>
                        <dd>{{ $rak->kode_rak }}</dd>

                        <dt class="small text-muted">Nama Rak</dt>
                        <dd>{{ $rak->nama_rak }}</dd>

                        <dt class="small text-muted">Deskripsi Lokasi</dt>
                        <dd style="white-space:pre-line">{{ $rak->deskripsi_lokasi ?: '-' }}</dd>

                        <dt class="small text-muted">Jumlah Eksemplar</dt>
                        <dd>{{ $eksemplar->total() }}</dd>

                        <dt class="small text-muted">Dibuat</dt>
                        <dd>{{ $rak->created_at?->format('d M Y H:i') ?? '-' }}</dd>

                        <dt class="small text-muted">Terakhir diperbarui</dt>
                        <dd class="mb-0">{{ $rak->updated_at?->format('d M Y H:i') ?? '-' }}</dd>
                    </dl>
                </div>
            </div>
        </div>

        <div class="col-lg-8">
            <div class="card card-soft">
                <div class="card-body">
                    <h6 class="fw-bold mb-3">Eksemplar di Rak Ini</h6>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Barcode</th>
                                    <th>Judul Buku</th>
                                    <th>Kondisi</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($eksemplar as $e)
                                    <tr>
                                        <td><code>{{ $e->kode_barcode }}</code></td>
                                        <td>
                                            @if ($e->buku)
                                                <a href="{{ route('buku.show', $e->buku->id) }}" class="text-decoration-none">{{ $e->buku->judul }}</a>
                                            @else
                                                <span class="text-muted">-</span>
                                            @endif
                                        </td>
                                        <td>
                                            <span class="badge text-bg-{{ ['Bagus' => 'success', 'Rusak' => 'warning', 'Hilang' => 'danger'][$e->kondisi_fisik] ?? 'secondary' }}">{{ $e->kondisi_fisik }}</span>
                                        </td>
                                        <td>
                                            <span class="badge text-bg-{{ ['Tersedia' => 'success', 'Dipinjam' => 'primary', 'Perawatan' => 'warning'][$e->status] ?? 'secondary' }}">{{ $e->status }}</span>
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="4" class="text-center text-muted py-4">Belum ada eksemplar di rak ini.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    <div class="mt-3">{{ $eksemplar->links('pagination::bootstrap-5') }}</div>
                </div>
            </div>
        </div>
    </div>
@endsection