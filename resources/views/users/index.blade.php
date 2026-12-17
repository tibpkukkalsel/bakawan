@extends('layouts.app')

@section('title', 'Manajemen Pengguna')
@section('page_title', auth()->user()->role === 'pptk' ? 'Manajemen Staf PPTK' : 'Manajemen Pengguna')

@section('content')
  <nav aria-label="breadcrumb" class="mb-3">
    <ol class="breadcrumb mb-0">
      <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
      <li class="breadcrumb-item active" aria-current="page">
        {{ auth()->user()->role === 'pptk' ? 'Staf PPTK' : 'Pengguna' }}
      </li>
    </ol>
  </nav>

  <div class="card shadow-sm">
    <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2 border-bottom py-3">
      <h5 class="mb-0 fw-bold">
        {{ auth()->user()->role === 'pptk' ? 'Daftar Staf Saya' : 'Daftar Pengguna' }}
      </h5>
      <a href="{{ route('users.create') }}" class="btn btn-primary btn-sm">
        <i class="bx bx-plus me-1"></i> Tambah {{ auth()->user()->role === 'pptk' ? 'Staf' : 'Pengguna' }}
      </a>
    </div>

    <div class="card-body pt-4">
      <!-- Table Filter -->
      <form method="GET" action="{{ route('users.index') }}" id="users-filter-form" class="mb-4">
        <div class="row g-3 align-items-center">
          <div class="col-lg-8">
            <div class="d-flex flex-wrap align-items-center gap-2">
              <div class="position-relative" style="width: 250px; max-width: 100%;">
                <span class="position-absolute top-50 start-0 translate-middle-y ps-3 text-muted" style="pointer-events: none;">
                  <i class="bx bx-search"></i>
                </span>
                <input
                  type="text"
                  name="search"
                  class="form-control form-control-sm"
                  style="padding-left: 34px; padding-right: 30px;"
                  placeholder="Cari nama, email, NIP..."
                  value="{{ $filters['search'] }}"
                />
                @if ($filters['search'] !== '')
                  <a
                    href="{{ route('users.index', array_filter(['role' => $filters['role'], 'status' => $filters['status'], 'per_page' => $filters['per_page']])) }}"
                    class="position-absolute top-50 end-0 translate-middle-y pe-2 text-muted"
                    title="Hapus pencarian"
                  >
                    <i class="bx bx-x"></i>
                  </a>
                @endif
              </div>

              @if (auth()->user()->role === 'admin')
                <select name="role" class="form-select form-select-sm" style="width: auto;" onchange="this.form.submit()">
                  <option value="">Semua Role</option>
                  @foreach (['admin', 'kpa', 'bendahara', 'pptk', 'staf'] as $roleOption)
                    <option value="{{ $roleOption }}" @selected($filters['role'] === $roleOption)>
                      {{ strtoupper($roleOption) }}
                    </option>
                  @endforeach
                </select>
              @endif

              <select name="status" class="form-select form-select-sm" style="width: auto;" onchange="this.form.submit()">
                <option value="">Semua Status</option>
                <option value="aktif" @selected($filters['status'] === 'aktif')>Aktif</option>
                <option value="nonaktif" @selected($filters['status'] === 'nonaktif')>Nonaktif</option>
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
              <th>NIP</th>
              <th>Nama &amp; Jabatan</th>
              <th>Email</th>
              <th>Role</th>
              <th>Atasan PPTK</th>
              <th>Status</th>
              <th class="text-end" style="width: 80px;">Aksi</th>
            </tr>
          </thead>
          <tbody>
            @forelse ($users as $index => $item)
              <tr>
                <td>{{ $users->firstItem() + $index }}</td>
                <td>{{ $item->nip ?: '-' }}</td>
                <td>
                  <div class="fw-semibold">{{ $item->name }}</div>
                  @if ($item->jabatan)
                    <small class="text-muted">{{ $item->jabatan }}</small>
                  @endif
                </td>
                <td>{{ $item->email }}</td>
                <td>
                  @php
                    $roleBadge = match ($item->role) {
                        'admin' => 'bg-label-primary',
                        'kpa' => 'bg-label-warning',
                        'bendahara' => 'bg-label-success',
                        'pptk' => 'bg-label-info',
                        default => 'bg-label-secondary',
                    };
                  @endphp
                  <span class="badge {{ $roleBadge }} text-uppercase">{{ $item->role }}</span>
                </td>
                <td>{{ $item->pptk?->name ?? '-' }}</td>
                <td>
                  @if ($item->is_aktif)
                    <span class="badge bg-label-success">Aktif</span>
                  @else
                    <span class="badge bg-label-danger">Nonaktif</span>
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
                      <a class="dropdown-item" href="{{ route('users.edit', $item) }}">
                        <i class="bx bx-edit-alt me-2"></i> Edit
                      </a>
                      @if ($item->id !== auth()->id())
                        <form
                          action="{{ route('users.toggle-active', $item) }}"
                          method="POST"
                          onsubmit="return confirmActionForm(event, this, { title: '{{ $item->is_aktif ? 'Nonaktifkan Akun?' : 'Aktifkan Akun?' }}', text: 'Akun {{ $item->name }} akan {{ $item->is_aktif ? 'dinonaktifkan tanpa menghapus arsip' : 'diaktifkan kembali' }}.', icon: 'question', confirmColor: '{{ $item->is_aktif ? '#ffab00' : '#71dd37' }}', confirmText: 'Ya, {{ $item->is_aktif ? 'Nonaktifkan' : 'Aktifkan' }}' });"
                        >
                          @csrf
                          <button type="submit" class="dropdown-item {{ $item->is_aktif ? 'text-warning' : 'text-success' }}">
                            <i class="bx {{ $item->is_aktif ? 'bx-user-x' : 'bx-user-check' }} me-2"></i>
                            {{ $item->is_aktif ? 'Nonaktifkan Akun' : 'Aktifkan Akun' }}
                          </button>
                        </form>
                      @endif
                      @if (! $item->sudahDipakaiTransaksi())
                        @can('delete', $item)
                          <form
                            action="{{ route('users.destroy', $item) }}"
                            method="POST"
                            onsubmit="return confirmActionForm(event, this, { title: 'Hapus Pengguna?', text: 'Akun {{ $item->name }} akan dihapus permanen.' });"
                          >
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="dropdown-item text-danger">
                              <i class="bx bx-trash me-2"></i> Hapus
                            </button>
                          </form>
                        @endcan
                      @endif
                    </div>
                  </div>
                </td>
              </tr>
            @empty
              <tr>
                <td colspan="8" class="text-center py-4 text-muted">
                  Belum ada data pengguna{{ $filters['search'] !== '' ? ' untuk kata kunci "' . $filters['search'] . '"' : '' }}.
                </td>
              </tr>
            @endforelse
          </tbody>
        </table>
      </div>

      <div class="d-flex flex-column flex-md-row justify-content-between align-items-center pt-3 mt-2 border-top gap-2">
        <div class="text-muted small">
          @if ($users->total() > 0)
            Menampilkan {{ $users->firstItem() }} sampai {{ $users->lastItem() }} dari {{ $users->total() }} data
          @else
            Menampilkan 0 data
          @endif
        </div>
        <div>
          {{ $users->links('pagination::bootstrap-5') }}
        </div>
      </div>
    </div>
  </div>
@endsection
