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
                                </div>

                                <div class="mb-3">
                                    <label for="lama_pinjam" class="form-label fw-medium">Lama Pinjam (hari) <span class="text-danger">*</span></label>
                                    <input type="number" name="lama_pinjam" id="lama_pinjam" min="1" max="{{ $lamaMaks }}" required
                                           class="form-control @error('lama_pinjam') is-invalid @enderror"
                                           value="{{ old('lama_pinjam', $lamaBawaan) }}">
                                    <div class="text-danger small mt-1" id="peringatanLama" style="display:none">Lama pinjam maksimal {{ $lamaMaks }} hari.</div>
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

                                <div class="border rounded-3 p-2 px-3 mb-3 bg-light" id="kotakKuota">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <span class="fw-medium"><i class="bi bi-bookmark-check me-1 text-primary"></i>Batas pinjam</span>
                                        <span class="badge text-bg-secondary fs-6" id="angkaKuota">-</span>
                                    </div>
                                    <div class="progress mt-2" style="height:6px"><div class="progress-bar" id="barKuota" style="width:0"></div></div>
                                    <div class="small text-muted mt-1" id="ketKuota">Pilih anggota untuk melihat batas pinjam.</div>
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
                                    <div class="alert alert-warning small py-2 mt-2 mb-0" id="infoBuku" style="display:none"></div>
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
            const daftarBuku = @json($daftarBuku);
            const awal = @json(array_map('intval', (array) old('eksemplar_id', [])));
            const urlTambahEksemplar = @json(route('buku.eksemplar.create', '__ID__'));

            const form = document.getElementById('formPinjam');
            const selBuku = document.getElementById('pilihBuku');
            const selEksemplar = document.getElementById('pilihEksemplar');
            const btnTambah = document.getElementById('btnTambah');
            const infoBuku = document.getElementById('infoBuku');
            const tbody = document.getElementById('itemDipilih');
            const hidden = document.getElementById('hiddenInputs');
            const jumlah = document.getElementById('jumlahDipilih');
            const selAnggota = document.getElementById('member_id');
            const angkaKuota = document.getElementById('angkaKuota');
            const barKuota = document.getElementById('barKuota');
            const ketKuota = document.getElementById('ketKuota');
            const lama = document.getElementById('lama_pinjam');
            const infoTempo = document.getElementById('infoJatuhTempo');
            const peringatanLama = document.getElementById('peringatanLama');
            const dipilih = new Map();
            let pewaktuLama = null;

            function peringatan(judul, teks) {
                if (window.Swal) Swal.fire({ icon: 'warning', title: judul, text: teks });
                else alert(judul + '\n' + teks);
            }

            // Semua judul tampil; yang tidak bisa dipinjam diberi keterangan
            daftarBuku.forEach(function (b) {
                const adaTersedia = data.some(function (e) { return Number(e.buku_id) === Number(b.id); });
                let label = b.judul;
                if (!Number(b.total_stok)) label += ' (belum ada eksemplar)';
                else if (!adaTersedia) label += ' (tidak tersedia)';
                selBuku.add(new Option(label, b.id));
            });

            if (window.TomSelect) {
                new TomSelect(selBuku, { maxOptions: null, allowEmptyOption: false });
            }

            function anggotaDipilih() {
                const opt = selAnggota.options[selAnggota.selectedIndex];
                if (!opt || !opt.value) return null;
                return { limit: parseInt(opt.dataset.limit), aktif: parseInt(opt.dataset.aktif) };
            }

            function sisaKuota() {
                const a = anggotaDipilih();
                return a === null ? null : Math.max(0, a.limit - a.aktif);
            }

            // Contoh: belum pinjam sama sekali dengan batas 3 => 0/3
            function perbaruiKuota() {
                const a = anggotaDipilih();
                if (a === null) {
                    angkaKuota.textContent = '-';
                    angkaKuota.className = 'badge text-bg-secondary fs-6';
                    barKuota.style.width = '0';
                    ketKuota.textContent = 'Pilih anggota untuk melihat batas pinjam.';
                    return;
                }
                const terpakai = a.aktif + dipilih.size;
                const penuh = terpakai >= a.limit;
                angkaKuota.textContent = terpakai + '/' + a.limit;
                angkaKuota.className = 'badge fs-6 ' + (penuh ? 'text-bg-danger' : 'text-bg-primary');
                barKuota.style.width = Math.min(100, a.limit ? (terpakai / a.limit) * 100 : 100) + '%';
                barKuota.className = 'progress-bar ' + (penuh ? 'bg-danger' : '');
                ketKuota.textContent = 'Sedang dipinjam ' + a.aktif + ' buku, dipilih sekarang ' + dipilih.size + ' buku.';
            }

            function perbaruiTempo() {
                const n = parseInt(lama.value);
                if (!n || n < 1) { infoTempo.textContent = '-'; return; }
                const d = new Date();
                d.setDate(d.getDate() + n);
                infoTempo.textContent = d.toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' });
            }

            // Ketikan dibatasi 1 sampai batas maksimal dari Pengaturan
            function batasiLama() {
                const maks = parseInt(lama.max);
                if (lama.value !== '') {
                    const n = parseInt(lama.value);
                    if (n > maks) {
                        lama.value = maks;
                        peringatanLama.style.display = '';
                        clearTimeout(pewaktuLama);
                        pewaktuLama = setTimeout(function () { peringatanLama.style.display = 'none'; }, 3000);
                    } else if (n < 1) {
                        lama.value = 1;
                    }
                }
                perbaruiTempo();
            }

            function isiEksemplar() {
                const idBuku = selBuku.value;
                selEksemplar.innerHTML = '';
                infoBuku.style.display = 'none';
                infoBuku.textContent = '';

                const buku = daftarBuku.find(function (b) { return String(b.id) === idBuku; });
                const semua = data.filter(function (e) { return String(e.buku_id) === idBuku; });
                const tersedia = semua.filter(function (e) { return !dipilih.has(e.id); });

                if (!idBuku) {
                    selEksemplar.add(new Option('Pilih judul buku terlebih dahulu', ''));
                } else if (buku && !Number(buku.total_stok)) {
                    selEksemplar.add(new Option('Belum ada eksemplar', ''));
                    infoBuku.textContent = 'Buku ini belum memiliki eksemplar, jadi belum bisa dipinjam. ';
                    const tautan = document.createElement('a');
                    tautan.href = urlTambahEksemplar.replace('__ID__', idBuku);
                    tautan.className = 'alert-link';
                    tautan.textContent = 'Tambah eksemplar';
                    infoBuku.appendChild(tautan);
                    infoBuku.style.display = '';
                } else if (semua.length === 0) {
                    selEksemplar.add(new Option('Tidak ada eksemplar yang tersedia', ''));
                    infoBuku.textContent = 'Semua eksemplar buku ini sedang dipinjam, rusak, atau dalam perawatan.';
                    infoBuku.style.display = '';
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
                    tr.appendChild(sel(e.barcode, 'd-none d-sm-table-cell'));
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
                perbaruiKuota();
            }

            function tambah() {
                const id = parseInt(selEksemplar.value);
                const e = data.find(function (x) { return x.id === id; });
                if (!e) return;

                const a = anggotaDipilih();
                if (a === null) {
                    peringatan('Pilih anggota dulu', 'Anggota harus dipilih sebelum menambahkan buku.');
                    return;
                }
                if (dipilih.size >= sisaKuota()) {
                    peringatan('Batas peminjaman sudah cukup',
                        'Anggota ini sudah mencapai batas pinjam ' + a.limit + ' buku (' + (a.aktif + dipilih.size) + '/' + a.limit + ').');
                    return;
                }
                dipilih.set(e.id, e);
                render();
                isiEksemplar();
            }

            btnTambah.addEventListener('click', tambah);
            selBuku.addEventListener('change', isiEksemplar);
            selAnggota.addEventListener('change', function () {
                perbaruiKuota();
                const sisa = sisaKuota();
                if (sisa !== null && dipilih.size > sisa) {
                    peringatan('Batas peminjaman terlampaui',
                        'Anggota ini hanya bisa meminjam ' + sisa + ' buku lagi. Kurangi buku yang dipilih.');
                }
            });
            lama.addEventListener('keydown', function (ev) {
                if (['e', 'E', '+', '-', '.', ','].includes(ev.key)) ev.preventDefault();
            });
            lama.addEventListener('input', batasiLama);

            form.addEventListener('submit', function (ev) {
                if (dipilih.size === 0) {
                    ev.preventDefault();
                    peringatan('Form belum diisi', 'Pilih minimal satu eksemplar buku yang dipinjam.');
                } else if (dipilih.size > sisaKuota()) {
                    ev.preventDefault();
                    peringatan('Batas peminjaman sudah cukup', 'Jumlah buku yang dipilih melebihi batas pinjam anggota.');
                }
            });

            awal.forEach(function (id) {
                const e = data.find(function (x) { return x.id === id; });
                if (e) dipilih.set(e.id, e);
            });

            batasiLama();
            render();
            isiEksemplar();
        })();
    </script>
@endpush