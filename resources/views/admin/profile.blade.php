@extends('layouts.app')

@section('title', 'Profil Saya - Perpustakaan Digital')

@push('styles')
    <style>
        .kartu { border-radius: 1rem; color: #fff; padding: 1.5rem; background: linear-gradient(135deg, #0a2a5e, #2b5cb8); position: relative; overflow: hidden; }
        .kartu::after { content: ""; position: absolute; right: -40px; top: -40px; width: 160px; height: 160px; border-radius: 50%; background: rgba(255, 255, 255, .08); }
        .kartu .avatar-besar { width: 64px; height: 64px; border-radius: 50%; background: rgba(255, 255, 255, .18); display: flex; align-items: center; justify-content: center; font-size: 1.7rem; font-weight: 700; }
    </style>
@endpush

@section('content')
    <div class="form-page form-page-top">
        <div class="form-wrap" style="--w:1100px">
            <div class="mb-3 text-center">
                <h1 class="h3 fw-bold text-center mb-1"><i class="bi bi-person-circle text-primary me-2"></i>Profil Saya</h1>
                <p class="text-muted mb-0">Kelola data akun dan keamanan Anda</p>
            </div>

            <div class="row g-4">
                <div class="col-lg-5">
                    <div class="kartu mb-4">
                        <div class="d-flex align-items-center gap-3">
                            <div class="avatar-besar">{{ strtoupper(substr($user->nama, 0, 1)) }}</div>
                            <div style="min-width:0">
                                <div class="fs-5 fw-bold text-truncate">{{ $user->nama }}</div>
                                <div class="small opacity-75 text-truncate">{{ $user->email }}</div>
                            </div>
                        </div>
                        <div class="d-flex flex-wrap gap-2 mt-3">
                            <span class="badge text-bg-light">{{ $user->role->role ?? '-' }}</span>
                            <span class="badge {{ $user->status === 'Aktif' ? 'text-bg-success' : 'text-bg-secondary' }}">{{ $user->status }}</span>
                        </div>
                        <div class="small opacity-75 mt-3">
                            Login terakhir:
                            {{ $user->last_login ? \App\Support\Sirkulasi::waktu($user->last_login) : '-' }}
                        </div>
                    </div>

                    <div class="card card-soft"><div class="card-body p-3 p-md-4">
                        <h6 class="fw-bold mb-3"><i class="bi bi-key me-2 text-primary"></i>Ganti Password</h6>
                        <form method="POST" action="{{ route('profile.password') }}">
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
                        <h6 class="fw-bold mb-3"><i class="bi bi-person-lines-fill me-2 text-primary"></i>Data Akun</h6>

                        <form method="POST" action="{{ route('profile.update') }}">
                            @csrf @method('PATCH')
                            <div class="row g-3">
                                <div class="col-12">
                                    <label for="nama" class="form-label fw-medium">Nama Lengkap <span class="text-danger">*</span></label>
                                    <input type="text" name="nama" id="nama" maxlength="255" required value="{{ old('nama', $user->nama) }}"
                                           class="form-control @error('nama') is-invalid @enderror">
                                    @error('nama') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                                <div class="col-12">
                                    <label for="email" class="form-label fw-medium">Email <span class="text-danger">*</span></label>
                                    <input type="email" name="email" id="email" maxlength="255" required value="{{ old('email', $user->email) }}"
                                           class="form-control @error('email') is-invalid @enderror">
                                    @error('email') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                                <div class="col-12 col-md-6">
                                    <label class="form-label fw-medium">Peran</label>
                                    <div class="form-control bg-body-secondary">{{ $user->role->role ?? '-' }}</div>
                                </div>
                                <div class="col-12 col-md-6">
                                    <label class="form-label fw-medium">Status Akun</label>
                                    <div class="form-control bg-body-secondary">{{ $user->status }}</div>
                                </div>
                            </div>
                            <div class="form-text mt-2">Peran dan status akun hanya bisa diubah oleh Admin.</div>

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