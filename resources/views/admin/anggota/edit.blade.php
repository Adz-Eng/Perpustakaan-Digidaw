@extends('layouts.app')

@section('title', 'Edit Anggota - Perpustakaan Digital')

@section('content')
    <div class="form-page form-page-top">
        <div class="form-wrap" style="--w:820px">
            <div class="mb-3">
                <a href="{{ route('anggota.index') }}" class="text-decoration-none small">
                    <i class="bi bi-arrow-left me-1"></i>Kembali ke Data Anggota
                </a>
            </div>

            <h1 class="h3 fw-bold text-center mb-4"><i class="bi bi-people-fill text-primary me-2"></i>Edit Anggota</h1>

            <div class="card card-soft">
                <div class="card-body p-3 p-md-4">
                    @include('admin.anggota._form')
                </div>
            </div>
        </div>
    </div>
@endsection