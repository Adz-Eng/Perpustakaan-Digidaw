@extends('layouts.app')

@section('title', 'Peminjaman Saya - Perpustakaan Digital')

@section('content')
    <div class="mb-3">
        <h1 class="h3 fw-bold mb-1"><i class="bi bi-arrow-up-right-square-fill text-primary me-2"></i>Peminjaman Saya</h1>
        <p class="text-muted mb-0">Riwayat dan status peminjaman buku Anda</p>
    </div>

    <div class="card card-soft">
        <div class="card-body">
            <form method="GET" action="{{ route('member.peminjaman.index') }}" class="d-flex flex-wrap gap-2 mb-3">
                <select name="status" class="form-select" style="max-width:200px" onchange="this.form.submit()">
                    <option value="">Semua status</option>
                    @foreach (['Aktif', 'Terlambat', 'Selesai'] as $s)
                        <option value="{{ $s }}" @selected($status === $s)>{{ $s }}</option>
                    @endforeach
                </select>
                @if ($status) <a href="{{ route('member.peminjaman.index') }}" class="btn btn-light">Reset</a> @endif
            </form>

            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Kode</th>
                            <th class="d-none d-md-table-cell">Tanggal Pinjam</th>
                            <th>Jatuh Tempo</th>
                            <th class="text-center d-none d-sm-table-cell">Buku</th>
                            <th>Status</th>
                            <th class="text-end" style="width:60px">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($peminjaman as $row)
                            @php $telat = $row->status === 'Aktif' && $row->tanggal_jatuh_tempo < $hariIni; @endphp
                            <tr>
                                <td><a href="{{ route('member.peminjaman.show', $row->id) }}" class="text-decoration-none"><code>{{ $row->kode_transaksi }}</code></a></td>
                                <td class="d-none d-md-table-cell">{{ \Carbon\Carbon::parse($row->tanggal_pinjam)->format('d M Y') }}</td>
                                <td class="{{ $telat ? 'text-danger fw-semibold' : '' }}">{{ \Carbon\Carbon::parse($row->tanggal_jatuh_tempo)->format('d M Y') }}</td>
                                <td class="text-center d-none d-sm-table-cell">{{ $row->jumlah_buku }}</td>
                                <td>
                                    @if ($telat) <span class="badge text-bg-danger">Terlambat</span>
                                    @elseif ($row->status === 'Aktif') <span class="badge text-bg-primary">Aktif</span>
                                    @else <span class="badge text-bg-success">Selesai</span> @endif
                                </td>
                                <td class="text-end"><a href="{{ route('member.peminjaman.show', $row->id) }}" class="btn btn-sm btn-outline-secondary" title="Detail"><i class="bi bi-eye"></i></a></td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center text-muted py-5">Belum ada riwayat peminjaman.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mt-3">{{ $peminjaman->links('pagination::bootstrap-5') }}</div>
        </div>
    </div>
@endsection