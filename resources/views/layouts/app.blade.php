<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Perpustakaan Digital')</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

    <style>
        :root { --sb-from: #0a2a5e; --sb-to: #14438c; }
        body { font-family: 'Inter', system-ui, sans-serif; background: #eef2f9; }

        /* Sidebar */
        .sidebar { width: 260px; background: linear-gradient(180deg, var(--sb-from), var(--sb-to)); color: #fff; }
        @media (min-width: 992px) { .sidebar { position: sticky; top: 0; height: 100vh; flex-shrink: 0; } }
        .sidebar .brand { height: 76px; padding: 0 1.25rem; display: flex; align-items: center; gap: .75rem; }
        .sidebar .brand i { font-size: 2.1rem; }
        .sidebar .brand span { font-weight: 700; line-height: 1.15; }
        .sidebar .nav-link { color: #d3e2ff; border-radius: .6rem; padding: .65rem .9rem; font-weight: 500; display: flex; align-items: center; gap: .75rem; }
        .sidebar .nav-link i { font-size: 1.15rem; width: 1.4rem; text-align: center; }
        .sidebar .nav-link:hover { background: rgba(255, 255, 255, .08); color: #fff; }
        .sidebar .nav-link.active { background: #2b5cb8; color: #fff; box-shadow: 0 2px 8px rgba(0, 0, 0, .2); }
        .sidebar .user-card { background: rgba(255, 255, 255, .1); border-radius: .75rem; padding: .6rem .8rem; color: #fff; width: 100%; border: 0; text-align: left; }
        .avatar { width: 38px; height: 38px; border-radius: 50%; background: #dbeafe; color: #1e40af; font-weight: 700; display: flex; align-items: center; justify-content: center; flex-shrink: 0; }

        /* Topbar */
        .search-pill { background: #dbe5f7; border-radius: 999px; padding: .55rem 1.1rem; display: flex; align-items: center; gap: .6rem; max-width: 540px; width: 100%; }
        .search-pill input { background: transparent; border: 0; outline: 0; width: 100%; font-size: .92rem; }

        /* Komponen dashboard */
        .hero { border-radius: 1rem; color: #fff; padding: 2.2rem 2.4rem; min-height: 210px; display: flex; flex-direction: column; justify-content: center;
            background: linear-gradient(90deg, rgba(10, 35, 80, .96) 38%, rgba(10, 35, 80, .35)), url('{{ asset('images/hero-perpustakaan.jpg') }}') center/cover, #123d82; }
        .stat-icon { width: 52px; height: 52px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 1.4rem; flex-shrink: 0; }
        .card-soft { border: 0; border-radius: 1rem; box-shadow: 0 2px 10px rgba(30, 64, 120, .07); }
        .chart-box { position: relative; height: 250px; }
        .cover { width: 42px; height: 56px; border-radius: .35rem; background: #c7d7f5; color: #1e40af; display: flex; align-items: center; justify-content: center; position: relative; overflow: hidden; flex-shrink: 0; }
        .cover img { position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover; }
    </style>
    @stack('styles')
</head>
<body>
@php
    $namaUser  = Auth::user()->nama ?? Auth::user()->name ?? 'Pengguna';
    $namaDepan = \Illuminate\Support\Str::of($namaUser)->explode(' ')->first();
    $inisial   = strtoupper(substr($namaUser, 0, 1));

    $menu = [
        ['Dashboard',    'bi-house-door-fill',            route('dashboard'),          'dashboard'],
        ['Buku',         'bi-book-fill',                  route('buku.index'),         'buku.*'],
        ['Penulis',      'bi-person-lines-fill',          route('penulis.index'),      'penulis.*'],
        ['Penerbit',     'bi-building-fill',              route('penerbit.index'),     'penerbit.*'],
        ['Kategori',     'bi-tags-fill',                  route('kategori.index'),     'kategori.*'],
        ['Anggota',      'bi-people-fill',                route('anggota.index'),      'anggota.*'],
        ['Petugas',      'bi-person-badge-fill',          route('petugas.index'),      'petugas.*'],
        ['Peminjaman',   'bi-arrow-up-right-square-fill', route('peminjaman.index'),   'peminjaman.*'],
        ['Pengembalian', 'bi-arrow-return-left',          route('pengembalian.index'), 'pengembalian.*'],
        ['Denda',        'bi-cash-coin',                  route('denda.index'),        'denda.*'],
        ['E-Book',       'bi-tablet-fill',                route('ebook.index'),        'ebook.*'],
        ['Laporan',      'bi-bar-chart-fill',             route('laporan.index'),      'laporan.*'],
        ['Pengaturan',   'bi-gear-fill',                  route('pengaturan.index'),   'pengaturan.*'],
    ];
@endphp

<div class="d-flex">

    {{-- Sidebar --}}
    <aside class="sidebar offcanvas-lg offcanvas-start d-flex flex-column justify-content-between" tabindex="-1" id="sidebar">
        <div>
            <div class="brand">
                <i class="bi bi-book-half"></i>
                <span>Perpustakaan<br>Digital</span>
            </div>

            <nav class="nav flex-column gap-1 px-3 pt-2">
                @foreach ($menu as [$label, $icon, $url, $pola])
                    <a href="{{ $url }}" class="nav-link {{ request()->routeIs($pola) ? 'active' : '' }}">
                        <i class="bi {{ $icon }}"></i> {{ $label }}
                    </a>
                @endforeach
            </nav>
        </div>

        <div class="p-3 dropup">
            <button class="user-card d-flex align-items-center gap-2" data-bs-toggle="dropdown" aria-expanded="false">
                <span class="avatar">{{ $inisial }}</span>
                <span class="flex-grow-1 text-truncate fw-medium">Halo, {{ $namaDepan }}</span>
                <i class="bi bi-chevron-down small"></i>
            </button>
            <ul class="dropdown-menu w-100">
                <li><a class="dropdown-item" href="{{ route('profile.edit') }}"><i class="bi bi-person me-2"></i>Profil</a></li>
                <li><hr class="dropdown-divider"></li>
                <li>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="dropdown-item text-danger"><i class="bi bi-box-arrow-right me-2"></i>Logout</button>
                    </form>
                </li>
            </ul>
        </div>
    </aside>

    {{-- Konten --}}
    <div class="flex-grow-1" style="min-width:0">
        <header class="d-flex align-items-center gap-3 px-3 px-lg-4 py-3">
            <button class="btn btn-light d-lg-none" data-bs-toggle="offcanvas" data-bs-target="#sidebar" aria-label="Menu">
                <i class="bi bi-list fs-5"></i>
            </button>

            <form action="{{ route('buku.index') }}" method="GET" class="search-pill">
                <i class="bi bi-search text-secondary"></i>
                <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari buku, anggota, atau lainnya...">
            </form>

            <div class="ms-auto d-flex align-items-center gap-3">
                <a href="{{ route('peminjaman.index') }}" class="position-relative text-secondary fs-5" title="Peminjaman terlambat">
                    <i class="bi bi-bell-fill"></i>
                    @if (($notifTerlambat ?? 0) > 0)
                        <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" style="font-size:.6rem">
                            {{ $notifTerlambat > 99 ? '99+' : $notifTerlambat }}
                        </span>
                    @endif
                </a>

                <div class="dropdown">
                    <a href="#" class="d-flex align-items-center gap-2 text-decoration-none text-dark" data-bs-toggle="dropdown">
                        <span class="avatar">{{ $inisial }}</span>
                        <span class="fw-semibold d-none d-sm-inline">{{ $namaDepan }}</span>
                        <i class="bi bi-chevron-down small"></i>
                    </a>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><a class="dropdown-item" href="{{ route('profile.edit') }}">Profil</a></li>
                        <li>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="dropdown-item text-danger">Logout</button>
                            </form>
                        </li>
                    </ul>
                </div>
            </div>
        </header>

        <main class="px-3 px-lg-4 pb-4">
            @yield('content')
        </main>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
@stack('scripts')
</body>
</html>