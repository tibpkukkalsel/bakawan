@extends('layouts.app')

@section('title', 'Edit Sub Kegiatan')
@section('page_title', 'Edit Sub Kegiatan')

@section('content')
  <nav aria-label="breadcrumb" class="mb-3">
    <ol class="breadcrumb mb-0">
      <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
      <li class="breadcrumb-item"><a href="{{ route('sub-kegiatans.index') }}">Sub Kegiatan</a></li>
      <li class="breadcrumb-item active" aria-current="page">Edit</li>
    </ol>
  </nav>

  <div class="card shadow-sm">
    <div class="card-header border-bottom py-3">
      <h5 class="mb-0 fw-bold">Edit Sub Kegiatan: {{ $subKegiatan->kode }}</h5>
      <small class="text-muted">Perbarui kegiatan induk, kode, atau uraian sub kegiatan</small>
    </div>
    <form method="POST" action="{{ route('sub-kegiatans.update', $subKegiatan) }}">
      @csrf
      @method('PUT')
      <div class="card-body pt-4">
        @include('sub-kegiatans._form', ['subKegiatan' => $subKegiatan])
      </div>
      <div class="card-footer border-top d-flex justify-content-end gap-2">
        <a href="{{ route('sub-kegiatans.index') }}" class="btn btn-outline-secondary">Batal</a>
        <button type="submit" class="btn btn-primary">
          <i class="bx bx-save me-1"></i> Simpan Perubahan
        </button>
      </div>
    </form>
  </div>
@endsection
