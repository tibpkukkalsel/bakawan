@extends('layouts.app')

@section('title', 'Upload PDF RKA / DPA')
@section('page_title', 'Upload PDF RKA / DPA via Gemini AI')

@section('content')
  <nav aria-label="breadcrumb" class="mb-3">
    <ol class="breadcrumb mb-0">
      <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
      <li class="breadcrumb-item"><a href="{{ route('anggaran.index') }}">Anggaran RKA / DPA</a></li>
      <li class="breadcrumb-item active" aria-current="page">Upload PDF</li>
    </ol>
  </nav>

  <div class="card shadow-sm">
    <div class="card-header border-bottom py-3">
      <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div>
          <h5 class="mb-0 fw-bold">
            Import PDF RKA / DPA Format SIPD
            <span class="badge bg-label-primary ms-2">TA {{ $tahunAnggaran->tahun }}</span>
          </h5>
          <small class="text-muted">
            PDF akan dibaca otomatis oleh Gemini API lalu ditampilkan ke halaman Preview yang dapat Anda koreksi sebelum disimpan.
          </small>
        </div>
      </div>
    </div>

    <form method="POST" action="{{ route('anggaran.import.parse') }}" enctype="multipart/form-data" id="pdf-upload-form">
      @csrf
      <div class="card-body pt-4">
        @if ($subKegiatans->isEmpty())
          <div class="alert alert-warning mb-0">
            Anda belum memiliki Sub Kegiatan yang tersedia pada Tahun Anggaran {{ $tahunAnggaran->tahun }}.
            Hubungi Admin untuk menetapkan mapping PPTK &ndash; Sub Kegiatan.
          </div>
        @else
          <div class="row g-3">
            <div class="col-md-12">
              <label for="sub_kegiatan_id" class="form-label">Pilih Sub Kegiatan Tujuan <span class="text-danger">*</span></label>
              <select
                id="sub_kegiatan_id"
                name="sub_kegiatan_id"
                class="form-select @error('sub_kegiatan_id') is-invalid @enderror"
                required
              >
                <option value="">-- Pilih Sub Kegiatan --</option>
                @foreach ($subKegiatans as $sub)
                  <option
                    value="{{ $sub->id }}"
                    @selected((int) old('sub_kegiatan_id', $selectedSubKegiatanId) === $sub->id)
                  >
                    {{ $sub->kode }} - {{ $sub->nama }}
                  </option>
                @endforeach
              </select>
              @error('sub_kegiatan_id')
                <div class="invalid-feedback">{{ $message }}</div>
              @enderror
            </div>

            <div class="col-md-12">
              <label for="pdf_file" class="form-label">File PDF RKA / DPA (Format SIPD, maks 10 MB) <span class="text-danger">*</span></label>
              <input
                type="file"
                id="pdf_file"
                name="pdf_file"
                accept="application/pdf,.pdf"
                class="form-control @error('pdf_file') is-invalid @enderror"
                required
              />
              @error('pdf_file')
                <div class="invalid-feedback">{{ $message }}</div>
              @enderror
              <div class="form-text">
                Proses pembacaan PDF dapat memakan waktu 10&ndash;60 detik tergantung jumlah halaman.
              </div>
            </div>
          </div>

          <div id="gemini-loading-box" class="alert alert-info mt-4 mb-0 d-none">
            <div class="d-flex align-items-center gap-3">
              <div class="spinner-border text-primary" role="status" aria-hidden="true"></div>
              <div>
                <div class="fw-bold">Sedang membaca dokumen PDF dengan Gemini AI...</div>
                <small>Mohon tunggu hingga proses ekstraksi selesai dan halaman preview terbuka.</small>
              </div>
            </div>
          </div>
        @endif
      </div>

      @if ($subKegiatans->isNotEmpty())
        <div class="card-footer border-top d-flex justify-content-end gap-2">
          <a href="{{ route('anggaran.index') }}" class="btn btn-outline-secondary">Batal</a>
          <button type="submit" class="btn btn-primary" id="btn-parse-pdf">
            <i class="bx bx-bot me-1"></i> Baca PDF &amp; Buka Preview
          </button>
        </div>
      @endif
    </form>
  </div>
@endsection

@push('scripts')
  <script>
    document.addEventListener('DOMContentLoaded', function () {
      const form = document.getElementById('pdf-upload-form');
      const loadingBox = document.getElementById('gemini-loading-box');
      const submitBtn = document.getElementById('btn-parse-pdf');

      if (form && loadingBox && submitBtn) {
        form.addEventListener('submit', function () {
          loadingBox.classList.remove('d-none');
          submitBtn.disabled = true;
          submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Membaca PDF...';
        });
      }
    });
  </script>
@endpush
