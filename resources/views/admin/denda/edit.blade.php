@extends('layouts.app')

@section('title', 'Edit Denda - Perpustakaan Digital')

@section('content')
    <div class="form-page">
        <div class="form-wrap" style="--w:640px">
            {{-- <div class="mb-3">
                <a href="{{ route('denda.show', $denda->id) }}" class="text-decoration-none small">
                    <i class="bi bi-arrow-left me-1"></i>Kembali ke detail denda
                </a>
            </div> --}}

            <h1 class="h3 fw-bold text-center mb-4"><i class="bi bi-cash-coin text-primary me-2"></i>Edit Denda</h1>

            <div class="card card-soft">
                <div class="card-body p-3 p-md-4">
                    <dl class="row small mb-4">
                        <dt class="col-4 text-muted fw-normal">Anggota</dt><dd class="col-8">{{ $denda->nama_anggota }}</dd>
                        <dt class="col-4 text-muted fw-normal">Jenis</dt><dd class="col-8">{{ $denda->jenis_denda }}</dd>
                        <dt class="col-4 text-muted fw-normal">Sudah dibayar</dt><dd class="col-8 mb-0">{{ \App\Support\Sirkulasi::rupiah($denda->jumlah_dibayar) }}</dd>
                    </dl>

                    <form method="POST" action="{{ route('denda.update', $denda->id) }}">
                        @csrf @method('PUT')

                        <div class="mb-3">
                            <label for="jumlah_denda" class="form-label fw-medium">Jumlah Denda (Rp) <span class="text-danger">*</span></label>
                            <input type="number" name="jumlah_denda" id="jumlah_denda" min="{{ (float) $denda->jumlah_dibayar }}" step="1" required
                                   class="form-control @error('jumlah_denda') is-invalid @enderror"
                                   value="{{ old('jumlah_denda', (int) $denda->jumlah_denda) }}">
                            @error('jumlah_denda') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            <div class="form-text">Gunakan untuk memberi keringanan. Tidak boleh lebih kecil dari yang sudah dibayar.</div>
                        </div>

                        <div class="mb-4">
                            <label for="keterangan" class="form-label fw-medium">Keterangan</label>
                            <textarea name="keterangan" id="keterangan" rows="3" maxlength="1000"
                                      class="form-control @error('keterangan') is-invalid @enderror">{{ old('keterangan', $denda->keterangan) }}</textarea>
                            @error('keterangan') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        <div class="d-flex flex-wrap gap-2 justify-content-end">
                            <a href="{{ route('denda.show', $denda->id) }}" class="btn btn-outline-secondary">Batal</a>
                            <button type="submit" class="btn btn-primary px-4"><i class="bi bi-check-lg me-1"></i>Simpan</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection