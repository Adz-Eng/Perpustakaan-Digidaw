@extends('layouts.app')

@section('title', 'Detail Penulis - Perpustakaan Digital')

@section('content')
    <div class="mb-3">
        <a href="{{ route('penulis.index') }}" class="btn btn-sm btn-outline-secondary">
            <i class="bi bi-arrow-left me-1"></i>Kembali ke Data Penulis
        </a>
    </div>

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h1 class="h3 fw-bold mb-1"><i class="bi bi-person-lines-fill text-primary me-2"></i>{{ $author->nama_penulis }}</h1>
            <p class="text-muted small mb-0">Detail profil penulis dan daftar buku terkait.</p>
        </div>

        <div class="d-flex gap-2">
            <a href="{{ route('penulis.edit', $author->id) }}" class="btn btn-primary px-3">
                <i class="bi bi-pencil-square me-1"></i>Edit
            </a>
            <form method="POST"
                  action="{{ route('penulis.destroy', $author->id) }}"
                  class="d-inline"
                  data-confirm="Hapus penulis ini?">
                @csrf
                @method('DELETE')
                <button type="submit"
                        class="btn btn-outline-danger px-3"
                        @if ($buku->isNotEmpty()) disabled title="Masih terhubung dengan buku" @endif>
                    <i class="bi bi-trash me-1"></i>Hapus
                </button>
            </form>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-lg-4">
            <div class="card card-soft">
                <div class="card-body p-4">
                    <h6 class="fw-bold mb-3 pb-2 border-bottom">Informasi Penulis</h6>
                    <dl class="row mb-0 gy-2 small">
                        <dt class="col-5 text-muted fw-normal">Nama Penulis</dt>
                        <dd class="col-7 fw-semibold text-dark mb-0">{{ $author->nama_penulis }}</dd>

                        <dt class="col-12 text-muted fw-normal">Biografi</dt>
                        <dd class="col-12 text-dark mb-2" style="white-space: pre-line; line-height: 1.7;">{{ $author->biografi ?: 'Belum ada biografi.' }}</dd>

                        <dt class="col-5 text-muted fw-normal">Jumlah Buku</dt>
                        <dd class="col-7 mb-0">
                            <span class="badge bg-primary bg-opacity-10 text-primary rounded-pill px-2 py-1">
                                {{ $buku->count() }} Buku
                            </span>
                        </dd>

                        <dt class="col-5 text-muted fw-normal">Dibuat</dt>
                        <dd class="col-7 text-dark mb-0">{{ $author->created_at?->format('d M Y H:i') ?? '-' }}</dd>

                        <dt class="col-5 text-muted fw-normal">Diperbarui</dt>
                        <dd class="col-7 text-dark mb-0">{{ $author->updated_at?->format('d M Y H:i') ?? '-' }}</dd>
                    </dl>
                </div>
            </div>
        </div>

        <div class="col-lg-8">
            <div class="card card-soft">
                <div class="card-body p-4">
                    <div class="d-flex justify-content-between align-items-center mb-3 pb-2 border-bottom">
                        <h6 class="fw-bold mb-0">Daftar Buku</h6>
                        <span class="text-muted small">{{ $buku->count() }} judul</span>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th style="width: 60px;">No</th>
                                    <th>Judul</th>
                                    <th style="width: 160px;">ISBN</th>
                                    <th class="text-center" style="width: 120px;">Tahun Terbit</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($buku as $b)
                                    <tr>
                                        <td class="text-muted">{{ $loop->iteration }}</td>
                                        <td class="fw-semibold">
                                            <a href="{{ route('buku.show', $b->id) }}" class="text-decoration-none text-dark">
                                                {{ $b->judul }}
                                            </a>
                                        </td>
                                        <td class="text-muted small">{{ $b->isbn ?? '-' }}</td>
                                        <td class="text-center">{{ $b->tahun_terbit ?? '-' }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="text-center text-muted py-5">
                                            Belum ada buku yang terhubung dengan penulis ini.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection