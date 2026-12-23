@php
    $isEdit = isset($ebook);
    $sumber = old('sumber', $isEdit ? ($ebook->sumber ?? 'file') : 'file');
    $batas = \App\Models\Ebook::BATAS_UPLOAD_MB;
    $wajib = '<span class="text-danger" title="Wajib diisi">*</span>';
@endphp

<form method="POST" enctype="multipart/form-data"
      action="{{ $isEdit ? route('ebook.update', $ebook->id) : route('ebook.store') }}" novalidate>
    @csrf
    @if ($isEdit) @method('PUT') @endif

    <p class="small text-muted mb-3">Kolom bertanda <span class="text-danger fw-bold">*</span> wajib diisi.</p>

    {{-- Pilih buku --}}
    <div class="mb-3">
        <label for="buku_id" class="form-label fw-medium">Buku {!! $wajib !!}</label>
        <select name="buku_id" id="buku_id" required class="form-select @error('buku_id') is-invalid @enderror">
            <option value="">-- Pilih buku --</option>
            @foreach ($books as $b)
                <option value="{{ $b->id }}" @selected((string) old('buku_id', $isEdit ? $ebook->buku_id : request('buku_id')) === (string) $b->id)>
                    {{ $b->judul }}@if ($b->isbn) ({{ $b->isbn }})@endif
                </option>
            @endforeach
        </select>
        @error('buku_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    {{-- Pilihan jenis input: kiri = file, kanan = link --}}
    <div class="mb-3">
        <label class="form-label fw-medium">Jenis Input {!! $wajib !!}</label>
        <div class="row g-2">
            <div class="col-6">
                <input type="radio" class="btn-check" name="sumber" id="sumberFile" value="file" autocomplete="off" @checked($sumber === 'file')>
                <label class="btn btn-outline-primary w-100 text-start p-3 h-100" for="sumberFile">
                    <i class="bi bi-cloud-arrow-up-fill fs-4 d-block mb-1"></i>
                    <span class="fw-semibold d-block">Upload File</span>
                    <span class="small opacity-75">Ukuran {{ $batas }} MB atau kurang</span>
                </label>
            </div>
            <div class="col-6">
                <input type="radio" class="btn-check" name="sumber" id="sumberLink" value="link" autocomplete="off" @checked($sumber === 'link')>
                <label class="btn btn-outline-primary w-100 text-start p-3 h-100" for="sumberLink">
                    <i class="bi bi-link-45deg fs-4 d-block mb-1"></i>
                    <span class="fw-semibold d-block">Link</span>
                    <span class="small opacity-75">Ukuran lebih dari {{ $batas }} MB</span>
                </label>
            </div>
        </div>
        @error('sumber') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
    </div>

    {{-- Panel: upload file --}}
    <div id="panelFile" class="mb-4">
        <label for="file" class="form-label fw-medium">
            File E-Book @if (! $isEdit || ($ebook->sumber ?? 'file') === 'link') {!! $wajib !!} @endif
        </label>
        <input type="file" name="file" id="file" accept=".pdf,.epub,.mobi"
               class="form-control @error('file') is-invalid @enderror">
        @error('file') <div class="invalid-feedback">{{ $message }}</div> @enderror
        <div class="form-text">
            Format PDF, EPUB, atau MOBI. Maksimal {{ $batas }} MB.
            @if ($isEdit && ($ebook->sumber ?? 'file') === 'file')
                File saat ini: <strong>{{ $ebook->format_file }}</strong> ({{ number_format($ebook->ukuran, 2, ',', '.') }} MB).
                Kosongkan jika tidak ingin mengganti file.
            @endif
        </div>
    </div>

    {{-- Panel: link --}}
    <div id="panelLink" class="mb-4">
        <div class="mb-3">
            <label for="link_url" class="form-label fw-medium">Link E-Book {!! $wajib !!}</label>
            <input type="url" name="link_url" id="link_url" maxlength="2000" placeholder="https://drive.google.com/..."
                   class="form-control @error('link_url') is-invalid @enderror"
                   value="{{ old('link_url', $isEdit ? $ebook->link_url : '') }}">
            @error('link_url') <div class="invalid-feedback">{{ $message }}</div> @enderror
            <div class="form-text">Pastikan tautan dapat diakses oleh anggota (misalnya Google Drive dengan akses "siapa saja yang memiliki link").</div>
        </div>

        <div class="row g-3">
            <div class="col-12 col-sm-6">
                <label for="format_link" class="form-label fw-medium">Format File {!! $wajib !!}</label>
                <select name="format_link" id="format_link" class="form-select @error('format_link') is-invalid @enderror">
                    <option value="">-- Pilih format --</option>
                    @foreach (['PDF', 'EPUB', 'MOBI'] as $f)
                        <option value="{{ $f }}" @selected(old('format_link', $isEdit && ($ebook->sumber ?? 'file') === 'link' ? $ebook->format_file : '') === $f)>{{ $f }}</option>
                    @endforeach
                </select>
                @error('format_link') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <div class="col-12 col-sm-6">
                <label for="ukuran_link" class="form-label fw-medium">Ukuran File (MB) {!! $wajib !!}</label>
                <input type="number" name="ukuran_link" id="ukuran_link" min="{{ $batas + 0.01 }}" step="0.01"
                       class="form-control @error('ukuran_link') is-invalid @enderror"
                       value="{{ old('ukuran_link', $isEdit && ($ebook->sumber ?? 'file') === 'link' ? $ebook->ukuran : '') }}">
                @error('ukuran_link') <div class="invalid-feedback">{{ $message }}</div> @enderror
                <div class="form-text">Lebih dari {{ $batas }} MB.</div>
            </div>
        </div>
    </div>

    <div class="d-flex gap-2 justify-content-end">
        <a href="{{ route('ebook.index') }}" class="btn btn-outline-secondary">Batal</a>
        <button type="submit" class="btn btn-primary px-4"><i class="bi bi-check-lg me-1"></i>Simpan</button>
    </div>
</form>

@push('scripts')
    <script>
        (function () {
            const radios = document.querySelectorAll('input[name="sumber"]');
            const panelFile = document.getElementById('panelFile');
            const panelLink = document.getElementById('panelLink');
            const wajibLink = ['link_url', 'format_link', 'ukuran_link'].map(function (id) { return document.getElementById(id); });
            const inputFile = document.getElementById('file');
            const adaFileTersimpan = @json($isEdit && ($ebook->sumber ?? 'file') === 'file');

            function ubah() {
                const link = document.getElementById('sumberLink').checked;

                panelFile.style.display = link ? 'none' : '';
                panelLink.style.display = link ? '' : 'none';

                // Kolom pada panel yang tersembunyi dinonaktifkan agar tidak ikut terkirim atau divalidasi
                inputFile.disabled = link;
                inputFile.required = !link && !adaFileTersimpan;
                wajibLink.forEach(function (el) { el.disabled = !link; el.required = link; });
            }

            radios.forEach(function (r) { r.addEventListener('change', ubah); });
            ubah();
        })();
    </script>
@endpush