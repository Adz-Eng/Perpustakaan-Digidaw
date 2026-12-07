@php $isEdit = isset($publisher); @endphp

<form method="POST" action="{{ $isEdit ? route('penerbit.update', $publisher->id) : route('penerbit.store') }}">
    @csrf
    @if ($isEdit) @method('PUT') @endif

    <div class="mb-3">
        <label for="nama_penerbit" class="form-label fw-medium">Nama Penerbit <span class="text-danger">*</span></label>
        <input type="text" name="nama_penerbit" id="nama_penerbit" maxlength="100" required autofocus
               class="form-control @error('nama_penerbit') is-invalid @enderror"
               value="{{ old('nama_penerbit', $isEdit ? $publisher->nama_penerbit : '') }}">
        @error('nama_penerbit') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="mb-3">
        <label for="alamat" class="form-label fw-medium">Alamat <span class="text-danger">*</span></label>
        <textarea name="alamat" id="alamat" rows="3" maxlength="1000" required
                  class="form-control @error('alamat') is-invalid @enderror">{{ old('alamat', $isEdit ? $publisher->alamat : '') }}</textarea>
        @error('alamat') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="d-flex gap-2 justify-content-end">
        <a href="{{ route('penerbit.index') }}" class="btn btn-outline-secondary">Batal</a>
        <button type="submit" class="btn btn-primary px-4"><i class="bi bi-check-lg me-1"></i>Simpan</button>
    </div>
</form>