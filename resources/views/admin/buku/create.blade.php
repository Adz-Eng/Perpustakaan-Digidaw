@extends('layouts.app')

@section('title', 'Tambah Buku - Perpustakaan Digital')

@section('content')
    <div class="form-page form-page-top">
        <div class="form-wrap" style="--w:1200px">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <h1 class="h3 fw-bold mb-0"><i class="bi bi-journal-plus text-primary me-2"></i>Tambah Buku</h1>
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb small mb-0">
                        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}" class="text-decoration-none"><i class="bi bi-house-door-fill me-1"></i>Dashboard</a></li>
                        <li class="breadcrumb-item"><a href="{{ route('buku.index') }}" class="text-decoration-none">Data Buku</a></li>
                        <li class="breadcrumb-item active" aria-current="page">Tambah Buku</li>
                    </ol>
                </nav>
            </div>

            <div class="alert alert-primary d-flex align-items-center gap-2 py-2">
                <i class="bi bi-info-circle-fill"></i>
                <div>Lengkapi informasi buku dengan detail yang benar. Eksemplar (stok) ditambahkan setelah buku disimpan, di halaman detail buku.</div>
            </div>

            @if ($errors->any())
                <div class="alert alert-danger">
                    <ul class="mb-0 small">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @include('admin.buku._form')
        </div>
    </div>
@endsection