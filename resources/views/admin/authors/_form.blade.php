@php $isEdit = isset($author); @endphp

<form method="POST" action="{{ $isEdit ? route('penulis.update', $author->id) : route('penulis.store') }}">
    @csrf
    @if ($isEdit) @method('PUT') @endif

    <div class="mb-3">
        <label for="nama_penulis" class="form-label fw-medium">Nama Penulis <span class="text-danger">*</span></label>
        <input type="text" name="nama_penulis" id="nama_penulis" maxlength="100" required autofocus
               class="form-control @error('nama_penulis') is-invalid @enderror"
               value="{{ old('nama_penulis', $isEdit ? $author->nama_penulis : '') }}">
        @error('nama_penulis') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="d-flex gap-2 justify-content-end">
        <a href="{{ route('penulis.index') }}" class="btn btn-outline-secondary">Batal</a>
        <button type="submit" class="btn btn-primary px-4"><i class="bi bi-check-lg me-1"></i>Simpan</button>
    </div>
</form>