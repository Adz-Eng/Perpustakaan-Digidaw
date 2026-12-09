@extends('layouts.app')

@section('title', 'Detail Eksemplar - Perpustakaan Digital')

@section('content')
    <div class="mb-3">
        <a href="{{ route('eksemplar.index') }}" class="text-decoration-none small">
            <i class="bi bi-arrow-left me-1"></i>Kembali ke Eksemplar Buku
        </a>
    </div>

    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
        <h1 class="h3 fw-bold mb-0"><i class="bi bi-upc-scan text-primary me-2"></i><code class="fs-4">{{ $eksemplar->kode_barcode }}</code></h1>
        <div class="d-flex gap-2">
            <a href="{{ route('eksemplar.edit', $eksemplar->id) }}" class="btn btn-primary"><i class="bi bi-pencil-square me-1"></i>Edit</a>
            <form method="POST" action="{{ route('eksemplar.destroy', $eksemplar->id) }}" onsubmit="return confirm('Hapus eksemplar ini?')">
                @csrf @method('DELETE')
                <button class="btn btn-outline-danger" @if ($eksemplar->status === 'Dipinjam') disabled title="Sedang dipinjam" @endif>
                    <i class="bi bi-trash me-1"></i>Hapus
                </button>
            </form>
        </div>
    </div>

    <x-flash />

    <div class="card card-soft" style="max-width:640px">
        <div class="card-body">
            <h6 class="fw-bold mb-3">Informasi Eksemplar</h6>
            <dl class="mb-0">
                <dt class="small text-muted">Buku</dt>
                <dd>
                    @if ($eksemplar->buku)
                        <a href="{{ route('buku.show', $eksemplar->buku->id) }}" class="text-decoration-none">{{ $eksemplar->buku->judul }}</a>
                        <span class="text-muted small">({{ $eksemplar->buku->isbn }})</span>
                    @else - @endif
                </dd>

                <dt class="small text-muted">Rak</dt>
                <dd>
                    @if ($eksemplar->rak)
                        <a href="{{ route('rak.show', $eksemplar->rak->id) }}" class="text-decoration-none">{{ $eksemplar->rak->nama_rak }}</a>
                        <span class="text-muted small">({{ $eksemplar->rak->kode_rak }})</span>
                    @else - @endif
                </dd>

                <dt class="small text-muted">Kondisi Fisik</dt>
                <dd><span class="badge text-bg-{{ ['Bagus' => 'success', 'Rusak' => 'warning', 'Hilang' => 'danger'][$eksemplar->kondisi_fisik] ?? 'secondary' }}">{{ $eksemplar->kondisi_fisik }}</span></dd>

                <dt class="small text-muted">Status</dt>
                <dd><span class="badge text-bg-{{ ['Tersedia' => 'success', 'Dipinjam' => 'primary', 'Perawatan' => 'warning'][$eksemplar->status] ?? 'secondary' }}">{{ $eksemplar->status }}</span></dd>

                <dt class="small text-muted">Dibuat</dt>
                <dd>{{ $eksemplar->created_at?->format('d M Y H:i') ?? '-' }}</dd>

                <dt class="small text-muted">Terakhir diperbarui</dt>
                <dd class="mb-0">{{ $eksemplar->updated_at?->format('d M Y H:i') ?? '-' }}</dd>
            </dl>
        </div>
    </div>
@endsection