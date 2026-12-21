@php
    $isEdit = isset($buku);
    $penulisTerpilih = array_map('intval', (array) old('penulis_id', $penulisDipilih ?? []));
    $kategoriTerpilih = array_map('intval', (array) old('kategori', $kategoriDipilih ?? []));
    $wajib = '<span class="text-danger" title="Wajib diisi">*</span>';

    // Penulis yang namanya sama diberi cuplikan biografi agar bisa dibedakan
    $namaGanda = collect($daftarPenulis)
        ->groupBy(fn ($p) => mb_strtolower($p->nama_penulis))
        ->filter(fn ($g) => $g->count() > 1)
        ->keys()
        ->all();

    $daftarBahasa = ['Indonesia', 'Inggris', 'Arab', 'Jawa', 'Sunda', 'Mandarin', 'Jepang', 'Korea', 'Jerman', 'Prancis', 'Belanda'];
    $bahasaSekarang = old('bahasa', $isEdit ? $buku->bahasa : 'Indonesia');
    if ($bahasaSekarang && ! in_array($bahasaSekarang, $daftarBahasa, true)) {
        $daftarBahasa[] = $bahasaSekarang; // pertahankan nilai lama yang tidak ada di daftar
    }

    $coverLama = $isEdit && $buku->cover_image
        ? route('buku.cover', $buku->id) . '?v=' . substr(md5($buku->cover_image), 0, 8)
        : '';
@endphp

