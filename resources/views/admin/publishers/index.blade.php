@extends('layouts.app')

@section('title', 'Data Penerbit - Perpustakaan Digital')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
        <div>
            <h1 class="h3 fw-bold mb-1"><i class="bi bi-building-fill text-primary me-2"></i>Data Penerbit</h1>
            <p class="text-muted mb-0">Kelola daftar penerbit buku</p>
        </div>
        <a href="{{ route('penerbit.create') }}" class="btn btn-primary rounded-3 px-4">
            <i class="bi bi-plus-lg me-1"></i>Tambah Penerbit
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
            <form method="GET" action="{{ route('penerbit.index') }}" class="d-flex gap-2 mb-3">
                <input type="text" name="q" value="{{ $q }}" class="form-control" style="max-width:360px"
                       placeholder="Cari nama atau alamat penerbit...">
                <button class="btn btn-outline-primary"><i class="bi bi-search"></i></button>
                @if ($q !== '')
                    <a href="{{ route('penerbit.index') }}" class="btn btn-light">Reset</a>
                @endif
            </form>

            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th style="width:60px">No</th>
                            <th>Nama Penerbit</th>
                            <th>Alamat</th>
                            <th class="text-center">Jumlah Buku</th>
                            <th class="text-end" style="width:170px">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($penerbit as $row)
                            <tr>
                                <td>{{ $penerbit->firstItem() + $loop->index }}</td>
                                <td class="fw-medium">
                                    <a href="{{ route('penerbit.show', $row->id) }}" class="text-decoration-none">{{ $row->nama_penerbit }}</a>
                                </td>
                                <td class="text-secondary">{{ \Illuminate\Support\Str::limit($row->alamat, 80) }}</td>
                                <td class="text-center"><span class="badge text-bg-primary rounded-pill">{{ $row->books_count }}</span></td>
                                <td class="text-end text-nowrap">
                                    <a href="{{ route('penerbit.show', $row->id) }}" class="btn btn-sm btn-outline-secondary" title="Detail">
                                        <i class="bi bi-eye"></i>
                                    </a>
                                    <a href="{{ route('penerbit.edit', $row->id) }}" class="btn btn-sm btn-outline-primary" title="Edit">
                                        <i class="bi bi-pencil-square"></i>
                                    </a>
                                    <form method="POST" action="{{ route('penerbit.destroy', $row->id) }}" class="d-inline"
                                          onsubmit="return confirm('Hapus penerbit ini?')">
                                        @csrf @method('DELETE')
                                        <button class="btn btn-sm btn-outline-danger" title="Hapus"><i class="bi bi-trash"></i></button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center text-muted py-5">Belum ada data penerbit.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mt-3">{{ $penerbit->links('pagination::bootstrap-5') }}</div>
        </div>
    </div>
@endsection