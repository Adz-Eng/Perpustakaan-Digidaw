@extends('layouts.app')

@section('title', 'Data Petugas - Perpustakaan Digital')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-3">
        <div>
            <h1 class="h3 fw-bold mb-1"><i class="bi bi-person-badge-fill text-primary me-2"></i>Data Petugas</h1>
            <p class="text-muted mb-0">Kelola akun petugas perpustakaan</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('sampah.index', ['jenis' => 'petugas']) }}" class="btn btn-outline-secondary">
                <i class="bi bi-trash3 me-1"></i>Sampah
            </a>
            <a href="{{ route('petugas.create') }}" class="btn btn-primary rounded-3 px-4">
                <i class="bi bi-plus-lg me-1"></i>Tambah Petugas
            </a>
        </div>
    </div>

    <x-flash />

    <div class="card card-soft">
        <div class="card-body">
            <form method="GET" action="{{ route('petugas.index') }}" class="row g-2 mb-3">
                <div class="col-12 col-md">
                    <input type="text" name="q" value="{{ $q }}" class="form-control" placeholder="Cari nama atau email...">
                </div>
                <div class="col-6 col-md-3 col-lg-2">
                    <select name="status" class="form-select">
                        <option value="">Semua status</option>
                        @foreach (['Aktif', 'Tidak Aktif'] as $s)
                            <option value="{{ $s }}" @selected($status === $s)>{{ $s }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-md-auto d-flex gap-2">
                    <button class="btn btn-outline-primary flex-fill"><i class="bi bi-search"></i></button>
                    @if ($q !== '' || $status)
                        <a href="{{ route('petugas.index') }}" class="btn btn-light flex-fill">Reset</a>
                    @endif
                </div>
            </form>

            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th style="width:60px">No</th>
                            <th>Nama</th>
                            <th class="d-none d-md-table-cell">Email</th>
                            <th>Status</th>
                            <th class="d-none d-lg-table-cell">Login Terakhir</th>
                            <th class="text-end" style="width:150px">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($petugas as $row)
                            <tr>
                                <td>{{ $petugas->firstItem() + $loop->index }}</td>
                                <td class="fw-medium">
                                    <a href="{{ route('petugas.show', $row->id) }}" class="text-decoration-none">{{ $row->nama }}</a>
                                    <div class="small text-secondary d-md-none text-break">{{ $row->email }}</div>
                                </td>
                                <td class="d-none d-md-table-cell text-secondary">{{ $row->email }}</td>
                                <td><span class="badge text-bg-{{ $row->status === 'Aktif' ? 'success' : 'secondary' }}">{{ $row->status }}</span></td>
                                <td class="d-none d-lg-table-cell text-secondary">{{ $row->last_login ? \Carbon\Carbon::parse($row->last_login)->format('d M Y H:i') : '-' }}</td>
                                <td class="text-end text-nowrap">
                                    <a href="{{ route('petugas.show', $row->id) }}" class="btn btn-sm btn-outline-secondary" title="Detail"><i class="bi bi-eye"></i></a>
                                    <a href="{{ route('petugas.edit', $row->id) }}" class="btn btn-sm btn-outline-primary" title="Edit"><i class="bi bi-pencil-square"></i></a>
                                    <form method="POST" action="{{ route('petugas.destroy', $row->id) }}" class="d-inline"
                                          data-confirm="Hapus petugas ini?">
                                        @csrf @method('DELETE')
                                        <button class="btn btn-sm btn-outline-danger" title="Hapus"><i class="bi bi-trash"></i></button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center text-muted py-5">Belum ada data petugas.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mt-3">{{ $petugas->links('pagination::bootstrap-5') }}</div>
        </div>
    </div>
@endsection