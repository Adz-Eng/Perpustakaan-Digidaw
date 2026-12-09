@php $isEdit = isset($rak); @endphp

<form method="POST" action="{{ $isEdit ? route('rak.update', $rak->id) : route('rak.store') }}">
    @csrf
    @if ($isEdit) @method('PUT') @endif

    <div class="mb-3">
        <label for="kode_rak" class="form-label fw-medium">Kode Rak <span class="text-danger">*</span></label>
        <input type="text" name="kode_rak" id="kode_rak" maxlength="100" required autofocus
               class="form-control @error('kode_rak') is-invalid @enderror"
               placeholder="Contoh: A-01"
               value="{{ old('kode_rak', $isEdit ? $rak->kode_rak : '') }}">
        @error('kode_rak') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="mb-3">
        <label for="nama_rak" class="form-label fw-medium">Nama Rak <span class="text-danger">*</span></label>
        <input type="text" name="nama_rak" id="nama_rak" maxlength="100" required
               class="form-control @error('nama_rak') is-invalid @enderror"
               placeholder="Contoh: Rak Fiksi 1"
               value="{{ old('nama_rak', $isEdit ? $rak->nama_rak : '') }}">
        @error('nama_rak') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="mb-3">
        <label for="deskripsi_lokasi" class="form-label fw-medium">Deskripsi Lokasi</label>
        <textarea name="deskripsi_lokasi" id="deskripsi_lokasi" rows="3" maxlength="1000"
                  class="form-control @error('deskripsi_lokasi') is-invalid @enderror"
                  placeholder="Contoh: Lantai 1, dekat pintu masuk">{{ old('deskripsi_lokasi', $isEdit ? $rak->deskripsi_lokasi : '') }}</textarea>
        @error('deskripsi_lokasi') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="d-flex gap-2 justify-content-end">
        <a href="{{ route('rak.index') }}" class="btn btn-outline-secondary">Batal</a>
        <button type="submit" class="btn btn-primary px-4"><i class="bi bi-check-lg me-1"></i>Simpan</button>
    </div>
</form>