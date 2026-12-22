@extends('layouts.app')

@section('title', 'Detail Peminjaman - Perpustakaan Digital')

@section('content')
    <div class="mb-3">
        <a href="{{ route('peminjaman.index') }}" class="text-decoration-none small">
            <i class="bi bi-arrow-left me-1"></i>Kembali ke Peminjaman
        </a>
    </div>

    @php $terlambat = $hariTerlambat > 0; @endphp

    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
        <div>
            <h1 class="h3 fw-bold mb-1"><i class="bi bi-arrow-up-right-square-fill text-primary me-2"></i><code class="fs-4">{{ $peminjaman->kode_transaksi }}</code></h1>
            @if ($peminjaman->status === 'Selesai')
                <span class="badge text-bg-success">Selesai</span>
            @elseif ($terlambat)
                <span class="badge text-bg-danger">Terlambat {{ $hariTerlambat }} hari</span>
            @else
                <span class="badge text-bg-primary">Aktif</span>
            @endif
        </div>
        <div class="d-flex flex-wrap gap-2">
            @if ($peminjaman->status === 'Aktif')
                <a href="{{ route('pengembalian.create', ['peminjaman_id' => $peminjaman->id]) }}" class="btn btn-success">
                    <i class="bi bi-arrow-return-left me-1"></i>Proses Pengembalian
                </a>
            @endif
            @if ($bisaBatal)
                <form method="POST" action="{{ route('peminjaman.destroy', $peminjaman->id) }}"
                      data-confirm="Batalkan peminjaman ini?" data-confirm-text="Stok buku akan dikembalikan." data-confirm-ok="Ya, batalkan">
                    @csrf @method('DELETE')
                    <button class="btn btn-outline-danger"><i class="bi bi-trash me-1"></i>Batalkan</button>
                </form>
            @endif
        </div>
    </div>

    <x-flash />

    <div class="row g-4">
        <div class="col-lg-5">
            <div class="card card-soft mb-4">
                <div class="card-body">
                    <h6 class="fw-bold mb-3">Informasi</h6>
                    <dl class="mb-0">
                        <dt class="small text-muted">Anggota</dt>
                        <dd>{{ $peminjaman->nama_anggota }} <span class="text-muted small">({{ $peminjaman->no_kartu_member }})</span></dd>

                        <dt class="small text-muted">Petugas</dt>
                        <dd>{{ $peminjaman->nama_petugas ?? '-' }}</dd>

                        <dt class="small text-muted">Tanggal Pinjam</dt>
                        <dd>{{ \Carbon\Carbon::parse($peminjaman->tanggal_pinjam)->format('d M Y') }}</dd>

                        <dt class="small text-muted">Jatuh Tempo</dt>
                        <dd class="{{ $terlambat ? 'text-danger fw-semibold' : '' }}">{{ \Carbon\Carbon::parse($peminjaman->tanggal_jatuh_tempo)->format('d M Y') }}</dd>

                        <dt class="small text-muted">Tanggal Kembali</dt>
                        <dd class="mb-0">{{ $peminjaman->tanggal_kembali ? \Carbon\Carbon::parse($peminjaman->tanggal_kembali)->format('d M Y') : '-' }}</dd>
                    </dl>
                </div>
            </div>

            @if ($peminjaman->status === 'Aktif' && ! $terlambat)
                <div class="card card-soft mb-4">
                    <div class="card-body">
                        <h6 class="fw-bold mb-3">Perpanjang Peminjaman</h6>
                        <form method="POST" action="{{ route('peminjaman.perpanjang', $peminjaman->id) }}">
                            @csrf @method('PATCH')
                            <label for="tanggal_jatuh_tempo" class="form-label small">Jatuh tempo baru</label>
                            <div class="input-group">
                                <input type="date" name="tanggal_jatuh_tempo" id="tanggal_jatuh_tempo" required
                                       min="{{ \Carbon\Carbon::parse($peminjaman->tanggal_jatuh_tempo)->addDay()->toDateString() }}"
                                       max="{{ now()->addDays($lamaMaks)->toDateString() }}"
                                       class="form-control @error('tanggal_jatuh_tempo') is-invalid @enderror"
                                       value="{{ old('tanggal_jatuh_tempo') }}">
                                <button class="btn btn-outline-primary">Perpanjang</button>
                                @error('tanggal_jatuh_tempo') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                        </form>
                    </div>
                </div>
            @endif

            @if ($denda->total > 0)
                <div class="card card-soft">
                    <div class="card-body">
                        <h6 class="fw-bold mb-3">Denda</h6>
                        <div class="d-flex justify-content-between"><span class="text-muted">Total denda</span><strong>{{ \App\Support\Sirkulasi::rupiah($denda->total) }}</strong></div>
                        <div class="d-flex justify-content-between"><span class="text-muted">Sudah dibayar</span><span>{{ \App\Support\Sirkulasi::rupiah($denda->dibayar) }}</span></div>
                        <div class="d-flex justify-content-between"><span class="text-muted">Sisa</span><strong class="text-danger">{{ \App\Support\Sirkulasi::rupiah($denda->total - $denda->dibayar) }}</strong></div>
                    </div>
                </div>
            @endif
        </div>

        <div class="col-lg-7">
            <div class="card card-soft mb-4">
                <div class="card-body">
                    <h6 class="fw-bold mb-3">Buku yang Dipinjam ({{ $items->count() }})</h6>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Judul</th>
                                    <th class="d-none d-sm-table-cell">Barcode</th>
                                    <th class="d-none d-md-table-cell">Rak</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($items as $i)
                                    <tr>
                                        <td><a href="{{ route('buku.show', $i->buku_id) }}" class="text-decoration-none">{{ $i->judul }}</a></td>
                                        <td class="d-none d-sm-table-cell"><code>{{ $i->kode_barcode }}</code></td>
                                        <td class="d-none d-md-table-cell">{{ $i->nama_rak }} <span class="small text-muted">({{ $i->kode_rak }})</span></td>
                                        <td><span class="badge text-bg-{{ $i->status === 'Dipinjam' ? 'primary' : 'success' }}">{{ $i->status }}</span></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="card card-soft">
                <div class="card-body">
                    <h6 class="fw-bold mb-3">Riwayat Pengembalian</h6>
                    @forelse ($pengembalian as $pg)
                        <div class="d-flex justify-content-between align-items-center border-bottom py-2">
                            <a href="{{ route('pengembalian.show', $pg->id) }}" class="text-decoration-none"><code>{{ $pg->kode_pengembalian }}</code></a>
                            <span class="text-muted small">{{ \Carbon\Carbon::parse($pg->waktu_pengembalian)->format('d M Y H:i') }}</span>
                        </div>
                    @empty
                        <div class="text-muted small">Belum ada pengembalian.</div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
@endsection