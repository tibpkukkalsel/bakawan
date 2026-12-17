@extends('layouts.app')

@section('title', $title)
@section('page_title', $title)

@section('content')
  <nav aria-label="breadcrumb" class="mb-3">
    <ol class="breadcrumb mb-0">
      <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
      <li class="breadcrumb-item">{{ $moduleGroup }}</li>
      <li class="breadcrumb-item active" aria-current="page">{{ $title }}</li>
    </ol>
  </nav>

  <div class="card shadow-sm">
    <div class="card-body text-center py-5">
      <div class="mb-3">
        <span class="badge bg-label-primary p-3 rounded-circle">
          <i class="bx bx-time-five bx-md"></i>
        </span>
      </div>
      <h4 class="fw-bold mb-2">{{ $title }}</h4>
      <p class="text-muted mx-auto mb-4" style="max-width: 520px;">
        {{ $subtitle }}
      </p>
      <a href="{{ route('dashboard') }}" class="btn btn-primary">
        <i class="bx bx-home-circle me-1"></i> Kembali ke Dashboard
      </a>
    </div>
  </div>
@endsection
