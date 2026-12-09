@php $isEdit = isset($ebook); @endphp

<form method="POST" enctype="multipart/form-data"
      action="{{ $isEdit ? route('ebook.update', $ebook->id) : route('ebook.store') }}">
    @csrf
    @if ($isEdit) @method('PUT') @endif

    <div class="mb-3">
        <label for="buku_id" class="form-label fw-medium">Buku <span class="text-danger">*</span></label>
        <select name="buku_id" id="buku_id" required
                class="form-select @error('buku_id') is-invalid @enderror">
            <option value="">-- Pilih buku --</option>
            @foreach ($books as $b)
                <option value="{{ $b->id }}" @selected((string) old('buku_id', $isEdit ? $ebook->buku_id : request('buku_id')) === (string) $b->id)>
                    {{ $b->judul }} ({{ $b->isbn }})
                </option>
            @endforeach
        </select>
        @error('buku_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="mb-3">
        <label for="file" class="form-label fw-medium">
            File E-Book @if (! $isEdit)<span class="text-danger">*</span>@endif
        </label>
        <input type="file" name="file" id="file" accept=".pdf,.epub,.mobi"
               class="form-control @error('file') is-invalid @enderror" @if (! $isEdit) required @endif>
        @error('file') <div class="invalid-feedback">{{ $message }}</div> @enderror
        <div class="form-text">
            Format PDF, EPUB, atau MOBI. Maksimal 20 MB.
            @if ($isEdit)
                File saat ini: <strong>{{ $ebook->format_file }}</strong> ({{ number_format($ebook->ukuran, 2, ',', '.') }} MB).
                Kosongkan jika tidak ingin mengganti file.
            @endif
        </div>
    </div>

    <div class="d-flex gap-2 justify-content-end">
        <a href="{{ route('ebook.index') }}" class="btn btn-outline-secondary">Batal</a>
        <button type="submit" class="btn btn-primary px-4"><i class="bi bi-check-lg me-1"></i>Simpan</button>
    </div>
</form>