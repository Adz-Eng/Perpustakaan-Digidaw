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
        :root {
            --sb-from: #0a2a5e;
            --sb-to: #14438c;
        }

        body {
            font-family: 'Inter', system-ui, sans-serif;
            background: #eef2f9;
            overflow-x: hidden;
        }

        /* ---------- Sidebar ---------- */
        .sidebar {
            width: 260px;
            max-width: 85vw;
            background: linear-gradient(180deg, var(--sb-from), var(--sb-to));
            color: #fff;
        }

        @media (min-width: 992px) {
            .sidebar {
                position: sticky;
                top: 0;
                height: 100vh;
                flex-shrink: 0;
            }
        }

        .sidebar .brand {
            height: 70px;
            padding: 0 1.25rem;
            display: flex;
            align-items: center;
            gap: .75rem;
            flex-shrink: 0;
            border-bottom: 1px solid rgba(255, 255, 255, .1);
        }

        .sidebar .brand i {
            font-size: 2rem;
        }

        .sidebar .brand span {
            font-weight: 700;
            line-height: 1.15;
        }

        .sidebar .sidebar-nav {
            flex: 1 1 auto;
            min-height: 0;
            overflow-y: auto;
            overscroll-behavior: contain;
            scrollbar-width: thin;
            scrollbar-color: rgba(255, 255, 255, .3) transparent;
        }

        .sidebar .nav-link {
            color: #d3e2ff;
            border-radius: .6rem;
            padding: .6rem .9rem;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: .75rem;
        }

        .sidebar .nav-link i {
            font-size: 1.15rem;
            width: 1.4rem;
            text-align: center;
        }

        .sidebar .nav-link:hover {
            background: rgba(255, 255, 255, .08);
            color: #fff;
        }

        .sidebar .nav-link.active {
            background: #2b5cb8;
            color: #fff;
            box-shadow: 0 2px 8px rgba(0, 0, 0, .2);
        }

        .sidebar .user-card {
            background: rgba(255, 255, 255, .1);
            border-radius: .75rem;
            padding: .6rem .8rem;
            color: #fff;
            width: 100%;
            border: 0;
            text-align: left;
        }

        .avatar {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            background: #dbeafe;
            color: #1e40af;
            font-weight: 700;
            font-size: .9rem;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }

        /* ---------- Top Navbar ---------- */
        .app-navbar {
            position: sticky;
            top: 0;
            z-index: 1010;
            min-height: 70px;
            background: #ffffff;
            border-bottom: 1px solid #e2e8f0;
            box-shadow: 0 1px 3px rgba(15, 23, 42, .04);
        }

        .search-pill {
            background: #f1f5f9;
            border: 1px solid #e2e8f0;
            border-radius: .65rem;
            padding: .45rem .9rem;
            display: flex;
            align-items: center;
            gap: .55rem;
            width: 100%;
            max-width: 420px;
            transition: border-color .15s, background-color .15s;
        }

        .search-pill:focus-within {
            background: #ffffff;
            border-color: #93c5fd;
            box-shadow: 0 0 0 3px rgba(59, 130, 246, .12);
        }

        .search-pill input {
            background: transparent;
            border: 0;
            outline: 0;
            width: 100%;
            min-width: 0;
            font-size: .9rem;
        }

        .navbar-icon-btn {
            width: 38px;
            height: 38px;
            border-radius: .6rem;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            color: #475569;
            transition: background-color .15s, color .15s;
        }

        .navbar-icon-btn:hover {
            background: #eff6ff;
            color: #1d4ed8;
        }

        .navbar-profile-btn {
            padding: .3rem .65rem .3rem .35rem;
            border-radius: 999px;
            border: 1px solid #e2e8f0;
            background: #f8fafc;
            transition: background-color .15s;
        }

        .navbar-profile-btn:hover {
            background: #f1f5f9;
        }

        /* ---------- Komponen ---------- */
        .hero {
            border-radius: 1rem;
            color: #fff;
            padding: 2.2rem 2.4rem;
            min-height: 210px;
            display: flex;
            flex-direction: column;
            justify-content: center;
            background: linear-gradient(90deg, rgba(10, 35, 80, .96) 38%, rgba(10, 35, 80, .35)), url('{{ asset('images/hero-perpustakaan.jpg') }}') center/cover, #123d82;
        }

        .hero h1 {
            font-size: clamp(1.5rem, 5vw, 2.1rem) !important;
        }

        @media (max-width: 575.98px) {
            .hero {
                padding: 1.5rem 1.25rem;
                min-height: 0;
            }
        }

        .stat-icon {
            width: 52px;
            height: 52px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.4rem;
            flex-shrink: 0;
        }

        .card-soft {
            border: 0;
            border-radius: 1rem;
            box-shadow: 0 2px 10px rgba(30, 64, 120, .07);
        }

        .card-head {
            background: linear-gradient(90deg, var(--sb-from), var(--sb-to));
            color: #fff;
            font-weight: 600;
            padding: .85rem 1.1rem;
            display: flex;
            align-items: center;
            gap: .6rem;
            border-radius: calc(1rem - 1px) calc(1rem - 1px) 0 0;
        }

        .chart-box {
            position: relative;
            height: 250px;
        }

        .cover {
            width: 42px;
            height: 56px;
            border-radius: .35rem;
            background: #c7d7f5;
            color: #1e40af;
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
            overflow: hidden;
            flex-shrink: 0;
        }

        .cover img {
            position: absolute;
            inset: 0;
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        /* ---------- Responsif umum ---------- */
        @media (max-width: 575.98px) {
            main {
                padding-left: .75rem !important;
                padding-right: .75rem !important;
            }

            h1.h3 {
                font-size: 1.25rem;
            }

            .table> :not(caption)>*>* {
                padding: .5rem .4rem;
            }

            .pagination {
                flex-wrap: wrap;
                justify-content: center;
            }
        }

        /* ---------- Tata letak form ---------- */
        .form-page {
            min-height: calc(100vh - 150px);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: .5rem 0 1.5rem;
        }

        .form-page-top {
            align-items: flex-start;
            min-height: 0;
        }

        .form-page>.form-wrap {
            width: 100%;
            max-width: var(--w, 640px);
        }

        /* ---------- Cetak ---------- */
        @media print {

            .sidebar,
            .app-navbar,
            .no-print,
            .btn-close {
                display: none !important;
            }

            body {
                background: #fff !important;
            }

            main {
                padding: 0 !important;
            }

            .card-soft {
                box-shadow: none !important;
                border: 1px solid #dee2e6 !important;
            }

            .table-responsive {
                overflow: visible !important;
            }

            .d-none.d-md-table-cell,
            .d-none.d-sm-table-cell {
                display: table-cell !important;
            }
        }
    </style>
    @stack('styles')
</head>

<body>
    @php
        $pengguna = Auth::user();
        $namaUser = $pengguna->nama ?? ($pengguna->name ?? 'Pengguna');
        $namaDepan = \Illuminate\Support\Str::of($namaUser)->explode(' ')->first();
        $inisial = strtoupper(substr($namaUser, 0, 1));
        $peran = $pengguna?->role?->role;

        $menuStaf = [
            ['Dashboard', 'bi-house-door-fill', route('dashboard'), 'dashboard', null],
            ['Buku', 'bi-book-fill', route('buku.index'), 'buku.*', null],
            ['Penulis', 'bi-person-lines-fill', route('penulis.index'), 'penulis.*', null],
            ['Penerbit', 'bi-building-fill', route('penerbit.index'), 'penerbit.*', null],
            ['Kategori', 'bi-tags-fill', route('kategori.index'), 'kategori.*', null],
            ['Rak Buku', 'bi-bookshelf', route('rak.index'), 'rak.*', null],
            ['Anggota', 'bi-people-fill', route('anggota.index'), 'anggota.*', ['Admin', 'Petugas']],
            ['Petugas', 'bi-person-badge-fill', route('petugas.index'), 'petugas.*', ['Admin']],
            [
                'Peminjaman',
                'bi-arrow-up-right-square-fill',
                route('peminjaman.index'),
                'peminjaman.*',
                ['Admin', 'Petugas'],
            ],
            [
                'Pengembalian',
                'bi-arrow-return-left',
                route('pengembalian.index'),
                'pengembalian.*',
                ['Admin', 'Petugas'],
            ],
            ['Denda', 'bi-cash-coin', route('denda.index'), 'denda.*', ['Admin', 'Petugas']],
            ['E-Book', 'bi-tablet-fill', route('ebook.index'), 'ebook.*', null],
            ['Laporan', 'bi-bar-chart-fill', route('laporan.index'), 'laporan.*', ['Admin', 'Petugas']],
            ['Pengaturan', 'bi-gear-fill', route('pengaturan.index'), 'pengaturan.*', ['Admin']],
        ];

        $menuAnggota = [
            ['Beranda', 'bi-house-door-fill', route('member.dashboard'), 'member.dashboard', null],
            ['Katalog Buku', 'bi-book-fill', route('member.katalog'), ['member.katalog', 'member.buku'], null],
            [
                'Peminjaman Saya',
                'bi-arrow-up-right-square-fill',
                route('member.peminjaman.index'),
                'member.peminjaman.*',
                null,
            ],
            ['Denda Saya', 'bi-cash-coin', route('member.denda'), 'member.denda', null],
            ['E-Book', 'bi-tablet-fill', route('member.ebook'), 'member.ebook*', null],
            ['Profil Saya', 'bi-person-circle', route('member.profil'), 'member.profil*', null],
        ];

        $anggotaLogin = $peran === 'Anggota';
        $menu = $anggotaLogin ? $menuAnggota : $menuStaf;
        $urlProfil = $anggotaLogin ? route('member.profil') : route('profile.edit');
        $urlCari = $anggotaLogin ? route('member.katalog') : route('buku.index');
    @endphp

    <div class="d-flex">

        {{-- Sidebar --}}
        <aside class="sidebar offcanvas-lg offcanvas-start d-flex flex-column" tabindex="-1" id="sidebar"
            aria-label="Menu utama">
            <div class="brand">
                <i class="bi bi-book-half"></i>
                <span>Perpustakaan<br>Digital</span>
                <button type="button" class="btn-close btn-close-white ms-auto d-lg-none" data-bs-dismiss="offcanvas"
                    data-bs-target="#sidebar" aria-label="Tutup menu"></button>
            </div>

            <nav class="sidebar-nav nav flex-column flex-nowrap gap-1 px-3 pt-3 pb-2">
                @foreach ($menu as [$label, $icon, $url, $pola, $boleh])
                    @continue($boleh && !in_array($peran, $boleh, true))
                    <a href="{{ $url }}"
                        class="nav-link {{ request()->routeIs(...(array) $pola) ? 'active' : '' }}">
                        <i class="bi {{ $icon }}"></i> {{ $label }}
                    </a>
                @endforeach
            </nav>
        </aside>

        {{-- Area Konten Utama --}}
        <div class="flex-grow-1 d-flex flex-column min-vh-100" style="min-width:0">

            {{-- Top Navbar --}}
            <nav class="navbar app-navbar px-3 px-lg-4 py-2" aria-label="Navigasi atas">
                <div class="container-fluid px-0 d-flex align-items-center justify-content-between gap-2 gap-md-3">

                    {{-- Kiri: Tombol Menu Mobile & Pencarian --}}
                    <div class="d-flex align-items-center gap-2 gap-md-3 flex-grow-1" style="min-width:0">
                        <button class="navbar-icon-btn d-lg-none flex-shrink-0" type="button"
                            data-bs-toggle="offcanvas" data-bs-target="#sidebar" aria-controls="sidebar"
                            aria-label="Buka menu">
                            <i class="bi bi-list fs-5"></i>
                        </button>

                        <form action="{{ $urlCari }}" method="GET" class="search-pill d-none d-sm-flex"
                            role="search">
                            <i class="bi bi-search text-secondary"></i>
                            <input type="text" name="q" value="{{ request('q') }}"
                                placeholder="Cari buku (judul, ISBN, penulis)..." aria-label="Cari buku">
                        </form>
                    </div>

                    {{-- Kanan: Notifikasi & Profil Pengguna --}}
                    <div class="d-flex align-items-center gap-2 gap-md-3 flex-shrink-0">
                        @if (in_array($peran, ['Admin', 'Petugas'], true))
                            <a href="{{ route('peminjaman.index') }}"
                                class="navbar-icon-btn position-relative text-decoration-none"
                                title="Peminjaman terlambat">
                                <i class="bi bi-bell"></i>
                                @if (($notifTerlambat ?? 0) > 0)
                                    <span
                                        class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger"
                                        style="font-size:.6rem">
                                        {{ $notifTerlambat > 99 ? '99+' : $notifTerlambat }}
                                    </span>
                                @endif
                            </a>
                        @endif

                        <div class="dropdown">
                            <a href="#"
                                class="navbar-profile-btn d-flex align-items-center gap-2 text-decoration-none text-dark"
                                data-bs-toggle="dropdown" aria-expanded="false">
                                <span class="avatar">{{ $inisial }}</span>
                                <div class="d-none d-md-flex flex-column lh-sm text-start pe-1">
                                    <span class="fw-semibold small text-dark">{{ $namaDepan }}</span>
                                    @if ($peran)
                                        <span class="text-muted" style="font-size: .72rem;">{{ $peran }}</span>
                                    @endif
                                </div>
                                <i class="bi bi-chevron-down small text-secondary d-none d-sm-inline"></i>
                            </a>
                            <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0 mt-2">
                                <li class="px-3 py-2 border-bottom d-md-none">
                                    <div class="fw-semibold small">{{ $namaUser }}</div>
                                    @if ($peran)
                                        <div class="text-muted" style="font-size: .75rem;">{{ $peran }}</div>
                                    @endif
                                </li>
                                <li>
                                    <a class="dropdown-item py-2" href="{{ $urlProfil }}">
                                        <i class="bi bi-person me-2 text-secondary"></i>Profil Saya
                                    </a>
                                </li>
                                <li>
                                    <hr class="dropdown-divider my-1">
                                </li>
                                <li>
                                    <form method="POST" action="{{ route('logout') }}" data-no-loading>
                                        @csrf
                                        <button type="submit" class="dropdown-item py-2 text-danger">
                                            <i class="bi bi-box-arrow-right me-2"></i>Logout
                                        </button>
                                    </form>
                                </li>
                            </ul>
                        </div>
                    </div>

                    {{-- Pencarian khusus layar sangat kecil (<576px) --}}
                    <form action="{{ $urlCari }}" method="GET" class="search-pill d-flex d-sm-none w-100 mt-2"
                        role="search">
                        <i class="bi bi-search text-secondary"></i>
                        <input type="text" name="q" value="{{ request('q') }}"
                            placeholder="Cari buku (judul, ISBN, penulis)..." aria-label="Cari buku">
                    </form>

                </div>
            </nav>

            {{-- Konten Halaman --}}
            <main class="flex-grow-1 px-3 px-lg-4 pt-4 pb-4">
                @yield('content')
            </main>

        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.14.5/dist/sweetalert2.all.min.js"></script>
    <script>
        /* Cegah kirim ganda + tampilkan SweetAlert loading pada semua form POST */
        (function() {
            let sedangKirim = false;
            let pewaktu = null;

            function tokenBaru() {
                if (window.crypto && crypto.randomUUID) return crypto.randomUUID();
                return Date.now().toString(36) + Math.random().toString(36).slice(2) + Math.random().toString(36).slice(
                    2);
            }

            function isiToken() {
                document.querySelectorAll('form').forEach(function(f) {
                    if ((f.getAttribute('method') || '').toLowerCase() !== 'post') return;
                    let h = f.querySelector('input[name="_form_token"]');
                    if (!h) {
                        h = document.createElement('input');
                        h.type = 'hidden';
                        h.name = '_form_token';
                        f.appendChild(h);
                    }
                    h.value = tokenBaru();
                });
            }

            function tampilkanLoading(teks) {
                Swal.fire({
                    title: teks,
                    text: 'Mohon tunggu sebentar...',
                    allowOutsideClick: false,
                    allowEscapeKey: false,
                    showConfirmButton: false,
                    didOpen: function() {
                        Swal.showLoading();
                    }
                });
            }

            function pulihkan() {
                sedangKirim = false;
                clearTimeout(pewaktu);
                if (Swal.isVisible() && Swal.isLoading()) Swal.close();
                isiToken();
            }

            document.addEventListener('DOMContentLoaded', isiToken);
            window.addEventListener('pageshow', function(e) {
                if (e.persisted) pulihkan();
            });

            function konfirmasi(form, pemicu, lanjut) {
                const sumber = (pemicu && pemicu.dataset.confirm) ? pemicu : form;
                const spoof = form.querySelector('input[name="_method"]');
                const hapus = spoof && spoof.value.toUpperCase() === 'DELETE';
                const tambahan = sumber.dataset.confirmText || (hapus ? 'Data yang dihapus tidak dapat dikembalikan!' :
                    '');

                Swal.fire({
                    title: 'Apakah Anda yakin?',
                    text: (sumber.dataset.confirm + ' ' + tambahan).trim(),
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: sumber.dataset.confirmTone === 'success' ? '#198754' : '#d33',
                    cancelButtonColor: '#6c757d',
                    confirmButtonText: sumber.dataset.confirmOk || (hapus ? 'Ya, hapus!' : 'Ya, lanjutkan!'),
                    cancelButtonText: 'Batal'
                }).then(function(hasil) {
                    if (hasil.isConfirmed) lanjut();
                });
            }

            document.addEventListener('submit', function(e) {
                const f = e.target;
                if (!(f instanceof HTMLFormElement)) return;
                if ((f.getAttribute('method') || '').toLowerCase() !== 'post') return;
                if (f.hasAttribute('data-no-loading')) return;
                if (e.defaultPrevented) return;

                if (sedangKirim) {
                    e.preventDefault();
                    return;
                }

                const pemicu = e.submitter || null;
                const perluKonfirmasi = (pemicu && pemicu.dataset.confirm) || f.dataset.confirm;

                if (perluKonfirmasi && !f.__terkonfirmasi) {
                    e.preventDefault();
                    if (Swal.isVisible()) return;
                    konfirmasi(f, pemicu, function() {
                        f.__terkonfirmasi = true;
                        try {
                            if (f.requestSubmit) f.requestSubmit(pemicu || undefined);
                            else f.submit();
                        } finally {
                            f.__terkonfirmasi = false;
                        }
                    });
                    return;
                }

                sedangKirim = true;

                const spoof = f.querySelector('input[name="_method"]');
                tampilkanLoading(spoof && spoof.value.toUpperCase() === 'DELETE' ? 'Menghapus...' :
                    'Menyimpan...');

                pewaktu = setTimeout(function() {
                    pulihkan();
                    Swal.fire({
                        icon: 'error',
                        title: 'Tidak ada respons',
                        text: 'Server tidak merespons. Silakan coba lagi.'
                    });
                }, 120000);
            });
        })();
    </script>
    @if (session('success') || session('error'))
        <script>
            document.addEventListener('DOMContentLoaded', function() {
                @if (session('success'))
                    Swal.fire({
                        icon: 'success',
                        title: 'Berhasil!',
                        text: @json(session('success')),
                        timer: 2800,
                        timerProgressBar: true,
                        showConfirmButton: false
                    });
                @elseif (session('error'))
                    Swal.fire({
                        icon: 'error',
                        title: 'Gagal',
                        text: @json(session('error'))
                    });
                @endif
            });
        </script>
    @endif
    @stack('scripts')
</body>

</html>
