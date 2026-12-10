@extends('layouts.app')

@section('title', 'Laporan - Perpustakaan Digital')

@section('content')
    @php
        $rp = fn ($n) => \App\Support\Sirkulasi::rupiah($n);
        $fmt = fn ($t) => \Carbon\Carbon::parse($t)->format('d M Y');
        $param = ['dari' => $dari, 'sampai' => $sampai];
    @endphp

    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-3">
        <div>
            <h1 class="h3 fw-bold mb-1"><i class="bi bi-bar-chart-fill text-primary me-2"></i>Laporan</h1>
            <p class="text-muted mb-0">Periode {{ $fmt($dari) }} – {{ $fmt($sampai) }}</p>
        </div>
        <div class="d-flex flex-wrap gap-2 no-print">
            <a href="{{ route('laporan.peminjaman', $param) }}" class="btn btn-outline-primary"><i class="bi bi-table me-1"></i>Detail Peminjaman</a>
            <a href="{{ route('laporan.denda', $param) }}" class="btn btn-outline-primary"><i class="bi bi-cash-coin me-1"></i>Detail Denda</a>
            <button type="button" class="btn btn-outline-secondary" onclick="window.print()"><i class="bi bi-printer me-1"></i>Cetak</button>
        </div>
    </div>

    @include('admin.laporan._filter', ['aksi' => route('laporan.index')])

    <div class="row g-3 mb-4">
        <div class="col-6 col-lg-3"><div class="card card-soft h-100"><div class="card-body">
            <div class="text-muted small">Transaksi Peminjaman</div><div class="fs-3 fw-bold">{{ $totalPinjam }}</div>
            <div class="small text-muted">{{ $bukuDipinjam }} buku dipinjam</div>
        </div></div></div>
        <div class="col-6 col-lg-3"><div class="card card-soft h-100"><div class="card-body">
            <div class="text-muted small">Transaksi Pengembalian</div><div class="fs-3 fw-bold">{{ $totalKembali }}</div>
        </div></div></div>
        <div class="col-6 col-lg-3"><div class="card card-soft h-100"><div class="card-body">
            <div class="text-muted small">Denda Ditagih</div><div class="fs-5 fw-bold">{{ $rp($denda->tagihan) }}</div>
            <div class="small text-success">Dibayar {{ $rp($denda->dibayar) }}</div>
        </div></div></div>
        <div class="col-6 col-lg-3"><div class="card card-soft h-100"><div class="card-body">
            <div class="text-muted small">Terlambat Saat Ini</div><div class="fs-3 fw-bold text-danger">{{ $terlambatSekarang }}</div>
            <div class="small text-muted">peminjaman aktif lewat tempo</div>
        </div></div></div>
    </div>

    <div class="card card-soft mb-4">
        <div class="card-body">
            <h6 class="fw-bold mb-3">Peminjaman per {{ ucfirst($grafik['satuan']) }}</h6>
            <div class="chart-box"><canvas id="grafikPinjam"></canvas></div>
        </div>
    </div>

    <div class="row g-4 mb-4">
        <div class="col-lg-6">
            <div class="card card-soft h-100"><div class="card-body">
                <h6 class="fw-bold mb-3">10 Buku Terpopuler</h6>
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <tbody>
                            @forelse ($bukuTerpopuler as $b)
                                <tr>
                                    <td style="width:30px">{{ $loop->iteration }}</td>
                                    <td><a href="{{ route('buku.show', $b->id) }}" class="text-decoration-none">{{ $b->judul }}</a></td>
                                    <td class="text-end"><span class="badge text-bg-primary rounded-pill">{{ $b->total }}x</span></td>
                                </tr>
                            @empty
                                <tr><td class="text-center text-muted py-3">Belum ada data pada periode ini.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div></div>
        </div>

        <div class="col-lg-6">
            <div class="card card-soft h-100"><div class="card-body">
                <h6 class="fw-bold mb-3">10 Anggota Teraktif</h6>
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <tbody>
                            @forelse ($anggotaTeraktif as $a)
                                <tr>
                                    <td style="width:30px">{{ $loop->iteration }}</td>
                                    <td><a href="{{ route('anggota.show', $a->id) }}" class="text-decoration-none">{{ $a->nama }}</a>
                                        <span class="text-muted small">{{ $a->no_kartu_member }}</span></td>
                                    <td class="text-end"><span class="badge text-bg-primary rounded-pill">{{ $a->total }} transaksi</span></td>
                                </tr>
                            @empty
                                <tr><td class="text-center text-muted py-3">Belum ada data pada periode ini.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div></div>
        </div>

        <div class="col-lg-6">
            <div class="card card-soft h-100"><div class="card-body">
                <h6 class="fw-bold mb-3">Rekap Denda per Jenis</h6>
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead class="table-light"><tr><th>Jenis</th><th class="text-end">Jumlah</th><th class="text-end">Ditagih</th><th class="text-end">Dibayar</th></tr></thead>
                        <tbody>
                            @forelse ($rekapDenda as $r)
                                <tr>
                                    <td>{{ $r->jenis_denda }}</td>
                                    <td class="text-end">{{ $r->jumlah }}</td>
                                    <td class="text-end">{{ $rp($r->tagihan) }}</td>
                                    <td class="text-end">{{ $rp($r->dibayar) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="text-center text-muted py-3">Tidak ada denda pada periode ini.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div></div>
        </div>

        <div class="col-lg-6">
            <div class="card card-soft h-100"><div class="card-body">
                <h6 class="fw-bold mb-3">Peminjaman Terlambat (saat ini)</h6>
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <tbody>
                            @forelse ($daftarTerlambat as $t)
                                <tr>
                                    <td><a href="{{ route('peminjaman.show', $t->id) }}" class="text-decoration-none"><code>{{ $t->kode_transaksi }}</code></a></td>
                                    <td>{{ $t->nama_anggota }}</td>
                                    <td class="text-end"><span class="badge text-bg-danger">{{ $t->hari }} hari</span></td>
                                </tr>
                            @empty
                                <tr><td class="text-center text-muted py-3">Tidak ada peminjaman terlambat.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div></div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        new Chart(document.getElementById('grafikPinjam'), {
            type: 'bar',
            data: {
                labels: @json($grafik['labels']),
                datasets: [{ label: 'Peminjaman', data: @json($grafik['data']), backgroundColor: '#2b5cb8', borderRadius: 4 }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: { y: { beginAtZero: true, ticks: { precision: 0 } } }
            }
        });
    </script>
@endpush