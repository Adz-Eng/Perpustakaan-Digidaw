@php
    $isEdit = isset($eksemplar);
    $dipinjam = $isEdit && $eksemplar->status === 'Dipinjam';
    $wajib = '<span class="text-danger" title="Wajib diisi">*</span>';
@endphp

<form method="POST" action="{{ $isEdit ? route('buku.eksemplar.update', [$buku->id, $eksemplar->id]) : route('buku.eksemplar.store', $buku->id) }}" novalidate>
    @csrf
    @if ($isEdit) @method('PUT') @endif

    <p class="small text-muted mb-3">Kolom bertanda <span class="text-danger fw-bold">*</span> wajib diisi.</p>

    <div class="mb-3">
        <label class="form-label fw-medium">Buku</label>
        <div class="form-control bg-body-secondary">
            {{ $buku->judul }}
            @if ($buku->isbn) <span class="text-muted small">({{ $buku->isbn }})</span> @endif
        </div>
    </div>

    <div class="mb-3">
        <label class="form-label fw-medium">Kode Barcode</label>
        @if ($isEdit)
            <div class="form-control bg-body-secondary"><code>{{ $eksemplar->kode_barcode }}</code></div>
            <div class="form-text">Kode dibuat otomatis dan tidak dapat diubah.</div>
        @else
            <div class="input-group">
                <span class="input-group-text bg-body-secondary"><i class="bi bi-lock-fill text-secondary"></i></span>
                <input type="text" id="kodeBarcode" class="form-control bg-body-secondary fw-semibold" readonly tabindex="-1"
                       value="{{ sprintf('%s-%03d', $prefixBarcode, $nomorAwal) }}">
            </div>
            <div class="form-text">
                Dibuat otomatis: 3 huruf dari judul, 3 angka acak dari ISBN (tanpa ISBN: acak 0-9), lalu nomor urut.
            </div>
        @endif
    </div>

    <div class="mb-3">
        <label for="rak_id" class="form-label fw-medium">Rak {!! $wajib !!}</label>
        <select name="rak_id" id="rak_id" required class="form-select @error('rak_id') is-invalid @enderror">
            <option value="">-- Pilih rak --</option>
            @foreach ($daftarRak as $r)
                <option value="{{ $r->id }}" @selected((string) old('rak_id', $isEdit ? $eksemplar->rak_id : '') === (string) $r->id)>
                    {{ $r->nama_rak }} ({{ $r->kode_rak }})
                </option>
            @endforeach
        </select>
        @error('rak_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    @unless ($isEdit)
        <div class="mb-3">
            <label for="jumlah" class="form-label fw-medium">Jumlah Eksemplar</label>
            <input type="number" name="jumlah" id="jumlah" min="1" max="100"
                   class="form-control @error('jumlah') is-invalid @enderror" value="{{ old('jumlah', 1) }}">
            @error('jumlah') <div class="invalid-feedback">{{ $message }}</div> @enderror
            <div class="form-text">Beberapa eksemplar sekaligus akan diberi urutan kode berurutan.</div>
        </div>
    @endunless

    <div class="row g-3 mb-4">
        <div class="col-12 col-sm-6">
            <label for="kondisi_fisik" class="form-label fw-medium">Kondisi Fisik {!! $wajib !!}</label>
            <select name="kondisi_fisik" id="kondisi_fisik" required class="form-select @error('kondisi_fisik') is-invalid @enderror">
                @foreach ($kondisiList as $k)
                    <option value="{{ $k }}" @selected(old('kondisi_fisik', $isEdit ? $eksemplar->kondisi_fisik : 'Bagus') === $k)>{{ $k }}</option>
                @endforeach
            </select>
            @error('kondisi_fisik') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>

        <div class="col-12 col-sm-6">
            <label for="status" class="form-label fw-medium">Status {!! $wajib !!}</label>
            @if ($dipinjam)
                <div class="form-control bg-body-secondary">Dipinjam</div>
                <div class="form-text">Status berubah otomatis saat buku dikembalikan.</div>
            @else
                <select name="status" id="status" required class="form-select @error('status') is-invalid @enderror">
                    @foreach ($statusList as $s)
                        <option value="{{ $s }}" @selected(old('status', $isEdit ? $eksemplar->status : 'Tersedia') === $s)>{{ $s }}</option>
                    @endforeach
                </select>
                @error('status') <div class="invalid-feedback">{{ $message }}</div> @enderror
            @endif
        </div>
    </div>

    <div class="d-flex flex-wrap gap-2 justify-content-end">
        <a href="{{ route('buku.show', $buku->id) }}#eksemplar" class="btn btn-outline-secondary">Batal</a>
        <button type="submit" class="btn btn-primary px-4"><i class="bi bi-check-lg me-1"></i>Simpan</button>
    </div>
</form>

@unless ($isEdit)
    @push('scripts')
        <script>
            (function () {
                const awalan = @json($prefixBarcode);
                const mulai = @json($nomorAwal);
                const jumlah = document.getElementById('jumlah');
                const kode = document.getElementById('kodeBarcode');
                const format = function (n) { return awalan + '-' + String(n).padStart(3, '0'); };

                // Jika lebih dari satu eksemplar, tampilkan rentang kodenya
                function perbarui() {
                    const j = Math.min(Math.max(parseInt(jumlah.value) || 1, 1), 100);
                    kode.value = j > 1 ? format(mulai) + ' s/d ' + format(mulai + j - 1) : format(mulai);
                }

                jumlah.addEventListener('input', perbarui);
                perbarui();
            })();
        </script>
    @endpush
@endunless                  