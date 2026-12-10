@extends('layouts.app')

@section('title', 'Laporan Denda - Perpustakaan Digital')

@section('content')
    @php
        $fmt = fn ($t) => \Carbon\Carbon::parse($t)->format('d M Y');
        $rp = fn ($n) => \App\Support\Sirkulasi::rupiah($n);
    @endphp

    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-3">
        <div>
            <a href="{{ route('laporan.index', ['dari' => $dari, 'sampai' => $sampai]) }}" class="text-decoration-none small no-print">
                <i class="bi bi-arrow-left me-1"></i>Kembali ke Laporan
            </a>
            <h1 class="h3 fw-bold mb-1 mt-1"><i class="bi bi-cash-coin text-primary me-2"></i>Laporan Denda</h1>
            <p class="text-muted mb-0">Periode {{ $fmt($dari) }} – {{ $fmt($sampai) }}@if ($status) · Status: {{ $status }}@endif</p>
        </div>
        <div class="d-flex flex-wrap gap-2 no-print">
            <a href="{{ route('laporan.export', ['jenis' => 'denda', 'dari' => $dari, 'sampai' => $sampai, 'status' => $status]) }}" class="btn btn-outline-success">
                <i class="bi bi-file-earmark-spreadsheet me-1"></i>Ekspor CSV
            </a>
            <button type="button" class="btn btn-outline-secondary" onclick="window.print()"><i class="bi bi-printer me-1"></i>Cetak</button>
        </div>
    </div>

    @include('admin.laporan._filter', ['aksi' => route('laporan.denda'), 'statusList' => ['Belum Bayar', 'Sebagian', 'Lunas']])

    <div class="row g-3 mb-3">
        <div class="col-4"><div class="card card-soft"><div class="card-body py-3"><div class="text-muted small">Ditagih</div><div class="fw-bold">{{ $rp($total['tagihan']) }}</div></div></div></div>
        <div class="col-4"><div class="card card-soft"><div class="card-body py-3"><div class="text-muted small">Dibayar</div><div class="fw-bold text-success">{{ $rp($total['dibayar']) }}</div></div></div></div>
        <div class="col-4"><div class="card card-soft"><div class="card-body py-3"><div class="text-muted small">Sisa</div><div class="fw-bold text-danger">{{ $rp($total['tagihan'] - $total['dibayar']) }}</div></div></div></div>
    </div>

    <div class="card card-soft">
        <div class="card-body">
            <div class="small text-muted mb-2">{{ $baris->count() }} denda @if ($baris->count() >= 2000)(dibatasi 2.000 baris pertama)@endif</div>
            <div class="table-responsive">
                <table class="table table-sm table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Tanggal</th>
                            <th>Anggota</th>
                            <th class="d-none d-md-table-cell">Buku</th>
                            <th>Jenis</th>
                            <th class="text-end">Denda</th>
                            <th class="text-end d-none d-sm-table-cell">Dibayar</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($baris as $r)
                            <tr>
                                <td>{{ $fmt($r->created_at) }}</td>
                                <td>{{ $r->nama_anggota }}</td>
                                <td class="d-none d-md-table-cell">{{ \Illuminate\Support\Str::limit($r->judul, 36) }}</td>
                                <td>{{ $r->jenis_denda }}</td>
                                <td class="text-end">{{ $rp($r->jumlah_denda) }}</td>
                                <td class="text-end d-none d-sm-table-cell">{{ $rp($r->jumlah_dibayar) }}</td>
                                <td><span class="badge text-bg-{{ ['Lunas' => 'success', 'Sebagian' => 'warning', 'Belum Bayar' => 'danger'][$r->status_pembayaran] ?? 'secondary' }}">{{ $r->status_pembayaran }}</span></td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="text-center text-muted py-5">Tidak ada data pada periode ini.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection