@extends('layouts.app')

@section('title', 'Peminjaman Baru - Perpustakaan Digital')

@section('content')
    <div class="form-page form-page-top">
        <div class="form-wrap" style="--w:1100px">
            {{-- <div class="mb-3">
                <a href="{{ route('peminjaman.index') }}" class="text-decoration-none small">
                    <i class="bi bi-arrow-left me-1"></i>Kembali ke Peminjaman
                </a>
            </div> --}}

            <h1 class="h3 fw-bold text-center mb-4"><i class="bi bi-arrow-up-right-square-fill text-primary me-2"></i>Peminjaman Baru</h1>

            @if ($errors->any())
                <div class="alert alert-danger">
                    <ul class="mb-0 small">
                        @foreach ($errors->all() as $error) <li>{{ $error }}</li> @endforeach
                    </ul>
                </div>
            @endif

            <form method="POST" action="{{ route('peminjaman.store') }}" id="formPinjam">
                @csrf

                <div class="row g-4">
                    <div class="col-lg-5">
                        <div class="card card-soft">
                            <div class="card-body p-3 p-md-4">
                                <h6 class="fw-bold mb-3">Data Peminjaman</h6>

                                <div class="mb-3">
                                    <label for="member_id" class="form-label fw-medium">Anggota <span class="text-danger">*</span></label>
                                    <select name="member_id" id="member_id" required class="form-select @error('member_id') is-invalid @enderror">
                                        <option value="">-- Pilih anggota --</option>
                                        @foreach ($anggota as $a)
                                            <option value="{{ $a->id }}" data-limit="{{ $a->limit_pinjam }}" data-aktif="{{ $a->aktif }}"
                                                    @selected((string) old('member_id', $memberDipilih) === (string) $a->id)>
                                                {{ $a->nama }} ({{ $a->no_kartu_member }})
                                            </option>
                                        @endforeach
                                    </select>
                                    <div class="form-text" id="infoKuota">Pilih anggota untuk melihat sisa kuota pinjam.</div>
                                </div>

                                <div class="mb-3">
                                    <label for="lama_pinjam" class="form-label fw-medium">Lama Pinjam (hari) <span class="text-danger">*</span></label>
                                    <input type="number" name="lama_pinjam" id="lama_pinjam" min="1" max="{{ $lamaMaks }}" required
                                           class="form-control @error('lama_pinjam') is-invalid @enderror"
                                           value="{{ old('lama_pinjam', $lamaBawaan) }}">
                                    <div class="form-text">Jatuh tempo: <strong id="infoJatuhTempo">-</strong> (maksimal {{ $lamaMaks }} hari)</div>
                                </div>

                                <div class="mb-0">
                                    <label class="form-label fw-medium">Tanggal Pinjam</label>
                                    <div class="form-control bg-body-secondary">{{ now()->format('d M Y') }}</div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-7">
                        <div class="card card-soft">
                            <div class="card-body p-3 p-md-4">
                                <h6 class="fw-bold mb-3">Buku yang Dipinjam</h6>

                                <div class="mb-3">
                                    <label for="pilihBuku" class="form-label fw-medium">1. Pilih Judul Buku</label>
                                    <select id="pilihBuku" class="form-select">
                                        <option value="">Cari atau pilih judul buku...</option>
                                    </select>
                                </div>

                                <div class="mb-3">
                                    <label for="pilihEksemplar" class="form-label fw-medium">2. Pilih Eksemplar</label>
                                    <div class="input-group">
                                        <select id="pilihEksemplar" class="form-select" disabled>
                                            <option value="">Pilih judul buku terlebih dahulu</option>
                                        </select>
                                        <button type="button" class="btn btn-primary" id="btnTambah" disabled><i class="bi bi-plus-lg me-1"></i>Tambah</button>
                                    </div>
                                    <div class="form-text">Hanya eksemplar berstatus Tersedia dan berkondisi Bagus yang muncul.</div>
                                </div>

                                <div class="table-responsive">
                                    <table class="table align-middle mb-2">
                                        <thead class="table-light">
                                            <tr>
                                                <th>Judul</th>
                                                <th class="d-none d-sm-table-cell">Barcode</th>
                                                <th class="d-none d-md-table-cell">Rak</th>
                                                <th style="width:50px"></th>
                                            </tr>
                                        </thead>
                                        <tbody id="itemDipilih"></tbody>
                                    </table>
                                </div>
                                <div class="small text-muted"><span id="jumlahDipilih">0</span> buku dipilih</div>
                                <div id="hiddenInputs"></div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="d-flex flex-wrap gap-2 justify-content-end mt-4">
                    <a href="{{ route('peminjaman.index') }}" class="btn btn-outline-secondary">Batal</a>
                    <button type="submit" class="btn btn-primary px-4"><i class="bi bi-check-lg me-1"></i>Simpan Peminjaman</button>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('styles')
    <link href="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/css/tom-select.bootstrap5.min.css" rel="stylesheet">
