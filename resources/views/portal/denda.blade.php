@extends('layouts.member')

@section('title', 'Denda Saya - Perpustakaan Digital')

@section('content')
    @php $rp = fn ($n) => \App\Support\Sirkulasi::rupiah($n); @endphp

    <div class="mb-3">
        <h1 class="h3 fw-bold mb-1"><i class="bi bi-cash-coin text-primary me-2"></i>Denda Saya</h1>
        <p class="text-muted mb-0">Pembayaran denda dilakukan langsung di petugas perpustakaan.</p>
    </div>

    <div class="row g-3 mb-3">
        <div class="col-12 col-sm-4"><div class="card card-soft"><div class="card-body py-3"><div class="text-muted small">Total Denda</div><div class="fs-5 fw-bold">{{ $rp($tagihan) }}</div></div></div></div>
        <div class="col-6 col-sm-4"><div class="card card-soft"><div class="card-body py-3"><div class="text-muted small">Sudah Dibayar</div><div class="fs-5 fw-bold text-success">{{ $rp($dibayar) }}</div></div></div></div>
        <div class="col-6 col-sm-4"><div class="card card-soft"><div class="card-body py-3"><div class="text-muted small">Belum Dibayar</div><div class="fs-5 fw-bold text-danger">{{ $rp($tagihan - $dibayar) }}</div></div></div></div>
    </div>

    <div class="card card-soft">
        <div class="card-body">
            <form method="GET" action="{{ route('member.denda') }}" class="d-flex flex-wrap gap-2 mb-3">
                <select name="status" class="form-select" style="max-width:200px" onchange="this.form.submit()">
                    <option value="">Semua status</option>
                    @foreach (['Belum Bayar', 'Sebagian', 'Lunas'] as $s)
                        <option value="{{ $s }}" @selected($status === $s)>{{ $s }}</option>
                    @endforeach
                </select>
                @if ($status) <a href="{{ route('member.denda') }}" class="btn btn-light">Reset</a> @endif
            </form>

            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Buku</th>
                            <th>Jenis</th>
                            <th class="text-end">Denda</th>
                            <th class="text-end d-none d-sm-table-cell">Sisa</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($denda as $row)
                            <tr>
                                <td>
                                    <a href="{{ route('member.peminjaman.show', $row->peminjaman_id) }}" class="text-decoration-none">{{ \Illuminate\Support\Str::limit($row->judul, 40) }}</a>
                                    @if ($row->keterangan) <div class="small text-muted">{{ $row->keterangan }}</div> @endif
                                </td>
                                <td><span class="badge text-bg-{{ ['Terlambat' => 'warning', 'Rusak' => 'info', 'Hilang' => 'danger'][$row->jenis_denda] ?? 'secondary' }}">{{ $row->jenis_denda }}</span></td>
                                <td class="text-end">{{ $rp($row->jumlah_denda) }}</td>
                                <td class="text-end d-none d-sm-table-cell">{{ $rp($row->jumlah_denda - $row->jumlah_dibayar) }}</td>
                                <td><span class="badge text-bg-{{ ['Lunas' => 'success', 'Sebagian' => 'warning', 'Belum Bayar' => 'danger'][$row->status_pembayaran] ?? 'secondary' }}">{{ $row->status_pembayaran }}</span></td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center text-muted py-5"><i class="bi bi-emoji-smile fs-1 d-block mb-2"></i>Anda tidak memiliki denda.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mt-3">{{ $denda->links('pagination::bootstrap-5') }}</div>
        </div>
    </div>
@endsection