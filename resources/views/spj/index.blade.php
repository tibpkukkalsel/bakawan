@extends('layouts.app')

@section('title', 'Pengajuan SPJ')
@section('page_title', 'Daftar Pengajuan SPJ')

@section('content')
  <nav aria-label="breadcrumb" class="mb-3">
    <ol class="breadcrumb mb-0">
      <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
      <li class="breadcrumb-item active" aria-current="page">Pengajuan SPJ</li>
    </ol>
  </nav>

  @if ($tahunAnggaran && ! $tahunAnggaran->isTerkunci() && in_array(auth()->user()?->role, ['pptk', 'staf'], true))
    <div class="alert alert-warning mb-4">
      <i class="bx bx-lock-open-alt me-1"></i>
      Pengajuan SPJ baru hanya dapat dibuat saat Tahun Anggaran {{ $tahunAnggaran->tahun }} berstatus
      <strong>TERKUNCI</strong> oleh KPA (status saat ini:
      <span class="text-uppercase fw-bold">{{ str_replace('_', ' ', $tahunAnggaran->status) }}</span>).
    </div>
  @endif

  <!-- Kartu Filter Program, Kegiatan, & Sub Kegiatan (Terpisah di Paling Atas) -->
  <div class="card shadow-sm mb-4">
    <div class="card-header border-bottom py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
      <div>
        <h6 class="mb-0 fw-bold">
          <i class="bx bx-filter-alt me-1 text-primary"></i>
          Filter Program, Kegiatan, &amp; Sub Kegiatan
          @if ($tahunAnggaran)
            <span class="badge bg-label-primary ms-2">TA {{ $tahunAnggaran->tahun }}</span>
          @endif
        </h6>
        <small class="text-muted">Pilih bertahap hingga Sub Kegiatan untuk menampilkan daftar dan membuat SPJ</small>
      </div>
      @if ($selectedProgramId > 0 || $selectedKegiatanId > 0 || $selectedSubKegiatanId > 0)
        <a href="{{ url()->current() }}" class="btn btn-sm btn-outline-secondary">
          <i class="bx bx-reset me-1"></i> Reset Filter
        </a>
      @endif
    </div>
    <div class="card-body pt-3">
      <form method="GET" action="{{ url()->current() }}" id="spj-filter-form">
        <div class="row g-3 align-items-end">
          <div class="col-md-4">
            <label for="spj-filter-program" class="form-label small text-muted mb-1">Program</label>
            <select id="spj-filter-program" name="program_id" class="form-select form-select-sm">
              <option value="">-- Pilih Program ({{ $programs->count() }}) --</option>
              @foreach ($programs as $progOption)
                <option
                  value="{{ $progOption->id }}"
                  title="{{ $progOption->kode }} - {{ $progOption->nama }}"
                  @selected($selectedProgramId === $progOption->id)
                >
                  {{ $progOption->kode }} &ndash; {{ \Illuminate\Support\Str::limit($progOption->nama, 42) }}
                </option>
              @endforeach
            </select>
          </div>

          <div class="col-md-4">
            <label for="spj-filter-kegiatan" class="form-label small text-muted mb-1">Kegiatan</label>
            <select id="spj-filter-kegiatan" name="kegiatan_id" class="form-select form-select-sm">
              <option value="">-- Pilih Kegiatan ({{ $kegiatans->count() }}) --</option>
              @foreach ($kegiatans as $kegOption)
                <option
                  value="{{ $kegOption->id }}"
                  data-program-id="{{ $kegOption->program_id }}"
                  title="{{ $kegOption->kode }} - {{ $kegOption->nama }}"
                  @selected($selectedKegiatanId === $kegOption->id)
                >
                  {{ $kegOption->kode }} &ndash; {{ \Illuminate\Support\Str::limit($kegOption->nama, 42) }}
                </option>
              @endforeach
            </select>
          </div>

          <div class="col-md-4">
            <label for="spj-filter-sub-kegiatan" class="form-label small text-muted mb-1">Sub Kegiatan</label>
            <select id="spj-filter-sub-kegiatan" name="sub_kegiatan_id" class="form-select form-select-sm">
              <option value="">-- Pilih Sub Kegiatan ({{ $subKegiatans->count() }}) --</option>
              @foreach ($subKegiatans as $subOption)
                <option
                  value="{{ $subOption->id }}"
                  data-program-id="{{ $subOption->kegiatan?->program_id }}"
                  data-kegiatan-id="{{ $subOption->kegiatan_id }}"
                  title="{{ $subOption->kode }} - {{ $subOption->nama }}"
                  @selected($selectedSubKegiatanId === $subOption->id)
                >
                  {{ $subOption->kode }} &ndash; {{ \Illuminate\Support\Str::limit($subOption->nama, 42) }}
                </option>
              @endforeach
            </select>
          </div>
        </div>
      </form>
    </div>
  </div>

  <!-- Kartu Daftar Pengajuan SPJ -->
  <div class="card shadow-sm">
    <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2 border-bottom py-3">
      <div>
        <h5 class="mb-0 fw-bold">Daftar Pengajuan SPJ</h5>
        <small class="text-muted">Kelola draft, revisi penolakan, pengajuan ke KPA, dan riwayat pembayaran SPJ</small>
      </div>

      @if ($canCreateSpj)
        @if ($selectedSubKegiatanId > 0)
          <a href="{{ route('spj.create', ['sub_kegiatan_id' => $selectedSubKegiatanId]) }}" class="btn btn-primary">
            <i class="bx bx-plus me-1"></i> Buat SPJ Baru
          </a>
        @else
          <button
            type="button"
            class="btn btn-primary disabled"
            disabled
            title="Pilih Program, Kegiatan, dan Sub Kegiatan terlebih dahulu"
          >
            <i class="bx bx-plus me-1"></i> Buat SPJ Baru
          </button>
        @endif
      @endif
    </div>

    <div class="card-body pt-4">
      @if ($selectedSubKegiatanId === 0)
        <div class="alert alert-info mb-0 py-4 text-center">
          <i class="bx bx-filter-alt fs-3 d-block mb-2"></i>
          <div class="fw-bold mb-1">Filter Program, Kegiatan, &amp; Sub Kegiatan Belum Dipilih</div>
          <small class="text-muted">
            @if ($selectedKegiatanId > 0)
              Silakan pilih <strong>Sub Kegiatan</strong> untuk menampilkan daftar dan membuat SPJ.
            @elseif ($selectedProgramId > 0)
              Silakan pilih <strong>Kegiatan</strong> dan <strong>Sub Kegiatan</strong> untuk menampilkan daftar SPJ.
            @else
              Pilih <strong>Program</strong>, <strong>Kegiatan</strong>, dan <strong>Sub Kegiatan</strong> terlebih dahulu pada kelompok filter di atas untuk menampilkan daftar SPJ.
            @endif
          </small>
        </div>
      @else
        <form method="GET" action="{{ url()->current() }}" class="row g-2 align-items-center mb-4">
          <input type="hidden" name="program_id" value="{{ $selectedProgramId }}" />
          <input type="hidden" name="kegiatan_id" value="{{ $selectedKegiatanId }}" />
          <input type="hidden" name="sub_kegiatan_id" value="{{ $selectedSubKegiatanId }}" />
          <div class="col-md-5">
            <input
              type="text"
              name="search"
              class="form-control form-control-sm"
              placeholder="Cari nomor SPJ, BKU, uraian, rekanan..."
              value="{{ $search }}"
            />
          </div>
          <div class="col-md-4">
            <select name="status" class="form-select form-select-sm" onchange="this.form.submit()">
              <option value="">-- Semua Status --</option>
              @foreach (\App\Models\Spj::STATUS_LABELS as $key => $label)
                <option value="{{ $key }}" @selected($statusFilter === $key)>{{ $label }}</option>
              @endforeach
            </select>
          </div>
          <div class="col-md-3 d-flex gap-2">
            <button type="submit" class="btn btn-sm btn-outline-primary w-100">
              <i class="bx bx-search me-1"></i> Cari
            </button>
            @if ($statusFilter !== '' || $search !== '')
              <a
                href="{{ route(request()->route()->getName(), ['sub_kegiatan_id' => $selectedSubKegiatanId]) }}"
                class="btn btn-sm btn-outline-secondary"
              >
                Reset
              </a>
            @endif
          </div>
        </form>
        <div class="table-responsive">
          <table class="table table-hover align-middle">
            <thead>
              <tr>
                <th style="width: 50px;">No</th>
                <th>Tanggal &amp; Nomor</th>
                <th>Sub Kegiatan &amp; Uraian</th>
                <th>Rekanan</th>
                <th class="text-center">Jenis</th>
                <th class="text-end">Jumlah</th>
                <th>Status</th>
                <th class="text-end" style="width: 90px;">Aksi</th>
              </tr>
            </thead>
            <tbody>
              @forelse ($spjs as $index => $spj)
                <tr>
                  <td>{{ method_exists($spjs, 'firstItem') ? $spjs->firstItem() + $index : $loop->iteration }}</td>
                  <td>
                    <div class="fw-semibold">{{ $spj->tanggal_spj?->format('d/m/Y') }}</div>
                    <small class="text-muted d-block">{{ $spj->nomor_spj ?: '(Tanpa No. SPJ)' }}</small>
                    @if ($spj->nomor_bku)
                      <small class="text-success d-block">BKU: {{ $spj->nomor_bku }}</small>
                    @endif
                  </td>
                  <td style="max-width: 320px;">
                    <div class="fw-semibold text-truncate" title="{{ $spj->subKegiatan?->kode }} - {{ $spj->subKegiatan?->nama }}">
                      {{ $spj->subKegiatan?->kode }} - {{ $spj->subKegiatan?->nama }}
                    </div>
                    <small class="text-muted d-block text-truncate" title="{{ $spj->uraian }}">
                      {{ $spj->uraian }}
                    </small>
                    <small class="text-muted">PPTK: {{ $spj->pptk?->name ?? '-' }}</small>
                  </td>
                  <td>{{ $spj->rekanan?->nama_rekanan ?? '-' }}</td>
                  <td class="text-center">
                    <span class="badge bg-label-dark">{{ $spj->jenis_pembayaran }}</span>
                  </td>
                  <td class="text-end fw-semibold">
                    Rp {{ number_format((float) $spj->total_bruto, 2, ',', '.') }}
                  </td>
                  <td>
                    <span class="badge {{ $spj->statusBadge() }}">{{ $spj->statusLabel() }}</span>
                  </td>
                  <td class="text-end">
                    <div class="dropdown">
                      <button
                        type="button"
                        class="btn btn-sm btn-outline-secondary dropdown-toggle hide-arrow"
                        data-bs-toggle="dropdown"
                        aria-expanded="false"
                      >
                        <i class="bx bx-dots-vertical-rounded"></i>
                      </button>
                      <ul class="dropdown-menu dropdown-menu-end">
                        <li>
                          <a class="dropdown-item" href="{{ route('spj.show', $spj) }}">
                            <i class="bx bx-show me-2"></i> Detail &amp; Log
                          </a>
                        </li>
                        <li>
                          <a class="dropdown-item" href="{{ route('spj.cetak', $spj) }}" target="_blank">
                            <i class="bx bx-printer me-2"></i> Cetak Kuitansi
                          </a>
                        </li>
                        @if (in_array(auth()->user()?->role, ['pptk', 'staf'], true) && $spj->canBeEdited())
                          <li><hr class="dropdown-divider" /></li>
                          <li>
                            <a class="dropdown-item" href="{{ route('spj.edit', $spj) }}">
                              <i class="bx bx-edit-alt me-2"></i> Edit SPJ
                            </a>
                          </li>
                          <li>
                            <form
                              method="POST"
                              action="{{ route('spj.destroy', $spj) }}"
                              onsubmit="return confirmActionForm(event, this, { title: 'Hapus SPJ?', text: 'Draft/revisi SPJ ini beserta rincian dan lampirannya akan dihapus.', icon: 'warning', confirmColor: '#d33', confirmText: 'Ya, Hapus' });"
                            >
                              @csrf
                              @method('DELETE')
                              <button type="submit" class="dropdown-item text-danger">
                                <i class="bx bx-trash me-2"></i> Hapus
                              </button>
                            </form>
                          </li>
                        @endif
                      </ul>
                    </div>
                  </td>
                </tr>
              @empty
                <tr>
                  <td colspan="8" class="text-center text-muted py-4">Belum ada data pengajuan SPJ pada Sub Kegiatan ini.</td>
                </tr>
              @endforelse
            </tbody>
          </table>
        </div>

        @if (method_exists($spjs, 'links'))
          <div class="mt-3">
            {{ $spjs->links() }}
          </div>
        @endif
      @endif
    </div>
  </div>
