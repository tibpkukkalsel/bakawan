@extends('layouts.app')

@section('title', 'BKU Manual Bendahara')
@section('page_title', 'Buku Kas Umum (BKU) Manual Bendahara')

@section('content')
  <nav aria-label="breadcrumb" class="mb-3">
    <ol class="breadcrumb mb-0">
      <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
      <li class="breadcrumb-item active" aria-current="page">BKU Manual Bendahara</li>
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

  <!-- Kartu Ringkasan Saldo -->
  <div class="row g-3 mb-4">
    <div class="col-md-4">
      <div class="card border-0 shadow-sm h-100" style="border-left: 4px solid #59c7d8 !important;">
        <div class="card-body">
          <div class="text-muted small fw-semibold mb-1">Saldo Rekening Bank</div>
          <h4 class="fw-bold text-primary mb-0">Rp {{ number_format($saldo['saldo_bank'], 2, ',', '.') }}</h4>
          <small class="text-muted">Akumulasi kas kanal Bank TA {{ $tahunAnggaran?->tahun ?? '-' }}</small>
        </div>
      </div>
    </div>

    <div class="col-md-4">
      <div class="card border-0 shadow-sm h-100" style="border-left: 4px solid #03c3ec !important;">
        <div class="card-body">
          <div class="text-muted small fw-semibold mb-1">Saldo Kas Tunai</div>
          <h4 class="fw-bold text-info mb-0">Rp {{ number_format($saldo['saldo_tunai'], 2, ',', '.') }}</h4>
          <small class="text-muted">Akumulasi kas kanal Tunai TA {{ $tahunAnggaran?->tahun ?? '-' }}</small>
        </div>
      </div>
    </div>

    <div class="col-md-4">
      <div class="card border-0 shadow-sm h-100" style="border-left: 4px solid #71dd37 !important;">
        <div class="card-body">
          <div class="text-muted small fw-semibold mb-1">Total Kas Bendahara</div>
          <h4 class="fw-bold text-success mb-0">Rp {{ number_format($saldo['total_kas'], 2, ',', '.') }}</h4>
          <small class="text-muted">Saldo Bank + Saldo Kas Tunai</small>
        </div>
      </div>
    </div>
  </div>

  <!-- Tabel BKU & Filter -->
  <div class="card shadow-sm">
    <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2 border-bottom py-3">
      <div>
        <h5 class="mb-0 fw-bold">
          Buku Kas Umum (BKU)
          @if ($tahunAnggaran)
            <span class="badge bg-label-primary ms-2">{{ $tahunAnggaran->tahun }}</span>
          @endif
        </h5>
        <small class="text-muted">Pencatatan kas Bank &amp; Tunai beserta transaksi otomatis dari SPJ dan Penyetoran Pajak</small>
      </div>

      <div class="d-flex flex-wrap gap-2">
        <a
          href="{{ route('bku.cetak', array_filter($filters)) }}"
          target="_blank"
          class="btn btn-outline-secondary btn-sm"
        >
          <i class="bx bx-printer me-1"></i> Cetak BKU
        </a>
        @if ($canEditBku && $tahunAnggaran)
          <button
            type="button"
            class="btn btn-primary btn-sm"
            data-bs-toggle="modal"
            data-bs-target="#bkuManualModal"
          >
            <i class="bx bx-plus me-1"></i> Catat Transaksi Kas Non-SPJ
          </button>
        @endif
      </div>
    </div>

    <div class="card-body pt-4">
      <form method="GET" action="{{ url()->current() }}" id="bku-filter-form" class="row g-2 align-items-end mb-4">
        <div class="col-md-2">
          <label class="form-label small text-muted mb-1">Bulan</label>
          <select
            name="bulan"
            id="bku-filter-bulan"
            class="form-select form-select-sm"
            onchange="document.getElementById('bku-filter-dari').value = ''; document.getElementById('bku-filter-sampai').value = ''; this.form.submit();"
          >
            <option value="">Semua Bulan</option>
            @foreach (range(1, 12) as $m)
              <option value="{{ $m }}" @selected((int) ($filters['bulan'] ?? 0) === $m)>
                {{ \Carbon\Carbon::create(2026, $m, 1)->translatedFormat('F') }}
              </option>
            @endforeach
          </select>
        </div>

        <div class="col-md-2">
          <label class="form-label small text-muted mb-1">Dari Tanggal</label>
          <input
            type="date"
            name="tanggal_dari"
            id="bku-filter-dari"
            value="{{ $filters['tanggal_dari'] ?? '' }}"
            class="form-control form-control-sm"
            onchange="if (this.value) { document.getElementById('bku-filter-bulan').value = ''; }"
          />
        </div>

        <div class="col-md-2">
          <label class="form-label small text-muted mb-1">Sampai Tanggal</label>
          <input
            type="date"
            name="tanggal_sampai"
            id="bku-filter-sampai"
            value="{{ $filters['tanggal_sampai'] ?? '' }}"
            class="form-control form-control-sm"
            onchange="if (this.value) { document.getElementById('bku-filter-bulan').value = ''; }"
          />
        </div>

        <div class="col-md-3">
          <label class="form-label small text-muted mb-1">Pencarian</label>
          <input
            type="text"
            name="search"
            value="{{ $filters['search'] ?? '' }}"
            class="form-control form-control-sm"
            placeholder="Cari No. BKU, No. Bukti, uraian..."
          />
        </div>

        <div class="col-md-3 d-flex gap-2">
          <button type="submit" class="btn btn-sm btn-outline-primary w-100">
            <i class="bx bx-search me-1"></i> Terapkan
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
              <th>Tanggal</th>
              <th>No. BKU</th>
              <th>No. Bukti</th>
              <th>Uraian &amp; Jenis</th>
              <th>Kanal</th>
              <th class="text-end">Penerimaan</th>
              <th class="text-end">Pengeluaran</th>
              <th class="text-end">Saldo Berjalan</th>
              @if ($canEditBku)
                <th class="text-end" style="width: 70px;">Aksi</th>
              @endif
            </tr>
          </thead>
          <tbody>
            @if (($filters['search'] ?? '') === '' && ($filters['bulan'] !== null || ($filters['tanggal_dari'] ?? '') !== ''))
              <tr class="table-secondary fw-semibold">
                <td colspan="7">{{ $filters['bulan'] !== null ? 'Saldo Awal Bulan Ini' : 'Saldo Awal Periode Ini' }}</td>
                <td class="text-end">Rp {{ number_format($ledger['saldo_awal'], 2, ',', '.') }}</td>
                @if ($canEditBku)
                  <td></td>
                @endif
              </tr>
            @endif

            @forelse ($ledger['rows'] as $row)
              @php
                $isProtected = $row->spj_id !== null || $row->spj_pajak_id !== null;
              @endphp
              <tr>
                <td>{{ $row->tanggal?->format('d/m/Y') }}</td>
                <td class="fw-semibold">{{ $row->nomor_bku }}</td>
                <td>{{ $row->nomor_bukti ?: '-' }}</td>
                <td style="max-width: 340px;">
                  <div>{{ $row->uraian }}</div>
                  <small class="text-muted">
                    {{ strtoupper(str_replace('_', ' ', $row->jenis_transaksi)) }}
                    @if ($row->sumber_dana_kas)
                      &bull; {{ $row->sumber_dana_kas }}
                    @endif
                  </small>
                </td>
                <td>
                  <span class="badge {{ $row->kanal_kas === 'bank' ? 'bg-label-primary' : 'bg-label-info' }} text-uppercase">
                    {{ $row->kanal_kas }}
                  </span>
                </td>
                <td class="text-end text-success fw-semibold">
                  {{ (float) $row->penerimaan > 0 ? 'Rp ' . number_format((float) $row->penerimaan, 2, ',', '.') : '-' }}
                </td>
                <td class="text-end text-danger fw-semibold">
                  {{ (float) $row->pengeluaran > 0 ? 'Rp ' . number_format((float) $row->pengeluaran, 2, ',', '.') : '-' }}
                </td>
                <td class="text-end fw-bold">
                  Rp {{ number_format((float) $row->saldo_berjalan, 2, ',', '.') }}
                </td>
                @if ($canEditBku)
                  <td class="text-end">
                    @if ($isProtected)
                      <span class="badge bg-label-secondary" title="Otomatis dari SPJ/Pajak (tidak dapat dihapus)">
                        <i class="bx bx-lock-alt"></i>
                      </span>
                    @else
                      <form
                        method="POST"
                        action="{{ route('bendahara.bku-manual.destroy', $row) }}"
                        onsubmit="return confirmActionForm(event, this, { title: 'Hapus Transaksi BKU?', text: 'Transaksi manual ini akan dihapus dari BKU.', icon: 'warning', confirmColor: '#d33', confirmText: 'Ya, Hapus' });"
                      >
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-xs btn-outline-danger" title="Hapus Transaksi">
                          <i class="bx bx-trash"></i>
                        </button>
                      </form>
                    @endif
                  </td>
                @endif
              </tr>
            @empty
              <tr>
                <td colspan="{{ $canEditBku ? 9 : 8 }}" class="text-center text-muted py-4">
                  Belum ada transaksi BKU pada filter terpilih.
                </td>
              </tr>
            @endforelse
          </tbody>
          <tfoot class="table-light fw-bold">
            <tr>
              <td colspan="5" class="text-end">Total Mutasi Periode Ini</td>
              <td class="text-end text-success">Rp {{ number_format($ledger['total_penerimaan'], 2, ',', '.') }}</td>
              <td class="text-end text-danger">Rp {{ number_format($ledger['total_pengeluaran'], 2, ',', '.') }}</td>
              <td class="text-end text-primary">Rp {{ number_format($ledger['saldo_akhir'], 2, ',', '.') }}</td>
              @if ($canEditBku)
                <td></td>
              @endif
            </tr>
          </tfoot>
        </table>
      </div>
    </div>
  </div>

  <!-- Modal Input Transaksi Kas Non-SPJ -->
  @if ($canEditBku && $tahunAnggaran)
    <div class="modal fade" id="bkuManualModal" tabindex="-1" aria-hidden="true">
      <div class="modal-dialog modal-lg">
        <div class="modal-content">
          <form
            method="POST"
            action="{{ route('bendahara.bku-manual.store') }}"
            onsubmit="return confirmActionForm(event, this, { title: 'Simpan Transaksi BKU?', text: 'Transaksi akan langsung memperbarui saldo kas Bendahara.', icon: 'question', confirmColor: '#59c7d8', confirmText: 'Ya, Simpan' });"
          >
            @csrf
            <div class="modal-header border-bottom">
              <h5 class="modal-title fw-bold">Catat Transaksi Kas Non-SPJ</h5>
              <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body pt-4">
              <div class="row g-3">
                <div class="col-md-6">
                  <label for="bku_jenis" class="form-label">Jenis Transaksi <span class="text-danger">*</span></label>
                  <select id="bku_jenis" name="jenis_transaksi" class="form-select" required>
                    <option value="sp2d_masuk">1. Penerimaan SP2D (Masuk Bank)</option>
                    <option value="tarik_tunai">2. Penarikan Uang Tunai (Bank &rarr; Tunai)</option>
                    <option value="setor_bank">3. Setor Tunai ke Bank (Tunai &rarr; Bank)</option>
                    <option value="pengembalian_sts">4. Pengembalian STS (Keluar Kas)</option>
                  </select>
                </div>

                <div class="col-md-3" id="group_sumber_dana">
                  <label for="bku_sumber_dana" class="form-label">Sumber Dana <span class="text-danger">*</span></label>
                  <select id="bku_sumber_dana" name="sumber_dana_kas" class="form-select">
                    <option value="UP">UP</option>
                    <option value="GU">GU</option>
                    <option value="TU">TU</option>
                  </select>
                </div>

                <div class="col-md-3 d-none" id="group_kanal_kas">
                  <label for="bku_kanal_kas" class="form-label">Kanal Kas <span class="text-danger">*</span></label>
                  <select id="bku_kanal_kas" name="kanal_kas" class="form-select">
                    <option value="bank">Bank</option>
                    <option value="tunai">Tunai</option>
                  </select>
                </div>

                <div class="col-md-4">
                  <label for="bku_nomor" class="form-label">Nomor BKU <span class="text-danger">*</span></label>
                  <input type="text" id="bku_nomor" name="nomor_bku" class="form-control" required placeholder="BKU-001/2026" />
                </div>

                <div class="col-md-4">
                  <label for="bku_tanggal" class="form-label">Tanggal <span class="text-danger">*</span></label>
                  <input type="date" id="bku_tanggal" name="tanggal" class="form-control" value="{{ now()->toDateString() }}" required />
                </div>

                <div class="col-md-4">
                  <label for="bku_bukti" class="form-label">Nomor SP2D / Cek / STS</label>
                  <input type="text" id="bku_bukti" name="nomor_bukti" class="form-control" placeholder="Opsional" />
                </div>

                <div class="col-md-6">
                  <label for="bku_nominal" class="form-label">Nominal (Rp) <span class="text-danger">*</span></label>
                  <input type="number" step="0.01" min="0.01" id="bku_nominal" name="nominal" class="form-control" required />
                </div>

                <div class="col-md-12">
                  <label for="bku_uraian" class="form-label">Uraian Transaksi <span class="text-danger">*</span></label>
                  <textarea id="bku_uraian" name="uraian" rows="2" class="form-control" required placeholder="Contoh: Penerimaan SP2D UP Tahun Anggaran 2026"></textarea>
                </div>
              </div>
            </div>
            <div class="modal-footer border-top">
              <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
              <button type="submit" class="btn btn-primary">Simpan Transaksi</button>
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
      const jenisEl = document.getElementById('bku_jenis');
      const sumberGroup = document.getElementById('group_sumber_dana');
      const sumberEl = document.getElementById('bku_sumber_dana');
      const kanalGroup = document.getElementById('group_kanal_kas');

      function syncBkuFormFields() {
        if (! jenisEl || ! sumberGroup || ! kanalGroup || ! sumberEl) {
          return;
        }

        const val = jenisEl.value;
        const needSumber = val === 'sp2d_masuk' || val === 'pengembalian_sts';
        const needKanal = val === 'pengembalian_sts';

        sumberGroup.classList.toggle('d-none', ! needSumber);
        kanalGroup.classList.toggle('d-none', ! needKanal);

        if (val === 'pengembalian_sts') {
          Array.from(sumberEl.options).forEach(function (opt) {
            opt.hidden = opt.value === 'GU';
          });
          if (sumberEl.value === 'GU') {
            sumberEl.value = 'UP';
          }
        } else {
          Array.from(sumberEl.options).forEach(function (opt) {
            opt.hidden = false;
          });
        }
      }

      if (jenisEl) {
        jenisEl.addEventListener('change', syncBkuFormFields);
        syncBkuFormFields();
      }
    });
  </script>
@endpush
