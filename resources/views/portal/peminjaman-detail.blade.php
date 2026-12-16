@extends('layouts.member')

@section('title', 'Detail Peminjaman - Perpustakaan Digital')

@section('content')
    @php $rp = fn ($n) => \App\Support\Sirkulasi::rupiah($n); @endphp

    <a href="{{ route('member.peminjaman.index') }}" class="text-decoration-none small"><i class="bi bi-arrow-left me-1"></i>Kembali ke Peminjaman Saya</a>

    <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 my-3">
        <h1 class="h3 fw-bold mb-0"><i class="bi bi-arrow-up-right-square-fill text-primary me-2"></i><code class="fs-4">{{ $peminjaman->kode_transaksi }}</code></h1>
        @if ($peminjaman->status === 'Selesai') <span class="badge text-bg-success fs-6">Selesai</span>
        @elseif ($hariTerlambat > 0) <span class="badge text-bg-danger fs-6">Terlambat {{ $hariTerlambat }} hari</span>
        @else <span class="badge text-bg-primary fs-6">Aktif</span> @endif
    </div>

    <div class="row g-4">
        <div class="col-lg-4">
            <div class="card card-soft"><div class="card-body">
                <h6 class="fw-bold mb-3">Informasi</h6>
                <dl class="mb-0">
                    <dt class="small text-muted">Tanggal Pinjam</dt>
                    <dd>{{ \App\Support\Sirkulasi::tanggal($peminjaman->tanggal_pinjam) }}</dd>
                    <dt class="small text-muted">Jatuh Tempo</dt>
                    <dd class="{{ $hariTerlambat > 0 ? 'text-danger fw-semibold' : '' }}">{{ \App\Support\Sirkulasi::tanggal($peminjaman->tanggal_jatuh_tempo) }}</dd>
                    <dt class="small text-muted">Tanggal Kembali</dt>
                    <dd class="mb-0">{{ $peminjaman->tanggal_kembali ? \App\Support\Sirkulasi::tanggal($peminjaman->tanggal_kembali) : '-' }}</dd>
                </dl>
            </div></div>
        </div>

        <div class="col-lg-8">
            <div class="card card-soft mb-4"><div class="card-body">
                <h6 class="fw-bold mb-3">Buku ({{ $items->count() }})</h6>
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead class="table-light"><tr><th>Judul</th><th class="d-none d-sm-table-cell">Barcode</th><th>Status</th></tr></thead>
                        <tbody>
                            @foreach ($items as $i)
                                <tr>
                                    <td><a href="{{ route('member.buku', $i->buku_id) }}" class="text-decoration-none">{{ $i->judul }}</a></td>
                                    <td class="d-none d-sm-table-cell"><code>{{ $i->kode_barcode }}</code></td>
                                    <td><span class="badge text-bg-{{ $i->status === 'Dipinjam' ? 'primary' : 'success' }}">{{ $i->status }}</span></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div></div>

            @if ($dendas->isNotEmpty())
                <div class="card card-soft"><div class="card-body">
                    <h6 class="fw-bold mb-3">Denda</h6>
                    @foreach ($dendas as $d)
                        <div class="d-flex flex-wrap justify-content-between align-items-center border-bottom py-2 small">
                            <div><strong>{{ $d->jenis_denda }}</strong> · {{ \Illuminate\Support\Str::limit($d->judul, 36) }}</div>
                            <div>
                                {{ $rp($d->jumlah_denda) }}
                                <span class="badge text-bg-{{ ['Lunas' => 'success', 'Sebagian' => 'warning', 'Belum Bayar' => 'danger'][$d->status_pembayaran] ?? 'secondary' }} ms-1">{{ $d->status_pembayaran }}</span>
                            </div>
                        </div>
                    @endforeach
                </div></div>
            @endif
        </div>
    </div>
@endsection