@endsection

@push('scripts')
  <script>
    document.addEventListener('DOMContentLoaded', function () {
      const filterForm = document.getElementById('spj-filter-form');
      const filterProgram = document.getElementById('spj-filter-program');
      const filterKegiatan = document.getElementById('spj-filter-kegiatan');
      const filterSub = document.getElementById('spj-filter-sub-kegiatan');

      if (filterForm && filterProgram && filterKegiatan && filterSub) {
        filterProgram.addEventListener('change', function () {
          filterKegiatan.value = '';
          filterSub.value = '';
          filterForm.submit();
        });

        filterKegiatan.addEventListener('change', function () {
          filterSub.value = '';
          const opt = filterKegiatan.options[filterKegiatan.selectedIndex];
          if (opt && opt.dataset.programId) {
            filterProgram.value = opt.dataset.programId;
          }
          filterForm.submit();
        });

        filterSub.addEventListener('change', function () {
          const opt = filterSub.options[filterSub.selectedIndex];
          if (opt) {
            if (opt.dataset.programId) {
              filterProgram.value = opt.dataset.programId;
            }
            if (opt.dataset.kegiatanId) {
              filterKegiatan.value = opt.dataset.kegiatanId;
            }
          }
          filterForm.submit();
        });
      }
    });
  </script>
@endpush
