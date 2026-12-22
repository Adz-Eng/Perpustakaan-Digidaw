@extends('layouts.app')

@section('title', 'Denda - Perpustakaan Digital')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-3">
        <div>
            <h1 class="h3 fw-bold mb-1"><i class="bi bi-cash-coin text-primary me-2"></i>Denda</h1>
            <p class="text-muted mb-0">Tagihan dan pembayaran denda anggota. Denda dibuat otomatis saat pengembalian.</p>
        </div>
        <a href="{{ route('sampah.index', ['jenis' => 'denda']) }}" class="btn btn-outline-secondary">
            <i class="bi bi-trash3 me-1"></i>Sampah
        </a>
    </div>

    <x-flash />

    <div class="row g-3 mb-3">
        <div class="col-12 col-sm-4"><div class="card card-soft"><div class="card-body py-3">
            <div class="text-muted small">Total Tagihan</div><div class="fs-5 fw-bold">{{ \App\Support\Sirkulasi::rupiah($tagihan) }}</div>
        </div></div></div>
        <div class="col-6 col-sm-4"><div class="card card-soft"><div class="card-body py-3">
            <div class="text-muted small">Sudah Dibayar</div><div class="fs-5 fw-bold text-success">{{ \App\Support\Sirkulasi::rupiah($dibayar) }}</div>
        </div></div></div>
        <div class="col-6 col-sm-4"><div class="card card-soft"><div class="card-body py-3">
            <div class="text-muted small">Belum Dibayar</div><div class="fs-5 fw-bold text-danger">{{ \App\Support\Sirkulasi::rupiah($tagihan - $dibayar) }}</div>
        </div></div></div>
    </div>

    <div class="card card-soft">
        <div class="card-body">
            <form method="GET" action="{{ route('denda.index') }}" class="row g-2 mb-3">
                <div class="col-12 col-lg">
                    <input type="text" name="q" value="{{ $q }}" class="form-control" placeholder="Cari anggota, no. kartu, transaksi, atau judul buku...">
                </div>
                <div class="col-6 col-md-3 col-lg-2">
                    <select name="status" class="form-select">
                        <option value="">Semua status</option>
                        @foreach ($statusList as $s) <option value="{{ $s }}" @selected($status === $s)>{{ $s }}</option> @endforeach
                    </select>
                </div>
                <div class="col-6 col-md-3 col-lg-2">
                    <select name="jenis" class="form-select">
                        <option value="">Semua jenis</option>
                        @foreach ($jenisList as $j) <option value="{{ $j }}" @selected($jenis === $j)>{{ $j }}</option> @endforeach
                    </select>
                </div>
                <div class="col-12 col-md-auto d-flex gap-2">
                    <button class="btn btn-outline-primary flex-fill"><i class="bi bi-search"></i></button>
                    @if ($q !== '' || $status || $jenis) <a href="{{ route('denda.index') }}" class="btn btn-light flex-fill">Reset</a> @endif
                </div>
            </form>

            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Anggota</th>
                            <th class="d-none d-lg-table-cell">Buku</th>
                            <th>Jenis</th>
                            <th class="text-end">Denda</th>
                            <th class="text-end d-none d-md-table-cell">Sisa</th>
                            <th>Status</th>
                            <th class="text-end" style="width:100px">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($denda as $row)
                            <tr>
                                <td class="fw-medium">{{ $row->nama_anggota }}<div class="small text-muted d-lg-none">{{ \Illuminate\Support\Str::limit($row->judul, 28) }}</div></td>
                                <td class="d-none d-lg-table-cell">{{ \Illuminate\Support\Str::limit($row->judul, 40) }}</td>
                                <td><span class="badge text-bg-{{ ['Terlambat' => 'warning', 'Rusak' => 'info', 'Hilang' => 'danger'][$row->jenis_denda] ?? 'secondary' }}">{{ $row->jenis_denda }}</span></td>
                                <td class="text-end">{{ \App\Support\Sirkulasi::rupiah($row->jumlah_denda) }}</td>
                                <td class="text-end d-none d-md-table-cell">{{ \App\Support\Sirkulasi::rupiah($row->jumlah_denda - $row->jumlah_dibayar) }}</td>
                                <td><span class="badge text-bg-{{ ['Lunas' => 'success', 'Sebagian' => 'warning', 'Belum Bayar' => 'danger'][$row->status_pembayaran] ?? 'secondary' }}">{{ $row->status_pembayaran }}</span></td>
                                <td class="text-end text-nowrap">
                                    <a href="{{ route('denda.show', $row->id) }}" class="btn btn-sm btn-outline-secondary" title="Detail / bayar"><i class="bi bi-eye"></i></a>
                                    <a href="{{ route('denda.edit', $row->id) }}" class="btn btn-sm btn-outline-primary" title="Edit"><i class="bi bi-pencil-square"></i></a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="text-center text-muted py-5">Belum ada data denda.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mt-3">{{ $denda->links('pagination::bootstrap-5') }}</div>
        </div>
    </div>
@endsection