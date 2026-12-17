@extends('layouts.app')

@section('title', 'Mapping PPTK - Sub Kegiatan')
@section('page_title', 'Mapping PPTK - Sub Kegiatan')

@section('content')
  <nav aria-label="breadcrumb" class="mb-3">
    <ol class="breadcrumb mb-0">
      <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
      <li class="breadcrumb-item active" aria-current="page">Mapping PPTK &ndash; Sub Kegiatan</li>
    </ol>
  </nav>

  <div class="card shadow-sm">
    <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2 border-bottom py-3">
      <div>
        <h5 class="mb-0 fw-bold">
          Mapping PPTK &ndash; Sub Kegiatan
          @if ($tahunAnggaran)
            <span class="badge bg-label-primary ms-2">TA {{ $tahunAnggaran->tahun }}</span>
          @endif
        </h5>
        <small class="text-muted">
          1 PPTK dapat memegang banyak Sub Kegiatan; 1 Sub Kegiatan hanya dipegang 1 PPTK aktif per tahun anggaran.
        </small>
      </div>
    </div>

    <div class="card-body pt-4">
      @if (! $tahunAnggaran)
        <div class="alert alert-warning mb-0">
          Belum ada Tahun Anggaran aktif. Silakan buat atau aktifkan Tahun Anggaran terlebih dahulu di menu
          <a href="{{ route('tahun-anggarans.index') }}" class="fw-semibold">Master Tahun Anggaran</a>.
        </div>
      @else
        <form method="GET" action="{{ route('pptk-sub-kegiatans.index') }}" class="mb-4">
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
                    placeholder="Cari kode atau nama sub kegiatan..."
                    value="{{ $filters['search'] }}"
                  />
                  @if ($filters['search'] !== '')
                    <a
                      href="{{ route('pptk-sub-kegiatans.index', array_filter(['pptk_filter' => $filters['pptk_filter'], 'per_page' => $filters['per_page']])) }}"
                      class="position-absolute top-50 end-0 translate-middle-y pe-2 text-muted"
                      title="Hapus pencarian"
                    >
                      <i class="bx bx-x"></i>
                    </a>
                  @endif
                </div>

                <select name="pptk_filter" class="form-select form-select-sm" style="width: auto;" onchange="this.form.submit()">
                  <option value="">Semua PPTK</option>
                  <option value="belum" @selected($filters['pptk_filter'] === 'belum')>Belum Ditetapkan</option>
                  @foreach ($allPptks as $pptkOption)
                    <option value="{{ $pptkOption->id }}" @selected((string) $filters['pptk_filter'] === (string) $pptkOption->id)>
                      {{ $pptkOption->name }}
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
                <th style="width: 170px;">Kode</th>
                <th>Sub Kegiatan</th>
                <th>PPTK Penanggung Jawab</th>
                <th class="text-end" style="width: 170px;">Aksi</th>
              </tr>
            </thead>
            <tbody>
              @forelse ($subKegiatans as $index => $sub)
                @php
                  $mapping = $sub->pptkSubKegiatans->first();
                  $currentPptk = $mapping?->pptk;
                @endphp
                <tr>
                  <td>{{ $subKegiatans->firstItem() + $index }}</td>
                  <td><span class="fw-semibold">{{ $sub->kode }}</span></td>
                  <td>
                    <div class="fw-semibold">{{ $sub->nama }}</div>
                    <small class="text-muted">
                      {{ $sub->kegiatan?->nama ?? '-' }}
                    </small>
                  </td>
                  <td>
                    @if ($currentPptk)
                      <div class="fw-semibold">{{ $currentPptk->name }}</div>
                      <small class="text-muted">
                        NIP: {{ $currentPptk->nip ?: '-' }}
                        @if (! $currentPptk->is_aktif)
                          <span class="badge bg-label-danger ms-1">Nonaktif</span>
                        @endif
                      </small>
                    @else
                      <span class="badge bg-label-warning">Belum Ditetapkan</span>
                    @endif
                  </td>
                  <td class="text-end">
                    <button
                      type="button"
                      class="btn btn-sm {{ $currentPptk ? 'btn-outline-primary' : 'btn-primary' }}"
                      data-bs-toggle="modal"
                      data-bs-target="#assignPptkModal"
                      data-sub-id="{{ $sub->id }}"
                      data-sub-label="{{ $sub->kode }} - {{ $sub->nama }}"
                      data-current-pptk-id="{{ $currentPptk?->id ?? '' }}"
                      data-current-pptk-name="{{ $currentPptk?->name ?? '' }}"
                    >
                      <i class="bx bx-transfer-alt me-1"></i>
                      {{ $currentPptk ? 'Ganti PPTK' : 'Tetapkan PPTK' }}
                    </button>
                    @if ($mapping)
                      <form
                        action="{{ route('pptk-sub-kegiatans.destroy', $mapping) }}"
                        method="POST"
                        class="d-inline"
                        onsubmit="return confirmActionForm(event, this, { title: 'Lepas Mapping PPTK?', text: 'Sub Kegiatan {{ $sub->kode }} tidak lagi memiliki PPTK aktif.' });"
                      >
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-sm btn-outline-danger" title="Lepas Mapping">
                          <i class="bx bx-unlink"></i>
                        </button>
                      </form>
                    @endif
                  </td>
                </tr>
              @empty
                <tr>
                  <td colspan="5" class="text-center py-4 text-muted">
                    Belum ada data Sub Kegiatan. Tambahkan terlebih dahulu di menu Master Sub Kegiatan.
                  </td>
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
      @endif
    </div>
  </div>

  <!-- Modal Tetapkan / Ganti PPTK -->
  <div class="modal fade" id="assignPptkModal" tabindex="-1" aria-labelledby="assignPptkModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content">
        <form method="POST" action="{{ route('pptk-sub-kegiatans.assign') }}">
          @csrf
          <input type="hidden" name="sub_kegiatan_id" id="modal-sub-kegiatan-id" value="{{ old('sub_kegiatan_id') }}" />

          <div class="modal-header border-bottom">
            <h5 class="modal-title fw-bold" id="assignPptkModalLabel">Tetapkan / Ganti PPTK</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
          </div>

          <div class="modal-body">
            <div class="mb-3">
              <label class="form-label text-muted small mb-1">Sub Kegiatan</label>
              <div class="fw-semibold" id="modal-sub-label">-</div>
            </div>

            <div class="mb-3" id="modal-current-pptk-wrapper" style="display: none;">
              <label class="form-label text-muted small mb-1">PPTK Saat Ini (Lama)</label>
              <div class="fw-semibold text-primary" id="modal-current-pptk-name">-</div>
            </div>

            <div class="mb-3">
              <label for="modal-pptk-id" class="form-label">Pilih PPTK Baru <span class="text-danger">*</span></label>
              <select
                id="modal-pptk-id"
                name="pptk_id"
                class="form-select @error('pptk_id') is-invalid @enderror"
                required
              >
                <option value="">-- Pilih PPTK Aktif --</option>
                @foreach ($pptks as $pptkOption)
                  <option value="{{ $pptkOption->id }}" @selected((string) old('pptk_id') === (string) $pptkOption->id)>
                    {{ $pptkOption->name }} {{ $pptkOption->nip ? "({$pptkOption->nip})" : '' }}
                  </option>
                @endforeach
              </select>
              @error('pptk_id')
                <div class="invalid-feedback">{{ $message }}</div>
              @enderror
            </div>

            <div id="modal-replacement-options" class="border rounded p-3 bg-light" style="display: none;">
              <div class="fw-semibold small text-dark mb-2">
                <i class="bx bx-info-circle me-1 text-primary"></i> Opsi Pergantian PPTK di Tengah Tahun
              </div>

              <div class="form-check mb-2">
                <input
                  class="form-check-input"
                  type="checkbox"
                  id="pindahkan_staf"
                  name="pindahkan_staf"
                  value="1"
                  checked
                />
                <label class="form-check-label small" for="pindahkan_staf">
                  Pindahkan seluruh akun <strong>Staf</strong> di bawah PPTK Lama ke PPTK Baru
                </label>
              </div>

              <div class="form-check mb-0">
                <input
                  class="form-check-input"
                  type="checkbox"
                  id="alihkan_spj"
                  name="alihkan_spj"
                  value="1"
                  checked
                />
                <label class="form-check-label small" for="alihkan_spj">
                  Alihkan SPJ berstatus <strong>draft / ditolak</strong> pada Sub Kegiatan ini ke PPTK Baru
                  <span class="text-muted d-block">(Arsip SPJ yang sudah disetujui / dibayar tetap utuh milik PPTK Lama)</span>
                </label>
              </div>
            </div>
          </div>

          <div class="modal-footer border-top">
            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
            <button type="submit" class="btn btn-primary">
              <i class="bx bx-save me-1"></i> Simpan Mapping
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>
@endsection

