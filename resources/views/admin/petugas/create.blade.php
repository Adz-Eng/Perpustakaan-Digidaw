@extends('layouts.app')

@section('title', 'Tambah Petugas - Perpustakaan Digital')

@section('content')
    <div class="mb-3">
        <a href="{{ route('petugas.index') }}" class="text-decoration-none small">
            <i class="bi bi-arrow-left me-1"></i>Kembali ke Data Petugas
        </a>
    </div>

    <h1 class="h3 fw-bold mb-4"><i class="bi bi-person-badge-fill text-primary me-2"></i>Tambah Petugas</h1>

    <div class="card card-soft" style="max-width:720px">
        <div class="card-body p-3 p-md-4">
            @include('admin.petugas._form')
        </div>
    </div>
@endsection