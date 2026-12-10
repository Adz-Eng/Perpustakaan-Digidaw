@extends('layouts.app')

@section('title', 'Detail Pengembalian - Perpustakaan Digital')

@section('content')
    <div class="mb-3">
        <a href="{{ route('pengembalian.index') }}" class="text-decoration-none small">
            <i class="bi bi-arrow-left me-1"></i>Kembali ke Pengembalian
        </a>
    </div>

    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
        <h1 class="h3 fw-bold mb-0"><i class="bi bi-arrow-return-left text-primary me-2"></i><code class="fs-4">{{ $pengembalian->kode_pengembalian }}</code></h1>
        <a href="{{ route('peminjaman.show', $pengembalian->peminjaman_id) }}" class="btn btn-outline-primary">
            <i class="bi bi-arrow-up-right-square me-1"></i>Lihat Peminjaman
        </a>
    </div>

    <x-flash />

    <div class="row g-4">
        <div class="col-lg-4">
            <div class="card card-soft">
                <div class="card-body">
                    <h6 class="fw-bold mb-3">Informasi</h6>
                    <dl class="mb-0">
                        <dt class="small text-muted">Anggota</dt>
                        <dd>{{ $pengembalian->nama_anggota }} <span class="text-muted small">({{ $pengembalian->no_kartu_member }})</span></dd>

                        <dt class="small text-muted">Transaksi Peminjaman</dt>
                        <dd><a href="{{ route('peminjaman.show', $pengembalian->peminjaman_id) }}" class="text-decoration-none"><code>{{ $pengembalian->kode_transaksi }}</code></a></dd>

                        <dt class="small text-muted">Jatuh Tempo</dt>
                        <dd>{{ \Carbon\Carbon::parse($pengembalian->tanggal_jatuh_tempo)->format('d M Y') }}</dd>

                        <dt class="small text-muted">Waktu Pengembalian</dt>
                        <dd>{{ \Carbon\Carbon::parse($pengembalian->waktu_pengembalian)->format('d M Y H:i') }}</dd>

                        <dt class="small text-muted">Petugas</dt>
                        <dd class="mb-0">{{ $pengembalian->nama_petugas ?? '-' }}</dd>
                    </dl>
                </div>
            </div>
        </div>

        <div class="col-lg-8">
            <div class="card card-soft">
                <div class="card-body">
                    <h6 class="fw-bold mb-3">Buku yang Dikembalikan</h6>
                    @php $totalSemua = 0; @endphp
                    @foreach ($items as $i)
                        @php
                            $dendaItem = $dendas[$i->id] ?? collect();
                            $warna = ['Dikembalikan Bagus' => 'success', 'Dikembalikan Rusak' => 'warning', 'Dinyatakan Hilang' => 'danger'][$i->status_penyelesaian] ?? 'secondary';
                        @endphp
                        <div class="border rounded-3 p-3 mb-3">
                            <div class="d-flex flex-wrap justify-content-between gap-2">
                                <div>
                                    <a href="{{ route('buku.show', $i->buku_id) }}" class="fw-semibold text-decoration-none">{{ $i->judul }}</a>
                                    <div><code>{{ $i->kode_barcode }}</code></div>
                                </div>
                                <div><span class="badge text-bg-{{ $warna }}">{{ $i->status_penyelesaian }}</span></div>
                            </div>
                            @if ($i->catatan_kondisi)
                                <div class="small text-muted mt-2">Catatan: {{ $i->catatan_kondisi }}</div>
                            @endif
                            @if ($dendaItem->isNotEmpty())
                                <div class="mt-2">
                                    @foreach ($dendaItem as $d)
                                        @php $totalSemua += $d->jumlah_denda; @endphp
                                        <div class="d-flex flex-wrap justify-content-between align-items-center small border-top pt-2 mt-2">
                                            <span>Denda {{ $d->jenis_denda }}: <strong>{{ \App\Support\Sirkulasi::rupiah($d->jumlah_denda) }}</strong></span>
                                            <span>
                                                <span class="badge text-bg-{{ ['Lunas' => 'success', 'Sebagian' => 'warning', 'Belum Bayar' => 'danger'][$d->status_pembayaran] ?? 'secondary' }}">{{ $d->status_pembayaran }}</span>
                                                <a href="{{ route('denda.show', $d->id) }}" class="ms-1">Detail</a>
                                            </span>
                                        </div>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    @endforeach

                    <div class="d-flex justify-content-between align-items-center bg-body-secondary rounded-3 p-3">
                        <span class="fw-semibold">Total denda</span>
                        <strong class="{{ $totalSemua > 0 ? 'text-danger' : '' }}">{{ \App\Support\Sirkulasi::rupiah($totalSemua) }}</strong>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection