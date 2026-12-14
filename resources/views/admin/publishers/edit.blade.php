@extends('layouts.app')

@section('title', 'Edit Penerbit - Perpustakaan Digital')

@section('content')
    <div class="form-page">
        <div class="form-wrap" style="--w:640px">
            {{-- <div class="mb-3">
                <a href="{{ route('penerbit.index') }}" class="text-decoration-none small">
                    <i class="bi bi-arrow-left me-1"></i>Kembali ke Data Penerbit
                </a>
            </div> --}}

            <h1 class="h3 fw-bold text-center mb-4"><i class="bi bi-building-fill text-primary me-2"></i>Edit Penerbit</h1>

            <div class="card card-soft">
                <div class="card-body p-4">
                    @include('admin.publishers._form', ['publisher' => $publisher])
                </div>
            </div>
        </div>
    </div>
@endsection