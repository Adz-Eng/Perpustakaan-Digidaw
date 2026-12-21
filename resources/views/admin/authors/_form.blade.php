@php
    $isEdit = isset($author);
@endphp

<form method="POST"
      action="{{ $isEdit ? route('penulis.update', $author->id) : route('penulis.store') }}"
      novalidate>
    @csrf
    @if ($isEdit)
        @method('PUT')
    @endif

    <div class="mb-4">
        <label for="nama_penulis" class="form-label fw-semibold">
            Nama Penulis <span class="text-danger">*</span>
        </label>
        <input type="text"
               name="nama_penulis"
               id="nama_penulis"
               maxlength="100"
               autofocus
               autocomplete="off"
               placeholder="Masukkan nama penulis"
               class="form-control form-control-lg fs-6 @error('nama_penulis') is-invalid @enderror"
               value="{{ old('nama_penulis', $isEdit ? $author->nama_penulis : '') }}">
        @error('nama_penulis')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="mb-4">
        <label for="biografi" class="form-label fw-semibold">Biografi Singkat</label>
        <textarea name="biografi"
                  id="biografi"
                  rows="4"
                  maxlength="2000"
                  placeholder="Contoh: Novelis kelahiran Bandar Lampung, aktif menulis sejak 2005."
                  class="form-control @error('biografi') is-invalid @enderror">{{ old('biografi', $isEdit ? $author->biografi : '') }}</textarea>
        @error('biografi')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
        <div class="form-text">
            Dipakai untuk membedakan penulis yang bernama sama. Nama yang sama tetap bisa disimpan selama biografinya berbeda.
        </div>
    </div>

    <div class="d-flex justify-content-end gap-2 pt-3 border-top">
        <a href="{{ route('penulis.index') }}" class="btn btn-outline-secondary px-4">
            Batal
        </a>
        <button type="submit" class="btn btn-primary px-4">
            <i class="bi bi-check2 me-1"></i>{{ $isEdit ? 'Simpan Perubahan' : 'Simpan' }}
        </button>
    </div>
</form>