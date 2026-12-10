@extends('layouts.app')

@section('title', 'Pengembalian - Perpustakaan Digital')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-3">
        <div>
            <h1 class="h3 fw-bold mb-1"><i class="bi bi-arrow-return-left text-primary me-2"></i>Pengembalian</h1>
            <p class="text-muted mb-0">Riwayat pengembalian buku</p>
        </div>
        <a href="{{ route('pengembalian.create') }}" class="btn btn-primary rounded-3 px-4">
            <i class="bi bi-plus-lg me-1"></i>Proses Pengembalian
        </a>
    </div>

    <x-flash />

    <div class="card card-soft">
        <div class="card-body">
            <form method="GET" action="{{ route('pengembalian.index') }}" class="d-flex gap-2 mb-3">
                <input type="text" name="q" value="{{ $q }}" class="form-control" style="max-width:380px"
                       placeholder="Cari kode pengembalian, transaksi, atau nama...">
                <button class="btn btn-outline-primary"><i class="bi bi-search"></i></button>
                @if ($q !== '') <a href="{{ route('pengembalian.index') }}" class="btn btn-light">Reset</a> @endif
            </form>

            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Kode</th>
                            <th>Anggota</th>
                            <th class="d-none d-md-table-cell">Transaksi</th>
                            <th class="d-none d-sm-table-cell">Waktu</th>
                            <th class="text-center d-none d-sm-table-cell">Buku</th>
                            <th class="text-end">Denda</th>
                            <th class="text-end" style="width:70px">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($pengembalian as $row)
                            <tr>
                                <td><a href="{{ route('pengembalian.show', $row->id) }}" class="text-decoration-none"><code>{{ $row->kode_pengembalian }}</code></a></td>
                                <td class="fw-medium">{{ $row->nama_anggota }}</td>
                                <td class="d-none d-md-table-cell"><a href="{{ route('peminjaman.show', $row->peminjaman_id) }}" class="text-decoration-none"><code>{{ $row->kode_transaksi }}</code></a></td>
                                <td class="d-none d-sm-table-cell">{{ \Carbon\Carbon::parse($row->waktu_pengembalian)->format('d M Y H:i') }}</td>
                                <td class="text-center d-none d-sm-table-cell">{{ $row->jumlah_buku }}</td>
                                <td class="text-end {{ $row->total_denda > 0 ? 'text-danger fw-semibold' : 'text-muted' }}">{{ $row->total_denda > 0 ? \App\Support\Sirkulasi::rupiah($row->total_denda) : '-' }}</td>
                                <td class="text-end"><a href="{{ route('pengembalian.show', $row->id) }}" class="btn btn-sm btn-outline-secondary" title="Detail"><i class="bi bi-eye"></i></a></td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="text-center text-muted py-5">Belum ada data pengembalian.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mt-3">{{ $pengembalian->links('pagination::bootstrap-5') }}</div>
        </div>
    </div>
@endsection