<form action="{{ $isEdit ? route('buku.update', $buku->id) : route('buku.store') }}" method="POST" enctype="multipart/form-data">
    @csrf
    @if ($isEdit) @method('PUT') @endif

    <div class="row g-4">

        {{-- ================= Cover ================= --}}
        <div class="col-lg-4">
            <div class="card card-soft h-100">
                <div class="card-head"><i class="bi bi-image"></i>Cover Buku</div>
                <div class="card-body p-3 p-md-4 text-center">
                    <div class="position-relative mx-auto mb-3" style="max-width:260px">
                        <div class="rounded-3 overflow-hidden position-relative d-flex align-items-center justify-content-center bg-body-secondary text-secondary border"
                             style="aspect-ratio:2/3">
                            <div id="coverKosong" class="text-center" @if ($coverLama) style="display:none" @endif>
                                <i class="bi bi-image fs-1 d-block"></i>
                                <span class="small">Belum ada cover</span>
                            </div>
                            <img id="coverPreview" alt="Pratinjau cover" class="position-absolute top-0 start-0 w-100 h-100"
                                 style="object-fit:cover;{{ $coverLama ? '' : 'display:none' }}"
                                 @if ($coverLama) src="{{ $coverLama }}" @endif
                                 onerror="this.style.display='none';document.getElementById('coverKosong').style.display=''">
                        </div>
                        <button type="button" id="btnHapusCover" class="btn btn-danger btn-sm rounded-circle position-absolute top-0 end-0 m-2 shadow"
                                style="display:none;width:32px;height:32px;padding:0" title="Batalkan pilihan cover" aria-label="Batalkan pilihan cover">
                            <i class="bi bi-trash-fill"></i>
                        </button>
                    </div>

                    <input type="file" name="cover_image" id="coverInput" accept="image/png,image/jpeg" class="visually-hidden">

                    <button type="button" id="btnPilihCover" class="btn btn-outline-primary w-100">
                        <i class="bi bi-cloud-arrow-up-fill me-1"></i>Pilih Cover
                    </button>
                    <div class="small text-muted mt-2">Opsional. JPG, PNG, maksimal 2 MB</div>
                    @if ($isEdit)
                        <div class="small text-muted">Kosongkan jika tidak ingin mengganti cover.</div>
                    @endif
                    @error('cover_image') <div class="text-danger small mt-2">{{ $message }}</div> @enderror
                </div>
            </div>
        </div>

        {{-- ================= Informasi Buku ================= --}}
        <div class="col-lg-8">
            <div class="card card-soft h-100">
                <div class="card-head"><i class="bi bi-list-ul"></i>Informasi Buku</div>
                <div class="card-body p-3 p-md-4">
                    <p class="small text-muted mb-3">Kolom bertanda <span class="text-danger fw-bold">*</span> wajib diisi.</p>

                    <div class="row g-3">
                        <div class="col-12 col-md-6">
                            <label for="judul" class="form-label fw-semibold">Judul Buku {!! $wajib !!}</label>
                            <input type="text" name="judul" id="judul" value="{{ old('judul', $isEdit ? $buku->judul : '') }}" maxlength="100" required
                                   class="form-control @error('judul') is-invalid @enderror">
                            @error('judul') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        <div class="col-12 col-md-6">
                            <label for="penerbit_id" class="form-label fw-semibold">Penerbit {!! $wajib !!}</label>
                            <select name="penerbit_id" id="penerbit_id" required class="form-select @error('penerbit_id') is-invalid @enderror">
                                <option value="">Pilih penerbit</option>
                                @foreach ($daftarPenerbit as $p)
                                    <option value="{{ $p->id }}" @selected(old('penerbit_id', $isEdit ? $buku->penerbit_id : '') == $p->id)>{{ $p->nama_penerbit }}</option>
                                @endforeach
                            </select>
                            @error('penerbit_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        <div class="col-12 col-md-6">
                            <label for="penulis_id" class="form-label fw-semibold">Penulis {!! $wajib !!}</label>
                            <select name="penulis_id[]" id="penulis_id" multiple required>
                                @foreach ($daftarPenulis as $p)
                                    <option value="{{ $p->id }}" @selected(in_array($p->id, $penulisTerpilih))>{{ $p->nama_penulis }}@if (in_array(mb_strtolower($p->nama_penulis), $namaGanda)) — {{ \Illuminate\Support\Str::limit(($p->biografi ?? '') ?: 'tanpa biografi', 45) }}@endif</option>
                                @endforeach
                            </select>
                            @error('penulis_id') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                            @error('penulis_id.*') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                            @if ($daftarPenulis->isEmpty())
                                <div class="form-text">Belum ada penulis, <a href="{{ route('penulis.create') }}">tambah penulis dulu</a>.</div>
                            @endif
                        </div>

                        <div class="col-12 col-md-6">
                            <label for="kategori" class="form-label fw-semibold">Kategori {!! $wajib !!}</label>
                            <select name="kategori[]" id="kategori" multiple required>
                                @foreach ($daftarKategori as $k)
                                    <option value="{{ $k->id }}" @selected(in_array($k->id, $kategoriTerpilih))>{{ $k->nama_kategori }}</option>
                                @endforeach
                            </select>
                            @error('kategori') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                            @error('kategori.*') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                            @if ($daftarKategori->isEmpty())
                                <div class="form-text">Belum ada kategori, <a href="{{ route('kategori.create') }}">tambah kategori dulu</a>.</div>
                            @endif
                        </div>

                        <div class="col-12 col-md-6">
                            <label for="isbn" class="form-label fw-semibold">ISBN</label>
                            <input type="text" name="isbn" id="isbn" value="{{ old('isbn', $isEdit ? $buku->isbn : '') }}" maxlength="13" 
                                   class="form-control @error('isbn') is-invalid @enderror">
                            @error('isbn') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        <div class="col-12 col-md-6">
                            <label for="tahun_terbit" class="form-label fw-semibold">Tahun Terbit {!! $wajib !!}</label>
                            <input type="number" name="tahun_terbit" id="tahun_terbit" value="{{ old('tahun_terbit', $isEdit ? $buku->tahun_terbit : '') }}" min="1900" max="{{ date('Y') }}" required
                                   class="form-control @error('tahun_terbit') is-invalid @enderror">
                            @error('tahun_terbit') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        <div class="col-12 col-md-6">
                            <label for="jumlah_halaman" class="form-label fw-semibold">Jumlah Halaman {!! $wajib !!}</label>
                            <input type="number" name="jumlah_halaman" id="jumlah_halaman" value="{{ old('jumlah_halaman', $isEdit ? $buku->jumlah_halaman : '') }}" min="1" required
                                   class="form-control @error('jumlah_halaman') is-invalid @enderror">
                            @error('jumlah_halaman') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        <div class="col-12 col-md-6">
                            <label for="bahasa" class="form-label fw-semibold">Bahasa</label>
                            <select name="bahasa" id="bahasa" class="form-select @error('bahasa') is-invalid @enderror">
                                <option value="">Pilih bahasa</option>
                                @foreach ($daftarBahasa as $b)
                                    <option value="{{ $b }}" @selected($bahasaSekarang === $b)>{{ $b }}</option>
                                @endforeach
                            </select>
                            @error('bahasa') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        <div class="col-12 col-md-6">
                            <label for="edisi" class="form-label fw-semibold">Edisi</label>
                            <input type="text" name="edisi" id="edisi" value="{{ old('edisi', $isEdit ? $buku->edisi : '') }}" maxlength="100"
                                   class="form-control @error('edisi') is-invalid @enderror">
                            @error('edisi') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        <div class="col-12 col-md-6">
                            <label for="harga" class="form-label fw-semibold">Harga Buku (Rp) {!! $wajib !!}</label>
                            <input type="number" name="harga" id="harga" value="{{ old('harga', $isEdit ? (int) ($buku->harga ?? 0) : 0) }}" min="0" step="1000" required
                                   class="form-control @error('harga') is-invalid @enderror">
                            @error('harga') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            <div class="form-text">Dipakai sebagai denda jika buku hilang.</div>
                        </div>

                        <div class="col-12">
                            <label for="sinopsis" class="form-label fw-semibold">Sinopsis</label>
                            <textarea name="sinopsis" id="sinopsis" rows="4" class="form-control @error('sinopsis') is-invalid @enderror">{{ old('sinopsis', $isEdit ? $buku->sinopsis : '') }}</textarea>
                            @error('sinopsis') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="d-flex flex-wrap justify-content-end gap-2 mt-4">
        <a href="{{ $isEdit ? route('buku.show', $buku->id) : route('buku.index') }}" class="btn btn-outline-secondary px-4">
            <i class="bi bi-arrow-counterclockwise me-1"></i>Batal
        </a>
        <button type="submit" class="btn btn-primary fw-semibold px-4">
            <i class="bi bi-floppy-fill me-1"></i>{{ $isEdit ? 'Simpan Perubahan' : 'Simpan Buku' }}
        </button>
    </div>
</form>

@push('styles')
    <link href="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/css/tom-select.bootstrap5.min.css" rel="stylesheet">
@endpush

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/js/tom-select.complete.min.js"></script>
    <script>
        new TomSelect('#penulis_id', {
            plugins: ['remove_button'],
            placeholder: 'Cari penulis...',
            maxOptions: null,
            closeAfterSelect: false,
            hidePlaceholder: true
        });
        new TomSelect('#kategori', {
            plugins: ['remove_button'],
            placeholder: 'Cari kategori...',
            maxOptions: null,
            closeAfterSelect: false,
            hidePlaceholder: true
        });

        (function () {
            const input = document.getElementById('coverInput');
            const img = document.getElementById('coverPreview');
            const kosong = document.getElementById('coverKosong');
            const hapus = document.getElementById('btnHapusCover');
            const lama = @json($coverLama);

            function tampilkan(src) {
                if (src) {
                    img.src = src;
                    img.style.display = '';
                    kosong.style.display = 'none';
                } else {
                    img.removeAttribute('src');
                    img.style.display = 'none';
                    kosong.style.display = '';
                }
            }

            document.getElementById('btnPilihCover').addEventListener('click', function () { input.click(); });

            input.addEventListener('change', function () {
                const file = this.files[0];
                if (file) {
                    tampilkan(URL.createObjectURL(file));
                    hapus.style.display = '';
                }
            });

            hapus.addEventListener('click', function () {
                input.value = '';
                tampilkan(lama);
                hapus.style.display = 'none';
            });
        })();
    </script>
@endpush