<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Perpustakaan Digital')</title>
    {{-- @include('layouts._favicon') --}}
    <link rel="shortcut icon" href="{{asset('icon/book-half.svg')}}" type="image/x-icon">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

    <style>
        :root { --nav-from: #0a2a5e; --nav-to: #0d3a82; --nav-active: #1d4fb8; }
        body { font-family: 'Inter', system-ui, sans-serif; background: #eef2f9; overflow-x: hidden; }

        /* ---------- Navbar atas ---------- */
        .member-nav { background: linear-gradient(90deg, var(--nav-from), var(--nav-to)); padding: .55rem 0; box-shadow: 0 2px 12px rgba(10, 42, 94, .25); z-index: 1030; }
        .member-nav .navbar-brand { color: #fff; font-weight: 700; line-height: 1.1; display: flex; align-items: center; gap: .65rem; margin-right: 1.25rem; }
        .member-nav .navbar-brand i { font-size: 2.1rem; }
        .member-nav .nav-link { color: #d3e2ff; font-weight: 500; border-radius: 999px; padding: .5rem 1rem; display: flex; align-items: center; gap: .5rem; white-space: nowrap; }
        .member-nav .nav-link:hover { color: #fff; background: rgba(255, 255, 255, .1); }
        .member-nav .nav-link.active { color: #fff; background: var(--nav-active); box-shadow: 0 2px 8px rgba(0, 0, 0, .2); }
        .member-nav .navbar-toggler { border-color: rgba(255, 255, 255, .35); padding: .35rem .6rem; }
        .nav-search { background: #fff; border-radius: 999px; display: flex; align-items: center; gap: .6rem; padding: .42rem 1rem; width: 100%; max-width: 440px; }
        .nav-search input { border: 0; outline: 0; background: transparent; width: 100%; min-width: 0; font-size: .9rem; }
        .nav-search kbd { background: #eef2f9; color: #5b6b8c; border-radius: .4rem; font-size: .72rem; padding: .15rem .5rem; white-space: nowrap; }
        .nav-icon-btn { position: relative; color: #fff; font-size: 1.25rem; background: transparent; border: 0; padding: .35rem .55rem; border-radius: 50%; }
        .nav-icon-btn:hover { background: rgba(255, 255, 255, .1); color: #fff; }
        .nav-badge { position: absolute; top: 0; right: 0; font-size: .62rem; }
        .avatar { width: 38px; height: 38px; border-radius: 50%; background: #dbeafe; color: #1e40af; font-weight: 700; display: flex; align-items: center; justify-content: center; flex-shrink: 0; }
        .notif-menu { width: 330px; max-width: 92vw; padding: 0; overflow: hidden; }
        @media (max-width: 1199.98px) {
            .member-nav .navbar-collapse { padding: .75rem 0 .25rem; }
            .member-nav .nav-link { padding: .65rem 1rem; }
        }

        /* ---------- Komponen umum ---------- */
        .card-soft { border: 0; border-radius: 1rem; box-shadow: 0 2px 10px rgba(30, 64, 120, .07); }
        .card-head { background: linear-gradient(90deg, var(--nav-from), var(--nav-to)); color: #fff; font-weight: 600; padding: .85rem 1.1rem; display: flex; align-items: center; gap: .6rem; border-radius: calc(1rem - 1px) calc(1rem - 1px) 0 0; }
        .stat-icon { width: 52px; height: 52px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 1.4rem; flex-shrink: 0; }
        .form-page { min-height: calc(100vh - 220px); display: flex; align-items: center; justify-content: center; padding: .5rem 0 1.5rem; }
        .form-page-top { align-items: flex-start; min-height: 0; }
        .form-page > .form-wrap { width: 100%; max-width: var(--w, 640px); }

        @media (max-width: 575.98px) {
            h1.h3 { font-size: 1.25rem; }
            .table > :not(caption) > * > * { padding: .5rem .4rem; }
            .pagination { flex-wrap: wrap; justify-content: center; }
        }
    </style>
    @stack('styles')
</head>
<body>
@php
    $pengguna  = Auth::user();
    $namaUser  = $pengguna->nama ?? $pengguna->name ?? 'Anggota';
    $namaDepan = \Illuminate\Support\Str::of($namaUser)->explode(' ')->first();
    $inisial   = strtoupper(substr($namaUser, 0, 1));
    $notif     = $notifAnggota ?? collect();

    // [label, ikon, url, pola route aktif]
    $menu = [
        ['Dashboard',   'bi-house-door-fill',            route('member.dashboard'),         'member.dashboard'],
        ['Katalog Buku', 'bi-book-fill',                 route('member.katalog'),           ['member.katalog', 'member.buku']],
        ['Peminjaman',  'bi-arrow-up-right-square-fill', route('member.peminjaman.index'),  'member.peminjaman.*'],
        ['Denda',       'bi-cash-coin',                  route('member.denda'),             'member.denda'],
        ['E-Book',      'bi-tablet-fill',                route('member.ebook'),             'member.ebook*'],
        // ['Profil',      'bi-person-fill',                route('member.profil'),            'member.profil*'],
    ];
@endphp

<nav class="navbar navbar-expand-xl navbar-dark member-nav sticky-top">
    <div class="container-xxl">

        <a class="navbar-brand order-1" href="{{ route('member.dashboard') }}">
            <i class="bi bi-book-half"></i>
            <span>Perpustakaan<br>Digital</span>
        </a>

        {{-- Lonceng & akun (selalu terlihat) --}}
        <div class="d-flex align-items-center gap-1 gap-sm-2 ms-auto order-2 order-xl-3">
            <div class="dropdown">
                <button class="nav-icon-btn" data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-expanded="false" aria-label="Notifikasi">
                    <i class="bi bi-bell-fill"></i>
                    @if ($notif->count() > 0)
                        <span class="nav-badge badge rounded-pill bg-danger">{{ $notif->count() > 9 ? '9+' : $notif->count() }}</span>
                    @endif
                </button>
                <div class="dropdown-menu dropdown-menu-end notif-menu shadow">
                    <div class="px-3 py-2 fw-semibold border-bottom">Notifikasi</div>
                    @forelse ($notif as $n)
                        <a href="{{ $n['url'] }}" class="dropdown-item d-flex gap-2 align-items-start py-2 text-wrap">
                            <i class="bi {{ $n['ikon'] }} text-{{ $n['warna'] }} mt-1"></i>
                            <span class="small">{{ $n['teks'] }}</span>
                        </a>
                    @empty
                        <div class="px-3 py-4 text-center text-muted small"><i class="bi bi-bell-slash fs-4 d-block mb-1"></i>Tidak ada notifikasi.</div>
                    @endforelse
                </div>
            </div>

            <div class="dropdown">
                <a href="#" class="d-flex align-items-center gap-2 text-decoration-none text-white ps-1 ps-sm-2" data-bs-toggle="dropdown" aria-expanded="false">
                    <span class="avatar">{{ $inisial }}</span>
                    <span class="fw-semibold small d-none d-md-inline text-truncate" style="max-width:130px">{{ $namaUser }}</span>
                    <i class="bi bi-chevron-down small d-none d-sm-inline"></i>
                </a>
                <ul class="dropdown-menu dropdown-menu-end shadow">
                    <li class="px-3 py-1 small text-muted">{{ $pengguna->email }}</li>
                    <li><hr class="dropdown-divider"></li>
                    <li><a class="dropdown-item" href="{{ route('member.profil') }}"><i class="bi bi-person me-2"></i>Profil Saya</a></li>
                    <li>
                        <form method="POST" action="{{ route('logout') }}" data-no-loading>
                            @csrf
                            <button type="submit" class="dropdown-item text-danger"><i class="bi bi-box-arrow-right me-2"></i>Logout</button>
                        </form>
                    </li>
                </ul>
            </div>
        </div>

        <button class="navbar-toggler order-3 ms-2" type="button" data-bs-toggle="collapse" data-bs-target="#menuAnggota"
                aria-controls="menuAnggota" aria-expanded="false" aria-label="Buka menu">
            <span class="navbar-toggler-icon"></span>
        </button>

        {{-- Pencarian & menu --}}
        <div class="collapse navbar-collapse order-4 order-xl-2" id="menuAnggota">
            <form action="{{ route('member.katalog') }}" method="GET" class="nav-search my-2 my-xl-0" role="search">
                <i class="bi bi-search text-secondary"></i>
                <input type="text" id="cariNavbar" name="q" value="{{ request()->routeIs('member.katalog') ? request('q') : '' }}"
                       placeholder="Cari buku, penulis, atau kategori..." aria-label="Cari buku">
                <kbd class="d-none d-md-inline">Ctrl + K</kbd>
            </form>

            <ul class="navbar-nav ms-xl-auto gap-xl-1">
                @foreach ($menu as [$label, $ikon, $url, $pola])
                    <li class="nav-item">
                        <a href="{{ $url }}" class="nav-link {{ request()->routeIs(...(array) $pola) ? 'active' : '' }}">
                            <i class="bi {{ $ikon }}"></i>{{ $label }}
                        </a>
                    </li>
                @endforeach
            </ul>
        </div>
    </div>
</nav>

<main class="container-xxl py-4">
    @yield('content')
</main>

<footer class="text-center text-muted small pb-4">
    &copy; {{ date('Y') }} Perpustakaan Digital
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
    // Pintasan Ctrl + K (atau Cmd + K) untuk fokus ke kolom pencarian
    document.addEventListener('keydown', function (e) {
        if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') {
            e.preventDefault();
            const kolom = document.getElementById('cariNavbar');
            if (kolom) {
                const menu = document.getElementById('menuAnggota');
                if (menu && !menu.classList.contains('show') && window.innerWidth < 1200) {
                    bootstrap.Collapse.getOrCreateInstance(menu).show();
                }
                kolom.focus();
                kolom.select();
            }
        }
    });
</script>
@include('layouts._scripts')
@include('layouts._validasi')
@stack('scripts')
</body>
</html>