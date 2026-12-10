@extends('layouts.app')

@section('title', 'Laporan Peminjaman - Perpustakaan Digital')

@section('content')
    @php $fmt = fn ($t) => \Carbon\Carbon::parse($t)->format('d M Y'); @endphp

    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-3">
        <div>
            <a href="{{ route('laporan.index', ['dari' => $dari, 'sampai' => $sampai]) }}" class="text-decoration-none small no-print">
                <i class="bi bi-arrow-left me-1"></i>Kembali ke Laporan
            </a>
            <h1 class="h3 fw-bold mb-1 mt-1"><i class="bi bi-table text-primary me-2"></i>Laporan Peminjaman</h1>
            <p class="text-muted mb-0">Periode {{ $fmt($dari) }} – {{ $fmt($sampai) }}@if ($status) · Status: {{ $status }}@endif</p>
        </div>
        <div class="d-flex flex-wrap gap-2 no-print">
            <a href="{{ route('laporan.export', ['jenis' => 'peminjaman', 'dari' => $dari, 'sampai' => $sampai, 'status' => $status]) }}" class="btn btn-outline-success">
                <i class="bi bi-file-earmark-spreadsheet me-1"></i>Ekspor CSV
            </a>
            <button type="button" class="btn btn-outline-secondary" onclick="window.print()"><i class="bi bi-printer me-1"></i>Cetak</button>
        </div>
    </div>

    @include('admin.laporan._filter', ['aksi' => route('laporan.peminjaman'), 'statusList' => ['Aktif', 'Terlambat', 'Selesai']])

    <div class="card card-soft">
        <div class="card-body">
            <div class="small text-muted mb-2">{{ $baris->count() }} transaksi @if ($baris->count() >= 2000)(dibatasi 2.000 baris pertama)@endif</div>
            <div class="table-responsive">
                <table class="table table-sm table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Kode</th>
                            <th>Anggota</th>
                            <th>Pinjam</th>
                            <th>Jatuh Tempo</th>
                            <th class="d-none d-md-table-cell">Kembali</th>
                            <th>Status</th>
                            <th>Buku</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($baris as $r)
                            <tr>
                                <td><a href="{{ route('peminjaman.show', $r->id) }}" class="text-decoration-none"><code>{{ $r->kode_transaksi }}</code></a></td>
                                <td>{{ $r->nama_anggota }}</td>
                                <td>{{ $fmt($r->tanggal_pinjam) }}</td>
                                <td>{{ $fmt($r->tanggal_jatuh_tempo) }}</td>
                                <td class="d-none d-md-table-cell">{{ $r->tanggal_kembali ? $fmt($r->tanggal_kembali) : '-' }}</td>
                                <td><span class="badge text-bg-{{ ['Terlambat' => 'danger', 'Aktif' => 'primary', 'Selesai' => 'success'][$r->status_tampil] ?? 'secondary' }}">{{ $r->status_tampil }}</span></td>
                                <td class="small">{{ $r->buku }}</td>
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