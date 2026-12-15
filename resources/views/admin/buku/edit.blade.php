@extends('layouts.app')

@section('title', 'Edit Buku - Perpustakaan Digital')

@section('content')
    <div class="form-page form-page-top">
        <div class="form-wrap" style="--w:1200px">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <h1 class="h3 fw-bold mb-0"><i class="bi bi-pencil-square text-primary me-2"></i>Edit Buku</h1>
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb small mb-0">
                        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}" class="text-decoration-none"><i class="bi bi-house-door-fill me-1"></i>Dashboard</a></li>
                        <li class="breadcrumb-item"><a href="{{ route('buku.index') }}" class="text-decoration-none">Data Buku</a></li>
                        <li class="breadcrumb-item active" aria-current="page">Edit Buku</li>
                    </ol>
                </nav>
            </div>

            <div class="alert alert-primary d-flex align-items-center gap-2 py-2">
                <i class="bi bi-info-circle-fill"></i>
                <div>
                    Stok saat ini: <strong>{{ $buku->stok_tersedia }}</strong> tersedia dari <strong>{{ $buku->total_stok }}</strong> eksemplar.
                    Stok dihitung otomatis dari data eksemplar, kelola di
                    <a href="{{ route('buku.show', $buku->id) }}#eksemplar" class="alert-link">detail buku</a>.
                </div>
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