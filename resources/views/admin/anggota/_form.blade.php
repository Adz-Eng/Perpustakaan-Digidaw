@php
    $isEdit = isset($member);
    $u = $isEdit ? $member->user : null;
    $wajib = '<span class="text-danger" title="Wajib diisi">*</span>';
@endphp

<form method="POST" action="{{ $isEdit ? route('anggota.update', $member->id) : route('anggota.store') }}">
    @csrf
    @if ($isEdit) @method('PUT') @endif

    <p class="small text-muted mb-3">Kolom bertanda <span class="text-danger fw-bold">*</span> wajib diisi.</p>

    <div class="row g-4">

        {{-- ============ Kartu kiri: Akun ============ --}}
        <div class="col-lg-6">
            <div class="card card-soft h-100">
                <div class="card-head"><i class="bi bi-person-lock"></i>Akun</div>
                <div class="card-body p-3 p-md-4">
                    <div class="row g-3">
                        <div class="col-12">
                            <label for="nama" class="form-label fw-medium">Nama Lengkap {!! $wajib !!}</label>
                            <input type="text" name="nama" id="nama" maxlength="255" required
                                   class="form-control @error('nama') is-invalid @enderror" value="{{ old('nama', $u?->nama) }}">
                            @error('nama') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        <div class="col-12">
                            <label for="email" class="form-label fw-medium">Email {!! $wajib !!}</label>
                            <input type="email" name="email" id="email" maxlength="255" required
                                   class="form-control @error('email') is-invalid @enderror" value="{{ old('email', $u?->email) }}">
                            @error('email') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        <div class="col-12 col-md-6">
                            <label for="password" class="form-label fw-medium">Password @unless ($isEdit){!! $wajib !!}@endunless</label>
                            <input type="password" name="password" id="password" minlength="8" autocomplete="new-password"
                                   @unless ($isEdit) required @endunless
                                   class="form-control @error('password') is-invalid @enderror">
                            @error('password') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            @if ($isEdit) <div class="form-text">Kosongkan jika tidak diganti.</div> @endif
                        </div>

                        <div class="col-12 col-md-6">
                            <label for="password_confirmation" class="form-label fw-medium">Konfirmasi Password <span class="text-danger" id="bintangKonfirmasi" @if ($isEdit) style="display:none" @endif>*</span></label>
                            <input type="password" name="password_confirmation" id="password_confirmation" autocomplete="new-password"
                                   @unless ($isEdit) required @endunless
                                   class="form-control @error('password_confirmation') is-invalid @enderror">
                            @error('password_confirmation') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        <div class="col-12">
                            <label for="status" class="form-label fw-medium">Status Akun {!! $wajib !!}</label>
                            <select name="status" id="status" required class="form-select @error('status') is-invalid @enderror">
                                @foreach (['Aktif', 'Tidak Aktif'] as $s)
                                    <option value="{{ $s }}" @selected(old('status', $u?->status ?? 'Aktif') === $s)>{{ $s }}</option>
                                @endforeach
                            </select>
                            @error('status') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- ============ Kartu kanan: Data Anggota ============ --}}
        <div class="col-lg-6">
            <div class="card card-soft h-100">
                <div class="card-head"><i class="bi bi-person-vcard"></i>Data Anggota</div>
                <div class="card-body p-3 p-md-4">
                    <div class="row g-3">
                        @if ($isEdit)
                            <div class="col-12">
                                <label class="form-label fw-medium">No. Kartu Member</label>
                                <div class="form-control bg-body-secondary"><code>{{ $member->no_kartu_member }}</code></div>
                            </div>
                        @endif

                        <div class="col-12 col-md-6">
                            <label for="jenis_kelamin" class="form-label fw-medium">Jenis Kelamin {!! $wajib !!}</label>
                            <select name="jenis_kelamin" id="jenis_kelamin" required class="form-select @error('jenis_kelamin') is-invalid @enderror">
                                <option value="">Pilih</option>
                                <option value="L" @selected(old('jenis_kelamin', $isEdit ? $member->jenis_kelamin : '') === 'L')>Laki-laki</option>
                                <option value="P" @selected(old('jenis_kelamin', $isEdit ? $member->jenis_kelamin : '') === 'P')>Perempuan</option>
                            </select>
                            @error('jenis_kelamin') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        <div class="col-12 col-md-6">
                            <label for="limit_pinjam" class="form-label fw-medium">Batas Pinjam {!! $wajib !!}</label>
                            <input type="number" name="limit_pinjam" id="limit_pinjam" min="1" max="20" required
                                   class="form-control @error('limit_pinjam') is-invalid @enderror"
                                   value="{{ old('limit_pinjam', $isEdit ? $member->limit_pinjam : 3) }}">
                            @error('limit_pinjam') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        <div class="col-12">
                            <label for="no_telepon" class="form-label fw-medium">No. Telepon</label>
                            <input type="text" name="no_telepon" id="no_telepon" maxlength="15" inputmode="tel"
                                   class="form-control @error('no_telepon') is-invalid @enderror"
                                   value="{{ old('no_telepon', $isEdit ? $member->no_telepon : '') }}">
                            @error('no_telepon') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        <div class="col-12">
                            <label for="alamat" class="form-label fw-medium">Alamat {!! $wajib !!}</label>
                            <textarea name="alamat" id="alamat" rows="4" maxlength="1000" required
                                      class="form-control @error('alamat') is-invalid @enderror">{{ old('alamat', $isEdit ? $member->alamat : '') }}</textarea>
                            @error('alamat') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="d-flex flex-wrap gap-2 justify-content-end mt-4">
        <a href="{{ route('anggota.index') }}" class="btn btn-outline-secondary px-4">Batal</a>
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