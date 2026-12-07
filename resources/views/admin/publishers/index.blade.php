@extends('layouts.app')

@section('title', 'Data Penerbit - Perpustakaan Digital')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
        <div>
            <h1 class="h3 fw-bold mb-1"><i class="bi bi-building-fill text-primary me-2"></i>Data Penerbit</h1>
            <p class="text-muted mb-0">Kelola daftar penerbit buku</p>
        </div>
        <button type="button" class="btn btn-primary rounded-3 px-4" id="btnTambah">
            <i class="bi bi-plus-lg me-1"></i>Tambah Penerbit
        </button>
    </div>

    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
        </div>
    @endif
    @if (session('error'))
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
        </div>
    @endif

    <div class="card card-soft">
        <div class="card-body">
            <form method="GET" action="{{ route('penerbit.index') }}" class="d-flex gap-2 mb-3">
                <input type="text" name="q" value="{{ $q }}" class="form-control" style="max-width:360px"
                       placeholder="Cari nama atau alamat penerbit...">
                <button class="btn btn-outline-primary"><i class="bi bi-search"></i></button>
                @if ($q !== '')
                    <a href="{{ route('penerbit.index') }}" class="btn btn-light">Reset</a>
                @endif
            </form>

            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th style="width:60px">No</th>
                            <th>Nama Penerbit</th>
                            <th>Alamat</th>
                            <th class="text-center">Jumlah Buku</th>
                            <th class="text-end" style="width:140px">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($penerbit as $p)
                            <tr>
                                <td>{{ $penerbit->firstItem() + $loop->index }}</td>
                                <td class="fw-medium">{{ $p->nama_penerbit }}</td>
                                <td class="text-secondary">{{ \Illuminate\Support\Str::limit($p->alamat, 80) }}</td>
                                <td class="text-center"><span class="badge text-bg-primary rounded-pill">{{ $p->books_count }}</span></td>
                                <td class="text-end">
                                    <button type="button" class="btn btn-sm btn-outline-primary btn-edit"
                                            data-id="{{ $p->id }}" data-nama="{{ $p->nama_penerbit }}"
                                            data-alamat="{{ $p->alamat }}" title="Edit">
                                        <i class="bi bi-pencil-square"></i>
                                    </button>
                                    <form method="POST" action="{{ route('penerbit.destroy', $p->id) }}" class="d-inline"
                                          onsubmit="return confirm('Hapus penerbit ini?')">
                                        @csrf @method('DELETE')
                                        <button class="btn btn-sm btn-outline-danger" title="Hapus"><i class="bi bi-trash"></i></button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center text-muted py-5">Belum ada data penerbit.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mt-3">{{ $penerbit->links('pagination::bootstrap-5') }}</div>
        </div>
    </div>

    {{-- Modal tambah / edit --}}
    <div class="modal fade" id="modalForm" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form method="POST" id="formPenerbit" class="modal-content">
                @csrf
                <input type="hidden" name="_method" value="PUT" id="inputMethod" disabled>
                <input type="hidden" name="_edit_id" id="inputEditId" value="{{ old('_edit_id') }}">

                <div class="modal-header">
                    <h5 class="modal-title" id="modalJudul">Tambah Penerbit</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="nama_penerbit" class="form-label fw-medium">Nama Penerbit</label>
                        <input type="text" name="nama_penerbit" id="nama_penerbit" maxlength="100" required
                               class="form-control @error('nama_penerbit') is-invalid @enderror"
                               value="{{ old('nama_penerbit') }}">
                        @error('nama_penerbit') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div>
                        <label for="alamat" class="form-label fw-medium">Alamat</label>
                        <textarea name="alamat" id="alamat" rows="3" maxlength="1000" required
                                  class="form-control @error('alamat') is-invalid @enderror">{{ old('alamat') }}</textarea>
                        @error('alamat') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan</button>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        (function () {
            const modalEl = document.getElementById('modalForm');
            const modal = new bootstrap.Modal(modalEl);
            const form = document.getElementById('formPenerbit');
            const method = document.getElementById('inputMethod');
            const editId = document.getElementById('inputEditId');
            const judul = document.getElementById('modalJudul');
            const nama = document.getElementById('nama_penerbit');
            const alamat = document.getElementById('alamat');
            const urlStore = @json(route('penerbit.store'));
            const urlUpdate = @json(route('penerbit.update', '__ID__'));

            function bersihkanError() {
                nama.classList.remove('is-invalid');
                alamat.classList.remove('is-invalid');
            }

            function bukaTambah() {
                form.action = urlStore;
                method.disabled = true;
                editId.value = '';
                judul.textContent = 'Tambah Penerbit';
                nama.value = '';
                alamat.value = '';
                bersihkanError();
                modal.show();
            }

            function bukaEdit(id, namaPenerbit, alamatPenerbit) {
                form.action = urlUpdate.replace('__ID__', id);
                method.disabled = false;
                editId.value = id;
                judul.textContent = 'Edit Penerbit';
                nama.value = namaPenerbit;
                alamat.value = alamatPenerbit;
                bersihkanError();
                modal.show();
            }

            document.getElementById('btnTambah').addEventListener('click', bukaTambah);
            document.querySelectorAll('.btn-edit').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    bukaEdit(btn.dataset.id, btn.dataset.nama, btn.dataset.alamat);
                });
            });
            modalEl.addEventListener('shown.bs.modal', function () { nama.focus(); });

            // Jika validasi gagal, buka kembali modal dengan nilai lama
            @if ($errors->any())
                @if (old('_edit_id'))
                    bukaEdit(@json(old('_edit_id')), @json(old('nama_penerbit')), @json(old('alamat')));
                @else
                    bukaTambah();
                    nama.value = @json(old('nama_penerbit'));
                    alamat.value = @json(old('alamat'));
                @endif
                @error('nama_penerbit') nama.classList.add('is-invalid'); @enderror
                @error('alamat') alamat.classList.add('is-invalid'); @enderror
            @endif
        })();
    </script>
@endpush