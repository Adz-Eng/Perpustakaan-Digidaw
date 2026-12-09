@extends('layouts.app')

@section('title', 'Eksemplar Buku - Perpustakaan Digital')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-3">
        <div>
            <h1 class="h3 fw-bold mb-1"><i class="bi bi-upc-scan text-primary me-2"></i>Eksemplar Buku</h1>
            <p class="text-muted mb-0">Kelola setiap salinan fisik buku beserta barcode, rak, dan kondisinya</p>
        </div>
        <a href="{{ route('eksemplar.create') }}" class="btn btn-primary rounded-3 px-4">
            <i class="bi bi-plus-lg me-1"></i>Tambah Eksemplar
        </a>
    </div>

    <x-flash />

    <div class="card card-soft">
        <div class="card-body">
            <form method="GET" action="{{ route('eksemplar.index') }}" class="row g-2 mb-3">
                <div class="col-12 col-lg">
                    <input type="text" name="q" value="{{ $q }}" class="form-control" placeholder="Cari barcode, judul, atau ISBN...">
                </div>
                <div class="col-6 col-md-4 col-lg-2">
                    <select name="rak" class="form-select">
                        <option value="">Semua rak</option>
                        @foreach ($daftarRak as $r)
                            <option value="{{ $r->id }}" @selected((string) $rakId === (string) $r->id)>{{ $r->nama_rak }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-md-4 col-lg-2">
                    <select name="kondisi" class="form-select">
                        <option value="">Semua kondisi</option>
                        @foreach ($kondisiList as $k)
                            <option value="{{ $k }}" @selected($kondisi === $k)>{{ $k }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-md-4 col-lg-2">
                    <select name="status" class="form-select">
                        <option value="">Semua status</option>
                        @foreach ($statusList as $s)
                            <option value="{{ $s }}" @selected($status === $s)>{{ $s }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-lg-auto d-flex gap-2">
                    <button class="btn btn-outline-primary flex-fill"><i class="bi bi-search"></i></button>
                    @if ($q !== '' || $rakId || $kondisi || $status)
                        <a href="{{ route('eksemplar.index') }}" class="btn btn-light flex-fill">Reset</a>
                    @endif
                </div>
            </form>

            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Barcode</th>
                            <th>Judul Buku</th>
                            <th class="d-none d-md-table-cell">Rak</th>
                            <th>Kondisi</th>
                            <th>Status</th>
                            <th class="text-end" style="width:150px">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($eksemplar as $e)
                            <tr>
                                <td><code>{{ $e->kode_barcode }}</code></td>
                                <td class="fw-medium">
                                    @if ($e->buku)
                                        <a href="{{ route('buku.show', $e->buku->id) }}" class="text-decoration-none">{{ $e->buku->judul }}</a>
                                    @else - @endif
                                </td>
                                <td class="d-none d-md-table-cell">{{ $e->rak?->nama_rak ?? '-' }}</td>
                                <td><span class="badge text-bg-{{ ['Bagus' => 'success', 'Rusak' => 'warning', 'Hilang' => 'danger'][$e->kondisi_fisik] ?? 'secondary' }}">{{ $e->kondisi_fisik }}</span></td>
                                <td><span class="badge text-bg-{{ ['Tersedia' => 'success', 'Dipinjam' => 'primary', 'Perawatan' => 'warning'][$e->status] ?? 'secondary' }}">{{ $e->status }}</span></td>
                                <td class="text-end text-nowrap">
                                    <a href="{{ route('eksemplar.show', $e->id) }}" class="btn btn-sm btn-outline-secondary" title="Detail"><i class="bi bi-eye"></i></a>
                                    <a href="{{ route('eksemplar.edit', $e->id) }}" class="btn btn-sm btn-outline-primary" title="Edit"><i class="bi bi-pencil-square"></i></a>
                                    <form method="POST" action="{{ route('eksemplar.destroy', $e->id) }}" class="d-inline"
                                          onsubmit="return confirm('Hapus eksemplar ini?')">
                                        @csrf @method('DELETE')
                                        <button class="btn btn-sm btn-outline-danger" title="Hapus"><i class="bi bi-trash"></i></button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center text-muted py-5">Belum ada data eksemplar.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mt-3">{{ $eksemplar->links('pagination::bootstrap-5') }}</div>
        </div>
    </div>
@endsection