@extends('layouts.app')

@section('title', 'Master Rekanan')
@section('page_title', 'Master Rekanan')

@section('content')
  <nav aria-label="breadcrumb" class="mb-3">
    <ol class="breadcrumb mb-0">
      <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
      <li class="breadcrumb-item active" aria-current="page">Master Rekanan</li>
    </ol>
  </nav>

  <div class="card shadow-sm">
    <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2 border-bottom py-3">
      <h5 class="mb-0 fw-bold">Daftar Rekanan</h5>
      <a href="{{ route('rekanans.create') }}" class="btn btn-primary btn-sm">
        <i class="bx bx-plus me-1"></i> Tambah Rekanan
      </a>
    </div>

    <div class="card-body pt-4">
      <!-- Table Filter -->
      <form method="GET" action="{{ route('rekanans.index') }}" class="mb-4">
        <div class="row g-3 align-items-center">
          <div class="col-lg-8">
            <div class="d-flex flex-wrap align-items-center gap-2">
              <div class="position-relative" style="width: 260px; max-width: 100%;">
                <span class="position-absolute top-50 start-0 translate-middle-y ps-3 text-muted" style="pointer-events: none;">
                  <i class="bx bx-search"></i>
                </span>
                <input
                  type="text"
                  name="search"
                  class="form-control form-control-sm"
                  style="padding-left: 34px; padding-right: 30px;"
                  placeholder="Cari nama, pimpinan, NPWP..."
                  value="{{ $filters['search'] }}"
                />
                @if ($filters['search'] !== '')
                  <a
                    href="{{ route('rekanans.index', array_filter(['jenis' => $filters['jenis'], 'per_page' => $filters['per_page']])) }}"
                    class="position-absolute top-50 end-0 translate-middle-y pe-2 text-muted"
                    title="Hapus pencarian"
                  >
                    <i class="bx bx-x"></i>
                  </a>
                @endif
              </div>

              <select name="jenis" class="form-select form-select-sm" style="width: auto;" onchange="this.form.submit()">
                <option value="">Semua Jenis</option>
                <option value="toko_cv" @selected($filters['jenis'] === 'toko_cv')>Toko / CV / PT</option>
                <option value="perorangan" @selected($filters['jenis'] === 'perorangan')>Perorangan</option>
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
      <!-- /Table Header -->

      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
          <thead class="table-light">
            <tr>
              <th style="width: 60px;">No</th>
              <th>Nama Rekanan</th>
              <th>Jenis</th>
              <th>NPWP</th>
              <th>Rekening Bank</th>
              <th class="text-end" style="width: 80px;">Aksi</th>
            </tr>
          </thead>
          <tbody>
            @forelse ($rekanans as $index => $item)
              <tr>
                <td>{{ $rekanans->firstItem() + $index }}</td>
                <td>
                  <div class="fw-semibold">{{ $item->nama_rekanan }}</div>
                  @if ($item->nama_pimpinan)
                    <small class="text-muted">Pimpinan: {{ $item->nama_pimpinan }}</small>
                  @endif
                </td>
                <td>
                  <span class="badge {{ $item->jenis === 'toko_cv' ? 'bg-label-info' : 'bg-label-primary' }}">
                    {{ $item->jenis === 'toko_cv' ? 'Toko / CV' : 'Perorangan' }}
                  </span>
                </td>
                <td>{{ $item->npwp ?: '-' }}</td>
                <td>
                  @if ($item->nama_bank || $item->no_rekening)
                    <div>{{ $item->nama_bank ?: '-' }} &middot; {{ $item->no_rekening ?: '-' }}</div>
                    @if ($item->atas_nama_rekening)
                      <small class="text-muted">a.n. {{ $item->atas_nama_rekening }}</small>
                    @endif
                  @else
                    -
                  @endif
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
                      <a class="dropdown-item" href="{{ route('rekanans.edit', $item) }}">
                        <i class="bx bx-edit-alt me-2"></i> Edit
                      </a>
                      <form
                        action="{{ route('rekanans.destroy', $item) }}"
                        method="POST"
                        onsubmit="return confirmActionForm(event, this, { title: 'Hapus Rekanan?', text: 'Data rekanan {{ $item->nama_rekanan }} akan dihapus.' });"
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
                <td colspan="6" class="text-center py-4 text-muted">
                  Belum ada data rekanan{{ $filters['search'] !== '' ? ' untuk kata kunci "' . $filters['search'] . '"' : '' }}.
                </td>
              </tr>
            @endforelse
          </tbody>
        </table>
      </div>

      <div class="d-flex flex-column flex-md-row justify-content-between align-items-center pt-3 mt-2 border-top gap-2">
        <div class="text-muted small">
          @if ($rekanans->total() > 0)
            Menampilkan {{ $rekanans->firstItem() }} sampai {{ $rekanans->lastItem() }} dari {{ $rekanans->total() }} data
          @else
            Menampilkan 0 data
          @endif
        </div>
        <div>
          {{ $rekanans->links('pagination::bootstrap-5') }}
        </div>
      </div>
    </div>
  </div>
@endsection
