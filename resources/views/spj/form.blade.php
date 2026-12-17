@extends('layouts.app')

@section('title', $mode === 'edit' ? 'Edit SPJ' : 'Buat SPJ Baru')
@section('page_title', $mode === 'edit' ? 'Edit Pengajuan SPJ' : 'Buat Pengajuan SPJ Baru')

@push('styles')
  <link rel="stylesheet" href="{{ asset('assets/vendor/libs/select2/select2.min.css') }}" />
  <link rel="stylesheet" href="{{ asset('assets/vendor/libs/select2/select2-bootstrap-5-theme.min.css') }}" />
  <style>
    .select2-container--bootstrap-5 .select2-selection--single {
      min-height: 34px;
      padding-top: 0.25rem;
      padding-bottom: 0.25rem;
      font-size: 0.875rem;
      height: auto;
    }
    .select2-container--bootstrap-5 .select2-selection--single .select2-selection__rendered {
      white-space: normal;
      line-height: 1.35;
      padding-right: 1.25rem;
    }
    .select2-container--bootstrap-5 .select2-dropdown .select2-results__options .select2-results__group {
      background-color: #f5f5f9;
      color: #566a7f;
      font-weight: 700;
      font-size: 0.78rem;
      padding: 0.45rem 0.75rem;
      border-top: 1px solid #eceef1;
      border-bottom: 1px solid #eceef1;
    }
    .select2-container--bootstrap-5 .select2-dropdown .select2-results__options .select2-results__option[role="option"] {
      padding-left: 1.25rem;
      font-size: 0.84rem;
      white-space: normal;
    }
    #spj-details-table th,
    #spj-details-table td {
      padding: 0.65rem 0.55rem;
      vertical-align: middle;
    }
    #spj-details-table .detail-rekening-meta {
      font-size: 0.74rem;
      line-height: 1.3;
      overflow-wrap: anywhere;
    }
    #spj-details-table .detail-pagu-info {
      font-size: 0.77rem;
      line-height: 1.35;
      overflow-wrap: anywhere;
    }
    #spj-details-table .detail-jumlah-cell {
      font-size: 0.78rem;
      line-height: 1.25;
      font-variant-numeric: tabular-nums;
      white-space: normal;
      word-break: break-word;
    }
    #spj-details-table .select2-container {
      width: 100% !important;
      max-width: 100% !important;
    }
    #spj-details-table select.form-select {
      width: 100%;
      max-width: 100%;
      text-overflow: ellipsis;
    }
    #spj-details-table tbody tr.detail-row-locked:not(.table-danger) > td {
      --bs-table-bg: rgba(16, 185, 129, 0.18);
      --bs-table-accent-bg: rgba(16, 185, 129, 0.18);
      background-color: rgba(16, 185, 129, 0.18) !important;
      border-color: rgba(16, 185, 129, 0.32);
    }
    #spj-details-table tbody tr.detail-row-locked:not(.table-danger) > td:first-child {
      box-shadow: inset 4px 0 0 #10b981;
    }
    #spj-details-table tr.detail-row-locked .detail-volume,
    #spj-details-table tr.detail-row-locked .detail-harga-display {
      background-color: rgba(255, 255, 255, 0.65);
      border-color: rgba(16, 185, 129, 0.35);
      color: #566a7f;
      pointer-events: none;
      cursor: not-allowed;
    }
    #spj-details-table th:first-child,
    #spj-details-table td:first-child {
      padding-left: 0.35rem;
      padding-right: 0.35rem;
      white-space: nowrap;
    }
    @media (min-width: 992px) {
      #spj-details-table {
        table-layout: fixed;
        width: 100%;
      }
      #spj-details-table .col-no { width: 5%; }
      #spj-details-table .col-rincian { width: 33%; }
      #spj-details-table .col-pagu { width: 20%; }
      #spj-details-table .col-volume { width: 9%; }
      #spj-details-table .col-harga { width: 14%; }
      #spj-details-table .col-jumlah { width: 13%; }
      #spj-details-table .col-aksi { width: 6%; }
    }
    @media (max-width: 991.98px) {
      #spj-details-table {
        min-width: 820px;
      }
    }
  </style>
@endpush

