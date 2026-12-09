@extends('layouts.app')

@section('title', 'Data Rak Buku - Perpustakaan Digital')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
        <div>
            <h1 class="h3 fw-bold mb-1"><i class="bi bi-bookshelf text-primary me-2"></i>Data Rak Buku</h1>
            <p class="text-muted mb-0">Kelola lokasi penyimpanan buku fisik</p>
        </div>
        <a href="{{ route('rak.create') }}" class="btn btn-primary rounded-3 px-4">
            <i class="bi bi-plus-lg me-1"></i>Tambah Rak
        </a>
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

    <div class="card card-soft">
        <div class="card-body">
            <form method="GET" action="{{ route('rak.index') }}" class="d-flex gap-2 mb-3">
                <input type="text" name="q" value="{{ $q }}" class="form-control" style="max-width:360px"
                       placeholder="Cari kode, nama, atau lokasi rak...">
                <button class="btn btn-outline-primary"><i class="bi bi-search"></i></button>
                @if ($q !== '')
                    <a href="{{ route('rak.index') }}" class="btn btn-light">Reset</a>
                @endif
            </form>

            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th style="width:60px">No</th>
                            <th>Kode Rak</th>
                            <th>Nama Rak</th>
                            <th>Lokasi</th>
                            <th class="text-center">Eksemplar</th>
                            <th class="text-end" style="width:170px">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($rak as $row)
                            <tr>
                                <td>{{ $rak->firstItem() + $loop->index }}</td>
                                <td><span class="badge text-bg-secondary">{{ $row->kode_rak }}</span></td>
                                <td class="fw-medium">
                                    <a href="{{ route('rak.show', $row->id) }}" class="text-decoration-none">{{ $row->nama_rak }}</a>
                                </td>
                                <td class="text-secondary">{{ \Illuminate\Support\Str::limit($row->deskripsi_lokasi, 60) ?: '-' }}</td>
                                <td class="text-center"><span class="badge text-bg-primary rounded-pill">{{ $row->eksemplar_count }}</span></td>
                                <td class="text-end text-nowrap">
                                    <a href="{{ route('rak.show', $row->id) }}" class="btn btn-sm btn-outline-secondary" title="Detail">
                                        <i class="bi bi-eye"></i>
                                    </a>
                                    <a href="{{ route('rak.edit', $row->id) }}" class="btn btn-sm btn-outline-primary" title="Edit">
                                        <i class="bi bi-pencil-square"></i>
                                    </a>
                                    <form method="POST" action="{{ route('rak.destroy', $row->id) }}" class="d-inline"
                                          onsubmit="return confirm('Hapus rak ini?')">
                                        @csrf @method('DELETE')
                                        <button class="btn btn-sm btn-outline-danger" title="Hapus"><i class="bi bi-trash"></i></button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center text-muted py-5">Belum ada data rak.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mt-3">{{ $rak->links('pagination::bootstrap-5') }}</div>
        </div>
    </div>
@endsection