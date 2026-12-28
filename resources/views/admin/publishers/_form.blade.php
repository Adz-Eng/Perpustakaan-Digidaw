@php
    $isEdit = isset($publisher);
@endphp

<form method="POST"
      action="{{ $isEdit ? route('penerbit.update', $publisher->id) : route('penerbit.store') }}">
    @csrf
    @if ($isEdit)
        @method('PUT')
    @endif

    <div class="mb-3">
        <label for="nama_penerbit" class="form-label fw-semibold">
            Nama Penerbit <span class="text-danger">*</span>
        </label>
        <input type="text"
               name="nama_penerbit" required
               id="nama_penerbit"
               maxlength="100"
               autofocus
               autocomplete="off"
               placeholder="Masukkan nama penerbit"
               class="form-control @error('nama_penerbit') is-invalid @enderror"
               value="{{ old('nama_penerbit', $isEdit ? $publisher->nama_penerbit : '') }}">
        @error('nama_penerbit')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="mb-4">
        <label for="alamat" class="form-label fw-semibold">
            Alamat <span class="text-danger">*</span>
        </label>
        <textarea name="alamat" required
                  id="alamat"
                  rows="3"
                  maxlength="1000"
                  placeholder="Masukkan alamat lengkap penerbit"
                  class="form-control @error('alamat') is-invalid @enderror">{{ old('alamat', $isEdit ? $publisher->alamat : '') }}</textarea>
        @error('alamat')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="d-flex justify-content-end gap-2 pt-3 border-top">
        <a href="{{ route('penerbit.index') }}" class="btn btn-outline-secondary px-4">
            Batal
        </a>
        <button type="submit" class="btn btn-primary px-4">
            <i class="bi bi-check2 me-1"></i>{{ $isEdit ? 'Simpan Perubahan' : 'Simpan' }}
        </button>
    </div>
</form>