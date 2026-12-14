@extends('layouts.app')

@section('title', 'Edit Rak Buku - Perpustakaan Digital')

@section('content')
    <div class="form-page">
        <div class="form-wrap" style="--w:640px">
            {{-- <div class="mb-3">
                <a href="{{ route('rak.index') }}" class="text-decoration-none small">
                    <i class="bi bi-arrow-left me-1"></i>Kembali ke Data Rak Buku
                </a>
            </div> --}}

            <h1 class="h3 fw-bold text-center mb-4"><i class="bi bi-bookshelf text-primary me-2"></i>Edit Rak Buku</h1>

            <div class="card card-soft">
                <div class="card-body p-4">
                    @include('admin.rak._form', ['rak' => $rak])
                </div>
            </div>
        </div>
    </div>
@endsection