@section('content')
  @php
    $isEdit = $mode === 'edit';
    $formAction = $isEdit ? route('spj.update', $spj) : route('spj.store');

    $existingDetails = old('details');
    if (! is_array($existingDetails)) {
        $existingDetails = $spj->details
            ->map(fn ($d) => [
                'rincian_belanja_id' => $d->rincian_belanja_id,
                'volume' => (float) $d->volume,
                'harga_satuan' => (float) $d->harga_satuan,
                'ppn_persen' => (float) $d->ppn_persen,
            ])
            ->values()
            ->all();
    }

    if ($existingDetails === []) {
        $existingDetails = [[
            'rincian_belanja_id' => '',
            'volume' => 1,
            'harga_satuan' => 0,
            'ppn_persen' => 0,
        ]];
    }

    $existingPajaks = old('pajaks');
    if (! is_array($existingPajaks)) {
        $existingPajaks = $spj->pajaks
            ->map(fn ($p) => [
                'jenis_pajak' => $p->jenis_pajak,
                'id_billing' => $p->id_billing,
                'persen' => (float) $p->persen,
                'nominal' => (float) $p->nominal,
            ])
            ->values()
            ->all();
    }
  @endphp

  <nav aria-label="breadcrumb" class="mb-3">
    <ol class="breadcrumb mb-0">
      <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
      <li class="breadcrumb-item"><a href="{{ $backRoute }}">Pengajuan SPJ</a></li>
      <li class="breadcrumb-item active" aria-current="page">{{ $isEdit ? 'Edit SPJ' : 'Buat Baru' }}</li>
    </ol>
  </nav>

  @if ($errors->any())
    <div class="alert alert-danger">
      <div class="fw-bold mb-1">Periksa kembali isian SPJ:</div>
      <ul class="mb-0 small">
        @foreach ($errors->all() as $error)
          <li>{{ $error }}</li>
        @endforeach
      </ul>
    </div>
  @endif

  @if ($isEdit && in_array($spj->status, ['ditolak_kpa', 'ditolak_bendahara'], true))
    @php
      $lastReject = $spj->verifikasis()->whereIn('aksi', ['tolak_kpa', 'tolak_bendahara'])->latest('id')->first();
    @endphp
    @if ($lastReject)
      @php
        $rejectLabel = $lastReject->aksi === 'tolak_kpa' ? 'VERIFIKASI DITOLAK' : 'DITOLAK BENDAHARA';
      @endphp
      <div class="alert alert-warning">
        <div class="fw-bold mb-1">
          <i class="bx bx-error-circle me-1"></i>
          Catatan Penolakan ({{ $rejectLabel }}):
        </div>
        <div>{{ $lastReject->catatan }}</div>
      </div>
    @endif
  @endif

  <form
    method="POST"
    action="{{ $formAction }}"
    enctype="multipart/form-data"
    id="spj-main-form"
  >
    @csrf
    @if ($isEdit)
      @method('PUT')
    @endif
    <input type="hidden" name="action" id="spj-submit-action" value="draft" />

    <!-- 1. Header SPJ -->
    <div class="card shadow-sm mb-4">
      <div class="card-header border-bottom py-3 d-flex justify-content-between align-items-center">
        <div>
          <h5 class="mb-0 fw-bold">
            Informasi Umum SPJ
            <span class="badge bg-label-primary ms-2">TA {{ $tahunAnggaran->tahun }}</span>
          </h5>
          <small class="text-muted">Lengkapi detail dokumen, rekanan/penerima, dan jenis pembayaran SPJ</small>
        </div>
      </div>
      <div class="card-body pt-4">
        <input
          type="hidden"
          id="sub_kegiatan_id"
          name="sub_kegiatan_id"
          value="{{ $selectedSubKegiatan?->id ?? old('sub_kegiatan_id', $spj->sub_kegiatan_id) }}"
        />

        <div class="mb-4 pb-3 border-bottom">
          <div class="small text-muted mb-1">
            Program: {{ $selectedSubKegiatan?->kegiatan?->program?->nama ?? '-' }} &bull;
            Kegiatan: {{ $selectedSubKegiatan?->kegiatan?->nama ?? '-' }}
          </div>
          <h5 class="fw-bold text-primary mb-0">
            {{ $selectedSubKegiatan?->kode }} &ndash; {{ $selectedSubKegiatan?->nama ?? '-' }}
          </h5>
        </div>

        <div class="row g-3">
          <div class="col-md-5">
            <label for="nomor_spj" class="form-label">Nomor SPJ / Kuitansi</label>
            <input
              type="text"
              id="nomor_spj"
              name="nomor_spj"
              class="form-control"
              value="{{ old('nomor_spj', $spj->nomor_spj) }}"
              placeholder="Contoh: 001/SPJ-GU/BLT/2026"
            />
          </div>

          <div class="col-md-4">
            <label for="tanggal_spj" class="form-label">Tanggal SPJ <span class="text-danger">*</span></label>
            <input
              type="date"
              id="tanggal_spj"
              name="tanggal_spj"
              class="form-control"
              value="{{ old('tanggal_spj', $spj->tanggal_spj?->format('Y-m-d') ?? now()->toDateString()) }}"
              required
            />
          </div>

          <div class="col-md-3">
            <label for="jenis_pembayaran" class="form-label">Jenis Pembayaran <span class="text-danger">*</span></label>
            <select id="jenis_pembayaran" name="jenis_pembayaran" class="form-select" required>
              @foreach (\App\Models\Spj::JENIS_PEMBAYARAN as $jenis)
                <option value="{{ $jenis }}" @selected(old('jenis_pembayaran', $spj->jenis_pembayaran ?? 'GU') === $jenis)>
                  {{ $jenis }}
                </option>
              @endforeach
            </select>
          </div>

          <div class="col-12">
            <label for="uraian" class="form-label">Uraian Pengeluaran / Keterangan SPJ <span class="text-danger">*</span></label>
            <textarea
              id="uraian"
              name="uraian"
              rows="2"
              class="form-control"
              required
              placeholder="Contoh: Pembayaran belanja alat tulis kantor kebutuhan pelatihan..."
            >{{ old('uraian', $spj->uraian) }}</textarea>
          </div>
        </div>
      </div>
    </div>

    <!-- 2. Rincian Belanja (Potong Pagu Live) -->
    <div class="card shadow-sm mb-4">
      <div class="card-header border-bottom py-3">
        <h5 class="mb-0 fw-bold">Rincian Item Belanja (Realisasi Pagu Anggaran)</h5>
        <small class="text-muted">Pilih item RKA/DPA aktif; sistem memvalidasi sisa pagu secara real-time</small>
      </div>
      <div class="card-body p-0">
        <div class="table-responsive">
          <table class="table table-bordered align-middle mb-0" id="spj-details-table">
            <colgroup>
              <col class="col-no" />
              <col class="col-rincian" />
              <col class="col-pagu" />
              <col class="col-volume" />
              <col class="col-harga" />
              <col class="col-jumlah" />
              <col class="col-aksi" />
            </colgroup>
            <thead class="table-light">
              <tr>
                <th class="text-center">No</th>
                <th>Item Belanja DPA (Rincian)</th>
                <th>Info Pagu Real-Time</th>
                <th>Volume</th>
                <th>Harga Satuan (Rp)</th>
                <th class="text-end">Jumlah</th>
                <th class="text-center">Aksi</th>
              </tr>
            </thead>
            <tbody id="spj-details-body"></tbody>
          </table>
        </div>
      </div>
      <div class="card-footer border-top py-2 d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div class="small">
          <span class="text-muted fw-semibold">Total Belanja :</span>
          <span class="fw-bold text-primary ms-1" id="detail-total-belanja">Rp 0,00</span>
        </div>
        <button type="button" class="btn btn-sm btn-outline-primary" id="btn-add-detail">
          <i class="bx bx-plus me-1"></i> Tambah Item Belanja
        </button>
      </div>
    </div>

    <!-- 3. Potongan Pajak (Opsional) -->
    <div class="card shadow-sm mb-4">
      <div class="card-header border-bottom py-3 d-flex justify-content-between align-items-center">
        <div>
          <h5 class="mb-0 fw-bold">Potongan Pajak (Opsional)</h5>
          <small class="text-muted">Tambahkan PPN, PPh 21/22/23, atau Pajak Daerah jika ada</small>
        </div>
        <button type="button" class="btn btn-sm btn-outline-primary" id="btn-add-pajak">
          <i class="bx bx-plus me-1"></i> Tambah Pajak
        </button>
      </div>
      <div class="card-body p-3 pb-4">
        <div class="table-responsive">
          <table class="table align-middle mb-0" id="spj-pajaks-table">
            <thead class="table-light">
              <tr>
                <th style="min-width: 170px;">Jenis Pajak</th>
                <th style="min-width: 200px;">ID Billing</th>
                <th style="width: 115px;">Tarif %</th>
                <th style="min-width: 170px;">Nominal (Rp)</th>
                <th style="width: 56px;"></th>
              </tr>
            </thead>
            <tbody id="spj-pajaks-body"></tbody>
          </table>
        </div>
        <div id="pajak-empty-note" class="text-muted small text-center py-3">
          Belum ada potongan pajak ditambahkan.
        </div>
      </div>
    </div>

    <!-- 4. Ringkasan Nilai SPJ & Pilihan Rekanan -->
    <div class="row g-4 mb-4">
      <div class="col-lg-7">
        <div class="card shadow-sm h-100 border-primary border-opacity-25">
          <div class="card-header border-bottom py-3 bg-light">
            <h5 class="mb-0 fw-bold">Ringkasan Nilai SPJ</h5>
          </div>
          <div class="card-body pt-3">
            <div class="d-flex justify-content-between mb-2">
              <span class="text-muted">Total Bruto</span>
              <span class="fw-bold" id="summary-bruto">Rp 0,00</span>
            </div>
            <div class="d-flex justify-content-between mb-2">
              <span class="text-muted">Total Potongan Pajak</span>
              <span class="fw-semibold text-danger" id="summary-pajak">Rp 0,00</span>
            </div>
            <hr />
            <div class="d-flex justify-content-between align-items-center">
              <span class="fw-bold">Total Netto Dibayarkan</span>
              <h4 class="fw-bold text-primary mb-0" id="summary-netto">Rp 0,00</h4>
            </div>
            <div id="overbudget-alert" class="alert alert-danger py-2 px-3 small mt-3 mb-0 d-none">
              <i class="bx bx-error me-1"></i>
              Ada item yang melebihi sisa pagu anggaran!
            </div>
          </div>
        </div>
      </div>

      <div class="col-lg-5">
        <div class="card shadow-sm h-100">
          <div class="card-header border-bottom py-3">
            <h5 class="mb-0 fw-bold">Rekanan / Penyedia / Penerima</h5>
            <small class="text-muted">Cari dan pilih rekanan penerima pembayaran (opsional)</small>
          </div>
          <div class="card-body pt-3 d-flex flex-column justify-content-center">
            <label for="rekanan_id" class="form-label">Pilih Rekanan / Penerima</label>
            <select id="rekanan_id" name="rekanan_id" class="form-select">
              <option value=""></option>
              @foreach ($rekanans as $rekanan)
                <option
                  value="{{ $rekanan->id }}"
                  @selected((int) old('rekanan_id', $spj->rekanan_id) === $rekanan->id)
                >
                  {{ $rekanan->nama_rekanan }} ({{ $rekanan->jenis === 'perorangan' ? 'Perorangan' : 'Toko/CV' }})
                </option>
              @endforeach
            </select>
          </div>
        </div>
      </div>
    </div>

    <div class="card shadow-sm">
      <div class="card-footer d-flex flex-wrap justify-content-between align-items-center gap-2">
        <a href="{{ $backRoute }}" class="btn btn-outline-secondary">Batal</a>
        <div class="d-flex flex-wrap gap-2">
          <button
            type="submit"
            class="btn btn-outline-primary"
            onclick="document.getElementById('spj-submit-action').value = 'draft'; return confirmActionForm(event, document.getElementById('spj-main-form'), { title: 'Simpan Draft SPJ?', text: 'SPJ akan disimpan sebagai draft dan dapat diedit kembali.', icon: 'question', confirmColor: '#59c7d8', confirmText: 'Ya, Simpan Draft' });"
          >
            <i class="bx bx-save me-1"></i> Simpan Draft
          </button>
          <button
            type="submit"
            class="btn btn-primary"
            id="btn-submit-ajukan"
            onclick="return window.handleAjukanSpjSubmit(event);"
          >
            <i class="bx bx-send me-1"></i> Ajukan ke KPA
          </button>
        </div>
      </div>
    </div>
  </form>
