@extends('layouts.app')

@section('title', 'Sampah - Perpustakaan Digital')

@push('styles')
    <style>
        .tab-sampah { flex-wrap: nowrap; overflow-x: auto; gap: .25rem; padding-bottom: .35rem; }
        .tab-sampah .nav-link { white-space: nowrap; display: flex; align-items: center; gap: .4rem; border-radius: 999px; color: #44516b; background: #fff; }
        .tab-sampah .nav-link.active { background: #14438c; color: #fff; }
        .tab-sampah .nav-link.active .badge { background: #fff !important; color: #14438c !important; }
    </style>
@endpush

@section('content')
    @php [$label, $ikon] = $daftar[$jenis]; @endphp

    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-3">
        <div>
            <h1 class="h3 fw-bold mb-1"><i class="bi bi-trash3-fill text-primary me-2"></i>Sampah</h1>
            <p class="text-muted mb-0">Data yang dihapus tersimpan di sini. Anda bisa memulihkannya atau menghapusnya permanen.</p>
        </div>
        @if ($baris->total() > 0)
            <form method="POST" action="{{ route('sampah.kosongkan', $jenis) }}"
                  data-confirm="Kosongkan sampah {{ $label }}?"
                  data-confirm-text="Semua data {{ $label }} di Sampah akan dihapus selamanya. Data yang masih terhubung dengan data lain akan dilewati."
                  data-confirm-ok="Ya, kosongkan!">
                @csrf @method('DELETE')
                <button class="btn btn-outline-danger"><i class="bi bi-trash3 me-1"></i>Kosongkan Sampah {{ $label }}</button>
            </form>
        @endif
    </div>

    <ul class="nav nav-pills tab-sampah mb-3">
        @foreach ($daftar as $kunci => [$nama, $gambar])
            <li class="nav-item">
                <a href="{{ route('sampah.index', ['jenis' => $kunci]) }}" class="nav-link {{ $jenis === $kunci ? 'active' : '' }}">
                    <i class="bi {{ $gambar }}"></i>{{ $nama }}
                    @if ($jumlah[$kunci] > 0)
                        <span class="badge rounded-pill text-bg-secondary">{{ $jumlah[$kunci] }}</span>
                    @endif
                </a>
            </li>
        @endforeach
    </ul>

    <div class="card card-soft">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>{{ $label }}</th>
                            <th class="d-none d-md-table-cell">Keterangan</th>
                            <th class="d-none d-sm-table-cell">Dihapus</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($baris as $r)
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <i class="bi {{ $ikon }} text-secondary"></i>
                                        <div style="min-width:0">
                                            <div class="fw-semibold">{{ $r->judul }}</div>
                                            <div class="small text-muted d-md-none">{{ $r->info }}</div>
                                        </div>
                                    </div>
                                </td>
                                <td class="d-none d-md-table-cell small text-muted">{{ $r->info }}</td>
                                <td class="d-none d-sm-table-cell small">
                                    {{ $r->lalu }}
                                    <div class="text-muted">{{ $r->waktu }}</div>
                                </td>
                                <td class="text-end text-nowrap">
                                    <form method="POST" action="{{ route('sampah.pulihkan', [$jenis, $r->id]) }}" class="d-inline"
                                          data-confirm="Pulihkan data ini?"
                                          data-confirm-text="{{ $r->judul }} akan dikembalikan ke daftar {{ $label }}."
                                          data-confirm-ok="Ya, pulihkan" data-confirm-tone="success">
                                        @csrf
                                        <button class="btn btn-sm btn-outline-success" title="Pulihkan">
                                            <i class="bi bi-arrow-counterclockwise"></i><span class="d-none d-lg-inline ms-1">Pulihkan</span>
                                        </button>
                                    </form>
                                    <form method="POST" action="{{ route('sampah.hapus', [$jenis, $r->id]) }}" class="d-inline"
                                          data-confirm="Hapus permanen?"
                                          data-confirm-text="{{ $r->judul }} akan dihapus selamanya dan tidak dapat dikembalikan!"
                                          data-confirm-ok="Ya, hapus permanen!">
                                        @csrf @method('DELETE')
                                        <button class="btn btn-sm btn-outline-danger" title="Hapus permanen">
                                            <i class="bi bi-x-octagon"></i><span class="d-none d-lg-inline ms-1">Hapus Permanen</span>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="text-center text-muted py-5">
                                    <i class="bi bi-trash3 fs-1 d-block mb-2"></i>Sampah {{ $label }} kosong.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mt-3">{{ $baris->links('pagination::bootstrap-5') }}</div>
        </div>
    </div>
@endsection