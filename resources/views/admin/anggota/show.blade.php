@extends('layouts.app')

@section('title', 'Detail Anggota - Perpustakaan Digital')

@section('content')
    <div class="mb-3">
        <a href="{{ route('anggota.index') }}" class="text-decoration-none small">
            <i class="bi bi-arrow-left me-1"></i>Kembali ke Data Anggota
        </a>
    </div>

    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
        <h1 class="h3 fw-bold mb-0"><i class="bi bi-people-fill text-primary me-2"></i>{{ $member->user?->nama }}</h1>
        <div class="d-flex gap-2">
            <a href="{{ route('anggota.edit', $member->id) }}" class="btn btn-primary"><i class="bi bi-pencil-square me-1"></i>Edit</a>
            <form method="POST" action="{{ route('anggota.destroy', $member->id) }}" onsubmit="return confirm('Hapus anggota ini?')">
                @csrf @method('DELETE')
                <button class="btn btn-outline-danger" @if ($aktifPinjam > 0) disabled title="Masih memiliki peminjaman aktif" @endif>
                    <i class="bi bi-trash me-1"></i>Hapus
                </button>
            </form>
        </div>
    </div>

    <x-flash />

    <div class="row g-4">
        <div class="col-lg-5">
            <div class="card card-soft">
                <div class="card-body">
                    <h6 class="fw-bold mb-3">Informasi Anggota</h6>
                    <dl class="mb-0">
                        <dt class="small text-muted">No. Kartu Member</dt>
                        <dd><span class="badge text-bg-secondary">{{ $member->no_kartu_member }}</span></dd>

                        <dt class="small text-muted">Email</dt>
                        <dd class="text-break">{{ $member->user?->email }}</dd>

                        <dt class="small text-muted">Status Akun</dt>
                        <dd><span class="badge text-bg-{{ $member->user?->status === 'Aktif' ? 'success' : 'secondary' }}">{{ $member->user?->status }}</span></dd>

                        <dt class="small text-muted">Jenis Kelamin</dt>
                        <dd>{{ $member->jenis_kelamin === 'L' ? 'Laki-laki' : 'Perempuan' }}</dd>

                        <dt class="small text-muted">No. Telepon</dt>
                        <dd>{{ $member->no_telepon ?: '-' }}</dd>

                        <dt class="small text-muted">Alamat</dt>
                        <dd style="white-space:pre-line">{{ $member->alamat }}</dd>

                        <dt class="small text-muted">Batas Pinjam</dt>
                        <dd>{{ $member->limit_pinjam }} buku</dd>

                        <dt class="small text-muted">Terdaftar</dt>
                        <dd class="mb-0">{{ $member->created_at?->format('d M Y') ?? '-' }}</dd>
                    </dl>
                </div>
            </div>
        </div>

        <div class="col-lg-7">
            <div class="row g-3 mb-3">
                <div class="col-6">
                    <div class="card card-soft"><div class="card-body">
                        <div class="text-muted small">Total Peminjaman</div>
                        <div class="fs-3 fw-bold">{{ $totalPinjam }}</div>
                    </div></div>
                </div>
                <div class="col-6">
                    <div class="card card-soft"><div class="card-body">
                        <div class="text-muted small">Sedang Dipinjam</div>
                        <div class="fs-3 fw-bold">{{ $aktifPinjam }}</div>
                    </div></div>
                </div>
            </div>

            <div class="card card-soft">
                <div class="card-body">
                    <h6 class="fw-bold mb-3">Riwayat Peminjaman Terbaru</h6>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Kode</th>
                                    <th>Pinjam</th>
                                    <th class="d-none d-sm-table-cell">Jatuh Tempo</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($riwayat as $r)
                                    <tr>
                                        <td><code>{{ $r->kode_transaksi }}</code></td>
                                        <td>{{ \Carbon\Carbon::parse($r->tanggal_pinjam)->format('d M Y') }}</td>
                                        <td class="d-none d-sm-table-cell">{{ \Carbon\Carbon::parse($r->tanggal_jatuh_tempo)->format('d M Y') }}</td>
                                        <td><span class="badge text-bg-{{ $r->status === 'Aktif' ? 'primary' : 'success' }}">{{ $r->status }}</span></td>
                                    </tr>
                                @empty
                                    <tr><td colspan="4" class="text-center text-muted py-4">Belum ada riwayat peminjaman.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection