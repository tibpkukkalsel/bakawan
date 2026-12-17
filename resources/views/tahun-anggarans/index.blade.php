@extends('layouts.app')

@section('title', 'Tahun Anggaran')
@section('page_title', 'Tahun Anggaran')

@section('content')
  <nav aria-label="breadcrumb" class="mb-3">
    <ol class="breadcrumb mb-0">
      <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
      <li class="breadcrumb-item active" aria-current="page">Tahun Anggaran</li>
    </ol>
  </nav>

  <div class="card shadow-sm">
    <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2 border-bottom py-3">
      <h5 class="mb-0 fw-bold">Daftar Tahun Anggaran</h5>
      @can('create', App\Models\TahunAnggaran::class)
        <a href="{{ route('tahun-anggarans.create') }}" class="btn btn-primary btn-sm">
          <i class="bx bx-plus me-1"></i> Tambah Tahun Anggaran
        </a>
      @endcan
    </div>

    <div class="card-body pt-4">
      <!-- Table Filter -->
      <form method="GET" action="{{ route('tahun-anggarans.index') }}" class="mb-4">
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
                  placeholder="Cari tahun atau nomor DPA..."
                  value="{{ $filters['search'] }}"
                />
                @if ($filters['search'] !== '')
                  <a
                    href="{{ route('tahun-anggarans.index', array_filter(['status' => $filters['status'], 'per_page' => $filters['per_page']])) }}"
                    class="position-absolute top-50 end-0 translate-middle-y pe-2 text-muted"
                    title="Hapus pencarian"
                  >
                    <i class="bx bx-x"></i>
                  </a>
                @endif
              </div>

              <select name="status" class="form-select form-select-sm" style="width: auto;" onchange="this.form.submit()">
                <option value="">Semua Status Lock</option>
                @foreach (['draft' => 'Draft', 'menunggu_kpa' => 'Menunggu KPA', 'terkunci' => 'Terkunci', 'edit' => 'Edit'] as $key => $label)
                  <option value="{{ $key }}" @selected($filters['status'] === $key)>{{ $label }}</option>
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
      <!-- /Table Header -->

      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
          <thead class="table-light">
            <tr>
              <th style="width: 60px;">No</th>
              <th>Tahun</th>
              <th>Nomor &amp; Tanggal DPA</th>
              <th>Status Lock</th>
              <th>Status Aktif</th>
              <th>Dibuat Oleh</th>
              <th class="text-end" style="width: 80px;">Aksi</th>
            </tr>
          </thead>
          <tbody>
            @forelse ($tahunAnggarans as $index => $item)
              <tr>
                <td>{{ $tahunAnggarans->firstItem() + $index }}</td>
                <td><span class="fw-bold fs-6">{{ $item->tahun }}</span></td>
                <td>
                  <div class="fw-semibold">{{ $item->nomor_dpa ?: 'Belum ada nomor DPA (RKA)' }}</div>
                  @if ($item->tanggal_dpa)
                    <small class="text-muted">{{ $item->tanggal_dpa->format('d/m/Y') }}</small>
                  @endif
                </td>
                <td>
                  @php
                    $badgeClass = match ($item->status) {
                        'terkunci' => 'bg-label-danger',
                        'menunggu_kpa' => 'bg-label-warning',
                        'edit' => 'bg-label-info',
                        default => 'bg-label-secondary',
                    };
                  @endphp
                  <span class="badge {{ $badgeClass }} text-uppercase">{{ str_replace('_', ' ', $item->status) }}</span>
                  @if ($item->catatan_lock)
                    <div class="small text-muted mt-1">{{ $item->catatan_lock }}</div>
                  @endif
                </td>
                <td>
                  @if ($item->is_aktif)
                    <span class="badge bg-label-success">Aktif</span>
                  @else
                    <span class="badge bg-label-secondary">Tidak Aktif</span>
                  @endif
                </td>
                <td>{{ $item->creator?->name ?? '-' }}</td>
                <td class="text-end">
                  @if (auth()->user()->can('update', $item) || auth()->user()->can('delete', $item))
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
                        @can('update', $item)
                          @if (! $item->is_aktif)
                            <form action="{{ route('tahun-anggarans.activate', $item) }}" method="POST">
                              @csrf
                              <button type="submit" class="dropdown-item text-success">
                                <i class="bx bx-check-circle me-2"></i> Jadikan Aktif
                              </button>
                            </form>
                          @endif

                          <form action="{{ route('tahun-anggarans.toggle-lock', $item) }}" method="POST">
                            @csrf
                            <button type="submit" class="dropdown-item text-primary">
                              <i class="bx {{ $item->isTerkunci() ? 'bx-lock-open' : 'bx-lock' }} me-2"></i>
                              {{ $item->isTerkunci() ? 'Buka Kunci (Mode Edit)' : 'Kunci Anggaran' }}
                            </button>
                          </form>

                          <a class="dropdown-item" href="{{ route('tahun-anggarans.edit', $item) }}">
                            <i class="bx bx-edit-alt me-2"></i> Edit
                          </a>
                        @endcan

                        @can('delete', $item)
                          <form
                            action="{{ route('tahun-anggarans.destroy', $item) }}"
                            method="POST"
                            onsubmit="return confirmActionForm(event, this, { title: 'Hapus Tahun Anggaran?', text: 'Tahun Anggaran {{ $item->tahun }} akan dihapus.' });"
                          >
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="dropdown-item text-danger">
                              <i class="bx bx-trash me-2"></i> Hapus
                            </button>
                          </form>
                        @endcan
                      </div>
                    </div>
                  @else
                    <span class="text-muted small">-</span>
                  @endif
                </td>
              </tr>
            @empty
              <tr>
                <td colspan="7" class="text-center py-4 text-muted">
                  Belum ada data Tahun Anggaran.
                </td>
              </tr>
            @endforelse
          </tbody>
        </table>
      </div>

      <div class="d-flex flex-column flex-md-row justify-content-between align-items-center pt-3 mt-2 border-top gap-2">
        <div class="text-muted small">
          @if ($tahunAnggarans->total() > 0)
            Menampilkan {{ $tahunAnggarans->firstItem() }} sampai {{ $tahunAnggarans->lastItem() }} dari {{ $tahunAnggarans->total() }} data
          @else
            Menampilkan 0 data
          @endif
        </div>
        <div>
          {{ $tahunAnggarans->links('pagination::bootstrap-5') }}
        </div>
      </div>
    </div>
  </div>
@endsection
