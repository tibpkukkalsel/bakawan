@extends('layouts.app')

@section('title', 'Master Sub Kegiatan')
@section('page_title', 'Master Sub Kegiatan')

@section('content')
  <nav aria-label="breadcrumb" class="mb-3">
    <ol class="breadcrumb mb-0">
      <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
      <li class="breadcrumb-item active" aria-current="page">Sub Kegiatan</li>
    </ol>
  </nav>

  <div class="card shadow-sm">
    <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2 border-bottom py-3">
      <h5 class="mb-0 fw-bold">Daftar Sub Kegiatan</h5>
      <a href="{{ route('sub-kegiatans.create') }}" class="btn btn-primary btn-sm">
        <i class="bx bx-plus me-1"></i> Tambah Sub Kegiatan
      </a>
    </div>

    <div class="card-body pt-4">
      <form method="GET" action="{{ route('sub-kegiatans.index') }}" class="mb-4">
        <div class="row g-3 align-items-center">
          <div class="col-lg-8">
            <div class="d-flex flex-wrap align-items-center gap-2">
              <div class="position-relative" style="width: 240px; max-width: 100%;">
                <span class="position-absolute top-50 start-0 translate-middle-y ps-3 text-muted" style="pointer-events: none;">
                  <i class="bx bx-search"></i>
                </span>
                <input
                  type="text"
                  name="search"
                  class="form-control form-control-sm"
                  style="padding-left: 34px; padding-right: 30px;"
                  placeholder="Cari kode atau nama sub kegiatan..."
                  value="{{ $filters['search'] }}"
                />
                @if ($filters['search'] !== '')
                  <a
                    href="{{ route('sub-kegiatans.index', array_filter(['kegiatan_id' => $filters['kegiatan_id'], 'per_page' => $filters['per_page']])) }}"
                    class="position-absolute top-50 end-0 translate-middle-y pe-2 text-muted"
                    title="Hapus pencarian"
                  >
                    <i class="bx bx-x"></i>
                  </a>
                @endif
              </div>

              <select name="kegiatan_id" class="form-select form-select-sm" style="max-width: 280px;" onchange="this.form.submit()">
                <option value="">Semua Kegiatan</option>
                @foreach ($kegiatans as $keg)
                  <option
                    value="{{ $keg->id }}"
                    data-full-text="{{ $keg->kode }} - {{ $keg->nama }}"
                    title="{{ $keg->kode }} - {{ $keg->nama }}"
                    @selected((string) $filters['kegiatan_id'] === (string) $keg->id)
                  >
                    {{ $keg->kode }} - {{ \Illuminate\Support\Str::limit($keg->nama, 35) }}
                  </option>
                @endforeach
              </select>

              <button type="submit" class="btn btn-sm btn-outline-primary">
                <i class="bx bx-filter-alt me-1"></i> Cari
              </button>
            </div>
          </div>

          <div class="col-lg-4">
            <div class="d-flex align-items-center justify-content-lg-end gap-2">
              <span class="text-muted small">Tampilkan</span>
              <select name="per_page" class="form-select form-select-sm" style="width: auto;" onchange="this.form.submit()">
                @foreach ([10, 25, 50] as $size)
                  <option value="{{ $size }}" @selected($filters['per_page'] === $size)>{{ $size }}</option>
                @endforeach
              </select>
              <span class="text-muted small">data</span>
            </div>
          </div>
        </div>
      </form>

      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
          <thead class="table-light">
            <tr>
              <th style="width: 60px;">No</th>
              <th style="width: 170px;">Kode Sub Kegiatan</th>
              <th>Nama Sub Kegiatan</th>
              <th>Kegiatan / Program</th>
              <th class="text-end" style="width: 80px;">Aksi</th>
            </tr>
          </thead>
          <tbody>
            @forelse ($subKegiatans as $index => $item)
              <tr>
                <td>{{ $subKegiatans->firstItem() + $index }}</td>
                <td><span class="fw-semibold">{{ $item->kode }}</span></td>
                <td>{{ $item->nama }}</td>
                <td>
                  <div>{{ $item->kegiatan?->nama ?? '-' }}</div>
                  <small class="text-muted">{{ $item->kegiatan?->program?->nama ?? '-' }}</small>
                </td>
                <td class="text-end">
                  <div class="dropdown">
                    <button
                      type="button"
                      class="btn btn-sm btn-icon btn-outline-secondary dropdown-toggle hide-arrow"
                      data-bs-toggle="dropdown"
                      aria-expanded="false"
                    >
                      <i class="bx bx-dots-vertical-rounded"></i>
                    </button>
                    <div class="dropdown-menu dropdown-menu-end">
                      <a class="dropdown-item" href="{{ route('sub-kegiatans.edit', $item) }}">
                        <i class="bx bx-edit-alt me-2"></i> Edit
                      </a>
                      <form
                        action="{{ route('sub-kegiatans.destroy', $item) }}"
                        method="POST"
                        onsubmit="return confirmActionForm(event, this, { title: 'Hapus Sub Kegiatan?', text: 'Data sub kegiatan {{ $item->kode }} akan dihapus.' });"
                      >
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="dropdown-item text-danger">
                          <i class="bx bx-trash me-2"></i> Hapus
                        </button>
                      </form>
                    </div>
                  </div>
                </td>
              </tr>
            @empty
              <tr>
                <td colspan="5" class="text-center py-4 text-muted">Belum ada data Sub Kegiatan.</td>
              </tr>
            @endforelse
          </tbody>
        </table>
      </div>

      <div class="d-flex flex-column flex-md-row justify-content-between align-items-center pt-3 mt-2 border-top gap-2">
        <div class="text-muted small">
          @if ($subKegiatans->total() > 0)
            Menampilkan {{ $subKegiatans->firstItem() }} sampai {{ $subKegiatans->lastItem() }} dari {{ $subKegiatans->total() }} data
          @else
            Menampilkan 0 data
          @endif
        </div>
        <div>
          {{ $subKegiatans->links('pagination::bootstrap-5') }}
        </div>
      </div>
    </div>
  </div>
@endsection
