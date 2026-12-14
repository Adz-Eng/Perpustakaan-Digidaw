@extends('layouts.app')

@section('title', 'Edit Buku - Perpustakaan Digital')

@section('content')
    <div class="form-page form-page-top">
        <div class="form-wrap" style="--w:1000px">
            {{-- <a href="{{ route('buku.show', $buku->id) }}" class="text-decoration-none small">
                <i class="bi bi-arrow-left me-1"></i>Kembali ke detail buku
            </a> --}}

            <h1 class="h3 fw-bold text-center mt-2 mb-3">
                <i class="bi bi-pencil-square text-primary me-2"></i>Edit Buku
            </h1>

            @if ($errors->any())
                <div class="alert alert-danger">
                    <ul class="mb-0 small">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="card card-soft">
                <div class="card-body p-3 p-md-4">
                    @include('admin.buku._form')
                </div>
            </div>
        </div>
    </div>
@endsection