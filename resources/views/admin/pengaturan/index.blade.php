@extends('layouts.app')

@section('title', 'Pengaturan - Perpustakaan Digital')

@section('content')
    <div class="form-page form-page-top">
        <div class="form-wrap" style="--w:1000px">
            <div class="mb-3 text-center">
                <h1 class="h3 fw-bold text-center mb-1"><i class="bi bi-gear-fill text-primary me-2"></i>Pengaturan</h1>
                <p class="text-muted mb-0">Atur aturan peminjaman dan denda perpustakaan</p>
            </div>

            <x-flash />

            @if ($errors->any())
                <div class="alert alert-danger">
                    <ul class="mb-0 small">
                        @foreach ($errors->all() as $error) <li>{{ $error }}</li> @endforeach
                    </ul>
                </div>
            @endif

            <form method="POST" action="{{ route('pengaturan.update') }}">
                @csrf @method('PUT')

                <div class="row g-4">
                    <div class="col-lg-6">
                        <div class="card card-soft h-100">
                            <div class="card-body p-3 p-md-4">
                                <h6 class="fw-bold mb-3"><i class="bi bi-calendar-check me-2 text-primary"></i>Peminjaman</h6>

                                <div class="mb-3">
                                    <label for="lama_pinjam_hari" class="form-label fw-medium">Lama pinjam bawaan (hari)</label>
                                    <input type="number" min="1" name="lama_pinjam_hari" id="lama_pinjam_hari" required
                                           class="form-control @error('lama_pinjam_hari') is-invalid @enderror"
                                           value="{{ old('lama_pinjam_hari', $p['lama_pinjam_hari']) }}">
                                    <div class="form-text">Nilai awal pada form peminjaman baru.</div>
                                </div>

                                <div class="mb-0">
                                    <label for="maks_lama_pinjam" class="form-label fw-medium">Batas maksimal lama pinjam (hari)</label>
                                    <input type="number" min="1" max="365" name="maks_lama_pinjam" id="maks_lama_pinjam" required
                                           class="form-control @error('maks_lama_pinjam') is-invalid @enderror"
                                           value="{{ old('maks_lama_pinjam', $p['maks_lama_pinjam']) }}">
                                    <div class="form-text">Juga menjadi batas perpanjangan jatuh tempo.</div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-6">
                        <div class="card card-soft h-100">
                            <div class="card-body p-3 p-md-4">
                                <h6 class="fw-bold mb-3"><i class="bi bi-cash-coin me-2 text-primary"></i>Denda (Rp)</h6>

                                <div class="mb-3">
                                    <label for="denda_per_hari" class="form-label fw-medium">Keterlambatan per buku per hari</label>
                                    <div class="input-group">
                                        <span class="input-group-text">Rp</span>
                                        <input type="number" min="0" step="100" name="denda_per_hari" id="denda_per_hari" required
                                               class="form-control @error('denda_per_hari') is-invalid @enderror"
                                               value="{{ old('denda_per_hari', $p['denda_per_hari']) }}">
                                    </div>
                                </div>

                                <div class="row g-3">
                                    <div class="col-12 col-sm-6">
                                        <label for="denda_rusak" class="form-label fw-medium">Buku rusak</label>
                                        <div class="input-group">
                                            <span class="input-group-text">Rp</span>
                                            <input type="number" min="0" step="1000" name="denda_rusak" id="denda_rusak" required
                                                   class="form-control @error('denda_rusak') is-invalid @enderror"
                                                   value="{{ old('denda_rusak', $p['denda_rusak']) }}">
                                        </div>
                                    </div>
                                    <div class="col-12 col-sm-6">
                                        <label for="denda_hilang" class="form-label fw-medium">Buku hilang</label>
                                        <div class="input-group">
                                            <span class="input-group-text">Rp</span>
                                            <input type="number" min="0" step="1000" name="denda_hilang" id="denda_hilang" required
                                                   class="form-control @error('denda_hilang') is-invalid @enderror"
                                                   value="{{ old('denda_hilang', $p['denda_hilang']) }}">
                                        </div>
                                    </div>
                                </div>
                                <div class="form-check form-switch mt-3">
                                    <input class="form-check-input" type="checkbox" role="switch" name="denda_hilang_pakai_harga" id="hilang_harga" value="1"
                                           @checked($errors->any() ? old('denda_hilang_pakai_harga') : $p['denda_hilang_pakai_harga'])>
                                    <label class="form-check-label" for="hilang_harga">Denda buku hilang = harga buku (jika harga terisi)</label>
                                </div>
                                <div class="form-text mt-2">Denda rusak dan hilang hanyalah nilai awal. Petugas tetap bisa mengubahnya saat pengembalian.</div>
                            </div>
                        </div>
                    </div>

                    <div class="col-12">
                        <div class="card card-soft">
                            <div class="card-body p-3 p-md-4">
                                <h6 class="fw-bold mb-3"><i class="bi bi-shield-check me-2 text-primary"></i>Syarat Meminjam</h6>

                                <div class="form-check form-switch mb-2">
                                    <input class="form-check-input" type="checkbox" role="switch" name="blokir_jika_ada_denda" id="blokir_denda" value="1"
                                           @checked($errors->any() ? old('blokir_jika_ada_denda') : $p['blokir_jika_ada_denda'])>
                                    <label class="form-check-label" for="blokir_denda">Blokir peminjaman jika anggota masih punya denda belum lunas</label>
                                </div>
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" role="switch" name="blokir_jika_ada_terlambat" id="blokir_terlambat" value="1"
                                           @checked($errors->any() ? old('blokir_jika_ada_terlambat') : $p['blokir_jika_ada_terlambat'])>
                                    <label class="form-check-label" for="blokir_terlambat">Blokir peminjaman jika anggota punya peminjaman yang terlambat</label>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="d-flex flex-wrap gap-2 justify-content-end mt-4">
                    <button type="submit" class="btn btn-primary px-4"><i class="bi bi-check-lg me-1"></i>Simpan Pengaturan</button>
                </div>
            </form>

            <form method="POST" action="{{ route('pengaturan.reset') }}" class="mt-3 text-end"
                  data-confirm="Kembalikan ke nilai bawaan?" data-confirm-text="Semua pengaturan yang tersimpan akan dihapus." data-confirm-ok="Ya, kembalikan">
                @csrf @method('DELETE')
                <button class="btn btn-link text-danger text-decoration-none"><i class="bi bi-arrow-counterclockwise me-1"></i>Kembalikan ke nilai bawaan</button>
            </form>
        </div>
    </div>
@endsection