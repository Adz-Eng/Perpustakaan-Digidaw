@extends('layouts.app')

@section('title', 'Data Penerbit - Perpustakaan Digital')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h1 class="h3 fw-bold mb-1"><i class="bi bi-building-fill text-primary me-2"></i>Data Penerbit</h1>
            <p class="text-muted small mb-0">Kelola daftar penerbit buku di perpustakaan.</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('sampah.index', ['jenis' => 'penerbit']) }}" class="btn btn-outline-secondary">
                <i class="bi bi-trash3 me-1"></i>Sampah
            </a>
            <a href="{{ route('penerbit.create') }}" class="btn btn-primary px-4">
                <i class="bi bi-plus-lg me-1"></i>Tambah Penerbit
            </a>
        </div>
    </div>

    <div class="card card-soft">
        <div class="card-body p-4">
            <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-2 mb-4">
                <form method="GET" action="{{ route('penerbit.index') }}" class="d-flex gap-2 w-100" style="max-width: 380px;">
                    <input type="text"
                           name="q"
                           value="{{ $q }}"
                           class="form-control"
                           placeholder="Cari nama atau alamat penerbit..."
                           aria-label="Cari nama atau alamat penerbit">
                    <button type="submit" class="btn btn-outline-primary px-3" title="Cari">
                        <i class="bi bi-search"></i>
                    </button>
                    @if ($q !== '')
                        <a href="{{ route('penerbit.index') }}" class="btn btn-light border">Reset</a>
                    @endif
                </form>

                @if (method_exists($penerbit, 'total'))
                    <span class="text-muted small">Total: <strong class="text-dark">{{ $penerbit->total() }}</strong> penerbit</span>
                @endif
            </div>

            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th style="width: 60px;">No</th>
                            <th>Nama Penerbit</th>
                            <th class="d-none d-md-table-cell">Alamat</th>
                            <th class="text-center" style="width: 140px;">Jumlah Buku</th>
                            <th class="text-end" style="width: 150px;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($penerbit as $row)
                            <tr>
                                <td class="text-muted">
                                    {{ method_exists($penerbit, 'firstItem') ? $penerbit->firstItem() + $loop->index : $loop->iteration }}
                                </td>
                                <td class="fw-semibold">
                                    <a href="{{ route('penerbit.show', $row->id) }}" class="text-decoration-none text-dark">
                                        {{ $row->nama_penerbit }}
                                    </a>
                                </td>
                                <td class="text-secondary small d-none d-md-table-cell">
                                    {{ \Illuminate\Support\Str::limit($row->alamat, 80) ?: '-' }}
                                </td>
                                <td class="text-center">
                                    <span class="badge bg-primary bg-opacity-10 text-primary rounded-pill px-3 py-2">
                                        {{ $row->books_count }}
                                    </span>
                                </td>
                                <td class="text-end text-nowrap">
                                    <a href="{{ route('penerbit.show', $row->id) }}"
                                       class="btn btn-sm btn-outline-secondary"
                                       title="Detail">
                                        <i class="bi bi-eye"></i>
                                    </a>
                                    <a href="{{ route('penerbit.edit', $row->id) }}"
                                       class="btn btn-sm btn-outline-primary"
                                       title="Edit">
                                        <i class="bi bi-pencil-square"></i>
                                    </a>
                                    <form method="POST"
                                          action="{{ route('penerbit.destroy', $row->id) }}"
                                          class="d-inline"
                                          data-confirm="Hapus penerbit ini?">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger" title="Hapus">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center text-muted py-5">
                                    {{ $q !== '' ? 'Tidak ada penerbit yang cocok dengan pencarian.' : 'Belum ada data penerbit.' }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if (method_exists($penerbit, 'hasPages') && $penerbit->hasPages())
                <div class="mt-4 pt-3 border-top">
                    {{ $penerbit->links('pagination::bootstrap-5') }}
                </div>
            @endif
        </div>
    </div>
@endsection