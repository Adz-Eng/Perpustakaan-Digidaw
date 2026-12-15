@php
    $isEdit = isset($category);
@endphp

<form method="POST"
      action="{{ $isEdit ? route('kategori.update', $category->id) : route('kategori.store') }}"
      novalidate>
    @csrf
    @if ($isEdit)
        @method('PUT')
    @endif

    <div class="mb-4">
        <label for="nama_kategori" class="form-label fw-semibold">
            Nama Kategori <span class="text-danger">*</span>
        </label>
        <input type="text"
               name="nama_kategori"
               id="nama_kategori"
               maxlength="100"
               autofocus
               autocomplete="off"
               placeholder="Masukkan nama kategori"
               class="form-control form-control-lg fs-6 @error('nama_kategori') is-invalid @enderror"
               value="{{ old('nama_kategori', $isEdit ? $category->nama_kategori : '') }}">
        @error('nama_kategori')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="d-flex justify-content-end gap-2 pt-3 border-top">
        <a href="{{ route('kategori.index') }}" class="btn btn-outline-secondary px-4">
            Batal
        </a>
        <button type="submit" class="btn btn-primary px-4">
            <i class="bi bi-check2 me-1"></i>{{ $isEdit ? 'Simpan Perubahan' : 'Simpan' }}
        </button>
    </div>
</form>