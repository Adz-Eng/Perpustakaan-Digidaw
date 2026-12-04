@extends('layouts.app')

@section('title', 'Dashboard - Perpustakaan Digital')

@section('content')
    {{-- Banner --}}
    <section class="hero mb-4">
        <h1 class="fw-bold mb-2" style="font-size:2.1rem;line-height:1.2">Selamat Datang di<br>Perpustakaan Digital</h1>
        <p class="mb-4 opacity-75">Membaca hari ini, untuk masa depan yang lebih baik.</p>
        <div>
            <a href="{{ route('buku.index') }}" class="btn btn-light fw-semibold rounded-3 px-4">
                Jelajahi Buku <i class="bi bi-arrow-right ms-1"></i>
            </a>
        </div>
    </section>

    {{-- Kartu statistik --}}
    @php
        $kartu = [
            ['Total Buku',        number_format($stats['buku']['nilai'], 0, ',', '.'),    $stats['buku']['tren'],    'bi-book-fill',                  '#dbeafe', '#2563eb', false],
            ['Anggota Terdaftar', number_format($stats['anggota']['nilai'], 0, ',', '.'), $stats['anggota']['tren'], 'bi-people-fill',                '#d1fae5', '#059669', false],
            ['Peminjaman Aktif',  number_format($stats['pinjam']['nilai'], 0, ',', '.'),  $stats['pinjam']['tren'],  'bi-arrow-left-right',           '#ede9fe', '#7c3aed', false],
            ['Denda Pending',     'Rp ' . number_format($stats['denda']['nilai'], 0, ',', '.'), $stats['denda']['tren'], 'bi-exclamation-triangle-fill', '#fef3c7', '#d97706', true],
        ];
    @endphp

    <div class="row g-3 mb-4">
        @foreach ($kartu as [$label, $nilai, $tren, $icon, $bg, $fg, $naikBuruk])
            <div class="col-12 col-sm-6 col-xl-3">
                <div class="card card-soft h-100">
                    <div class="card-body d-flex align-items-center gap-3">
                        <div class="stat-icon" style="background:{{ $bg }};color:{{ $fg }}">
                            <i class="bi {{ $icon }}"></i>
                        </div>
                        <div>
                            <div class="small fw-medium">{{ $label }}</div>
                            <div class="fs-4 fw-bold lh-sm">{{ $nilai }}</div>
                            @if ($tren === null)
                                <div class="text-muted" style="font-size:.75rem">belum ada pembanding</div>
                            @else
                                @php $baik = $naikBuruk ? $tren <= 0 : $tren >= 0; @endphp
                                <div class="{{ $baik ? 'text-success' : 'text-danger' }}" style="font-size:.75rem">
                                    {{ $tren >= 0 ? '+' : '' }}{{ str_replace('.', ',', $tren) }}% dari bulan lalu
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <div class="row g-3">
        {{-- Grafik --}}
        <div class="col-lg-8">
            <div class="card card-soft h-100">
                <div class="card-body">
                    <h6 class="fw-bold mb-3">Grafik Peminjaman 6 Bulan Terakhir</h6>
                    <div class="chart-box"><canvas id="peminjamanChart"></canvas></div>
                </div>
            </div>
        </div>

        {{-- Buku terpopuler --}}
        <div class="col-lg-4">
            <div class="card card-soft h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h6 class="fw-bold mb-0">Buku Terpopuler</h6>
                        <a href="{{ route('buku.index') }}" class="small text-decoration-none">Lihat Semua <i class="bi bi-arrow-right"></i></a>
                    </div>

                    @forelse ($bukuPopuler as $b)
                        <div class="d-flex align-items-center gap-3 mb-3">
                            <div class="cover">
                                <i class="bi bi-book"></i>
                                @if ($b->cover_image)
                                    <img src="{{ asset('storage/' . $b->cover_image) }}" alt="" onerror="this.style.display='none'">
                                @endif
                            </div>
                            <div style="min-width:0">
                                <div class="fw-semibold text-primary text-truncate">{{ $b->judul }}</div>
                                <div class="small text-muted">({{ number_format($b->total, 0, ',', '.') }} peminjaman)</div>
                            </div>
                        </div>
                    @empty
                        <p class="text-muted small mb-0">Belum ada data peminjaman.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    new Chart(document.getElementById('peminjamanChart'), {
        type: 'line',
        data: {
            labels: @json($grafik['labels']),
            datasets: [{
                label: 'Peminjaman',
                data: @json($grafik['data']),
                borderColor: '#2f80ed',
                backgroundColor: 'rgba(47, 128, 237, 0.10)',
                borderWidth: 2.5,
                fill: true,
                tension: 0.35,
                pointRadius: 4,
                pointBackgroundColor: '#2f80ed'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: {
                y: { beginAtZero: true, ticks: { precision: 0 } },
                x: { grid: { display: false } }
            }
        }
    });
</script>
@endpush