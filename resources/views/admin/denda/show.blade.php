@extends('layouts.app')

@section('title', 'Detail Denda - Perpustakaan Digital')

@section('content')
    @php
        $sisa = max(0, $denda->jumlah_denda - $denda->jumlah_dibayar);
        $rp = fn ($n) => \App\Support\Sirkulasi::rupiah($n);
    @endphp

    <div class="mb-3">
        <a href="{{ route('denda.index') }}" class="text-decoration-none small">
            <i class="bi bi-arrow-left me-1"></i>Kembali ke Denda
        </a>
    </div>

    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
        <div>
            <h1 class="h3 fw-bold mb-1"><i class="bi bi-cash-coin text-primary me-2"></i>Denda {{ $denda->jenis_denda }}</h1>
            <span class="badge text-bg-{{ ['Lunas' => 'success', 'Sebagian' => 'warning', 'Belum Bayar' => 'danger'][$denda->status_pembayaran] ?? 'secondary' }}">{{ $denda->status_pembayaran }}</span>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('denda.edit', $denda->id) }}" class="btn btn-primary"><i class="bi bi-pencil-square me-1"></i>Edit</a>
            <form method="POST" action="{{ route('denda.destroy', $denda->id) }}" data-confirm="Hapus denda ini?">
                @csrf @method('DELETE')
                <button class="btn btn-outline-danger" @if ($denda->jumlah_dibayar > 0) disabled title="Sudah ada pembayaran" @endif>
                    <i class="bi bi-trash me-1"></i>Hapus
                </button>
            </form>
        </div>
    </div>

    <x-flash />

    <div class="row g-4">
        <div class="col-lg-6">
            <div class="card card-soft">
                <div class="card-body">
                    <h6 class="fw-bold mb-3">Informasi</h6>
                    <dl class="mb-0">
                        <dt class="small text-muted">Anggota</dt>
                        <dd>{{ $denda->nama_anggota }} <span class="text-muted small">({{ $denda->no_kartu_member }})</span></dd>

                        <dt class="small text-muted">Buku</dt>
                        <dd>{{ $denda->judul }} <code class="ms-1">{{ $denda->kode_barcode }}</code></dd>

                        <dt class="small text-muted">Transaksi</dt>
                        <dd>
                            <a href="{{ route('peminjaman.show', $denda->peminjaman_id) }}" class="text-decoration-none"><code>{{ $denda->kode_transaksi }}</code></a>
                            <span class="mx-1">·</span>
                            <a href="{{ route('pengembalian.show', $denda->pengembalian_id) }}" class="text-decoration-none"><code>{{ $denda->kode_pengembalian }}</code></a>
                        </dd>

                        <dt class="small text-muted">Keterangan</dt>
                        <dd style="white-space:pre-line">{{ $denda->keterangan ?: '-' }}</dd>

                        <dt class="small text-muted">Dibuat</dt>
                        <dd class="mb-0">{{ \Carbon\Carbon::parse($denda->created_at)->format('d M Y H:i') }}</dd>
                    </dl>
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="card card-soft mb-4">
                <div class="card-body">
                    <h6 class="fw-bold mb-3">Pembayaran</h6>
                    <div class="d-flex justify-content-between"><span class="text-muted">Jumlah denda</span><strong>{{ $rp($denda->jumlah_denda) }}</strong></div>
                    <div class="d-flex justify-content-between"><span class="text-muted">Sudah dibayar</span><span>{{ $rp($denda->jumlah_dibayar) }}</span></div>
                    <div class="d-flex justify-content-between mb-2"><span class="text-muted">Sisa</span><strong class="{{ $sisa > 0 ? 'text-danger' : 'text-success' }}">{{ $rp($sisa) }}</strong></div>
                    @if ($denda->tanggal_bayar)
                        <div class="small text-muted">Pembayaran terakhir: {{ \Carbon\Carbon::parse($denda->tanggal_bayar)->format('d M Y H:i') }}</div>
                    @endif
                </div>
            </div>

            @if ($sisa > 0)
                <div class="card card-soft">
                    <div class="card-body">
                        <h6 class="fw-bold mb-3">Catat Pembayaran</h6>
                        <form method="POST" action="{{ route('denda.bayar', $denda->id) }}">
                            @csrf
                            <label for="jumlah_bayar" class="form-label small">Jumlah dibayar (Rp)</label>
                            <input type="number" name="jumlah_bayar" id="jumlah_bayar" min="1" max="{{ $sisa }}" step="1"
                                   class="form-control mb-2 @error('jumlah_bayar') is-invalid @enderror"
                                   value="{{ old('jumlah_bayar') }}" placeholder="Maksimal {{ $rp($sisa) }}">
                            @error('jumlah_bayar') <div class="invalid-feedback d-block mb-2">{{ $message }}</div> @enderror
                            <div class="d-flex flex-wrap gap-2">
                                <button class="btn btn-primary"><i class="bi bi-check-lg me-1"></i>Catat Pembayaran</button>
                                <button class="btn btn-success" name="lunasi" value="1" formnovalidate
                                        data-confirm="Lunasi denda ini?" data-confirm-text="Sisa denda {{ $rp($sisa) }} akan dicatat sebagai lunas." data-confirm-ok="Ya, lunasi" data-confirm-tone="success">
                                    <i class="bi bi-cash-stack me-1"></i>Lunasi ({{ $rp($sisa) }})
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            @endif
        </div>
    </div>
@endsection