@extends('layouts.app')

@section('title', 'Tambah Anggota - Perpustakaan Digital')

@section('content')
    <div class="mb-3">
        <a href="{{ route('anggota.index') }}" class="text-decoration-none small">
            <i class="bi bi-arrow-left me-1"></i>Kembali ke Data Anggota
        </a>
    </div>

    <h1 class="h3 fw-bold mb-4"><i class="bi bi-people-fill text-primary me-2"></i>Tambah Anggota</h1>

    <div class="card card-soft" style="max-width:820px">
        <div class="card-body p-3 p-md-4">
            @include('admin.anggota._form')
        </div>
    </div>
@endsection