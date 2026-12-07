@php $isEdit = isset($category); @endphp

<form method="POST" action="{{ $isEdit ? route('kategori.update', $category->id) : route('kategori.store') }}">
    @csrf
    @if ($isEdit) @method('PUT') @endif

    <div class="mb-3">
        <label for="nama_kategori" class="form-label fw-medium">Nama Kategori <span class="text-danger">*</span></label>
        <input type="text" name="nama_kategori" id="nama_kategori" maxlength="100" required autofocus
               class="form-control @error('nama_kategori') is-invalid @enderror"
               value="{{ old('nama_kategori', $isEdit ? $category->nama_kategori : '') }}">
        @error('nama_kategori') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="d-flex gap-2 justify-content-end">
        <a href="{{ route('kategori.index') }}" class="btn btn-outline-secondary">Batal</a>
        <button type="submit" class="btn btn-primary px-4"><i class="bi bi-check-lg me-1"></i>Simpan</button>
    </div>
</form>