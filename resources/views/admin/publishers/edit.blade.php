@extends('layouts.app')

@section('title', 'Edit Penerbit - Perpustakaan Digital')

@section('content')
    <div class="form-page form-page-top pt-3 pt-md-4">
        <div class="form-wrap" style="--w:600px">
            <div class="mb-3">
                <a href="{{ route('penerbit.index') }}" class="btn btn-sm btn-outline-secondary">
                    <i class="bi bi-arrow-left me-1"></i>Kembali
                </a>
            </div>

            <div class="card card-soft">
                <div class="card-body p-4 p-md-5">
                    <div class="mb-4 pb-3 border-bottom">
                        <h1 class="h4 fw-bold mb-1"><i class="bi bi-building-fill text-primary me-2"></i>Edit Penerbit</h1>
                        <p class="text-muted small mb-0">Perbarui informasi penerbit yang tersimpan.</p>
                    </div>

                    @include('admin.publishers._form', ['publisher' => $publisher])
                </div>
            </div>
        </div>
    </div>
@endsection