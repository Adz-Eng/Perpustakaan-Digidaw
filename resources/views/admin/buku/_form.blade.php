@php
    $isEdit = isset($buku);
    $penulisTerpilih = array_map('intval', (array) old('penulis_id', $penulisDipilih ?? []));
    $kategoriTerpilih = array_map('intval', (array) old('kategori', $kategoriDipilih ?? []));
    $wajib = '<span class="text-danger" title="Wajib diisi">*</span>';
@endphp

<form action="{{ $isEdit ? route('buku.update', $buku->id) : route('buku.store') }}" method="POST" enctype="multipart/form-data">
    @csrf
    @if ($isEdit) @method('PUT') @endif

    <p class="small text-muted mb-3">Kolom bertanda <span class="text-danger fw-bold">*</span> wajib diisi.</p>

    <div class="row g-3">
        <div class="col-12 col-md-6">
            <label for="judul" class="form-label fw-semibold">Judul {!! $wajib !!}</label>
            <input type="text" name="judul" id="judul" value="{{ old('judul', $isEdit ? $buku->judul : '') }}" maxlength="100" required
                   class="form-control @error('judul') is-invalid @enderror">
            @error('judul') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>

        <div class="col-12 col-md-6">
            <label for="isbn" class="form-label fw-semibold">ISBN {!! $wajib !!}</label>
            <input type="text" name="isbn" id="isbn" value="{{ old('isbn', $isEdit ? $buku->isbn : '') }}" maxlength="13" required
                   class="form-control @error('isbn') is-invalid @enderror">
            @error('isbn') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>

        <div class="col-12 col-md-6">
            <label for="penulis_id" class="form-label fw-semibold">Penulis {!! $wajib !!}</label>
            <select name="penulis_id[]" id="penulis_id" multiple required class="@error('penulis_id') is-invalid @enderror @error('penulis_id.*') is-invalid @enderror">
                @foreach ($daftarPenulis as $p)
                    <option value="{{ $p->id }}" @selected(in_array($p->id, $penulisTerpilih))>{{ $p->nama_penulis }}</option>
                @endforeach
            </select>
            @error('penulis_id') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
            @error('penulis_id.*') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
            <div class="form-text">
                Pilih satu atau lebih penulis dari daftar.
                @if ($daftarPenulis->isEmpty())
                    Belum ada penulis, <a href="{{ route('penulis.create') }}">tambah penulis dulu</a>.
                @endif
            </div>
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

        <div class="col-6 col-md-3">
            <label for="tahun_terbit" class="form-label fw-semibold">Tahun Terbit {!! $wajib !!}</label>
            <input type="number" name="tahun_terbit" id="tahun_terbit" value="{{ old('tahun_terbit', $isEdit ? $buku->tahun_terbit : '') }}" min="1900" max="{{ date('Y') }}" required
                   class="form-control @error('tahun_terbit') is-invalid @enderror">
            @error('tahun_terbit') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>

        <div class="col-6 col-md-3">
            <label for="jumlah_halaman" class="form-label fw-semibold">Halaman {!! $wajib !!}</label>
            <input type="number" name="jumlah_halaman" id="jumlah_halaman" value="{{ old('jumlah_halaman', $isEdit ? $buku->jumlah_halaman : '') }}" min="1" required
                   class="form-control @error('jumlah_halaman') is-invalid @enderror">
            @error('jumlah_halaman') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>

        <div class="col-6 col-md-3">
            <label for="bahasa" class="form-label fw-semibold">Bahasa</label>
            <input type="text" name="bahasa" id="bahasa" value="{{ old('bahasa', $isEdit ? $buku->bahasa : 'Indonesia') }}" maxlength="50"
                   class="form-control @error('bahasa') is-invalid @enderror">
            @error('bahasa') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>

        <div class="col-6 col-md-3">
            <label for="edisi" class="form-label fw-semibold">Edisi</label>
            <input type="text" name="edisi" id="edisi" value="{{ old('edisi', $isEdit ? $buku->edisi : '') }}" maxlength="100"
                   class="form-control @error('edisi') is-invalid @enderror">
            @error('edisi') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>

        @if ($isEdit)
            <div class="col-12 col-md-6">
                <label class="form-label fw-semibold">Stok</label>
                <div class="form-control bg-body-secondary">{{ $buku->stok_tersedia }} tersedia dari {{ $buku->total_stok }}</div>
                <div class="form-text">
                    Stok mengikuti jumlah eksemplar. <a href="{{ route('eksemplar.index', ['q' => $buku->isbn]) }}">Kelola eksemplar</a>
                </div>
            </div>
        @else
            <div class="col-6 col-md-3">
                <label for="total_stok" class="form-label fw-semibold">Jumlah Stok {!! $wajib !!}</label>
                <input type="number" name="total_stok" id="total_stok" value="{{ old('total_stok', 1) }}" min="1" max="500" required
                       class="form-control @error('total_stok') is-invalid @enderror">
                @error('total_stok') <div class="invalid-feedback">{{ $message }}</div> @enderror
                <div class="form-text">Satu eksemplar dibuat untuk tiap stok.</div>
            </div>

            <div class="col-6 col-md-3">
                <label for="rak_id" class="form-label fw-semibold">Rak {!! $wajib !!}</label>
                <select name="rak_id" id="rak_id" required class="form-select @error('rak_id') is-invalid @enderror">
                    <option value="">Pilih rak</option>
                    @foreach ($daftarRak as $r)
                        <option value="{{ $r->id }}" @selected(old('rak_id') == $r->id)>{{ $r->nama_rak }}</option>
                    @endforeach
                </select>
                @error('rak_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
        @endif

        <div class="col-12 col-md-6">
            <label for="harga" class="form-label fw-semibold">Harga (Rp) {!! $wajib !!}</label>
            <input type="number" name="harga" id="harga" value="{{ old('harga', $isEdit ? (int) ($buku->harga ?? 0) : 0) }}" min="0" step="1000" required
                   class="form-control @error('harga') is-invalid @enderror">
            @error('harga') <div class="invalid-feedback">{{ $message }}</div> @enderror
            <div class="form-text">Dipakai sebagai denda jika buku hilang.</div>
        </div>

        <div class="col-12">
            <label for="coverInput" class="form-label fw-semibold">Cover @unless ($isEdit) {!! $wajib !!} @endunless</label>
            <div class="d-flex flex-wrap align-items-start gap-3">
                <div class="rounded-3 overflow-hidden position-relative bg-body-secondary flex-shrink-0 d-flex align-items-center justify-content-center text-secondary"
                     style="width:84px;aspect-ratio:2/3">
                    <i class="bi bi-image"></i>
                    <img id="coverPreview" alt="Pratinjau cover" class="position-absolute top-0 start-0 w-100 h-100"
                         style="object-fit:cover;{{ $isEdit && $buku->cover_image ? '' : 'display:none' }}"
                         @if ($isEdit && $buku->cover_image) src="{{ route('buku.cover', $buku->id) }}?v={{ substr(md5($buku->cover_image), 0, 8) }}" @endif
                         onerror="this.style.display='none'">
                </div>
                <div class="flex-grow-1" style="min-width:220px">
                    <input type="file" name="cover_image" id="coverInput" accept="image/*" @unless ($isEdit) required @endunless
                           class="form-control @error('cover_image') is-invalid @enderror">
                    @error('cover_image') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    <div class="form-text">
                        JPG/PNG, maksimal 2 MB.
                        @if ($isEdit) Kosongkan jika tidak ingin mengganti cover. @endif
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12">
            <label class="form-label fw-semibold">Kategori</label>
            <div class="d-flex flex-wrap gap-3">
                @forelse ($daftarKategori as $k)
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="kategori[]" value="{{ $k->id }}"
                               id="kat{{ $k->id }}" @checked(in_array($k->id, $kategoriTerpilih))>
                        <label class="form-check-label" for="kat{{ $k->id }}">{{ $k->nama_kategori }}</label>
                    </div>
                @empty
                    <span class="text-muted small">Belum ada kategori.</span>
                @endforelse
            </div>
        </div>

        <div class="col-12">
            <label for="sinopsis" class="form-label fw-semibold">Sinopsis</label>
            <textarea name="sinopsis" id="sinopsis" rows="4" class="form-control @error('sinopsis') is-invalid @enderror">{{ old('sinopsis', $isEdit ? $buku->sinopsis : '') }}</textarea>
            @error('sinopsis') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>
    </div>

    <div class="d-flex flex-wrap justify-content-end gap-2 mt-4">
        <a href="{{ $isEdit ? route('buku.show', $buku->id) : route('buku.index') }}" class="btn btn-outline-secondary">Batal</a>
        <button type="submit" class="btn btn-primary fw-semibold">
            <i class="bi bi-save me-1"></i>{{ $isEdit ? 'Simpan Perubahan' : 'Simpan Buku' }}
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
            placeholder: 'Cari dan pilih penulis...',
            maxOptions: null,
            closeAfterSelect: false,
            hidePlaceholder: true
        });

        document.getElementById('coverInput').addEventListener('change', function () {
            const file = this.files[0];
            const img = document.getElementById('coverPreview');
            if (file) {
                img.src = URL.createObjectURL(file);
                img.style.display = '';
            }
        });
    </script>
@endpush