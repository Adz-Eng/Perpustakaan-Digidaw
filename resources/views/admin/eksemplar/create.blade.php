@extends('layouts.app')

@section('title', 'Tambah Eksemplar - Perpustakaan Digital')

@section('content')
    <div class="form-page">
        <div class="form-wrap" style="--w:640px">
            <div class="mb-3">
                <a href="{{ route('buku.show', $buku->id) }}#eksemplar" class="text-decoration-none small">
                    <i class="bi bi-arrow-left me-1"></i>Kembali ke detail buku
                </a>
            </div>

            <h1 class="h3 fw-bold text-center mb-4"><i class="bi bi-upc-scan text-primary me-2"></i>Tambah Eksemplar</h1>

            <div class="card card-soft">
                <div class="card-body p-3 p-md-4">
                    @include('admin.eksemplar._form')
                </div>
            </div>
        </div>
    </div>
@endsection