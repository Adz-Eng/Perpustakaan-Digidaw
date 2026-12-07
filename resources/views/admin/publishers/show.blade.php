@extends('layouts.app')

@section('title', 'Detail Penerbit - Perpustakaan Digital')

@section('content')
    <div class="mb-3">
        <a href="{{ route('penerbit.index') }}" class="text-decoration-none small">
            <i class="bi bi-arrow-left me-1"></i>Kembali ke Data Penerbit
        </a>
    </div>

    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
        <h1 class="h3 fw-bold mb-0"><i class="bi bi-building-fill text-primary me-2"></i>{{ $publisher->nama_penerbit }}</h1>
        <div class="d-flex gap-2">
            <a href="{{ route('penerbit.edit', $publisher->id) }}" class="btn btn-primary">
                <i class="bi bi-pencil-square me-1"></i>Edit
            </a>
            <form method="POST" action="{{ route('penerbit.destroy', $publisher->id) }}"
                  onsubmit="return confirm('Hapus penerbit ini?')">
                @csrf @method('DELETE')
                <button class="btn btn-outline-danger" @if ($buku->isNotEmpty()) disabled title="Masih terhubung dengan buku" @endif>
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
                        <dt class="small text-muted">Nama Penerbit</dt>
                        <dd>{{ $publisher->nama_penerbit }}</dd>
                        <dt class="small text-muted">Alamat</dt>
                        <dd style="white-space:pre-line">{{ $publisher->alamat }}</dd>

                        <dt class="small text-muted">Jumlah Buku</dt>
                        <dd>{{ $buku->count() }}</dd>

                        <dt class="small text-muted">Dibuat</dt>
                        <dd>{{ $publisher->created_at?->format('d M Y H:i') ?? '-' }}</dd>

                        <dt class="small text-muted">Terakhir diperbarui</dt>
                        <dd class="mb-0">{{ $publisher->updated_at?->format('d M Y H:i') ?? '-' }}</dd>
                    </dl>
                </div>
            </div>
        </div>

        <div class="col-lg-8">
            <div class="card card-soft">
                <div class="card-body">
                    <h6 class="fw-bold mb-3">Daftar Buku</h6>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th style="width:60px">No</th>
                                    <th>Judul</th>
                                    <th>ISBN</th>
                                    <th>Tahun Terbit</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($buku as $b)
                                    <tr>
                                        <td>{{ $loop->iteration }}</td>
                                        <td><a href="{{ route('buku.show', $b->id) }}" class="text-decoration-none">{{ $b->judul }}</a></td>
                                        <td>{{ $b->isbn }}</td>
                                        <td>{{ $b->tahun_terbit }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="4" class="text-center text-muted py-4">Belum ada buku.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection