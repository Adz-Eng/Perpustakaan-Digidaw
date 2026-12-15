@extends('layouts.member')

@section('title', 'Dashboard - Perpustakaan Digital')

@push('styles')
    <style>
        .m-hero { border-radius: 1.25rem; color: #fff; padding: 2.2rem 2.5rem; min-height: 220px; display: flex; align-items: center; position: relative; overflow: hidden;
            background: linear-gradient(90deg, rgba(8, 32, 80, .96) 38%, rgba(8, 32, 80, .3)), url('{{ asset('images/hero-perpustakaan.jpg') }}') center/cover, #123d82; }
        .m-hero h1 { font-size: clamp(1.6rem, 5vw, 2.4rem); }
        .pill-welcome { display: inline-flex; align-items: center; gap: .5rem; background: rgba(255, 255, 255, .14); border-radius: 999px; padding: .3rem .9rem .3rem .4rem; font-weight: 500; }
        .pill-welcome i { width: 26px; height: 26px; border-radius: 50%; background: #f5b82e; color: #5b3d00; display: inline-flex; align-items: center; justify-content: center; font-size: .9rem; }
        .m-quote { text-align: right; font-weight: 500; }
        @media (max-width: 575.98px) { .m-hero { padding: 1.5rem 1.25rem; } }

        .stat-card { border: 0; border-radius: 1rem; box-shadow: 0 2px 10px rgba(30, 64, 120, .07); position: relative; overflow: hidden; height: 100%; }
        .stat-card::after { content: ""; position: absolute; right: -30px; bottom: -40px; width: 150px; height: 110px; border-radius: 50%; background: var(--tint, rgba(43, 92, 184, .08)); }
        .stat-card .card-body { position: relative; z-index: 1; }

        .mini-cover { aspect-ratio: 2 / 3; border-radius: .6rem; background: #dbe5f7; position: relative; overflow: hidden; display: flex; align-items: center; justify-content: center; color: #6b86b8; font-size: 1.8rem; box-shadow: 0 2px 8px rgba(30, 64, 120, .15); }
        .mini-cover img { position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover; }
        .btn-navy { background: #0f2f66; color: #fff; font-weight: 600; font-size: .78rem; border-radius: .5rem; }
        .btn-navy:hover { background: #14438c; color: #fff; }
        .link-all { background: #e8effc; color: #1d4fb8; border-radius: 999px; padding: .25rem .85rem; font-size: .85rem; font-weight: 600; text-decoration: none; white-space: nowrap; }
        .link-all:hover { background: #dbe7fb; color: #14438c; }

        .timeline { list-style: none; margin: 0; padding: 0; }
        .timeline li { display: flex; gap: .85rem; position: relative; padding-bottom: 1rem; }
        .timeline li:last-child { padding-bottom: 0; }
        .timeline li:not(:last-child)::before { content: ""; position: absolute; left: 15px; top: 34px; bottom: 2px; width: 2px; background: #dbe5f7; }
        .timeline .titik { width: 32px; height: 32px; border-radius: 50%; display: flex; align-items: center; justify-content: center; flex-shrink: 0; font-size: 1.05rem; }

        .m-banner { border-radius: 1.25rem; color: #fff; padding: 1.75rem 2rem; position: relative; overflow: hidden; height: 100%;
            background: linear-gradient(120deg, #0a2a5e, #14438c); display: flex; align-items: center; gap: 1.5rem; }
        .m-banner::before { content: ""; position: absolute; right: 24px; top: 20px; width: 110px; height: 80px; opacity: .35;
            background-image: radial-gradient(#9db8f0 2px, transparent 2px); background-size: 18px 18px; }
        .m-banner .ilustrasi { width: 120px; height: 120px; border-radius: 50%; background: rgba(255, 255, 255, .1); display: flex; align-items: center; justify-content: center; font-size: 3.4rem; color: #cfe0ff; flex-shrink: 0; position: relative; }
        .m-banner .ilustrasi .cangkir { position: absolute; top: -4px; right: -2px; font-size: 1.7rem; color: #9db8ff; }
    </style>
@endpush

@section('content')
    @php
        $rp = fn ($n) => \App\Support\Sirkulasi::rupiah($n);
        $tgl = fn ($t) => \App\Support\Sirkulasi::tanggal($t);
    @endphp

    {{-- Hero --}}
    <section class="m-hero mb-4">
        <div class="row w-100 align-items-center g-3">
            <div class="col-lg-8">
                <span class="pill-welcome"><i class="bi bi-emoji-smile-fill"></i>Selamat Datang!</span>
                <h1 class="fw-bold mt-3 mb-2">Halo, <em>{{ $namaDepan }}</em> 👋</h1>
                <p class="mb-3 opacity-75" style="max-width:480px">Teruslah membaca dan temukan pengetahuan baru di Perpustakaan Digital.</p>
                <a href="{{ route('member.katalog') }}" class="btn btn-light rounded-pill px-4 fw-semibold">
                    <i class="bi bi-book-fill text-primary me-2"></i>Jelajahi Katalog<i class="bi bi-arrow-right ms-2"></i>
                </a>
            </div>
            <div class="col-lg-4 d-none d-lg-block">
                <div class="m-quote">
                    <div class="fs-5">"Buku adalah jendela dunia."</div>
                    <div class="small opacity-75 mt-1">— Anonim</div>
                </div>
            </div>
        </div>
    </section>

    {{-- Peringatan --}}
    @if ($terlambat > 0)
        <div class="alert alert-danger d-flex gap-2 align-items-start">
            <i class="bi bi-exclamation-triangle-fill mt-1"></i>
            <div>Anda memiliki <strong>{{ $terlambat }} peminjaman terlambat</strong>. Segera kembalikan buku ke perpustakaan agar denda tidak bertambah{{ $blokirTelat ? ' dan Anda bisa meminjam lagi' : '' }}.</div>
        </div>
    @endif
    @if ($dendaSisa > 0 && $blokirDenda)
        <div class="alert alert-warning d-flex gap-2 align-items-start">
            <i class="bi bi-cash-coin mt-1"></i>
            <div>Peminjaman baru ditunda sampai denda <strong>{{ $rp($dendaSisa) }}</strong> dilunasi di petugas perpustakaan.</div>
        </div>
    @endif
    @if ($anggota->status !== 'Aktif')
        <div class="alert alert-secondary"><i class="bi bi-info-circle me-1"></i>Akun Anda berstatus <strong>{{ $anggota->status }}</strong>. Hubungi petugas untuk mengaktifkannya kembali.</div>
    @endif

    {{-- Kartu ringkasan --}}
    <div class="row g-3 mb-4">
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card stat-card" style="--tint: rgba(43, 92, 184, .08)"><div class="card-body d-flex align-items-center gap-3">
                <div class="stat-icon bg-primary-subtle text-primary"><i class="bi bi-book-fill"></i></div>
                <div>
                    <div class="fw-semibold small">Buku Sedang Dipinjam</div>
                    <div class="fs-2 fw-bold lh-1 my-1">{{ $itemAktif }}</div>
                    <div class="small text-success"><i class="bi bi-arrow-up"></i> Batas pinjam {{ $anggota->limit_pinjam }} buku</div>
                </div>
            </div></div>
        </div>
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card stat-card" style="--tint: rgba(124, 58, 237, .08)"><div class="card-body d-flex align-items-center gap-3">
                <div class="stat-icon" style="background:#ede9fe;color:#7c3aed"><i class="bi bi-bookmark-plus-fill"></i></div>
                <div>
                    <div class="fw-semibold small">Sisa Kuota Pinjam</div>
                    <div class="fs-2 fw-bold lh-1 my-1">{{ $sisaKuota }}</div>
                    <div class="small text-muted">buku lagi bisa dipinjam</div>
                </div>
            </div></div>
        </div>
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card stat-card" style="--tint: rgba(25, 135, 84, .08)"><div class="card-body d-flex align-items-center gap-3">
                <div class="stat-icon bg-success-subtle text-success"><i class="bi bi-clock-history"></i></div>
                <div>
                    <div class="fw-semibold small">Harus Dikembalikan</div>
                    <div class="fs-2 fw-bold lh-1 my-1">{{ $aktif->count() }}</div>
                    @if (! $terdekat)
                        <div class="small text-muted">Tidak ada pinjaman</div>
                    @elseif ($terdekat->hari_terlambat > 0)
                        <div class="small text-danger"><i class="bi bi-exclamation-triangle-fill"></i> Terlambat {{ $terdekat->hari_terlambat }} hari</div>
                    @elseif ($terdekat->sisa_hari === 0)
                        <div class="small text-danger"><i class="bi bi-exclamation-triangle-fill"></i> Jatuh tempo hari ini</div>
                    @else
                        <div class="small {{ $terdekat->sisa_hari <= 3 ? 'text-danger' : 'text-muted' }}"><i class="bi bi-exclamation-triangle-fill"></i> Dalam {{ $terdekat->sisa_hari }} hari</div>
                    @endif
                </div>
            </div></div>
        </div>
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card stat-card" style="--tint: rgba(245, 158, 11, .1)"><div class="card-body d-flex align-items-center gap-3">
                <div class="stat-icon" style="background:#fef3c7;color:#d97706"><i class="bi bi-wallet2"></i></div>
                <div>
                    <div class="fw-semibold small">Denda Pribadi</div>
                    <div class="fs-4 fw-bold lh-1 my-1">{{ $rp($dendaSisa) }}</div>
                    <a href="{{ route('member.denda') }}" class="small text-decoration-none">Lihat Detail <i class="bi bi-arrow-right"></i></a>
                </div>
            </div></div>
        </div>
    </div>

    {{-- Peminjaman aktif & rekomendasi --}}
    <div class="row g-4 mb-4">
        <div class="col-xl-7">
            <div class="card card-soft h-100"><div class="card-body p-3 p-md-4">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="fw-bold mb-0"><i class="bi bi-book-fill text-primary me-2"></i>Peminjaman Aktif Saya</h5>
                    <a href="{{ route('member.peminjaman.index') }}" class="link-all">Lihat Semua <i class="bi bi-arrow-right"></i></a>
                </div>

                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th style="width:44px">No</th>
                                <th>Judul Buku</th>
                                <th class="d-none d-sm-table-cell">Tanggal Pinjam</th>
                                <th>Jatuh Tempo</th>
                                <th>Status</th>
                                <th class="text-end">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($barisAktif->take(5) as $r)
                                <tr>
                                    <td>{{ $loop->iteration }}</td>
                                    <td class="fw-semibold"><a href="{{ route('member.buku', $r->buku_id) }}" class="text-decoration-none text-dark">{{ $r->judul }}</a></td>
                                    <td class="d-none d-sm-table-cell">{{ $tgl($r->tanggal_pinjam) }}</td>
                                    <td class="{{ $r->terlambat > 0 ? 'text-danger fw-semibold' : '' }}">{{ $tgl($r->jatuh_tempo) }}</td>
                                    <td>
                                        @if ($r->terlambat > 0)
                                            <span class="badge rounded-pill text-bg-danger px-3">Terlambat</span>
                                        @else
                                            <span class="badge rounded-pill px-3" style="background:#dbe7fb;color:#1d4fb8">Dipinjam</span>
                                        @endif
                                    </td>
                                    <td class="text-end">
                                        <a href="{{ route('member.peminjaman.show', $r->peminjaman_id) }}" class="btn btn-sm btn-outline-primary rounded-pill px-3">
                                            <i class="bi bi-eye me-1"></i>Detail
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="text-center text-muted py-5">
                                    <i class="bi bi-journal-check fs-1 d-block mb-2"></i>Tidak ada buku yang sedang dipinjam.
                                    <div class="mt-2"><a href="{{ route('member.katalog') }}" class="btn btn-sm btn-primary rounded-pill px-3">Jelajahi katalog</a></div>
                                </td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div></div>
        </div>

        <div class="col-xl-5">
            <div class="card card-soft h-100"><div class="card-body p-3 p-md-4">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="fw-bold mb-0"><i class="bi bi-star-fill text-warning me-2"></i>Rekomendasi Buku</h5>
                    <a href="{{ route('member.katalog') }}" class="link-all">Lihat Semua <i class="bi bi-arrow-right"></i></a>
                </div>

                <div class="row row-cols-2 row-cols-sm-4 row-cols-xl-2 row-cols-xxl-4 g-3">
                    @forelse ($rekomendasi as $b)
                        <div class="col d-flex flex-column">
                            <a href="{{ route('member.buku', $b->id) }}" class="text-decoration-none">
                                <div class="mini-cover mb-2">
                                    <i class="bi bi-book"></i>
                                    @if ($b->cover_image)
                                        <img src="{{ route('buku.cover', $b->id) }}?v={{ substr(md5($b->cover_image), 0, 8) }}" alt="Cover {{ $b->judul }}" loading="lazy" onerror="this.style.display='none'">
                                    @endif
                                </div>
                            </a>
                            <div class="fw-semibold small text-truncate" title="{{ $b->judul }}">{{ $b->judul }}</div>
                            <div class="text-muted text-truncate mb-2" style="font-size:.75rem" title="{{ $b->penulis }}">{{ $b->penulis ?: '-' }}</div>
                            <a href="{{ route('member.buku', $b->id) }}" class="btn btn-navy btn-sm mt-auto">Lihat Buku <i class="bi bi-arrow-right ms-1"></i></a>
                        </div>
                    @empty
                        <div class="col-12 text-center text-muted py-4">Belum ada buku.</div>
                    @endforelse
                </div>
            </div></div>
        </div>
    </div>

    {{-- Aktivitas terbaru & banner --}}
    <div class="row g-4">
        <div class="col-xl-5">
            <div class="card card-soft h-100"><div class="card-body p-3 p-md-4">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="fw-bold mb-0"><i class="bi bi-clock-history text-primary me-2"></i>Aktivitas Terbaru</h5>
                    <a href="{{ route('member.peminjaman.index') }}" class="link-all">Lihat Semua <i class="bi bi-arrow-right"></i></a>
                </div>

                @if ($aktivitas->isEmpty())
                    <div class="text-center text-muted py-4"><i class="bi bi-inbox fs-1 d-block mb-2"></i>Belum ada aktivitas.</div>
                @else
                    <ul class="timeline">
                        @foreach ($aktivitas as $a)
                            <li>
                                <span class="titik bg-{{ $a['warna'] }}-subtle text-{{ $a['warna'] }}"><i class="bi {{ $a['ikon'] }}"></i></span>
                                <div style="min-width:0">
                                    <a href="{{ $a['url'] }}" class="fw-semibold text-decoration-none text-dark">{{ $a['teks'] }}</a>
                                    <div class="small text-muted">{{ \App\Support\Sirkulasi::waktu($a['waktu']) }}</div>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div></div>
        </div>

        <div class="col-xl-7">
            <div class="m-banner">
                <div class="ilustrasi d-none d-sm-flex">
                    <i class="bi bi-journals"></i>
                    <i class="bi bi-cup-hot-fill cangkir"></i>
                </div>
                <div style="position:relative">
                    <h4 class="fw-bold mb-2">Nikmati layanan perpustakaan digital kapan saja!</h4>
                    <p class="opacity-75 mb-3">Akses ribuan buku dan e-book dengan mudah.</p>
                    <a href="{{ route('member.ebook') }}" class="btn btn-light rounded-pill px-4 fw-semibold">Jelajahi Sekarang <i class="bi bi-arrow-right ms-2"></i></a>
                </div>
            </div>
        </div>
    </div>
@endsection