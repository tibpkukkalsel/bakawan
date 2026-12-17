@extends('layouts.app')

@section('title', 'Edit Program')
@section('page_title', 'Edit Program')

@section('content')
  <nav aria-label="breadcrumb" class="mb-3">
    <ol class="breadcrumb mb-0">
      <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
      <li class="breadcrumb-item"><a href="{{ route('programs.index') }}">Program</a></li>
      <li class="breadcrumb-item active" aria-current="page">Edit</li>
    </ol>
  </nav>

  <div class="card shadow-sm">
    <div class="card-header border-bottom py-3">
      <h5 class="mb-0 fw-bold">Edit Program: {{ $program->kode }}</h5>
      <small class="text-muted">Perbarui kode atau nama program</small>
    </div>
    <form method="POST" action="{{ route('programs.update', $program) }}">
      @csrf
      @method('PUT')
      <div class="card-body pt-4">
        @include('programs._form', ['program' => $program])
      </div>
      <div class="card-footer border-top d-flex justify-content-end gap-2">
        <a href="{{ route('programs.index') }}" class="btn btn-outline-secondary">Batal</a>
        <button type="submit" class="btn btn-primary">
          <i class="bx bx-save me-1"></i> Simpan Perubahan
        </button>
      </div>
    </form>
  </div>
@endsection
