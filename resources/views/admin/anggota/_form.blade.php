@php
    $isEdit = isset($member);
    $u = $isEdit ? $member->user : null;
@endphp

<form method="POST" action="{{ $isEdit ? route('anggota.update', $member->id) : route('anggota.store') }}">
    @csrf
    @if ($isEdit) @method('PUT') @endif

    @if ($isEdit)
        <div class="mb-3">
            <label class="form-label fw-medium">No. Kartu Member</label>
            <div class="form-control bg-body-secondary">{{ $member->no_kartu_member }}</div>
        </div>
    @endif

    <h6 class="fw-bold text-primary mb-3">Akun</h6>
    <div class="row g-3 mb-4">
        <div class="col-12 col-md-6">
            <label for="nama" class="form-label fw-medium">Nama Lengkap <span class="text-danger">*</span></label>
            <input type="text" name="nama" id="nama" maxlength="255" required
                   class="form-control @error('nama') is-invalid @enderror" value="{{ old('nama', $u?->nama) }}">
            @error('nama') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>
        <div class="col-12 col-md-6">
            <label for="email" class="form-label fw-medium">Email <span class="text-danger">*</span></label>
            <input type="email" name="email" id="email" maxlength="255" required
                   class="form-control @error('email') is-invalid @enderror" value="{{ old('email', $u?->email) }}">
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
            <label for="password_confirmation" class="form-label fw-medium">Konfirmasi Password</label>
            <input type="password" name="password_confirmation" id="password_confirmation" autocomplete="new-password" class="form-control">
        </div>
        <div class="col-12 col-md-6">
            <label for="status" class="form-label fw-medium">Status Akun <span class="text-danger">*</span></label>
            <select name="status" id="status" required class="form-select @error('status') is-invalid @enderror">
                @foreach (['Aktif', 'Tidak Aktif'] as $s)
                    <option value="{{ $s }}" @selected(old('status', $u?->status ?? 'Aktif') === $s)>{{ $s }}</option>
                @endforeach
            </select>
            @error('status') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>
    </div>

    <h6 class="fw-bold text-primary mb-3">Data Anggota</h6>
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-4">
            <label for="jenis_kelamin" class="form-label fw-medium">Jenis Kelamin <span class="text-danger">*</span></label>
            <select name="jenis_kelamin" id="jenis_kelamin" required class="form-select @error('jenis_kelamin') is-invalid @enderror">
                <option value="">Pilih</option>
                <option value="L" @selected(old('jenis_kelamin', $isEdit ? $member->jenis_kelamin : '') === 'L')>Laki-laki</option>
                <option value="P" @selected(old('jenis_kelamin', $isEdit ? $member->jenis_kelamin : '') === 'P')>Perempuan</option>
            </select>
            @error('jenis_kelamin') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>
        <div class="col-6 col-md-4">
            <label for="limit_pinjam" class="form-label fw-medium">Batas Pinjam <span class="text-danger">*</span></label>
            <input type="number" name="limit_pinjam" id="limit_pinjam" min="1" max="20" required
                   class="form-control @error('limit_pinjam') is-invalid @enderror"
                   value="{{ old('limit_pinjam', $isEdit ? $member->limit_pinjam : 3) }}">
            @error('limit_pinjam') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>
        <div class="col-12 col-md-4">
            <label for="no_telepon" class="form-label fw-medium">No. Telepon</label>
            <input type="text" name="no_telepon" id="no_telepon" maxlength="15" inputmode="tel"
                   class="form-control @error('no_telepon') is-invalid @enderror"
                   value="{{ old('no_telepon', $isEdit ? $member->no_telepon : '') }}">
            @error('no_telepon') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>
        <div class="col-12">
            <label for="alamat" class="form-label fw-medium">Alamat <span class="text-danger">*</span></label>
            <textarea name="alamat" id="alamat" rows="3" maxlength="1000" required
                      class="form-control @error('alamat') is-invalid @enderror">{{ old('alamat', $isEdit ? $member->alamat : '') }}</textarea>
            @error('alamat') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>
    </div>

    <div class="d-flex flex-wrap gap-2 justify-content-end">
        <a href="{{ route('anggota.index') }}" class="btn btn-outline-secondary">Batal</a>
        <button type="submit" class="btn btn-primary px-4"><i class="bi bi-check-lg me-1"></i>Simpan</button>
    </div>
</form>