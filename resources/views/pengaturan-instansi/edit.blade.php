@extends('layouts.app')

@section('title', 'Pengaturan Instansi')
@section('page_title', 'Pengaturan Instansi')

@section('content')
  <nav aria-label="breadcrumb" class="mb-3">
    <ol class="breadcrumb mb-0">
      <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
      <li class="breadcrumb-item active" aria-current="page">Pengaturan Instansi</li>
    </ol>
  </nav>

  <div class="card shadow-sm">
    <div class="card-header border-bottom py-3">
      <h5 class="mb-0 fw-bold">Kop Surat &amp; Identitas Instansi</h5>
      <small class="text-muted">Digunakan untuk cetakan SPJ, BKU, dan dokumen resmi unit kerja</small>
    </div>

    <form method="POST" action="{{ route('pengaturan-instansi.update') }}" enctype="multipart/form-data">
      @csrf
      @method('PUT')

      <div class="card-body">
        <div class="row g-3">
          <div class="col-md-6">
            <label for="nama_pemda" class="form-label">Nama Pemerintah Daerah <span class="text-danger">*</span></label>
            <input
              type="text"
              id="nama_pemda"
              name="nama_pemda"
              class="form-control @error('nama_pemda') is-invalid @enderror"
              value="{{ old('nama_pemda', $instansi->nama_pemda) }}"
              required
            />
            @error('nama_pemda')
              <div class="invalid-feedback">{{ $message }}</div>
            @enderror
          </div>

          <div class="col-md-6">
            <label for="nama_dinas" class="form-label">Nama Dinas <span class="text-danger">*</span></label>
            <input
              type="text"
              id="nama_dinas"
              name="nama_dinas"
              class="form-control @error('nama_dinas') is-invalid @enderror"
              value="{{ old('nama_dinas', $instansi->nama_dinas) }}"
              required
            />
            @error('nama_dinas')
              <div class="invalid-feedback">{{ $message }}</div>
            @enderror
          </div>

          <div class="col-md-12">
            <label for="nama_unit" class="form-label">Nama Unit Kerja <span class="text-danger">*</span></label>
            <input
              type="text"
              id="nama_unit"
              name="nama_unit"
              class="form-control @error('nama_unit') is-invalid @enderror"
              value="{{ old('nama_unit', $instansi->nama_unit) }}"
              required
            />
            @error('nama_unit')
              <div class="invalid-feedback">{{ $message }}</div>
            @enderror
          </div>

          <div class="col-md-4">
            <label for="kota" class="form-label">Kota</label>
            <input
              type="text"
              id="kota"
              name="kota"
              class="form-control @error('kota') is-invalid @enderror"
              value="{{ old('kota', $instansi->kota) }}"
            />
            @error('kota')
              <div class="invalid-feedback">{{ $message }}</div>
            @enderror
          </div>

          <div class="col-md-4">
            <label for="telepon" class="form-label">Telepon</label>
            <input
              type="text"
              id="telepon"
              name="telepon"
              class="form-control @error('telepon') is-invalid @enderror"
              value="{{ old('telepon', $instansi->telepon) }}"
            />
            @error('telepon')
              <div class="invalid-feedback">{{ $message }}</div>
            @enderror
          </div>

          <div class="col-md-4">
            <label for="email" class="form-label">Email</label>
            <input
              type="email"
              id="email"
              name="email"
              class="form-control @error('email') is-invalid @enderror"
              value="{{ old('email', $instansi->email) }}"
            />
            @error('email')
              <div class="invalid-feedback">{{ $message }}</div>
            @enderror
          </div>

          <div class="col-12">
            <label for="alamat" class="form-label">Alamat Lengkap</label>
            <textarea id="alamat" name="alamat" rows="2" class="form-control @error('alamat') is-invalid @enderror">{{ old('alamat', $instansi->alamat) }}</textarea>
            @error('alamat')
              <div class="invalid-feedback">{{ $message }}</div>
            @enderror
          </div>

          <div class="col-md-6">
            <label for="logo" class="form-label">Logo Kop Surat (JPG/PNG/WEBP, maks 2MB)</label>
            <input type="file" id="logo" name="logo" class="form-control @error('logo') is-invalid @enderror" />
            @error('logo')
              <div class="invalid-feedback">{{ $message }}</div>
            @enderror
            @if ($instansi->logo_path)
              <div class="mt-3 d-flex align-items-center gap-3">
                <img
                  src="{{ asset('storage/' . $instansi->logo_path) }}"
                  alt="Logo Instansi"
                  class="rounded border p-1 bg-white"
                  style="height: 64px; width: auto;"
                />
                <small class="text-muted">Logo aktif saat ini</small>
              </div>
            @endif
          </div>
        </div>
      </div>

      <div class="card-footer border-top d-flex justify-content-end gap-2">
        <button type="submit" class="btn btn-primary">
          <i class="bx bx-save me-1"></i> Simpan Pengaturan
        </button>
      </div>
    </form>
  </div>
@endsection
