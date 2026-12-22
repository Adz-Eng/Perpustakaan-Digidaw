@extends('layouts.app')

@section('title', 'Peminjaman - Perpustakaan Digital')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-3">
        <div>
            <h1 class="h3 fw-bold mb-1"><i class="bi bi-arrow-up-right-square-fill text-primary me-2"></i>Peminjaman</h1>
            <p class="text-muted mb-0">Catat dan pantau peminjaman buku</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('sampah.index', ['jenis' => 'peminjaman']) }}" class="btn btn-outline-secondary">
                <i class="bi bi-trash3 me-1"></i>Sampah
            </a>
            <a href="{{ route('peminjaman.create') }}" class="btn btn-primary rounded-3 px-4">
                <i class="bi bi-plus-lg me-1"></i>Peminjaman Baru
            </a>
        </div>
    </div>

    <x-flash />

    <div class="row g-3 mb-3">
        <div class="col-4"><div class="card card-soft"><div class="card-body py-3">
            <div class="text-muted small">Aktif</div><div class="fs-4 fw-bold">{{ $ringkasan['aktif'] }}</div>
        </div></div></div>
        <div class="col-4"><div class="card card-soft"><div class="card-body py-3">
            <div class="text-muted small">Terlambat</div><div class="fs-4 fw-bold text-danger">{{ $ringkasan['terlambat'] }}</div>
        </div></div></div>
        <div class="col-4"><div class="card card-soft"><div class="card-body py-3">
            <div class="text-muted small">Selesai</div><div class="fs-4 fw-bold text-success">{{ $ringkasan['selesai'] }}</div>
        </div></div></div>
    </div>

    <div class="card card-soft">
        <div class="card-body">
            <form method="GET" action="{{ route('peminjaman.index') }}" class="row g-2 mb-3">
                <div class="col-12 col-md">
                    <input type="text" name="q" value="{{ $q }}" class="form-control" placeholder="Cari kode transaksi, nama, atau no. kartu...">
                </div>
                <div class="col-6 col-md-3 col-lg-2">
                    <select name="status" class="form-select">
                        <option value="">Semua status</option>
                        @foreach (['Aktif', 'Terlambat', 'Selesai'] as $s)
                            <option value="{{ $s }}" @selected($status === $s)>{{ $s }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-md-auto d-flex gap-2">
                    <button class="btn btn-outline-primary flex-fill"><i class="bi bi-search"></i></button>
                    @if ($q !== '' || $status)
                        <a href="{{ route('peminjaman.index') }}" class="btn btn-light flex-fill">Reset</a>
                    @endif
                </div>
            </form>

            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Kode</th>
                            <th>Anggota</th>
                            <th class="d-none d-md-table-cell">Pinjam</th>
                            <th>Jatuh Tempo</th>
                            <th class="text-center d-none d-sm-table-cell">Buku</th>
                            <th>Status</th>
                            <th class="text-end" style="width:130px">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($peminjaman as $row)
                            @php $terlambat = $row->status === 'Aktif' && $row->tanggal_jatuh_tempo < $hariIni; @endphp
                            <tr>
                                <td><a href="{{ route('peminjaman.show', $row->id) }}" class="text-decoration-none"><code>{{ $row->kode_transaksi }}</code></a></td>
                                <td class="fw-medium">{{ $row->nama_anggota }}</td>
                                <td class="d-none d-md-table-cell">{{ \Carbon\Carbon::parse($row->tanggal_pinjam)->format('d M Y') }}</td>
                                <td class="{{ $terlambat ? 'text-danger fw-semibold' : '' }}">{{ \Carbon\Carbon::parse($row->tanggal_jatuh_tempo)->format('d M Y') }}</td>
                                <td class="text-center d-none d-sm-table-cell">{{ $row->jumlah_buku }}</td>
                                <td>
                                    @if ($terlambat)
                                        <span class="badge text-bg-danger">Terlambat</span>
                                    @elseif ($row->status === 'Aktif')
                                        <span class="badge text-bg-primary">Aktif</span>
                                    @else
                                        <span class="badge text-bg-success">Selesai</span>
                                    @endif
                                </td>
                                <td class="text-end text-nowrap">
                                    <a href="{{ route('peminjaman.show', $row->id) }}" class="btn btn-sm btn-outline-secondary" title="Detail"><i class="bi bi-eye"></i></a>
                                    @if ($row->status === 'Aktif')
                                        <a href="{{ route('pengembalian.create', ['peminjaman_id' => $row->id]) }}" class="btn btn-sm btn-outline-success" title="Proses pengembalian"><i class="bi bi-arrow-return-left"></i></a>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="text-center text-muted py-5">Belum ada data peminjaman.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mt-3">{{ $peminjaman->links('pagination::bootstrap-5') }}</div>
        </div>
    </div>
@endsection