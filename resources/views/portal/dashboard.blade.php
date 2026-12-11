@extends('layouts.app')

@section('title', 'Beranda - Perpustakaan Digital')

@push('styles')
    <style>
        .mini-cover { aspect-ratio: 2 / 3; border-radius: .6rem; background: #dbe5f7; position: relative; overflow: hidden; display: flex; align-items: center; justify-content: center; color: #6b86b8; font-size: 1.8rem; }
        .mini-cover img { position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover; }
    </style>
@endpush

@section('content')
    @php
        $rp = fn ($n) => \App\Support\Sirkulasi::rupiah($n);
        $fmt = fn ($t) => \Carbon\Carbon::parse($t)->format('d M Y');
    @endphp

    <div class="hero mb-4">
        <h1 class="fw-bold mb-1">Halo, {{ Auth::user()->nama }}!</h1>
        <p class="mb-3 opacity-75">Selamat datang di Perpustakaan Digital. Temukan buku favoritmu hari ini.</p>
        <form action="{{ route('member.katalog') }}" method="GET" class="d-flex gap-2" style="max-width:520px">
            <input type="text" name="q" class="form-control" placeholder="Cari judul, ISBN, atau penulis..." aria-label="Cari buku">
            <button class="btn btn-light fw-semibold"><i class="bi bi-search"></i></button>
        </form>
    </div>

    @if ($terlambat > 0)
        <div class="alert alert-danger d-flex gap-2 align-items-start">
            <i class="bi bi-exclamation-triangle-fill mt-1"></i>
            <div>Anda memiliki <strong>{{ $terlambat }} peminjaman terlambat</strong>. Segera kembalikan buku ke perpustakaan agar denda tidak bertambah{{ $blokirTelat ? ' dan Anda bisa meminjam lagi' : '' }}.</div>
        </div>
    @endif
    @if ($dendaSisa > 0)
        <div class="alert alert-warning d-flex gap-2 align-items-start">
            <i class="bi bi-cash-coin mt-1"></i>
            <div>Denda belum lunas: <strong>{{ $rp($dendaSisa) }}</strong>. Pembayaran dilakukan langsung di petugas perpustakaan{{ $blokirDenda ? ', dan peminjaman baru ditunda sampai lunas' : '' }}. <a href="{{ route('member.denda') }}" class="alert-link">Lihat rincian</a></div>
        </div>
    @endif
    @if ($anggota->status !== 'Aktif')
        <div class="alert alert-secondary"><i class="bi bi-info-circle me-1"></i>Akun Anda berstatus <strong>{{ $anggota->status }}</strong>. Hubungi petugas untuk mengaktifkannya kembali.</div>
    @endif

    <div class="row g-3 mb-4">
        <div class="col-6 col-lg-3"><div class="card card-soft h-100"><div class="card-body d-flex align-items-center gap-3">
            <div class="stat-icon bg-primary-subtle text-primary"><i class="bi bi-book-fill"></i></div>
            <div><div class="text-muted small">Sedang Dipinjam</div><div class="fs-4 fw-bold">{{ $itemAktif }}<span class="fs-6 text-muted"> / {{ $anggota->limit_pinjam }}</span></div></div>
        </div></div></div>
        <div class="col-6 col-lg-3"><div class="card card-soft h-100"><div class="card-body d-flex align-items-center gap-3">
            <div class="stat-icon bg-success-subtle text-success"><i class="bi bi-bookmark-plus-fill"></i></div>
            <div><div class="text-muted small">Sisa Kuota</div><div class="fs-4 fw-bold">{{ $sisaKuota }}</div></div>
        </div></div></div>
        <div class="col-6 col-lg-3"><div class="card card-soft h-100"><div class="card-body d-flex align-items-center gap-3">
            <div class="stat-icon bg-danger-subtle text-danger"><i class="bi bi-alarm-fill"></i></div>
            <div><div class="text-muted small">Terlambat</div><div class="fs-4 fw-bold">{{ $terlambat }}</div></div>
        </div></div></div>
        <div class="col-6 col-lg-3"><div class="card card-soft h-100"><div class="card-body d-flex align-items-center gap-3">
            <div class="stat-icon bg-warning-subtle text-warning-emphasis"><i class="bi bi-cash-coin"></i></div>
            <div><div class="text-muted small">Denda</div><div class="fs-6 fw-bold">{{ $rp($dendaSisa) }}</div></div>
        </div></div></div>
    </div>

    <div class="row g-4 mb-4">
        <div class="col-lg-7">
            <div class="card card-soft h-100"><div class="card-body">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h6 class="fw-bold mb-0">Peminjaman Aktif</h6>
                    <a href="{{ route('member.peminjaman.index') }}" class="small text-decoration-none">Lihat semua</a>
                </div>

                @forelse ($aktif as $p)
                    <div class="border rounded-3 p-3 mb-2">
                        <div class="d-flex flex-wrap justify-content-between gap-2">
                            <a href="{{ route('member.peminjaman.show', $p->id) }}" class="text-decoration-none"><code>{{ $p->kode_transaksi }}</code></a>
                            @if ($p->hari_terlambat > 0)
                                <span class="badge text-bg-danger">Terlambat {{ $p->hari_terlambat }} hari</span>
                            @elseif ($p->sisa_hari === 0)
                                <span class="badge text-bg-warning">Jatuh tempo hari ini</span>
                            @elseif ($p->sisa_hari <= 2)
                                <span class="badge text-bg-warning">{{ $p->sisa_hari }} hari lagi</span>
                            @else
                                <span class="badge text-bg-primary">{{ $p->sisa_hari }} hari lagi</span>
                            @endif
                        </div>
                        <div class="small text-muted my-1">Jatuh tempo {{ $fmt($p->tanggal_jatuh_tempo) }}</div>
                        <ul class="mb-0 small ps-3">
                            @foreach ($p->buku as $b)
                                <li><a href="{{ route('member.buku', $b->buku_id) }}" class="text-decoration-none">{{ $b->judul }}</a></li>
                            @endforeach
                        </ul>
                    </div>
                @empty
                    <div class="text-center text-muted py-4">
                        <i class="bi bi-journal-check fs-1 d-block mb-2"></i>
                        Tidak ada buku yang sedang dipinjam.
                        <div class="mt-2"><a href="{{ route('member.katalog') }}" class="btn btn-sm btn-primary">Jelajahi katalog</a></div>
                    </div>
                @endforelse
            </div></div>
        </div>

        <div class="col-lg-5">
            <div class="card card-soft h-100"><div class="card-body">
                <h6 class="fw-bold mb-3">Riwayat Terakhir</h6>
                @forelse ($riwayat as $r)
                    <div class="d-flex justify-content-between align-items-center border-bottom py-2">
                        <a href="{{ route('member.peminjaman.show', $r->id) }}" class="text-decoration-none"><code>{{ $r->kode_transaksi }}</code></a>
                        <span class="small text-muted">Kembali {{ $fmt($r->tanggal_kembali) }}</span>
                    </div>
                @empty
                    <div class="text-muted small">Belum ada riwayat peminjaman.</div>
                @endforelse
            </div></div>
        </div>
    </div>

    <div class="card card-soft">
        <div class="card-body">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h6 class="fw-bold mb-0">Buku Terbaru</h6>
                <a href="{{ route('member.katalog') }}" class="small text-decoration-none">Lihat katalog</a>
            </div>
            <div class="row g-3">
                @foreach ($bukuBaru as $b)
                    <div class="col-4 col-md-3 col-lg-2">
                        <a href="{{ route('member.buku', $b->id) }}" class="text-decoration-none text-dark">
                            <div class="mini-cover mb-2">
                                <i class="bi bi-book"></i>
                                @if ($b->cover_image)
                                    <img src="{{ route('buku.cover', $b->id) }}?v={{ substr(md5($b->cover_image), 0, 8) }}" alt="Cover {{ $b->judul }}" loading="lazy" onerror="this.style.display='none'">
                                @endif
                            </div>
                            <div class="small fw-semibold text-truncate" title="{{ $b->judul }}">{{ $b->judul }}</div>
                        </a>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
@endsection