@php $isEdit = isset($petugas); @endphp

<form method="POST" action="{{ $isEdit ? route('petugas.update', $petugas->id) : route('petugas.store') }}">
    @csrf
    @if ($isEdit) @method('PUT') @endif

    <div class="row g-3 mb-4">
        <div class="col-12 col-md-6">
            <label for="nama" class="form-label fw-medium">Nama Lengkap <span class="text-danger">*</span></label>
            <input type="text" name="nama" id="nama" maxlength="255" required autofocus
                   class="form-control @error('nama') is-invalid @enderror" value="{{ old('nama', $isEdit ? $petugas->nama : '') }}">
            @error('nama') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>
        <div class="col-12 col-md-6">
            <label for="email" class="form-label fw-medium">Email <span class="text-danger">*</span></label>
            <input type="email" name="email" id="email" maxlength="255" required
                   class="form-control @error('email') is-invalid @enderror" value="{{ old('email', $isEdit ? $petugas->email : '') }}">
            @error('email') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>
        <div class="col-12 col-md-6">
            <label for="password" class="form-label fw-medium">Password @unless ($isEdit)<span class="text-danger">*</span>@endunless</label>
            <input type="password" name="password" id="password" minlength="8" autocomplete="new-password"
                   @unless ($isEdit) required @endunless
                   class="form-control @error('password') is-invalid @enderror">
            @error('password') <div class="invalid-feedback">{{ $message }}</div> @enderror
            @if ($isEdit) <div class="form-text">Kosongkan jika tidak ingin mengganti password.</div> @endif
        </div>
        <div class="col-12 col-md-6">
            <label for="password_confirmation" class="form-label fw-medium">Konfirmasi Password <span class="text-danger" id="bintangKonfirmasi" @if ($isEdit) style="display:none" @endif>*</span></label>
            <input type="password" name="password_confirmation" id="password_confirmation" autocomplete="new-password"
                   @unless ($isEdit) required @endunless
                   class="form-control @error('password_confirmation') is-invalid @enderror">
            @error('password_confirmation') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>
        <div class="col-12 col-md-6">
            <label for="status" class="form-label fw-medium">Status Akun <span class="text-danger">*</span></label>
            <select name="status" id="status" required class="form-select @error('status') is-invalid @enderror">
                @foreach (['Aktif', 'Tidak Aktif'] as $s)
                    <option value="{{ $s }}" @selected(old('status', $isEdit ? $petugas->status : 'Aktif') === $s)>{{ $s }}</option>
                @endforeach
            </select>
            @error('status') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>
    </div>

    <div class="d-flex flex-wrap gap-2 justify-content-end">
        <a href="{{ route('petugas.index') }}" class="btn btn-outline-secondary">Batal</a>
        <button type="submit" class="btn btn-primary px-4"><i class="bi bi-check-lg me-1"></i>Simpan</button>
    </div>
</form>

@push('scripts')
    <script>
        (function () {
            const sandi = document.getElementById('password');
            const konfirmasi = document.getElementById('password_confirmation');
            const bintang = document.getElementById('bintangKonfirmasi');

            // Konfirmasi wajib diisi begitu password diisi
            function cek() {
                const wajib = sandi.value !== '';
                konfirmasi.required = wajib;
                bintang.style.display = wajib ? '' : 'none';
            }

            sandi.addEventListener('input', cek);
            cek();
        })();
    </script>
@endpush