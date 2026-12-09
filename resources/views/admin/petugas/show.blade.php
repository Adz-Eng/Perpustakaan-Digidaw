@extends('layouts.app')

@section('title', 'Detail Petugas - Perpustakaan Digital')

@section('content')
    <div class="mb-3">
        <a href="{{ route('petugas.index') }}" class="text-decoration-none small">
            <i class="bi bi-arrow-left me-1"></i>Kembali ke Data Petugas
        </a>
    </div>

    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
        <h1 class="h3 fw-bold mb-0"><i class="bi bi-person-badge-fill text-primary me-2"></i>{{ $petugas->nama }}</h1>
        <div class="d-flex gap-2">
            <a href="{{ route('petugas.edit', $petugas->id) }}" class="btn btn-primary"><i class="bi bi-pencil-square me-1"></i>Edit</a>
            <form method="POST" action="{{ route('petugas.destroy', $petugas->id) }}" onsubmit="return confirm('Hapus petugas ini?')">
                @csrf @method('DELETE')
                <button class="btn btn-outline-danger"><i class="bi bi-trash me-1"></i>Hapus</button>
            </form>
        </div>
    </div>

    <x-flash />

    <div class="card card-soft" style="max-width:640px">
        <div class="card-body">
            <h6 class="fw-bold mb-3">Informasi Petugas</h6>
            <dl class="mb-0">
                <dt class="small text-muted">Nama</dt>
                <dd>{{ $petugas->nama }}</dd>

                <dt class="small text-muted">Email</dt>
                <dd class="text-break">{{ $petugas->email }}</dd>

                <dt class="small text-muted">Status Akun</dt>
                <dd><span class="badge text-bg-{{ $petugas->status === 'Aktif' ? 'success' : 'secondary' }}">{{ $petugas->status }}</span></dd>

                <dt class="small text-muted">Transaksi Peminjaman Ditangani</dt>
                <dd>{{ $totalTransaksi }}</dd>

                <dt class="small text-muted">Login Terakhir</dt>
                <dd>{{ $petugas->last_login ? \Carbon\Carbon::parse($petugas->last_login)->format('d M Y H:i') : '-' }}</dd>

                <dt class="small text-muted">Dibuat</dt>
                <dd class="mb-0">{{ $petugas->created_at?->format('d M Y H:i') ?? '-' }}</dd>
            </dl>
        </div>
    </div>
@endsection