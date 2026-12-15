@extends('layouts.member')

@section('title', 'Profil Saya - Perpustakaan Digital')

@push('styles')
    <style>
        .kartu { border-radius: 1rem; color: #fff; padding: 1.5rem; background: linear-gradient(135deg, #0a2a5e, #2b5cb8); position: relative; overflow: hidden; }
        .kartu::after { content: ""; position: absolute; right: -40px; top: -40px; width: 160px; height: 160px; border-radius: 50%; background: rgba(255, 255, 255, .08); }
        .kartu .nomor { font-family: ui-monospace, SFMono-Regular, Menlo, monospace; letter-spacing: .12em; font-size: 1.25rem; }
    </style>
@endpush

@section('content')
    <div class="form-page form-page-top">
        <div class="form-wrap" style="--w:1100px">
            <div class="mb-3 text-center">
                <h1 class="h3 fw-bold text-center mb-1"><i class="bi bi-person-circle text-primary me-2"></i>Profil Saya</h1>
                <p class="text-muted mb-0">Kelola data diri dan keamanan akun Anda</p>
            </div>

            <div class="row g-4">
                <div class="col-lg-5">
                    <div class="kartu mb-4">
                        <div class="d-flex justify-content-between align-items-start mb-4">
                            <div class="fw-semibold"><i class="bi bi-book-half me-1"></i>Perpustakaan Digital</div>
                            <span class="badge {{ $anggota->status === 'Aktif' ? 'text-bg-success' : 'text-bg-secondary' }}">{{ $anggota->status }}</span>
                        </div>
                        <div class="nomor mb-3">{{ $anggota->no_kartu_member }}</div>
                        <div class="fs-5 fw-bold">{{ $anggota->nama }}</div>
                        <div class="small opacity-75">{{ $anggota->email }}</div>
                        <div class="d-flex justify-content-between small opacity-75 mt-3">
                            <span>Batas pinjam: {{ $anggota->limit_pinjam }} buku</span>
                            <span>Sejak {{ \App\Support\Sirkulasi::tanggal($anggota->created_at, 'M Y') }}</span>
                        </div>
                    </div>

                    <div class="card card-soft"><div class="card-body">
                        <h6 class="fw-bold mb-3"><i class="bi bi-key me-2 text-primary"></i>Ganti Password</h6>
                        <form method="POST" action="{{ route('member.profil.password') }}">
                            @csrf @method('PUT')
                            <div class="mb-3">
                                <label for="password_lama" class="form-label small fw-medium">Password lama</label>
                                <input type="password" name="password_lama" id="password_lama" autocomplete="current-password" required
                                       class="form-control @error('password_lama', 'password') is-invalid @enderror">
                                @error('password_lama', 'password') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="mb-3">
                                <label for="password" class="form-label small fw-medium">Password baru</label>
                                <input type="password" name="password" id="password" minlength="8" autocomplete="new-password" required
                                       class="form-control @error('password', 'password') is-invalid @enderror">
                                @error('password', 'password') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="mb-3">
                                <label for="password_confirmation" class="form-label small fw-medium">Konfirmasi password baru</label>
                                <input type="password" name="password_confirmation" id="password_confirmation" autocomplete="new-password" required class="form-control">
                            </div>
                            <button class="btn btn-outline-primary w-100"><i class="bi bi-shield-lock me-1"></i>Ganti Password</button>
                        </form>
                    </div></div>
                </div>

                <div class="col-lg-7">
                    <div class="card card-soft"><div class="card-body p-3 p-md-4">
                        <h6 class="fw-bold mb-3"><i class="bi bi-person-lines-fill me-2 text-primary"></i>Data Diri</h6>

                        <form method="POST" action="{{ route('member.profil.update') }}">
                            @csrf @method('PUT')
                            <div class="row g-3">
                                <div class="col-12">
                                    <label for="nama" class="form-label fw-medium">Nama Lengkap <span class="text-danger">*</span></label>
                                    <input type="text" name="nama" id="nama" maxlength="255" required value="{{ old('nama', $anggota->nama) }}"
                                           class="form-control @error('nama') is-invalid @enderror">
                                    @error('nama') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                                <div class="col-12 col-md-6">
                                    <label for="email" class="form-label fw-medium">Email <span class="text-danger">*</span></label>
                                    <input type="email" name="email" id="email" maxlength="255" required value="{{ old('email', $anggota->email) }}"
                                           class="form-control @error('email') is-invalid @enderror">
                                    @error('email') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                                <div class="col-12 col-md-6">
                                    <label for="no_telepon" class="form-label fw-medium">No. Telepon</label>
                                    <input type="text" name="no_telepon" id="no_telepon" maxlength="15" inputmode="tel" value="{{ old('no_telepon', $anggota->no_telepon) }}"
                                           class="form-control @error('no_telepon') is-invalid @enderror">
                                    @error('no_telepon') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                                <div class="col-12">
                                    <label for="alamat" class="form-label fw-medium">Alamat <span class="text-danger">*</span></label>
                                    <textarea name="alamat" id="alamat" rows="3" maxlength="1000" required
                                              class="form-control @error('alamat') is-invalid @enderror">{{ old('alamat', $anggota->alamat) }}</textarea>
                                    @error('alamat') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                                <div class="col-12 col-md-6">
                                    <label class="form-label fw-medium">Jenis Kelamin</label>
                                    <div class="form-control bg-body-secondary">{{ $anggota->jenis_kelamin === 'L' ? 'Laki-laki' : 'Perempuan' }}</div>
                                </div>
                                <div class="col-12 col-md-6">
                                    <label class="form-label fw-medium">Batas Pinjam</label>
                                    <div class="form-control bg-body-secondary">{{ $anggota->limit_pinjam }} buku</div>
                                </div>
                            </div>
                            <div class="form-text mt-2">Jenis kelamin dan batas pinjam hanya bisa diubah oleh petugas.</div>

                            <div class="d-flex justify-content-end mt-4">
                                <button type="submit" class="btn btn-primary px-4"><i class="bi bi-check-lg me-1"></i>Simpan Perubahan</button>
                            </div>
                        </form>
                    </div></div>
                </div>
            </div>
        </div>
    </div>
@endsection