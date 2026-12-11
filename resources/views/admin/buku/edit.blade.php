@extends('layouts.app')

@section('title', 'Edit Buku - Perpustakaan Digital')

@section('content')
    <a href="{{ route('buku.show', $buku->id) }}" class="text-decoration-none small">
        <i class="bi bi-arrow-left me-1"></i>Kembali ke detail buku
    </a>

    <h1 class="h3 fw-bold mt-2 mb-3">
        <i class="bi bi-pencil-square text-primary me-2"></i>Edit Buku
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

    <form action="{{ route('buku.update', $buku->id) }}" method="POST" enctype="multipart/form-data">
        @csrf
        @method('PUT')

        <div class="card card-soft">
            <div class="card-body p-3 p-md-4">
                <div class="row g-3">

                    <div class="col-12 col-md-4">
                        <label class="form-label fw-semibold">Judul</label>
                        <input type="text" name="judul" value="{{ old('judul', $buku->judul) }}" maxlength="100" required class="form-control">
                    </div>

                    <div class="col-12 col-md-4">
                        <label class="form-label fw-semibold">ISBN</label>
                        <input type="text" name="isbn" value="{{ old('isbn', $buku->isbn) }}" maxlength="13" required class="form-control">
                    </div>

                    <div class="col-12 col-md-4">
                        <label class="form-label fw-semibold">Penulis</label>
                        <input type="text" name="penulis" value="{{ old('penulis', $penulis) }}" required class="form-control"
                               placeholder="Pisahkan dengan koma">
                    </div>

                    <div class="col-12 col-md-4">
                        <label class="form-label fw-semibold">Penerbit</label>
                        <select name="penerbit_id" required class="form-select">
                            <option value="">Pilih penerbit</option>
                            @foreach ($daftarPenerbit as $p)
                                <option value="{{ $p->id }}" @selected(old('penerbit_id', $buku->penerbit_id) == $p->id)>{{ $p->nama_penerbit }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-6 col-md-2">
                        <label class="form-label fw-semibold">Tahun Terbit</label>
                        <input type="number" name="tahun_terbit" value="{{ old('tahun_terbit', $buku->tahun_terbit) }}" min="1900" max="{{ date('Y') }}" required class="form-control">
                    </div>

                    <div class="col-6 col-md-2">
                        <label class="form-label fw-semibold">Halaman</label>
                        <input type="number" name="jumlah_halaman" value="{{ old('jumlah_halaman', $buku->jumlah_halaman) }}" min="1" required class="form-control">
                    </div>

                    <div class="col-6 col-md-2">
                        <label class="form-label fw-semibold">Bahasa</label>
                        <input type="text" name="bahasa" value="{{ old('bahasa', $buku->bahasa) }}" maxlength="50" class="form-control">
                    </div>

                    <div class="col-6 col-md-2">
                        <label class="form-label fw-semibold">Edisi</label>
                        <input type="text" name="edisi" value="{{ old('edisi', $buku->edisi) }}" maxlength="100" class="form-control">
                    </div>

                    <div class="col-12 col-md-4">
                        <label class="form-label fw-semibold">Stok</label>
                        <div class="form-control bg-body-secondary">
                            {{ $buku->stok_tersedia }} tersedia dari {{ $buku->total_stok }}
                        </div>
                        <div class="form-text">
                            Stok mengikuti jumlah eksemplar.
                            <a href="{{ route('eksemplar.index', ['q' => $buku->isbn]) }}">Kelola eksemplar</a>
                        </div>
                    </div>

                    <div class="col-12 col-md-4">
                        <label class="form-label fw-semibold">Harga (Rp)</label>
                        <input type="number" name="harga" value="{{ old('harga', (int) ($buku->harga ?? 0)) }}" min="0" step="1000" class="form-control">
                        <div class="form-text">Dipakai sebagai denda jika buku hilang.</div>
                    </div>

                    <div class="col-12">
                        <label class="form-label fw-semibold">Cover</label>
                        <div class="d-flex flex-wrap align-items-start gap-3">
                            <div class="rounded-3 overflow-hidden position-relative bg-body-secondary flex-shrink-0"
                                 style="width:84px;aspect-ratio:2/3">
                                <img id="coverPreview" src="{{ route('buku.cover', $buku->id) }}?v={{ substr(md5($buku->cover_image), 0, 8) }}"
                                     alt="Cover" class="position-absolute top-0 start-0 w-100 h-100" style="object-fit:cover"
                                     onerror="this.style.display='none'">
                            </div>
                            <div class="flex-grow-1" style="min-width:200px">
                                <input type="file" name="cover_image" accept="image/*" class="form-control" id="coverInput">
                                <div class="form-text">Kosongkan jika tidak ingin mengganti cover. JPG/PNG, maksimal 2 MB.</div>
                            </div>
                        </div>
                    </div>

                    <div class="col-12">
                        <label class="form-label fw-semibold">Kategori</label>
                        <div class="d-flex flex-wrap gap-3">
                            @php $dipilih = old('kategori', $kategoriDipilih); @endphp
                            @forelse ($daftarKategori as $k)
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="kategori[]" value="{{ $k->id }}"
                                           id="kat{{ $k->id }}" @checked(in_array($k->id, $dipilih))>
                                    <label class="form-check-label" for="kat{{ $k->id }}">{{ $k->nama_kategori }}</label>
                                </div>
                            @empty
                                <span class="text-muted small">Belum ada kategori.</span>
                            @endforelse
                        </div>
                    </div>

                    <div class="col-12">
                        <label class="form-label fw-semibold">Sinopsis</label>
                        <textarea name="sinopsis" rows="4" class="form-control">{{ old('sinopsis', $buku->sinopsis) }}</textarea>
                    </div>
                </div>
            </div>

            <div class="card-footer bg-transparent border-0 p-3 p-md-4 pt-0 d-flex flex-wrap justify-content-end gap-2">
                <a href="{{ route('buku.show', $buku->id) }}" class="btn btn-outline-secondary">Batal</a>
                <button type="submit" class="btn btn-primary fw-semibold">
                    <i class="bi bi-save me-1"></i>Simpan Perubahan
                </button>
            </div>
        </div>
    </form>
@endsection

@push('scripts')
    <script>
        document.getElementById('coverInput').addEventListener('change', function () {
            const file = this.files[0];
            const img = document.getElementById('coverPreview');
            if (file) {
                img.src = URL.createObjectURL(file);
                img.style.display = '';
            }
        });
    </script>
@endpush