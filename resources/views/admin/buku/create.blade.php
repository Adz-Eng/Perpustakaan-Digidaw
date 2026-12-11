@extends('layouts.app')

@section('title', 'Tambah Buku - Perpustakaan Digital')

@section('content')
    <a href="{{ route('buku.index') }}" class="text-decoration-none small">
        <i class="bi bi-arrow-left me-1"></i>Kembali ke katalog
    </a>

    <h1 class="h3 fw-bold mt-2 mb-3">
        <i class="bi bi-plus-circle text-primary me-2"></i>Tambah Buku
    </h1>

    @if ($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0 small">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ route('buku.store') }}" method="POST" enctype="multipart/form-data">
        @csrf

        <div class="card border-0 shadow-sm" style="border-radius:1rem">
            <div class="card-body p-4">
                <div class="row g-3">

                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Judul</label>
                        <input type="text" name="judul" value="{{ old('judul') }}" maxlength="100" required class="form-control">
                    </div>

                    <div class="col-md-4">
                        <label class="form-label fw-semibold">ISBN</label>
                        <input type="text" name="isbn" value="{{ old('isbn') }}" maxlength="13" required class="form-control">
                    </div>

                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Penulis</label>
                        <input type="text" name="penulis" value="{{ old('penulis') }}" required class="form-control"
                               placeholder="Pisahkan dengan koma">
                    </div>

                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Penerbit</label>
                        <select name="penerbit_id" required class="form-select">
                            <option value="">Pilih penerbit</option>
                            @foreach ($daftarPenerbit as $p)
                                <option value="{{ $p->id }}" @selected(old('penerbit_id') == $p->id)>{{ $p->nama_penerbit }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-2">
                        <label class="form-label fw-semibold">Tahun Terbit</label>
                        <input type="number" name="tahun_terbit" value="{{ old('tahun_terbit') }}" min="1900" max="{{ date('Y') }}" required class="form-control">
                    </div>

                    <div class="col-md-2">
                        <label class="form-label fw-semibold">Halaman</label>
                        <input type="number" name="jumlah_halaman" value="{{ old('jumlah_halaman') }}" min="1" required class="form-control">
                    </div>

                    <div class="col-md-2">
                        <label class="form-label fw-semibold">Bahasa</label>
                        <input type="text" name="bahasa" value="{{ old('bahasa', 'Indonesia') }}" maxlength="50" class="form-control">
                    </div>

                    <div class="col-md-2">
                        <label class="form-label fw-semibold">Edisi</label>
                        <input type="text" name="edisi" value="{{ old('edisi') }}" maxlength="100" class="form-control">
                    </div>

                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Jumlah Stok</label>
                        <input type="number" name="total_stok" value="{{ old('total_stok', 1) }}" min="1" max="500" required class="form-control">
                        <div class="form-text">Satu eksemplar dibuat untuk tiap stok.</div>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Rak</label>
                        <select name="rak_id" required class="form-select">
                            <option value="">Pilih rak</option>
                            @foreach ($daftarRak as $r)
                                <option value="{{ $r->id }}" @selected(old('rak_id') == $r->id)>{{ $r->nama_rak }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Harga (Rp)</label>
                        <input type="number" name="harga" value="{{ old('harga', 0) }}" min="0" step="1000" class="form-control">
                        <div class="form-text">Dipakai sebagai denda jika buku hilang.</div>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Cover</label>
                        <input type="file" name="cover_image" accept="image/*" required class="form-control" id="coverInput">
                        <div class="form-text">JPG/PNG, maksimal 2 MB.</div>
                    </div>

                    <div class="col-12">
                        <label class="form-label fw-semibold">Kategori</label>
                        <div class="d-flex flex-wrap gap-3">
                            @forelse ($daftarKategori as $k)
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="kategori[]" value="{{ $k->id }}"
                                           id="kat{{ $k->id }}" @checked(in_array($k->id, old('kategori', [])))>
                                    <label class="form-check-label" for="kat{{ $k->id }}">{{ $k->nama_kategori }}</label>
                                </div>
                            @empty
                                <span class="text-muted small">Belum ada kategori.</span>
                            @endforelse
                        </div>
                    </div>

                    <div class="col-12">
                        <label class="form-label fw-semibold">Sinopsis</label>
                        <textarea name="sinopsis" rows="4" class="form-control">{{ old('sinopsis') }}</textarea>
                    </div>
                </div>
            </div>

            <div class="card-footer bg-transparent border-0 p-4 pt-0 d-flex justify-content-end gap-2">
                <a href="{{ route('buku.index') }}" class="btn btn-outline-secondary">Batal</a>
                <button type="submit" class="btn btn-primary fw-semibold">
                    <i class="bi bi-save me-1"></i>Simpan Buku
                </button>
            </div>
        </div>
    </form>
@endsection