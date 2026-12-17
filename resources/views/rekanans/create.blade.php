@extends('layouts.app')

@section('title', 'Tambah Rekanan')
@section('page_title', 'Tambah Rekanan')

@section('content')
  <nav aria-label="breadcrumb" class="mb-3">
    <ol class="breadcrumb mb-0">
      <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
      <li class="breadcrumb-item"><a href="{{ route('rekanans.index') }}">Master Rekanan</a></li>
      <li class="breadcrumb-item active" aria-current="page">Tambah</li>
    </ol>
  </nav>

  <div class="card shadow-sm">
    <div class="card-header border-bottom py-3">
      <h5 class="mb-0 fw-bold">Tambah Rekanan Baru</h5>
      <small class="text-muted">Data penyedia barang/jasa atau penerima pembayaran SPJ</small>
    </div>
    <form method="POST" action="{{ route('rekanans.store') }}">
      @csrf
      <div class="card-body pt-4">
        @include('rekanans._form')
      </div>
      <div class="card-footer border-top d-flex justify-content-end gap-2">
        <a href="{{ route('rekanans.index') }}" class="btn btn-outline-secondary">Batal</a>
        <button type="submit" class="btn btn-primary">
          <i class="bx bx-save me-1"></i> Simpan
        </button>
      </div>
    </form>
  </div>
@endsection
