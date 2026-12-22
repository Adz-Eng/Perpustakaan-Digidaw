@extends('layouts.app')

@section('title', 'Data Kategori - Perpustakaan Digital')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h1 class="h3 fw-bold mb-1"><i class="bi bi-tags-fill text-primary me-2"></i>Data Kategori</h1>
            <p class="text-muted small mb-0">Kelola daftar kategori buku di perpustakaan.</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('sampah.index', ['jenis' => 'kategori']) }}" class="btn btn-outline-secondary">
                <i class="bi bi-trash3 me-1"></i>Sampah
            </a>
            <a href="{{ route('kategori.create') }}" class="btn btn-primary px-4">
                <i class="bi bi-plus-lg me-1"></i>Tambah Kategori
            </a>
        </div>
    </div>

    <div class="card card-soft">
        <div class="card-body p-4">
            <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-2 mb-4">
                <form method="GET" action="{{ route('kategori.index') }}" class="d-flex gap-2 w-100" style="max-width: 360px;">
                    <input type="text"
                           name="q"
                           value="{{ $q }}"
                           class="form-control"
                           placeholder="Cari nama kategori..."
                           aria-label="Cari nama kategori">
                    <button type="submit" class="btn btn-outline-primary px-3" title="Cari">
                        <i class="bi bi-search"></i>
                    </button>
                    @if ($q !== '')
                        <a href="{{ route('kategori.index') }}" class="btn btn-light border">Reset</a>
                    @endif
                </form>

                @if (method_exists($kategori, 'total'))
                    <span class="text-muted small">Total: <strong class="text-dark">{{ $kategori->total() }}</strong> kategori</span>
                @endif
            </div>

            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th style="width: 60px;">No</th>
                            <th>Nama Kategori</th>
                            <th class="text-center" style="width: 140px;">Jumlah Buku</th>
                            <th class="text-end" style="width: 150px;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($kategori as $row)
                            <tr>
                                <td class="text-muted">
                                    {{ method_exists($kategori, 'firstItem') ? $kategori->firstItem() + $loop->index : $loop->iteration }}
                                </td>
                                <td class="fw-semibold">
                                    <a href="{{ route('kategori.show', $row->id) }}" class="text-decoration-none text-dark">
                                        {{ $row->nama_kategori }}
                                    </a>
                                </td>
                                <td class="text-center">
                                    <span class="badge bg-primary bg-opacity-10 text-primary rounded-pill px-3 py-2">
                                        {{ $row->books_count }}
                                    </span>
                                </td>
                                <td class="text-end text-nowrap">
                                    <a href="{{ route('kategori.show', $row->id) }}"
                                       class="btn btn-sm btn-outline-secondary"
                                       title="Detail">
                                        <i class="bi bi-eye"></i>
                                    </a>
                                    <a href="{{ route('kategori.edit', $row->id) }}"
                                       class="btn btn-sm btn-outline-primary"
                                       title="Edit">
                                        <i class="bi bi-pencil-square"></i>
                                    </a>
                                    <form method="POST"
                                          action="{{ route('kategori.destroy', $row->id) }}"
                                          class="d-inline"
                                          data-confirm="Hapus kategori ini?">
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
                                <td colspan="4" class="text-center text-muted py-5">
                                    {{ $q !== '' ? 'Tidak ada kategori yang cocok dengan pencarian.' : 'Belum ada data kategori.' }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if (method_exists($kategori, 'hasPages') && $kategori->hasPages())
                <div class="mt-4 pt-3 border-top">
                    {{ $kategori->links('pagination::bootstrap-5') }}
                </div>
            @endif
        </div>
    </div>
@endsection