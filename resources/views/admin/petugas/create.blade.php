@extends('layouts.app')

@section('title', 'Tambah Petugas - Perpustakaan Digital')

@section('content')
    <div class="form-page">
        <div class="form-wrap" style="--w:720px">
            <div class="mb-3">
                <a href="{{ route('petugas.index') }}" class="text-decoration-none small">
                    <i class="bi bi-arrow-left me-1"></i>Kembali ke Data Petugas
                </a>
            </div>

            <h1 class="h3 fw-bold text-center mb-4"><i class="bi bi-person-badge-fill text-primary me-2"></i>Tambah Petugas</h1>

            <div class="card card-soft">
                <div class="card-body p-3 p-md-4">
                    @include('admin.petugas._form')
                </div>
            </div>
        </div>
    </div>
@endsection