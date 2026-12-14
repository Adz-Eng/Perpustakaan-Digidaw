@extends('layouts.app')

@section('title', 'Proses Pengembalian - Perpustakaan Digital')

@section('content')
    <div class="form-page form-page-top">
        <div class="form-wrap" style="--w:1000px">
            <div class="mb-3">
                <a href="{{ route('pengembalian.index') }}" class="text-decoration-none small">
                    <i class="bi bi-arrow-left me-1"></i>Kembali ke Pengembalian
                </a>
            </div>

            <h1 class="h3 fw-bold text-center mb-4"><i class="bi bi-arrow-return-left text-primary me-2"></i>Proses Pengembalian</h1>

            <x-flash />

            {{-- Langkah 1: pilih peminjaman --}}
            <div class="card card-soft mb-4">
                <div class="card-body p-3 p-md-4">
                    <form method="GET" action="{{ route('pengembalian.create') }}">
                        <label for="peminjaman_id" class="form-label fw-medium">Pilih peminjaman aktif</label>
                        <div class="row g-2">
                            <div class="col-12 col-md">
                                <select name="peminjaman_id" id="peminjaman_id" class="form-select" onchange="this.form.submit()">
                                    <option value="">-- Pilih transaksi --</option>
                                    @foreach ($aktif as $a)
                                        @php $telat = $a->tanggal_jatuh_tempo < now()->toDateString(); @endphp
                                        <option value="{{ $a->id }}" @selected($peminjaman && $peminjaman->id === $a->id)>
                                            {{ $a->kode_transaksi }} — {{ $a->nama_anggota }} (tempo {{ \Carbon\Carbon::parse($a->tanggal_jatuh_tempo)->format('d M Y') }}{{ $telat ? ', TERLAMBAT' : '' }})
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-12 col-md-auto">
                                <button class="btn btn-outline-primary w-100">Tampilkan</button>
                            </div>
                        </div>
                        @if ($aktif->isEmpty())
                            <div class="form-text">Tidak ada peminjaman aktif saat ini.</div>
                        @endif
                    </form>
                </div>
            </div>

            {{-- Langkah 2: tentukan kondisi setiap buku --}}
            @if ($peminjaman)
                @if ($errors->any())
                    <div class="alert alert-danger">
                        <ul class="mb-0 small">
                            @foreach ($errors->all() as $error) <li>{{ $error }}</li> @endforeach
                        </ul>
                    </div>
                @endif

                <form method="POST" action="{{ route('pengembalian.store') }}" id="formKembali">
                    @csrf
                    <input type="hidden" name="peminjaman_id" value="{{ $peminjaman->id }}">

                    <div class="card card-soft mb-3">
                        <div class="card-body p-3 p-md-4">
                            <div class="row g-3">
                                <div class="col-6 col-md-3"><div class="small text-muted">Transaksi</div><code>{{ $peminjaman->kode_transaksi }}</code></div>
                                <div class="col-6 col-md-3"><div class="small text-muted">Anggota</div><div class="fw-medium">{{ $peminjaman->nama_anggota }}</div></div>
                                <div class="col-6 col-md-3"><div class="small text-muted">Jatuh tempo</div>
                                    <div class="{{ $hariTerlambat > 0 ? 'text-danger fw-semibold' : '' }}">{{ \Carbon\Carbon::parse($peminjaman->tanggal_jatuh_tempo)->format('d M Y') }}</div></div>
                                <div class="col-6 col-md-3"><div class="small text-muted">Keterlambatan</div>
                                    @if ($hariTerlambat > 0)
                                        <span class="badge text-bg-danger">{{ $hariTerlambat }} hari</span>
                                        <div class="small text-muted">{{ \App\Support\Sirkulasi::rupiah($dendaPerHari) }}/buku/hari</div>
                                    @else
                                        <span class="badge text-bg-success">Tepat waktu</span>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="card card-soft">
                        <div class="card-body p-3 p-md-4">
                            <h6 class="fw-bold mb-3">Buku yang Dikembalikan</h6>

                            @foreach ($items as $i)
                                @php
                                    $kunci   = $i->id;
                                    $ikut    = old("item.$kunci.ikut", '1');
                                    $status  = old("item.$kunci.status", 'Dikembalikan Bagus');
                                    $catatan = old("item.$kunci.catatan");
                                    $denda   = old("item.$kunci.denda");
                                @endphp
                                <div class="border rounded-3 p-3 mb-3 item-kembali" data-hilang="{{ (int) (($pakaiHarga && ($i->harga ?? 0) > 0) ? $i->harga : $dendaHilang) }}">
                                    <div class="d-flex flex-wrap justify-content-between gap-2 mb-2">
                                        <div class="form-check">
                                            <input class="form-check-input ikut" type="checkbox" name="item[{{ $kunci }}][ikut]" value="1" id="ikut{{ $kunci }}" @checked($ikut)>
                                            <label class="form-check-label fw-semibold" for="ikut{{ $kunci }}">{{ $i->judul }}</label>
                                        </div>
                                        <code>{{ $i->kode_barcode }}</code>
                                    </div>

                                    <div class="row g-2 detail-item">
                                        <div class="col-12 col-md-4">
                                            <label class="form-label small mb-1">Kondisi</label>
                                            <select name="item[{{ $kunci }}][status]" class="form-select form-select-sm status-select">
                                                @foreach ($statusList as $s)
                                                    <option value="{{ $s }}" @selected($status === $s)>{{ $s }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="col-12 col-md-4 kolom-denda" style="display:none">
                                            <label class="form-label small mb-1">Denda kerusakan/kehilangan (Rp)</label>
                                            <input type="number" min="0" step="1000" name="item[{{ $kunci }}][denda]" value="{{ $denda }}" class="form-control form-control-sm input-denda">
                                        </div>
                                        <div class="col-12 col-md">
                                            <label class="form-label small mb-1">Catatan</label>
                                            <input type="text" name="item[{{ $kunci }}][catatan]" value="{{ $catatan }}" maxlength="500" class="form-control form-control-sm" placeholder="Opsional">
                                        </div>
                                    </div>
                                </div>
                            @endforeach

                            <div class="alert alert-info d-flex justify-content-between align-items-center mb-0">
                                <span>Perkiraan total denda</span>
                                <strong id="totalDenda">Rp 0</strong>
                            </div>
                        </div>
                    </div>

                    <div class="d-flex flex-wrap gap-2 justify-content-end mt-4">
                        <a href="{{ route('pengembalian.index') }}" class="btn btn-outline-secondary">Batal</a>
                        <button type="submit" class="btn btn-success px-4"><i class="bi bi-check-lg me-1"></i>Simpan Pengembalian</button>
                    </div>
                </form>
            @endif
        </div>
    </div>
@endsection

@push('scripts')
    @if ($peminjaman)
        <script>
            (function () {
                const hari = {{ $hariTerlambat }};
                const perHari = {{ $dendaPerHari }};
                const bawaan = {
                    'Dikembalikan Rusak': {{ $dendaRusak }},
                    'Dinyatakan Hilang': {{ $dendaHilang }}
                };
                const total = document.getElementById('totalDenda');
                const rupiah = (n) => 'Rp ' + Math.round(n).toLocaleString('id-ID');

                function hitung() {
                    let jumlah = 0;
                    document.querySelectorAll('.item-kembali').forEach(function (kotak) {
                        const aktif = kotak.querySelector('.ikut').checked;
                        const status = kotak.querySelector('.status-select').value;
                        const kolom = kotak.querySelector('.kolom-denda');
                        const input = kotak.querySelector('.input-denda');
                        const rusakHilang = status !== 'Dikembalikan Bagus';

                        kolom.style.display = rusakHilang ? '' : 'none';
                        kotak.querySelector('.detail-item').style.opacity = aktif ? 1 : .5;

                        if (rusakHilang && input.value === '' && !input.dataset.sentuh) {
                            input.value = status === 'Dinyatakan Hilang' ? parseFloat(kotak.dataset.hilang) : bawaan[status];
                        }
                        if (!rusakHilang) { input.value = ''; delete input.dataset.sentuh; }

                        if (aktif) {
                            jumlah += hari * perHari;
                            if (rusakHilang) jumlah += parseFloat(input.value || 0);
                        }
                    });
                    total.textContent = rupiah(jumlah);
                }

                document.querySelectorAll('.item-kembali').forEach(function (kotak) {
                    kotak.querySelector('.ikut').addEventListener('change', hitung);
                    kotak.querySelector('.status-select').addEventListener('change', function () {
                        const input = kotak.querySelector('.input-denda');
                        delete input.dataset.sentuh;
                        input.value = '';
                        hitung();
                    });
                    kotak.querySelector('.input-denda').addEventListener('input', function () {
                        this.dataset.sentuh = '1';
                        hitung();
                    });
                });

                hitung();
            })();
        </script>
    @endif
@endpush