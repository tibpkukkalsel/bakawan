@extends('layouts.app')

@section('title', 'Master Kode Rekening')
@section('page_title', 'Master Kode Rekening')

@section('content')
  <nav aria-label="breadcrumb" class="mb-3">
    <ol class="breadcrumb mb-0">
      <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
      <li class="breadcrumb-item active" aria-current="page">Kode Rekening</li>
    </ol>
  </nav>

  <div class="card shadow-sm">
    <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2 border-bottom py-3">
      <h5 class="mb-0 fw-bold">Daftar Kode Rekening Belanja</h5>
      <a href="{{ route('kode-rekenings.create') }}" class="btn btn-primary btn-sm">
        <i class="bx bx-plus me-1"></i> Tambah Kode Rekening
      </a>
    </div>

    <div class="card-body pt-4">
      <form method="GET" action="{{ route('kode-rekenings.index') }}" class="mb-4">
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
                  placeholder="Cari kode atau nama rekening..."
                  value="{{ $filters['search'] }}"
                />
                @if ($filters['search'] !== '')
                  <a
                    href="{{ route('kode-rekenings.index', array_filter(['jenis_belanja' => $filters['jenis_belanja'], 'per_page' => $filters['per_page']])) }}"
                    class="position-absolute top-50 end-0 translate-middle-y pe-2 text-muted"
                    title="Hapus pencarian"
                  >
                    <i class="bx bx-x"></i>
                  </a>
                @endif
              </div>

              <select name="jenis_belanja" class="form-select form-select-sm" style="width: auto;" onchange="this.form.submit()">
                <option value="">Semua Jenis Belanja</option>
                @foreach ($jenisBelanjaOptions as $jenis)
                  <option value="{{ $jenis }}" @selected($filters['jenis_belanja'] === $jenis)>
                    {{ $jenis }}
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
              <th style="width: 200px;">Kode Rekening</th>
              <th>Uraian / Nama Rekening</th>
              <th style="width: 210px;">Jenis Belanja</th>
              <th class="text-end" style="width: 80px;">Aksi</th>
            </tr>
          </thead>
          <tbody>
            @forelse ($kodeRekenings as $index => $item)
              @php
                $jenisBadge = match ($item->jenis_belanja) {
                    'Belanja Pegawai' => 'bg-label-info',
                    'Belanja Barang dan Jasa' => 'bg-label-primary',
                    'Belanja Modal' => 'bg-label-warning',
                    default => 'bg-label-secondary',
                };
              @endphp
              <tr>
                <td>{{ $kodeRekenings->firstItem() + $index }}</td>
                <td><span class="fw-semibold">{{ $item->kode }}</span></td>
                <td>{{ $item->nama }}</td>
                <td><span class="badge {{ $jenisBadge }}">{{ $item->jenis_belanja }}</span></td>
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
                      <a class="dropdown-item" href="{{ route('kode-rekenings.edit', $item) }}">
                        <i class="bx bx-edit-alt me-2"></i> Edit
                      </a>
                      <form
                        action="{{ route('kode-rekenings.destroy', $item) }}"
                        method="POST"
                        onsubmit="return confirmActionForm(event, this, { title: 'Hapus Kode Rekening?', text: 'Kode rekening {{ $item->kode }} akan dihapus.' });"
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
                <td colspan="5" class="text-center py-4 text-muted">Belum ada data Kode Rekening.</td>
              </tr>
            @endforelse
          </tbody>
        </table>
      </div>

      <div class="d-flex flex-column flex-md-row justify-content-between align-items-center pt-3 mt-2 border-top gap-2">
        <div class="text-muted small">
          @if ($kodeRekenings->total() > 0)
            Menampilkan {{ $kodeRekenings->firstItem() }} sampai {{ $kodeRekenings->lastItem() }} dari {{ $kodeRekenings->total() }} data
          @else
            Menampilkan 0 data
          @endif
        </div>
        <div>
          {{ $kodeRekenings->links('pagination::bootstrap-5') }}
        </div>
      </div>
    </div>
  </div>
@endsection