@push('scripts')
  <script>
    document.addEventListener('DOMContentLoaded', function () {
      const assignModal = document.getElementById('assignPptkModal');
      if (! assignModal) {
        return;
      }

      assignModal.addEventListener('show.bs.modal', function (event) {
        const button = event.relatedTarget;
        if (! button) {
          return;
        }

        const subId = button.getAttribute('data-sub-id');
        const subLabel = button.getAttribute('data-sub-label');
        const currentPptkId = button.getAttribute('data-current-pptk-id');
        const currentPptkName = button.getAttribute('data-current-pptk-name');

        document.getElementById('modal-sub-kegiatan-id').value = subId;
        document.getElementById('modal-sub-label').textContent = subLabel;

        const currentWrapper = document.getElementById('modal-current-pptk-wrapper');
        const replacementOptions = document.getElementById('modal-replacement-options');
        const pptkSelect = document.getElementById('modal-pptk-id');

        if (currentPptkId) {
          currentWrapper.style.display = 'block';
          document.getElementById('modal-current-pptk-name').textContent = currentPptkName;
          replacementOptions.style.display = 'block';
          pptkSelect.value = currentPptkId;
        } else {
          currentWrapper.style.display = 'none';
          replacementOptions.style.display = 'none';
          pptkSelect.value = '';
        }
      });
    });
  </script>
@endpush
