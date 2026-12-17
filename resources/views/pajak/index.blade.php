@extends('layouts.app')

@section('title', 'Rekap & Penyetoran Pajak')
@section('page_title', 'Rekap & Penyetoran Pajak SPJ (NTPN)')

@section('content')
  <nav aria-label="breadcrumb" class="mb-3">
    <ol class="breadcrumb mb-0">
      <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
      <li class="breadcrumb-item active" aria-current="page">Rekap Pajak</li>
    </ol>
  </nav>

  @if ($errors->any())
    <div class="alert alert-danger">
      <ul class="mb-0 small">
        @foreach ($errors->all() as $error)
          <li>{{ $error }}</li>
        @endforeach
      </ul>
    </div>
  @endif

  <!-- Kartu Ringkasan Pajak -->
  <div class="row g-3 mb-4">
    <div class="col-md-4">
      <div class="card border-0 shadow-sm h-100" style="border-left: 4px solid #59c7d8 !important;">
        <div class="card-body">
          <div class="text-muted small fw-semibold mb-1">Total Pajak Dipungut</div>
          <h4 class="fw-bold text-primary mb-0">Rp {{ number_format($summary['total_dipungut'], 2, ',', '.') }}</h4>
          <small class="text-muted">Dari seluruh SPJ berstatus dibayar</small>
        </div>
      </div>
    </div>

    <div class="col-md-4">
      <div class="card border-0 shadow-sm h-100" style="border-left: 4px solid #71dd37 !important;">
        <div class="card-body">
          <div class="text-muted small fw-semibold mb-1">Total Sudah Disetor</div>
          <h4 class="fw-bold text-success mb-0">Rp {{ number_format($summary['total_sudah_disetor'], 2, ',', '.') }}</h4>
          <small class="text-muted">Sudah memiliki ID Billing &amp; NTPN</small>
        </div>
      </div>
    </div>

    <div class="col-md-4">
      <div
        class="card border-0 shadow-sm h-100"
        style="border-left: 4px solid {{ $summary['total_belum_disetor'] > 0 ? '#ffab00' : '#71dd37' }} !important; {{ $summary['total_belum_disetor'] > 0 ? 'background-color: #fffdf5;' : '' }}"
      >
        <div class="card-body">
          <div class="text-muted small fw-semibold mb-1">
            Total Pajak Belum Disetor
            @if ($summary['count_belum_disetor'] > 0)
              <span class="badge bg-warning text-dark ms-1">{{ $summary['count_belum_disetor'] }} item</span>
            @endif
          </div>
          <h4 class="fw-bold {{ $summary['total_belum_disetor'] > 0 ? 'text-warning' : 'text-success' }} mb-0">
            Rp {{ number_format($summary['total_belum_disetor'], 2, ',', '.') }}
          </h4>
          <small class="text-muted">Wajib segera disetor &amp; diinput NTPN</small>
        </div>
      </div>
    </div>
  </div>

  <!-- Daftar Pajak -->
  <div class="card shadow-sm">
    <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2 border-bottom py-3">
      <div>
        <h5 class="mb-0 fw-bold">
          Daftar Pajak SPJ
          @if ($tahunAnggaran)
            <span class="badge bg-label-primary ms-2">{{ $tahunAnggaran->tahun }}</span>
          @endif
        </h5>
        <small class="text-muted">Kelola penyetoran PPN, PPh 21/22/23, Pajak Daerah, ID Billing, dan NTPN</small>
      </div>

      <a href="{{ route('pajak.cetak', array_filter($filters)) }}" target="_blank" class="btn btn-outline-secondary btn-sm">
        <i class="bx bx-printer me-1"></i> Cetak Rekap Pajak
      </a>
    </div>

    <div class="card-body pt-4">
      <form method="GET" action="{{ url()->current() }}" class="row g-2 align-items-end mb-4">
        <div class="col-md-3">
          <label class="form-label small text-muted mb-1">Bulan SPJ</label>
          <select name="bulan" class="form-select form-select-sm" onchange="this.form.submit()">
            <option value="">Semua Bulan</option>
            @foreach (range(1, 12) as $m)
              <option value="{{ $m }}" @selected((int) ($filters['bulan'] ?? 0) === $m)>
                {{ \Carbon\Carbon::create(2026, $m, 1)->translatedFormat('F') }}
              </option>
            @endforeach
          </select>
        </div>

        <div class="col-md-3">
          <label class="form-label small text-muted mb-1">Jenis Pajak</label>
          <select name="jenis_pajak" class="form-select form-select-sm" onchange="this.form.submit()">
            <option value="">Semua Jenis Pajak</option>
            @foreach (\App\Models\SpjPajak::JENIS_PAJAK as $jp)
              <option value="{{ $jp }}" @selected($filters['jenis_pajak'] === $jp)>{{ $jp }}</option>
            @endforeach
          </select>
        </div>

        <div class="col-md-3">
          <label class="form-label small text-muted mb-1">Status Setor</label>
          <select name="status_setor" class="form-select form-select-sm" onchange="this.form.submit()">
            <option value="">Semua Status</option>
            <option value="belum_disetor" @selected($filters['status_setor'] === 'belum_disetor')>Belum Disetor</option>
            <option value="sudah_disetor" @selected($filters['status_setor'] === 'sudah_disetor')>Sudah Disetor</option>
          </select>
        </div>

        <div class="col-md-3 d-flex gap-2">
          <button type="submit" class="btn btn-sm btn-outline-primary w-100">
            <i class="bx bx-filter-alt me-1"></i> Terapkan
          </button>
          @if (! empty(array_filter($filters)))
            <a href="{{ url()->current() }}" class="btn btn-sm btn-outline-secondary">Reset</a>
          @endif
        </div>
      </form>

      <div class="table-responsive">
        <table class="table table-hover table-sm align-middle">
          <thead class="table-light">
            <tr>
              <th style="width: 45px;">No</th>
              <th>Nomor &amp; Uraian SPJ</th>
              <th>Jenis Pajak</th>
              <th class="text-end">Persen</th>
              <th class="text-end">Nominal</th>
              <th>ID Billing &amp; NTPN</th>
              <th>Tgl Setor</th>
              <th>Status</th>
              <th>Bukti</th>
              @if ($canSetorPajak)
                <th class="text-end">Aksi</th>
              @endif
            </tr>
          </thead>
          <tbody>
            @forelse ($pajaks as $pajak)
              <tr>
                <td>{{ $loop->iteration }}</td>
                <td style="max-width: 260px;">
                  <a href="{{ route('spj.show', $pajak->spj) }}" class="fw-semibold text-decoration-none">
                    {{ $pajak->spj->nomor_spj ?: '(Tanpa No. SPJ)' }}
                  </a>
                  <small class="d-block text-muted text-truncate" title="{{ $pajak->spj->uraian }}">
                    {{ $pajak->spj->uraian }}
                  </small>
                </td>
                <td class="fw-semibold">{{ $pajak->jenis_pajak }}</td>
                <td class="text-end">{{ number_format((float) $pajak->persen, 2, ',', '.') }}%</td>
                <td class="text-end fw-bold">Rp {{ number_format((float) $pajak->nominal, 2, ',', '.') }}</td>
                <td>
                  @if ($pajak->id_billing || $pajak->ntpn)
                    <div class="small">Billing: <strong>{{ $pajak->id_billing ?: '-' }}</strong></div>
                    <div class="small text-success">NTPN: <strong>{{ $pajak->ntpn ?: '-' }}</strong></div>
                  @else
                    <span class="text-muted">-</span>
                  @endif
                </td>
                <td>{{ $pajak->tanggal_setor?->format('d/m/Y') ?? '-' }}</td>
                <td>
                  <span class="badge {{ $pajak->status_setor === 'sudah_disetor' ? 'bg-label-success' : 'bg-label-warning' }}">
                    {{ $pajak->status_setor === 'sudah_disetor' ? 'Sudah Disetor' : 'Belum Disetor' }}
                  </span>
                </td>
                <td>
                  @if ($pajak->bukti_setor_path)
                    <a href="{{ asset('storage/' . $pajak->bukti_setor_path) }}" target="_blank" class="btn btn-xs btn-outline-info">
                      Lihat
                    </a>
                  @else
                    <span class="text-muted">-</span>
                  @endif
                </td>
                @if ($canSetorPajak)
                  <td class="text-end">
                    @if ($pajak->status_setor === 'belum_disetor')
                      <button
                        type="button"
                        class="btn btn-xs btn-primary btn-setor-pajak"
                        data-action="{{ route('bendahara.rekap-pajak.setor', $pajak) }}"
                        data-label="{{ $pajak->jenis_pajak }} - Rp {{ number_format((float) $pajak->nominal, 2, ',', '.') }}"
                        data-spj="{{ $pajak->spj->nomor_spj ?: $pajak->spj->uraian }}"
                        data-id-billing="{{ $pajak->id_billing }}"
                        data-bs-toggle="modal"
                        data-bs-target="#setorPajakModal"
                      >
                        Input Setor Pajak
                      </button>
                    @else
                      <span class="badge bg-label-secondary"><i class="bx bx-check"></i> Lunas</span>
                    @endif
                  </td>
                @endif
              </tr>
            @empty
              <tr>
                <td colspan="{{ $canSetorPajak ? 10 : 9 }}" class="text-center text-muted py-4">
                  Belum ada data pajak SPJ pada filter terpilih.
                </td>
              </tr>
            @endforelse
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <!-- Modal Input Setor Pajak -->
  @if ($canSetorPajak)
    <div class="modal fade" id="setorPajakModal" tabindex="-1" aria-hidden="true">
      <div class="modal-dialog">
        <div class="modal-content">
          <form
            method="POST"
            id="setor-pajak-form"
            enctype="multipart/form-data"
            onsubmit="return confirmActionForm(event, this, { title: 'Simpan Setor Pajak?', text: 'Status pajak menjadi Sudah Disetor dan transaksi setor_pajak dicatat otomatis ke BKU.', icon: 'question', confirmColor: '#59c7d8', confirmText: 'Ya, Simpan Setor Pajak' });"
          >
            @csrf
            <div class="modal-header border-bottom">
              <h5 class="modal-title fw-bold">Input Setor Pajak (ID Billing &amp; NTPN)</h5>
              <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body pt-3">
              <div class="alert alert-info py-2 small mb-3">
                <div class="fw-bold" id="modal-pajak-label">-</div>
                <div class="text-muted" id="modal-pajak-spj">-</div>
              </div>

              <div class="mb-3">
                <label for="id_billing" class="form-label">ID Billing <span class="text-danger">*</span></label>
                <input type="text" id="id_billing" name="id_billing" class="form-control" required maxlength="30" />
              </div>

              <div class="mb-3">
                <label for="ntpn" class="form-label">NTPN <span class="text-danger">*</span></label>
                <input type="text" id="ntpn" name="ntpn" class="form-control" required maxlength="30" />
              </div>

              <div class="row g-2 mb-3">
                <div class="col-md-6">
                  <label for="tanggal_setor" class="form-label">Tanggal Setor <span class="text-danger">*</span></label>
                  <input type="date" id="tanggal_setor" name="tanggal_setor" class="form-control" value="{{ now()->toDateString() }}" required />
                </div>
                <div class="col-md-6">
                  <label for="setor_nomor_bku" class="form-label">Nomor BKU <span class="text-danger">*</span></label>
                  <input type="text" id="setor_nomor_bku" name="nomor_bku" class="form-control" required maxlength="50" />
                </div>
              </div>

              <div class="mb-3">
                <label for="setor_kanal_kas" class="form-label">Kanal Kas <span class="text-danger">*</span></label>
                <select id="setor_kanal_kas" name="kanal_kas" class="form-select" required>
                  <option value="bank">Bank</option>
                  <option value="tunai">Tunai</option>
                </select>
              </div>

              <div class="mb-0">
                <label for="bukti_setor" class="form-label">Bukti Setor (PDF/JPG/PNG, maks 5MB)</label>
                <input type="file" id="bukti_setor" name="bukti_setor" accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png" class="form-control" />
              </div>
            </div>
            <div class="modal-footer border-top">
              <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
              <button type="submit" class="btn btn-primary">Simpan &amp; Catat BKU</button>
            </div>
          </form>
        </div>
      </div>
    </div>
  @endif
@endsection

@push('scripts')
  <script>
    document.addEventListener('DOMContentLoaded', function () {
      const form = document.getElementById('setor-pajak-form');
      const labelEl = document.getElementById('modal-pajak-label');
      const spjEl = document.getElementById('modal-pajak-spj');
      const idBillingInput = document.getElementById('id_billing');

      document.querySelectorAll('.btn-setor-pajak').forEach(function (btn) {
        btn.addEventListener('click', function () {
          if (form) {
            form.action = this.dataset.action || '';
          }
          if (labelEl) {
            labelEl.textContent = this.dataset.label || '';
          }
          if (spjEl) {
            spjEl.textContent = 'SPJ: ' + (this.dataset.spj || '-');
          }
          if (idBillingInput) {
            idBillingInput.value = this.dataset.idBilling || '';
          }
        });
      });
    });
  </script>
@endpush
