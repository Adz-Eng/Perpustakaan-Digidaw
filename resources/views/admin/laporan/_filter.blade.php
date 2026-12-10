{{-- Filter periode. Variabel: $dari, $sampai, $aksi (URL), $statusList (opsional), $status (opsional) --}}
<form method="GET" action="{{ $aksi }}" class="card card-soft mb-3 no-print">
    <div class="card-body p-3">
        <div class="row g-2 align-items-end">
            <div class="col-6 col-md-3 col-lg-2">
                <label for="dari" class="form-label small fw-semibold text-muted mb-1">Dari tanggal</label>
                <input type="date" name="dari" id="dari" value="{{ $dari }}" class="form-control">
            </div>
            <div class="col-6 col-md-3 col-lg-2">
                <label for="sampai" class="form-label small fw-semibold text-muted mb-1">Sampai tanggal</label>
                <input type="date" name="sampai" id="sampai" value="{{ $sampai }}" class="form-control">
            </div>
            @isset($statusList)
                <div class="col-12 col-md-3 col-lg-2">
                    <label for="status" class="form-label small fw-semibold text-muted mb-1">Status</label>
                    <select name="status" id="status" class="form-select">
                        <option value="">Semua</option>
                        @foreach ($statusList as $s)
                            <option value="{{ $s }}" @selected(($status ?? null) === $s)>{{ $s }}</option>
                        @endforeach
                    </select>
                </div>
            @endisset
            <div class="col-12 col-md-auto d-flex gap-2">
                <button class="btn btn-primary flex-fill"><i class="bi bi-funnel me-1"></i>Terapkan</button>
                <a href="{{ $aksi }}" class="btn btn-outline-secondary flex-fill">Reset</a>
            </div>
        </div>
        @error('dari') <div class="text-danger small mt-2">{{ $message }}</div> @enderror
        @error('sampai') <div class="text-danger small mt-2">{{ $message }}</div> @enderror
    </div>
</form>