@endsection

@push('scripts')
  <script src="{{ asset('assets/vendor/libs/select2/select2.min.js') }}"></script>
  <script>
    document.addEventListener('DOMContentLoaded', function () {
      let availableRincianItems = @json($initialRincianItems);
      const initialDetails = @json($existingDetails);
      const initialPajaks = @json($existingPajaks);
      const jenisPajakOptions = @json(\App\Models\SpjPajak::JENIS_PAJAK);
      const excludeSpjId = {{ $isEdit ? (int) $spj->id : 'null' }};
      const rincianUrlTemplate = @json(route('spj.rincian-items', ['sub_kegiatan' => '__SUB_ID__']));

      const detailsBody = document.getElementById('spj-details-body');
      const pajaksBody = document.getElementById('spj-pajaks-body');
      const pajakEmptyNote = document.getElementById('pajak-empty-note');
      const subSelect = document.getElementById('sub_kegiatan_id');

      let detailCounter = 0;
      let pajakCounter = 0;

      function formatRupiah(num) {
        return 'Rp ' + new Intl.NumberFormat('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 }).format(num || 0);
      }

      function formatAngka(num) {
        return new Intl.NumberFormat('id-ID', { minimumFractionDigits: 0, maximumFractionDigits: 2 }).format(num || 0);
      }

      function escapeHtml(text) {
        return String(text ?? '')
          .replace(/&/g, '&amp;')
          .replace(/</g, '&lt;')
          .replace(/>/g, '&gt;')
          .replace(/"/g, '&quot;');
      }

      function getSelectedRincianIds(excludeSelectEl) {
        const selected = new Set();
        detailsBody.querySelectorAll('.detail-rincian-select').forEach(function (sel) {
          if (excludeSelectEl && sel === excludeSelectEl) {
            return;
          }
          if (sel.value !== '') {
            selected.add(String(sel.value));
          }
        });
        return selected;
      }

      function buildKelompokOptionsHtml(selectedKelompokId) {
        let html = '<option value="">-- Pilih Grup [#] --</option>';
        const rekeningGroups = new Map();
        const seenKelompok = new Set();

        availableRincianItems.forEach(function (item) {
          const kelIdStr = String(item.kelompok_id || '');
          if (! kelIdStr || seenKelompok.has(kelIdStr)) {
            return;
          }
          seenKelompok.add(kelIdStr);

          const rekKey = (item.kode_rekening || '-') + '||' + (item.nama_rekening || '-');
          if (! rekeningGroups.has(rekKey)) {
            rekeningGroups.set(rekKey, {
              label: (item.kode_rekening || '-') + ' - ' + (item.nama_rekening || '-'),
              items: [],
            });
          }
          rekeningGroups.get(rekKey).items.push({
            id: kelIdStr,
            nama: item.kelompok_nama || '-',
          });
        });

        rekeningGroups.forEach(function (group) {
          html += '<optgroup label="' + escapeHtml(group.label) + '">';
          group.items.forEach(function (kel) {
            const sel = kel.id === String(selectedKelompokId) ? 'selected' : '';
            html += '<option value="' + escapeHtml(kel.id) + '" ' + sel + '>[#] ' + escapeHtml(kel.nama) + '</option>';
          });
          html += '</optgroup>';
        });

        return html;
      }

      function buildKeteranganOptionsHtml(kelompokId, selectedKeteranganId) {
        if (! kelompokId) {
          return '<option value="">-- Pilih [-] (pilih [#] terlebih dahulu) --</option>';
        }

        let html = '<option value="">-- Pilih Sub Grup [-] --</option>';
        const seenKet = new Set();

        availableRincianItems.forEach(function (item) {
          if (String(item.kelompok_id || '') !== String(kelompokId)) {
            return;
          }
          const ketIdStr = String(item.keterangan_id || '');
          if (! ketIdStr || seenKet.has(ketIdStr)) {
            return;
          }
          seenKet.add(ketIdStr);

          const sel = ketIdStr === String(selectedKeteranganId) ? 'selected' : '';
          html += '<option value="' + escapeHtml(ketIdStr) + '" ' + sel + '>[-] ' + escapeHtml(item.keterangan_nama || '-') + '</option>';
        });

        return html;
      }

      function buildRincianOptionsHtml(keteranganId, selectedId, excludedIdsSet) {
        if (! keteranganId) {
          return '<option value=""></option>';
        }

        let html = '<option value=""></option>';
        const excluded = excludedIdsSet || new Set();

        availableRincianItems.forEach(function (item) {
          if (String(item.keterangan_id || '') !== String(keteranganId)) {
            return;
          }
          const itemIdStr = String(item.id);
          if (itemIdStr !== String(selectedId) && excluded.has(itemIdStr)) {
            return;
          }

          const isSelected = itemIdStr === String(selectedId) ? 'selected' : '';
          const spec = item.spesifikasi ? ' (' + item.spesifikasi + ')' : '';
          const shortLabel = item.uraian + spec;
          const satuanText = item.satuan ? ' ' + item.satuan : '';
          const label = shortLabel + ' — Sisa: ' + formatRupiah(item.sisa_pagu) + ' (' + formatAngka(item.sisa_volume) + satuanText + ')';
          html += '<option value="' + item.id + '" data-short-label="' + escapeHtml(shortLabel) + '" ' + isSelected + '>' + escapeHtml(label) + '</option>';
        });

        return html;
      }

      function groupedSelect2Matcher(params, data) {
        const term = (params.term || '').trim().toLowerCase();
        if (term === '') {
          return data;
        }

        if (typeof data.text !== 'undefined' && data.children && data.children.length > 0) {
          if (data.text.toLowerCase().indexOf(term) > -1) {
            return data;
          }

          const matchedChildren = [];
          data.children.forEach(function (child) {
            const matched = groupedSelect2Matcher(params, child);
            if (matched !== null) {
              matchedChildren.push(matched);
            }
          });

          if (matchedChildren.length > 0) {
            const clone = $.extend({}, data, true);
            clone.children = matchedChildren;
            return clone;
          }

          return null;
        }

        if (typeof data.text !== 'undefined' && data.text.toLowerCase().indexOf(term) > -1) {
          return data;
        }

        return null;
      }

      function formatHargaDisplayFromNumber(num) {
        const val = Number(num || 0);
        if (! Number.isFinite(val)) {
          return '0';
        }
        return new Intl.NumberFormat('id-ID', { minimumFractionDigits: 0, maximumFractionDigits: 2 }).format(val);
      }

      function formatHargaLive(rawText) {
        const cleaned = String(rawText ?? '').replace(/[^0-9,]/g, '');
        const commaIndex = cleaned.indexOf(',');
        const hasComma = commaIndex !== -1;
        let intDigits = hasComma ? cleaned.slice(0, commaIndex) : cleaned;
        let decDigits = hasComma ? cleaned.slice(commaIndex + 1).replace(/,/g, '').slice(0, 2) : '';

        intDigits = intDigits.replace(/^0+(?=\d)/, '');
        if (intDigits === '' && hasComma) {
          intDigits = '0';
        }

        const formattedInt = intDigits === ''
          ? ''
          : intDigits.replace(/\B(?=(\d{3})+(?!\d))/g, '.');

        const display = hasComma ? formattedInt + ',' + decDigits : formattedInt;
        const numericStr = (intDigits === '' ? '0' : intDigits) + (decDigits !== '' ? '.' + decDigits : '');
        const numeric = parseFloat(numericStr);

        return {
          display: display,
          numeric: Number.isFinite(numeric) ? numeric : 0,
        };
      }

      function syncFormattedAmountInput(displayEl, hiddenEl) {
        const rawBeforeCaret = displayEl.value.slice(0, displayEl.selectionStart || 0);
        const significantBefore = rawBeforeCaret.replace(/[^0-9,]/g, '').length;

        const formatted = formatHargaLive(displayEl.value);
        displayEl.value = formatted.display;
        if (hiddenEl) {
          hiddenEl.value = formatted.numeric;
        }

        if (document.activeElement === displayEl && typeof displayEl.setSelectionRange === 'function') {
          let newPos = 0;
          let seen = 0;
          while (newPos < formatted.display.length && seen < significantBefore) {
            if (/[0-9,]/.test(formatted.display[newPos])) {
              seen++;
            }
            newPos++;
          }
          displayEl.setSelectionRange(newPos, newPos);
        }
      }

      let isRefreshingSelects = false;

      function refreshOtherDetailSelectOptions(changedSelectEl) {
        if (isRefreshingSelects) {
          return;
        }
        isRefreshingSelects = true;
        try {
          detailsBody.querySelectorAll('.detail-rincian-select').forEach(function (sel) {
            if (changedSelectEl && sel === changedSelectEl) {
              return;
            }
            const row = sel.closest('.spj-detail-row');
            if (row?.dataset.locked === 'true') {
              return;
            }
            const ketId = row?.querySelector('.detail-keterangan-select')?.value || '';
            const currentVal = sel.value;
            const excluded = getSelectedRincianIds(sel);
            if (window.jQuery && window.jQuery(sel).hasClass('select2-hidden-accessible')) {
              window.jQuery(sel).select2('destroy');
            }
            sel.innerHTML = buildRincianOptionsHtml(ketId, currentVal, excluded);
            sel.value = currentVal;
            initRincianSelect2(sel);
          });
        } finally {
          isRefreshingSelects = false;
        }
      }

      function handleRincianSelectionChange(selectEl) {
        if (isRefreshingSelects) {
          return;
        }
        const row = selectEl.closest('.spj-detail-row');
        const item = findRincianItem(selectEl.value);
        if (row) {
          const hiddenRincian = row.querySelector('.detail-rincian-value');
          const volumeInput = row.querySelector('.detail-volume');
          const hargaInput = row.querySelector('.detail-harga');
          const hargaDisplay = row.querySelector('.detail-harga-display');

          if (hiddenRincian) {
            hiddenRincian.value = selectEl.value || '';
          }

          if (item) {
            if (volumeInput && parseFloat(volumeInput.value || 0) <= 0) {
              volumeInput.value = 1;
            }
            if (hargaInput) {
              hargaInput.value = item.harga_satuan;
            }
            if (hargaDisplay) {
              hargaDisplay.value = formatHargaDisplayFromNumber(item.harga_satuan);
            }
          } else {
            if (volumeInput) {
              volumeInput.value = 0;
            }
            if (hargaInput) {
              hargaInput.value = 0;
            }
            if (hargaDisplay) {
              hargaDisplay.value = '0';
            }
          }
        }
        refreshOtherDetailSelectOptions(selectEl);
        recalculateAll();
      }

      function initRincianSelect2(selectEl) {
        if (! window.jQuery || ! window.jQuery.fn.select2) {
          return;
        }

        const row = selectEl.closest('.spj-detail-row');
        const ketVal = row?.querySelector('.detail-keterangan-select')?.value || '';
        const $sel = window.jQuery(selectEl);
        if ($sel.hasClass('select2-hidden-accessible')) {
          $sel.select2('destroy');
        }

        $sel.select2({
          theme: 'bootstrap-5',
          width: '100%',
          placeholder: ketVal ? '-- Cari / Pilih Rincian Belanja --' : '-- Pilih [-] terlebih dahulu --',
          allowClear: true,
          dropdownParent: window.jQuery(document.body),
          matcher: groupedSelect2Matcher,
          templateSelection: function (data) {
            if (! data.id) {
              return data.text;
            }
            const shortLabel = data.element?.getAttribute('data-short-label');
            return shortLabel || data.text;
          },
          language: {
            noResults: function () {
              return ketVal ? 'Item belanja tidak ditemukan' : 'Pilih grup [#] dan [-] terlebih dahulu';
            },
          },
        });

        $sel.off('change.spj').on('change.spj', function () {
          handleRincianSelectionChange(this);
        });
      }

      function findRincianItem(id) {
        return availableRincianItems.find(function (item) {
          return String(item.id) === String(id);
        }) || null;
      }

      function addDetailRow(data, insertAfterRow) {
        const idx = detailCounter++;
        const selectedId = data?.rincian_belanja_id ?? '';
        const existingItem = selectedId ? findRincianItem(selectedId) : null;
        const selectedKelompokId = data?.kelompok_id
          ? String(data.kelompok_id)
          : (existingItem ? String(existingItem.kelompok_id || '') : '');
        const selectedKeteranganId = data?.keterangan_id
          ? String(data.keterangan_id)
          : (existingItem ? String(existingItem.keterangan_id || '') : '');
        const vol = data?.volume ?? 1;
        const harga = data?.harga_satuan ?? 0;

        const excludedIds = getSelectedRincianIds(null);

        const tr = document.createElement('tr');
        tr.className = 'spj-detail-row';
        tr.innerHTML = `
          <td class="text-center fw-semibold text-muted detail-row-no">1</td>
          <td>
            <select class="form-select form-select-sm detail-kelompok-select mb-1">
              ${buildKelompokOptionsHtml(selectedKelompokId)}
            </select>
            <select class="form-select form-select-sm detail-keterangan-select mb-1" ${selectedKelompokId ? '' : 'disabled'}>
              ${buildKeteranganOptionsHtml(selectedKelompokId, selectedKeteranganId)}
            </select>
            <select class="form-select form-select-sm detail-rincian-select" ${selectedKeteranganId ? '' : 'disabled'} required>
              ${buildRincianOptionsHtml(selectedKeteranganId, selectedId, excludedIds)}
            </select>
            <input type="hidden" name="details[${idx}][rincian_belanja_id]" class="detail-rincian-value" value="${escapeHtml(selectedId)}" />
            <small class="text-muted d-block mt-1 detail-rekening-meta"></small>
          </td>
          <td class="detail-pagu-info small">
            <span class="text-muted">Pilih item untuk melihat pagu</span>
          </td>
          <td>
            <input type="number" step="0.01" min="0.01" name="details[${idx}][volume]" class="form-control form-control-sm detail-calc detail-volume" value="${vol}" required />
          </td>
          <td>
            <input type="text" inputmode="decimal" class="form-control form-control-sm text-end detail-calc detail-harga-display" value="${formatHargaDisplayFromNumber(harga)}" required />
            <input type="hidden" name="details[${idx}][harga_satuan]" class="detail-harga" value="${harga}" />
          </td>
          <td class="text-end fw-semibold detail-jumlah-cell">Rp 0,00</td>
          <td class="text-center">
            <div class="d-flex flex-column align-items-center gap-1">
              <button type="button" class="btn btn-sm btn-outline-secondary toggle-lock-detail-btn" aria-pressed="false" title="Kunci Rincian (Tandai Benar)">
                <i class="bx bx-lock-open-alt"></i>
              </button>
              <button type="button" class="btn btn-sm btn-outline-primary duplicate-detail-btn" title="Duplikat Grup [#] & [-]">
                <i class="bx bx-copy"></i>
              </button>
              <button type="button" class="btn btn-sm btn-outline-danger remove-detail-btn" title="Hapus Baris">
                <i class="bx bx-trash"></i>
              </button>
            </div>
          </td>
        `;
        if (insertAfterRow && insertAfterRow.parentNode === detailsBody) {
          insertAfterRow.insertAdjacentElement('afterend', tr);
        } else {
          detailsBody.appendChild(tr);
        }
        const selectEl = tr.querySelector('.detail-rincian-select');
        if (selectEl) {
          initRincianSelect2(selectEl);
        }
        recalculateAll();
      }

      function addPajakRow(data) {
        const idx = pajakCounter++;
        const selectedJenis = data?.jenis_pajak ?? 'PPh 22';
        const idBilling = data?.id_billing ?? '';
        const persen = data?.persen ?? 0;
        const nominal = data?.nominal ?? 0;

        let optionsHtml = '';
        jenisPajakOptions.forEach(function (jenis) {
          const sel = jenis === selectedJenis ? 'selected' : '';
          optionsHtml += '<option value="' + escapeHtml(jenis) + '" ' + sel + '>' + escapeHtml(jenis) + '</option>';
        });

        const tr = document.createElement('tr');
        tr.className = 'spj-pajak-row';
        tr.innerHTML = `
          <td>
            <select name="pajaks[${idx}][jenis_pajak]" class="form-select form-select-sm" required>
              ${optionsHtml}
            </select>
          </td>
          <td>
            <input type="text" name="pajaks[${idx}][id_billing]" class="form-control form-control-sm" maxlength="30" value="${escapeHtml(idBilling)}" placeholder="Kode ID Billing" />
          </td>
          <td>
            <input type="number" step="0.01" min="0" max="100" name="pajaks[${idx}][persen]" class="form-control form-control-sm pajak-persen-input" value="${persen}" />
          </td>
          <td>
            <input type="text" inputmode="decimal" class="form-control form-control-sm text-end pajak-nominal-display" value="${formatHargaDisplayFromNumber(nominal)}" required />
            <input type="hidden" name="pajaks[${idx}][nominal]" class="pajak-nominal-input" value="${nominal}" />
          </td>
          <td class="text-end">
            <button type="button" class="btn btn-sm btn-outline-danger remove-pajak-btn" title="Hapus Pajak">
              <i class="bx bx-x"></i>
            </button>
          </td>
        `;
        pajaksBody.appendChild(tr);
        togglePajakEmptyState();
        recalculateAll();
      }

      function togglePajakEmptyState() {
        const hasRows = pajaksBody.querySelectorAll('.spj-pajak-row').length > 0;
        pajakEmptyNote.classList.toggle('d-none', hasRows);
      }

      function recalculateAll() {
        let totalBruto = 0;
        const requestedByRincian = {};
        const requestedVolByRincian = {};

        detailsBody.querySelectorAll('.spj-detail-row').forEach(function (row, index) {
          const noCell = row.querySelector('.detail-row-no');
          if (noCell) {
            noCell.textContent = String(index + 1);
          }
          const itemId = row.querySelector('.detail-rincian-select')?.value || '';
          const vol = parseFloat(row.querySelector('.detail-volume')?.value || 0);
          const harga = parseFloat(row.querySelector('.detail-harga')?.value || 0);
          const jumlah = Math.round(vol * harga * 100) / 100;

          row.querySelector('.detail-jumlah-cell').textContent = formatRupiah(jumlah);
          totalBruto += jumlah;

          if (itemId !== '') {
            requestedByRincian[itemId] = (requestedByRincian[itemId] || 0) + jumlah;
            requestedVolByRincian[itemId] = (requestedVolByRincian[itemId] || 0) + vol;
          }
        });

        let hasOverbudget = false;

        detailsBody.querySelectorAll('.spj-detail-row').forEach(function (row, index) {
          const noCell = row.querySelector('.detail-row-no');
          if (noCell) {
            noCell.textContent = String(index + 1);
          }
          const itemId = row.querySelector('.detail-rincian-select')?.value || '';
          const infoCell = row.querySelector('.detail-pagu-info');
          const metaCell = row.querySelector('.detail-rekening-meta');
          const item = findRincianItem(itemId);

          if (! item) {
            metaCell.textContent = '';
            infoCell.innerHTML = '<span class="text-muted">Pilih item untuk melihat pagu</span>';
            row.classList.remove('table-danger');
            return;
          }

          metaCell.textContent = (item.kode_rekening || '-') + ' - ' + (item.nama_rekening || '-') + ' • [#] ' + item.kelompok_nama + ' • [-] ' + item.keterangan_nama;
          const totalReqForItem = requestedByRincian[itemId] || 0;
          const totalVolForItem = requestedVolByRincian[itemId] || 0;
          const over = totalReqForItem > item.sisa_pagu + 0.001;
          const overVol = totalVolForItem > item.sisa_volume + 0.001;
          const satuanLabel = item.satuan ? ' ' + escapeHtml(item.satuan) : '';
          const koefAwalText = item.koefisien_teks
            ? escapeHtml(item.koefisien_teks)
            : formatAngka(item.volume_awal) + satuanLabel;

          if (over) {
            hasOverbudget = true;
          }

          row.classList.toggle('table-danger', over);
          infoCell.innerHTML = `
            <div>Pagu Awal: <strong>${formatRupiah(item.pagu_awal)}</strong></div>
            <div>Realisasi: <span class="text-muted">${formatRupiah(item.sudah_dipakai)}</span></div>
            <div class="${over ? 'text-danger fw-bold' : 'text-success fw-bold'}">
              Sisa Pagu: ${formatRupiah(item.sisa_pagu)}
              ${over ? '<br><span class="badge bg-danger mt-1">Melebihi Sisa Pagu!</span>' : ''}
            </div>
            <hr class="my-1" />
            <div>Koefisien Awal: <strong>${koefAwalText}</strong></div>
            <div>Realisasi: <span class="text-muted">${formatAngka(item.volume_dipakai)}${satuanLabel}</span></div>
            <div class="${overVol ? 'text-warning fw-bold' : 'text-primary fw-bold'}">
              Sisa Koefisien: ${formatAngka(item.sisa_volume)}${satuanLabel}
            </div>
          `;
        });

        let totalPajak = 0;
        pajaksBody.querySelectorAll('.spj-pajak-row').forEach(function (row) {
          totalPajak += parseFloat(row.querySelector('.pajak-nominal-input')?.value || 0);
        });

        const totalNetto = Math.round((totalBruto - totalPajak) * 100) / 100;

        const formattedBruto = formatRupiah(totalBruto);
        const detailTotalEl = document.getElementById('detail-total-belanja');
        if (detailTotalEl) {
          detailTotalEl.textContent = formattedBruto;
        }
        document.getElementById('summary-bruto').textContent = formattedBruto;
        document.getElementById('summary-pajak').textContent = formatRupiah(totalPajak);
        document.getElementById('summary-netto').textContent = formatRupiah(totalNetto);
        document.getElementById('overbudget-alert').classList.toggle('d-none', ! hasOverbudget);
      }

      function setDetailRowLock(row, locked) {
        if (! row) {
          return;
        }
        const isLocked = Boolean(locked);
        row.dataset.locked = isLocked ? 'true' : 'false';
        row.classList.toggle('detail-row-locked', isLocked);

        const kelSel = row.querySelector('.detail-kelompok-select');
        const ketSel = row.querySelector('.detail-keterangan-select');
        const rinSel = row.querySelector('.detail-rincian-select');
        const volInput = row.querySelector('.detail-volume');
        const hargaDisplay = row.querySelector('.detail-harga-display');
        const removeBtn = row.querySelector('.remove-detail-btn');
        const lockBtn = row.querySelector('.toggle-lock-detail-btn');

        if (kelSel) {
          kelSel.disabled = isLocked;
        }
        if (ketSel) {
          ketSel.disabled = isLocked || ! (kelSel && kelSel.value !== '');
        }
        if (rinSel) {
          const shouldDisableRin = isLocked || ! (ketSel && ketSel.value !== '');
          rinSel.disabled = shouldDisableRin;
          if (window.jQuery && window.jQuery(rinSel).hasClass('select2-hidden-accessible')) {
            window.jQuery(rinSel).prop('disabled', shouldDisableRin);
          }
        }
        if (volInput) {
          volInput.readOnly = isLocked;
          volInput.tabIndex = isLocked ? -1 : 0;
        }
        if (hargaDisplay) {
          hargaDisplay.readOnly = isLocked;
          hargaDisplay.tabIndex = isLocked ? -1 : 0;
        }
        if (removeBtn) {
          removeBtn.disabled = isLocked;
        }
        if (lockBtn) {
          lockBtn.setAttribute('aria-pressed', isLocked ? 'true' : 'false');
          lockBtn.classList.toggle('btn-success', isLocked);
          lockBtn.classList.toggle('btn-outline-secondary', ! isLocked);
          lockBtn.title = isLocked
            ? 'Rincian Dikunci — Klik untuk Membuka'
            : 'Kunci Rincian (Tandai Benar)';
          lockBtn.innerHTML = isLocked
            ? '<i class="bx bx-lock-alt"></i>'
            : '<i class="bx bx-lock-open-alt"></i>';
        }

        recalculateAll();
      }

      detailsBody.addEventListener('change', function (event) {
        if (event.target.classList.contains('detail-kelompok-select')) {
          const row = event.target.closest('.spj-detail-row');
          const kelompokId = event.target.value;
          const ketSelect = row?.querySelector('.detail-keterangan-select');
          const rincianSelect = row?.querySelector('.detail-rincian-select');

          if (ketSelect) {
            ketSelect.innerHTML = buildKeteranganOptionsHtml(kelompokId, '');
            ketSelect.value = '';
            ketSelect.disabled = kelompokId === '';
          }

          if (rincianSelect) {
            if (window.jQuery && window.jQuery(rincianSelect).hasClass('select2-hidden-accessible')) {
              window.jQuery(rincianSelect).select2('destroy');
            }
            rincianSelect.innerHTML = buildRincianOptionsHtml('', '', getSelectedRincianIds(rincianSelect));
            rincianSelect.value = '';
            rincianSelect.disabled = true;
            initRincianSelect2(rincianSelect);
            handleRincianSelectionChange(rincianSelect);
          }
          return;
        }

        if (event.target.classList.contains('detail-keterangan-select')) {
          const row = event.target.closest('.spj-detail-row');
          const ketId = event.target.value;
          const rincianSelect = row?.querySelector('.detail-rincian-select');

          if (rincianSelect) {
            if (window.jQuery && window.jQuery(rincianSelect).hasClass('select2-hidden-accessible')) {
              window.jQuery(rincianSelect).select2('destroy');
            }
            rincianSelect.innerHTML = buildRincianOptionsHtml(ketId, '', getSelectedRincianIds(rincianSelect));
            rincianSelect.value = '';
            rincianSelect.disabled = ketId === '';
            initRincianSelect2(rincianSelect);
            handleRincianSelectionChange(rincianSelect);
          }
          return;
        }

        if (event.target.classList.contains('detail-rincian-select')) {
          handleRincianSelectionChange(event.target);
        }
      });

      detailsBody.addEventListener('input', function (event) {
        const row = event.target.closest('.spj-detail-row');
        if (row?.dataset.locked === 'true') {
          return;
        }

        if (event.target.classList.contains('detail-harga-display')) {
          syncFormattedAmountInput(event.target, row?.querySelector('.detail-harga'));
          recalculateAll();
          return;
        }

        if (event.target.classList.contains('detail-calc')) {
          recalculateAll();
        }
      });

      detailsBody.addEventListener('focusout', function (event) {
        if (event.target.classList.contains('detail-harga-display')) {
          const row = event.target.closest('.spj-detail-row');
          const hiddenHarga = row?.querySelector('.detail-harga');
          const num = parseFloat(hiddenHarga?.value || 0);
          event.target.value = formatHargaDisplayFromNumber(num);
        }
      });

      detailsBody.addEventListener('click', function (event) {
        const lockBtn = event.target.closest('.toggle-lock-detail-btn');
        if (lockBtn) {
          const row = lockBtn.closest('.spj-detail-row');
          const currentlyLocked = row?.dataset.locked === 'true';

          if (! currentlyLocked) {
            const itemId = row?.querySelector('.detail-rincian-select')?.value || '';
            const vol = parseFloat(row?.querySelector('.detail-volume')?.value || 0);
            if (! itemId) {
              if (window.Swal) {
                Swal.fire({
                  icon: 'warning',
                  title: 'Item Belum Dipilih',
                  text: 'Pilih item rincian belanja terlebih dahulu sebelum mengunci baris.',
                  timer: 2200,
                  showConfirmButton: false,
                });
              }
              return;
            }
            if (vol <= 0) {
              if (window.Swal) {
                Swal.fire({
                  icon: 'warning',
                  title: 'Volume Tidak Valid',
                  text: 'Isi volume lebih besar dari 0 sebelum mengunci baris.',
                  timer: 2200,
                  showConfirmButton: false,
                });
              }
              return;
            }
          }

          setDetailRowLock(row, ! currentlyLocked);
          return;
        }

        const duplicateBtn = event.target.closest('.duplicate-detail-btn');
        if (duplicateBtn) {
          const row = duplicateBtn.closest('.spj-detail-row');
          const kelompokId = row?.querySelector('.detail-kelompok-select')?.value || '';
          const keteranganId = row?.querySelector('.detail-keterangan-select')?.value || '';
          const selectedIds = getSelectedRincianIds(null);

          if (availableRincianItems.length > 0 && selectedIds.size >= availableRincianItems.length) {
            if (window.Swal) {
              Swal.fire({
                icon: 'info',
                title: 'Semua Item Sudah Dipilih',
                text: 'Seluruh item belanja pada Sub Kegiatan ini sudah ditambahkan.',
                timer: 2200,
                showConfirmButton: false,
              });
            }
            return;
          }

          if (keteranganId !== '') {
            const remainingInGroup = availableRincianItems.some(function (item) {
              return String(item.keterangan_id || '') === String(keteranganId)
                && ! selectedIds.has(String(item.id));
            });

            if (! remainingInGroup) {
              if (window.Swal) {
                Swal.fire({
                  icon: 'info',
                  title: 'Item Sub Grup [-] Habis',
                  text: 'Seluruh rincian belanja pada sub grup [-] ini sudah dipilih.',
                  timer: 2200,
                  showConfirmButton: false,
                });
              }
              return;
            }
          }

          addDetailRow({
            kelompok_id: kelompokId,
            keterangan_id: keteranganId,
            volume: 1,
            harga_satuan: 0,
          }, row);
          return;
        }

        const btn = event.target.closest('.remove-detail-btn');
        if (! btn) {
          return;
        }
        const row = btn.closest('.spj-detail-row');
        if (row?.dataset.locked === 'true') {
          return;
        }
        if (detailsBody.querySelectorAll('.spj-detail-row').length <= 1) {
          return;
        }
        const sel = row?.querySelector('.detail-rincian-select');
        if (sel && window.jQuery && window.jQuery(sel).hasClass('select2-hidden-accessible')) {
          window.jQuery(sel).select2('destroy');
        }
        row?.remove();
        refreshOtherDetailSelectOptions(null);
        recalculateAll();
      });

      pajaksBody.addEventListener('input', function (event) {
        if (event.target.classList.contains('pajak-persen-input')) {
          const row = event.target.closest('.spj-pajak-row');
          const nominalInput = row?.querySelector('.pajak-nominal-input');
          const nominalDisplay = row?.querySelector('.pajak-nominal-display');
          const persen = parseFloat(event.target.value || 0);
          let bruto = 0;
          detailsBody.querySelectorAll('.spj-detail-row').forEach(function (r) {
            const v = parseFloat(r.querySelector('.detail-volume')?.value || 0);
            const h = parseFloat(r.querySelector('.detail-harga')?.value || 0);
            bruto += Math.round(v * h * 100) / 100;
          });
          if (nominalInput && persen > 0 && bruto > 0) {
            const computedNominal = Math.round(bruto * (persen / 100) * 100) / 100;
            nominalInput.value = computedNominal;
            if (nominalDisplay) {
              nominalDisplay.value = formatHargaDisplayFromNumber(computedNominal);
            }
          }
        } else if (event.target.classList.contains('pajak-nominal-display')) {
          const row = event.target.closest('.spj-pajak-row');
          syncFormattedAmountInput(event.target, row?.querySelector('.pajak-nominal-input'));
        }
        recalculateAll();
      });

      pajaksBody.addEventListener('focusout', function (event) {
        if (event.target.classList.contains('pajak-nominal-display')) {
          const row = event.target.closest('.spj-pajak-row');
          const hiddenNominal = row?.querySelector('.pajak-nominal-input');
          const num = parseFloat(hiddenNominal?.value || 0);
          event.target.value = formatHargaDisplayFromNumber(num);
        }
      });

      pajaksBody.addEventListener('click', function (event) {
        const btn = event.target.closest('.remove-pajak-btn');
        if (! btn) {
          return;
        }
        btn.closest('.spj-pajak-row')?.remove();
        togglePajakEmptyState();
        recalculateAll();
      });

      document.getElementById('btn-add-detail').addEventListener('click', function () {
        const selectedIds = getSelectedRincianIds(null);
        if (availableRincianItems.length > 0 && selectedIds.size >= availableRincianItems.length) {
          if (window.Swal) {
            Swal.fire({
              icon: 'info',
              title: 'Semua Item Sudah Dipilih',
              text: 'Seluruh item belanja pada Sub Kegiatan ini sudah ditambahkan.',
              timer: 2200,
              showConfirmButton: false,
            });
          }
          return;
        }
        addDetailRow(null);
      });

      document.getElementById('btn-add-pajak').addEventListener('click', function () {
        addPajakRow(null);
      });

      subSelect.addEventListener('change', async function () {
        const subId = this.value;
        const resetAllRowsToEmpty = function () {
          detailsBody.querySelectorAll('.spj-detail-row').forEach(function (row) {
            setDetailRowLock(row, false);
            const kelSel = row.querySelector('.detail-kelompok-select');
            const ketSel = row.querySelector('.detail-keterangan-select');
            const rinSel = row.querySelector('.detail-rincian-select');

            if (kelSel) {
              kelSel.innerHTML = buildKelompokOptionsHtml('');
              kelSel.value = '';
            }
            if (ketSel) {
              ketSel.innerHTML = buildKeteranganOptionsHtml('', '');
              ketSel.value = '';
              ketSel.disabled = true;
            }
            if (rinSel) {
              if (window.jQuery && window.jQuery(rinSel).hasClass('select2-hidden-accessible')) {
                window.jQuery(rinSel).select2('destroy');
              }
              rinSel.innerHTML = buildRincianOptionsHtml('', '', new Set());
              rinSel.value = '';
              rinSel.disabled = true;
              initRincianSelect2(rinSel);
              handleRincianSelectionChange(rinSel);
            }
          });
        };

        if (! subId) {
          availableRincianItems = [];
          resetAllRowsToEmpty();
          return;
        }

        let url = rincianUrlTemplate.replace('__SUB_ID__', encodeURIComponent(subId));
        if (excludeSpjId) {
          url += '?exclude_spj_id=' + excludeSpjId;
        }

        try {
          const response = await fetch(url, { headers: { 'Accept': 'application/json' } });
          if (response.ok) {
            const payload = await response.json();
            availableRincianItems = Array.isArray(payload.items) ? payload.items : [];
            resetAllRowsToEmpty();
          }
        } catch (err) {
          console.error(err);
        }
      });

      if (window.jQuery && window.jQuery.fn.select2) {
        const $rekananSelect = window.jQuery('#rekanan_id');
        if ($rekananSelect.length) {
          $rekananSelect.select2({
            theme: 'bootstrap-5',
            width: '100%',
            placeholder: '-- Cari / Pilih Rekanan (Opsional) --',
            allowClear: true,
            language: {
              noResults: function () {
                return 'Rekanan tidak ditemukan';
              },
            },
          });
        }
      }

      window.handleAjukanSpjSubmit = function (event) {
        const form = document.getElementById('spj-main-form');
        const rows = Array.from(detailsBody.querySelectorAll('.spj-detail-row'));
        const unlockedRows = rows.filter(function (row) {
          return row.dataset.locked !== 'true';
        });

        if (rows.length === 0 || unlockedRows.length > 0) {
          event.preventDefault();
          const firstUnlocked = unlockedRows[0];
          if (firstUnlocked) {
            firstUnlocked.scrollIntoView({ behavior: 'smooth', block: 'center' });
          }
          const message = rows.length === 0
            ? 'Tambahkan dan kunci minimal 1 rincian belanja sebelum mengajukan ke KPA.'
            : 'Masih ada ' + unlockedRows.length + ' baris rincian belanja yang belum dikunci/verifikasi. Klik tombol kunci pada setiap baris sebelum mengajukan ke KPA.';

          if (window.Swal) {
            Swal.fire({
              icon: 'warning',
              title: 'Rincian Belanja Belum Diverifikasi',
              text: message,
              confirmButtonColor: '#59c7d8',
              confirmButtonText: 'Mengerti',
            });
          } else {
            alert(message);
          }

          return false;
        }

        document.getElementById('spj-submit-action').value = 'ajukan';

        return confirmActionForm(event, form, {
          title: 'Ajukan SPJ ke KPA?',
          text: 'SPJ akan dikirim ke KPA untuk diperiksa dan disetujui.',
          icon: 'question',
          confirmColor: '#59c7d8',
          confirmText: 'Ya, Ajukan ke KPA',
        });
      };

      initialDetails.forEach(addDetailRow);
      refreshOtherDetailSelectOptions(null);
      initialPajaks.forEach(addPajakRow);
      togglePajakEmptyState();
      recalculateAll();
    });
  </script>
@endpush