@endpush

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/js/tom-select.complete.min.js"></script>
    <script>
        (function () {
            const data = @json($eksemplarTersedia);
            const awal = @json(array_map('intval', (array) old('eksemplar_id', [])));

            const selBuku = document.getElementById('pilihBuku');
            const selEksemplar = document.getElementById('pilihEksemplar');
            const btnTambah = document.getElementById('btnTambah');
            const tbody = document.getElementById('itemDipilih');
            const hidden = document.getElementById('hiddenInputs');
            const jumlah = document.getElementById('jumlahDipilih');
            const selAnggota = document.getElementById('member_id');
            const infoKuota = document.getElementById('infoKuota');
            const lama = document.getElementById('lama_pinjam');
            const infoTempo = document.getElementById('infoJatuhTempo');
            const dipilih = new Map();

            // Daftar judul (hanya buku yang punya eksemplar tersedia)
            const judulBuku = new Map();
            data.forEach(function (e) { judulBuku.set(e.buku_id, e.judul); });
            judulBuku.forEach(function (judul, id) { selBuku.add(new Option(judul, id)); });

            // Pencarian judul; jika pustaka gagal dimuat, dropdown biasa tetap berfungsi
            if (window.TomSelect) {
                new TomSelect(selBuku, { maxOptions: null, allowEmptyOption: false });
            }

            function sisaKuota() {
                const opt = selAnggota.options[selAnggota.selectedIndex];
                if (!opt || !opt.value) return null;
                return Math.max(0, parseInt(opt.dataset.limit) - parseInt(opt.dataset.aktif));
            }

            function perbaruiKuota() {
                const sisa = sisaKuota();
                infoKuota.textContent = sisa === null
                    ? 'Pilih anggota untuk melihat sisa kuota pinjam.'
                    : 'Sisa kuota pinjam: ' + sisa + ' buku.';
            }

            function perbaruiTempo() {
                const n = parseInt(lama.value);
                if (!n || n < 1) { infoTempo.textContent = '-'; return; }
                const d = new Date();
                d.setDate(d.getDate() + n);
                infoTempo.textContent = d.toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' });
            }

            // Isi pilihan eksemplar sesuai buku yang dipilih, tanpa yang sudah ditambahkan
            function isiEksemplar() {
                const idBuku = selBuku.value;
                selEksemplar.innerHTML = '';

                const tersedia = data.filter(function (e) {
                    return String(e.buku_id) === idBuku && !dipilih.has(e.id);
                });

                if (!idBuku) {
                    selEksemplar.add(new Option('Pilih judul buku terlebih dahulu', ''));
                } else if (tersedia.length === 0) {
                    selEksemplar.add(new Option('Semua eksemplar buku ini sudah dipilih', ''));
                } else {
                    tersedia.forEach(function (e) {
                        selEksemplar.add(new Option(e.barcode + ' — ' + e.rak, e.id));
                    });
                }

                const kosong = !idBuku || tersedia.length === 0;
                selEksemplar.disabled = kosong;
                btnTambah.disabled = kosong;
            }

            function sel(teks, kelas) {
                const td = document.createElement('td');
                td.textContent = teks;
                if (kelas) td.className = kelas;
                return td;
            }

            function render() {
                tbody.innerHTML = '';
                hidden.innerHTML = '';
                dipilih.forEach(function (e) {
                    const tr = document.createElement('tr');
                    tr.appendChild(sel(e.judul));
                    const kode = sel(e.barcode, 'd-none d-sm-table-cell');
                    tr.appendChild(kode);
                    tr.appendChild(sel(e.rak, 'd-none d-md-table-cell'));

                    const aksi = document.createElement('td');
                    const btn = document.createElement('button');
                    btn.type = 'button';
                    btn.className = 'btn btn-sm btn-outline-danger';
                    btn.title = 'Hapus';
                    btn.innerHTML = '<i class="bi bi-x-lg"></i>';
                    btn.addEventListener('click', function () { dipilih.delete(e.id); render(); isiEksemplar(); });
                    aksi.appendChild(btn);
                    tr.appendChild(aksi);
                    tbody.appendChild(tr);

                    const h = document.createElement('input');
                    h.type = 'hidden';
                    h.name = 'eksemplar_id[]';
                    h.value = e.id;
                    hidden.appendChild(h);
                });
                if (dipilih.size === 0) {
                    const tr = document.createElement('tr');
                    const td = sel('Belum ada buku dipilih.', 'text-center text-muted py-3');
                    td.colSpan = 4;
                    tr.appendChild(td);
                    tbody.appendChild(tr);
                }
                jumlah.textContent = dipilih.size;
            }

            function tambah() {
                const id = parseInt(selEksemplar.value);
                const e = data.find(function (x) { return x.id === id; });
                if (!e) return;

                const sisa = sisaKuota();
                if (sisa !== null && dipilih.size >= sisa) {
                    alert('Melebihi sisa kuota pinjam anggota (' + sisa + ' buku).');
                    return;
                }
                dipilih.set(e.id, e);
                render();
                isiEksemplar();
            }

            btnTambah.addEventListener('click', tambah);
            selBuku.addEventListener('change', isiEksemplar);
            selAnggota.addEventListener('change', perbaruiKuota);
            lama.addEventListener('input', perbaruiTempo);

            awal.forEach(function (id) {
                const e = data.find(function (x) { return x.id === id; });
                if (e) dipilih.set(e.id, e);
            });

            perbaruiKuota();
            perbaruiTempo();
            render();
            isiEksemplar();
        })();
    </script>
@endpush