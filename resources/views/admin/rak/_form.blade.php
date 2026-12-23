@php $isEdit = isset($rak); @endphp

<form method="POST" action="{{ $isEdit ? route('rak.update', $rak->id) : route('rak.store') }}" novalidate>
    @csrf
    @if ($isEdit) @method('PUT') @endif

    <p class="small text-muted mb-3">Kolom bertanda <span class="text-danger fw-bold">*</span> wajib diisi.</p>

    <div class="mb-3">
        <label for="nama_rak" class="form-label fw-medium">Nama Rak <span class="text-danger">*</span></label>
        <input type="text" name="nama_rak" id="nama_rak" maxlength="100" required @unless ($isEdit) autofocus @endunless
               class="form-control @error('nama_rak') is-invalid @enderror"
               placeholder="Contoh: Rak Fiksi 1"
               value="{{ old('nama_rak', $isEdit ? $rak->nama_rak : '') }}">
        @error('nama_rak') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="mb-3">
        <label for="kode_rak" class="form-label fw-medium">Kode Rak</label>
        <div class="input-group">
            <span class="input-group-text bg-body-secondary"><i class="bi bi-lock-fill text-secondary"></i></span>
            <input type="text" id="kode_rak" class="form-control bg-body-secondary fw-semibold" readonly tabindex="-1"
                   value="{{ $isEdit ? $rak->kode_rak : '' }}"
                   placeholder="Terisi otomatis dari nama rak">
        </div>
        <div class="form-text">
            Terisi otomatis: <code>RAK-</code>inisial nama rak<code>-</code>urutan (contoh: RAK-FIK-001).
            Kode ikut berubah jika inisial nama rak diganti, dan tidak dapat diisi manual.
        </div>
    </div>

    <div class="mb-3">
        <label for="deskripsi_lokasi" class="form-label fw-medium">Deskripsi Lokasi</label>
        <textarea name="deskripsi_lokasi" id="deskripsi_lokasi" rows="3" maxlength="1000"
                  class="form-control @error('deskripsi_lokasi') is-invalid @enderror"
                  placeholder="Contoh: Lantai 1, dekat pintu masuk">{{ old('deskripsi_lokasi', $isEdit ? $rak->deskripsi_lokasi : '') }}</textarea>
        @error('deskripsi_lokasi') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="d-flex gap-2 justify-content-end">
        <a href="{{ route('rak.index') }}" class="btn btn-outline-secondary">Batal</a>
        <button type="submit" class="btn btn-primary px-4"><i class="bi bi-check-lg me-1"></i>Simpan</button>
    </div>
</form>

@push('scripts')
        <script>
            (function () {
                const nama = document.getElementById('nama_rak');
                const kode = document.getElementById('kode_rak');
                const url = @json(route('rak.kode'));
                const idRak = @json($isEdit ? $rak->id : null);
                const kodeAwal = kode.value;
                let pewaktu = null;
                let permintaanTerakhir = 0;

                function perbarui() {
                    const teks = nama.value.trim();
                    if (teks === '') { kode.value = idRak ? kodeAwal : ''; return; }

                    const nomor = ++permintaanTerakhir;
                    fetch(url + '?nama=' + encodeURIComponent(teks) + (idRak ? '&id=' + idRak : ''), { headers: { 'Accept': 'application/json' } })
                        .then(function (r) { return r.json(); })
                        .then(function (data) { if (nomor === permintaanTerakhir) kode.value = data.kode; })
                        .catch(function () { /* kode tetap dibuat oleh server saat disimpan */ });
                }

                nama.addEventListener('input', function () {
                    clearTimeout(pewaktu);
                    pewaktu = setTimeout(perbarui, 250);
                });

                perbarui(); // jika ada nilai lama setelah validasi gagal
            })();
        </script>
    @endpush