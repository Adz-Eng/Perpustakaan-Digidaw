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

                                <label for="cariEksemplar" class="form-label fw-medium">Cari barcode atau judul</label>
                                <div class="input-group mb-1">
                                    <input type="text" id="cariEksemplar" class="form-control" list="daftarEksemplar" autocomplete="off"
                                           placeholder="Ketik atau scan barcode, lalu pilih">
                                    <button type="button" class="btn btn-primary" id="btnTambah"><i class="bi bi-plus-lg me-1"></i>Tambah</button>
                                </div>
                                <datalist id="daftarEksemplar"></datalist>
                                <div class="form-text mb-3">Hanya eksemplar berstatus Tersedia dan berkondisi Bagus yang muncul.</div>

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

@push('scripts')
    <script>
        (function () {
            const data = @json($eksemplarTersedia);
            const awal = @json(array_map('intval', (array) old('eksemplar_id', [])));

            const input = document.getElementById('cariEksemplar');
            const daftar = document.getElementById('daftarEksemplar');
            const tbody = document.getElementById('itemDipilih');
            const hidden = document.getElementById('hiddenInputs');
            const jumlah = document.getElementById('jumlahDipilih');
            const selAnggota = document.getElementById('member_id');
            const infoKuota = document.getElementById('infoKuota');
            const lama = document.getElementById('lama_pinjam');
            const infoTempo = document.getElementById('infoJatuhTempo');
            const dipilih = new Map();

            const label = (e) => e.barcode + ' — ' + e.judul;
            data.forEach(function (e) {
                const o = document.createElement('option');
                o.value = label(e);
                daftar.appendChild(o);
            });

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

            function cari(teks) {
                teks = teks.trim().toLowerCase();
                if (!teks) return null;
                return data.find(function (e) { return label(e).toLowerCase() === teks; })
                    || data.find(function (e) { return e.barcode.toLowerCase() === teks; })
                    || null;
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
                    btn.addEventListener('click', function () { dipilih.delete(e.id); render(); });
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
                const e = cari(input.value);
                if (!e) { alert('Eksemplar tidak ditemukan. Pilih dari daftar saran.'); return; }
                if (dipilih.has(e.id)) { alert('Eksemplar ini sudah ditambahkan.'); return; }
                const sisa = sisaKuota();
                if (sisa !== null && dipilih.size >= sisa) {
                    alert('Melebihi sisa kuota pinjam anggota (' + sisa + ' buku).');
                    return;
                }
                dipilih.set(e.id, e);
                input.value = '';
                render();
                input.focus();
            }

            document.getElementById('btnTambah').addEventListener('click', tambah);
            input.addEventListener('keydown', function (ev) {
                if (ev.key === 'Enter') { ev.preventDefault(); tambah(); }
            });
            selAnggota.addEventListener('change', perbaruiKuota);
            lama.addEventListener('input', perbaruiTempo);

            awal.forEach(function (id) {
                const e = data.find(function (x) { return x.id === id; });
                if (e) dipilih.set(e.id, e);
            });

            perbaruiKuota();
            perbaruiTempo();
            render();
        })();
    </script>
@endpush