@extends('layouts.app')

@section('title', 'Edit Tahun Anggaran')
@section('page_title', 'Edit Tahun Anggaran')

@section('content')
  <nav aria-label="breadcrumb" class="mb-3">
    <ol class="breadcrumb mb-0">
      <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
      <li class="breadcrumb-item"><a href="{{ route('tahun-anggarans.index') }}">Tahun Anggaran</a></li>
      <li class="breadcrumb-item active" aria-current="page">Edit</li>
    </ol>
  </nav>

  <div class="card shadow-sm">
    <div class="card-header d-flex justify-content-between align-items-center border-bottom py-3">
      <div>
        <h5 class="mb-0 fw-bold">Edit Tahun Anggaran {{ $tahunAnggaran->tahun }}</h5>
        <small class="text-muted">Perbarui nomor DPA, status lock, dan keaktifan tahun</small>
      </div>
      <a href="{{ route('tahun-anggarans.index') }}" class="btn btn-outline-secondary btn-sm">
        <i class="bx bx-arrow-back me-1"></i> Kembali
      </a>
    </div>
    <form method="POST" action="{{ route('tahun-anggarans.update', $tahunAnggaran) }}">
      @csrf
      @method('PUT')
      <div class="card-body">
        @include('tahun-anggarans._form', ['tahunAnggaran' => $tahunAnggaran])
      </div>
      <div class="card-footer border-top d-flex justify-content-end gap-2">
        <a href="{{ route('tahun-anggarans.index') }}" class="btn btn-outline-secondary">Batal</a>
        <button type="submit" class="btn btn-primary">
          <i class="bx bx-save me-1"></i> Simpan Perubahan
        </button>
      </div>
    </form>
  </div>
@endsection
