@extends('layouts.app')

@section('title', 'Monitoring Realisasi')
@section('page_title', 'Monitoring Realisasi Anggaran')

@push('styles')
  <style>
    .monitoring-sub-card {
      border: 1px solid #d5edf2;
      border-left: 4px solid #59c7d8;
      border-radius: 12px;
      transition: border-color 0.2s ease, box-shadow 0.2s ease;
    }

    .monitoring-sub-card:hover {
      border-color: #59c7d8;
      box-shadow: 0 6px 16px rgba(89, 199, 216, 0.14);
    }

    .monitoring-sub-trigger {
      background: linear-gradient(120deg, #f3fafc 0%, #ffffff 60%, #edf8fb 100%);
      border: 0;
      padding: 1rem 1.2rem;
    }

    .monitoring-sub-trigger[aria-expanded="true"] {
      background: linear-gradient(120deg, #e7f6fa 0%, #f6fcfd 60%, #e4f5f9 100%);
    }

    .monitoring-sub-chevron {
      width: 30px;
      height: 30px;
      border-radius: 8px;
      background-color: #59c7d8;
      color: #ffffff;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      flex-shrink: 0;
      transition: transform 0.25s ease, background-color 0.2s ease;
    }

    .monitoring-sub-trigger[aria-expanded="true"] .monitoring-sub-chevron {
      transform: rotate(180deg);
      background-color: #138a72;
    }

    .monitoring-rek-row {
      background-color: #eff9fb !important;
    }
  </style>
@endpush

@section('content')
  <nav aria-label="breadcrumb" class="mb-3">
    <ol class="breadcrumb mb-0">
      <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
      <li class="breadcrumb-item active" aria-current="page">Monitoring Realisasi</li>
    </ol>
  </nav>

  <div class="card shadow-sm mb-4">
    <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2 border-bottom py-3">
      <div>
        <h5 class="mb-0 fw-bold">
          Monitoring Realisasi Sub Kegiatan &rarr; Kode Rekening
          @if ($tahunAnggaran)
            <span class="badge bg-label-primary ms-2">{{ $tahunAnggaran->tahun }}</span>
          @endif
        </h5>
        <small class="text-muted">Perbandingan pagu anggaran DPA terhadap total SPJ berstatus dibayar</small>
      </div>

      @if ($tahunAnggaran)
        <a href="{{ route('monitoring-realisasi.cetak') }}" target="_blank" class="btn btn-outline-secondary btn-sm">
          <i class="bx bx-printer me-1"></i> Cetak Laporan Realisasi
        </a>
      @endif
    </div>

    <div class="card-body pt-4">
      <div class="row g-3 mb-2">
        <div class="col-md-3">
          <div class="border rounded p-3 bg-light h-100">
            <div class="small text-muted">Total Pagu Anggaran</div>
            <h5 class="fw-bold text-primary mb-1">Rp {{ number_format($monitoring['total_pagu'], 2, ',', '.') }}</h5>
            <small class="text-muted">Koefisien: <strong>{{ number_format($monitoring['total_koefisien'], 2, ',', '.') }}</strong></small>
          </div>
        </div>
        <div class="col-md-3">
          <div class="border rounded p-3 bg-light h-100">
            <div class="small text-muted">Total Realisasi</div>
            <h5 class="fw-bold text-success mb-1">Rp {{ number_format($monitoring['total_realisasi'], 2, ',', '.') }}</h5>
            <small class="text-muted">Koefisien: <strong class="text-success">{{ number_format($monitoring['total_realisasi_koefisien'], 2, ',', '.') }}</strong></small>
          </div>
        </div>
        <div class="col-md-3">
          <div class="border rounded p-3 bg-light h-100">
            <div class="small text-muted">Sisa Anggaran</div>
            <h5 class="fw-bold text-info mb-1">Rp {{ number_format($monitoring['total_sisa'], 2, ',', '.') }}</h5>
            <small class="text-muted">Koefisien: <strong>{{ number_format($monitoring['total_sisa_koefisien'], 2, ',', '.') }}</strong></small>
          </div>
        </div>
        <div class="col-md-3">
          <div class="border rounded p-3 bg-light h-100">
            <div class="small text-muted">Persentasi Realisasi</div>
            <h5 class="fw-bold text-warning mb-1">{{ number_format($monitoring['persen_serapan'], 2, ',', '.') }}%</h5>
            <small class="text-muted">Koefisien: <strong class="text-info">{{ number_format($monitoring['persen_koefisien'], 2, ',', '.') }}%</strong></small>
          </div>
        </div>
      </div>
    </div>
  </div>

  @forelse ($monitoring['sub_kegiatans'] as $sub)
    @php
      $subCollapseId = 'monitoring-sub-' . $sub['sub_kegiatan_id'];
      $rincianCount = collect($sub['rekenings'])->sum(fn (array $r): int => count($r['rincians']));
    @endphp
    <div class="monitoring-sub-card mb-3 overflow-hidden bg-white shadow-sm">
      <button
        type="button"
        class="btn w-100 text-start rounded-0 monitoring-sub-trigger collapsed"
        data-bs-toggle="collapse"
        data-bs-target="#{{ $subCollapseId }}"
        aria-expanded="false"
        aria-controls="{{ $subCollapseId }}"
      >
        <div class="d-flex flex-column gap-3 w-100">
          <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div class="d-flex align-items-center gap-3">
              <span class="monitoring-sub-chevron">
                <i class="bx bx-chevron-down fs-5"></i>
              </span>
              <div class="fw-bold text-dark fs-6 lh-sm">{{ $sub['kode'] }} &ndash; {{ $sub['nama'] }}</div>
            </div>
            <span class="badge bg-label-primary fw-semibold flex-shrink-0">
              {{ count($sub['rekenings']) }} Rekening &bull; {{ $rincianCount }} Rincian Belanja
            </span>
          </div>

          <div class="pt-2 border-top" style="border-color: rgba(89, 199, 216, 0.25) !important;">
            <div class="row g-3 align-items-center">
              <div class="col-6 col-md-3">
                <div class="text-muted small">Pagu Anggaran</div>
                <div class="fw-bold text-dark text-nowrap">Rp {{ number_format($sub['pagu'], 2, ',', '.') }}</div>
                <small class="text-muted">Koef: <strong>{{ number_format($sub['koefisien'], 2, ',', '.') }}</strong></small>
              </div>
              <div class="col-6 col-md-3">
                <div class="text-muted small">Realisasi</div>
                <div class="fw-bold text-success text-nowrap">Rp {{ number_format($sub['realisasi'], 2, ',', '.') }}</div>
                <small class="text-muted">Koef: <strong class="text-success">{{ number_format($sub['realisasi_koefisien'], 2, ',', '.') }}</strong></small>
              </div>
              <div class="col-6 col-md-3">
                <div class="text-muted small">Sisa</div>
                <div class="fw-bold text-dark text-nowrap">Rp {{ number_format($sub['sisa'], 2, ',', '.') }}</div>
                <small class="text-muted">Koef: <strong>{{ number_format($sub['sisa_koefisien'], 2, ',', '.') }}</strong></small>
              </div>
              <div class="col-6 col-md-3">
                <div class="text-muted small">Persentasi</div>
                <div class="d-flex flex-wrap gap-1 mt-1">
                  <span class="badge bg-label-primary">{{ number_format($sub['persen'], 2, ',', '.') }}%</span>
                  <span class="badge bg-label-info">Koef: {{ number_format($sub['persen_koefisien'], 2, ',', '.') }}%</span>
                </div>
              </div>
            </div>
          </div>
        </div>
      </button>

      <div id="{{ $subCollapseId }}" class="collapse border-top">
        <div class="table-responsive">
          <table class="table table-sm table-hover align-middle mb-0">
            <thead class="table-light">
              <tr>
                <th>Kode Rekening &amp; Rincian Belanja</th>
                <th class="text-end">Pagu Anggaran</th>
                <th class="text-end">Realisasi</th>
                <th class="text-end">Sisa</th>
                <th class="text-end" style="width: 145px;">Persentasi</th>
              </tr>
            </thead>
            <tbody>
              @foreach ($sub['rekenings'] as $rek)
                <tr class="monitoring-rek-row fw-semibold">
                  <td>
                    <div class="text-primary">{{ $rek['kode'] }} &ndash; {{ $rek['nama'] }}</div>
                  </td>
                  <td class="text-end text-nowrap">
                    <div>Rp {{ number_format($rek['pagu'], 2, ',', '.') }}</div>
                    <small class="text-muted fw-normal">Koef: <strong>{{ number_format($rek['koefisien'], 2, ',', '.') }}</strong></small>
                  </td>
                  <td class="text-end text-nowrap">
                    <div class="text-success">Rp {{ number_format($rek['realisasi'], 2, ',', '.') }}</div>
                    <small class="text-muted fw-normal">Koef: <strong class="text-success">{{ number_format($rek['realisasi_koefisien'], 2, ',', '.') }}</strong></small>
                  </td>
                  <td class="text-end text-nowrap">
                    <div>Rp {{ number_format($rek['sisa'], 2, ',', '.') }}</div>
                    <small class="text-muted fw-normal">Koef: <strong>{{ number_format($rek['sisa_koefisien'], 2, ',', '.') }}</strong></small>
                  </td>
                  <td class="text-end text-nowrap">
                    <div><span class="badge bg-label-primary">{{ number_format($rek['persen'], 1, ',', '.') }}%</span></div>
                    <small class="text-info fw-semibold d-block mt-1">Koef: {{ number_format($rek['persen_koefisien'], 1, ',', '.') }}%</small>
                  </td>
                </tr>
                @foreach ($rek['kelompoks'] as $kelompok)
                  <tr style="background-color: #f6fafc;">
                    <td style="padding-left: 1.15rem;">
                      <span class="badge bg-label-primary me-1">[#]</span>
                      <span class="fw-semibold text-dark">{{ $kelompok['nama'] }}</span>
                    </td>
                    <td class="text-end text-nowrap">
                      <div class="fw-semibold">Rp {{ number_format($kelompok['pagu'], 2, ',', '.') }}</div>
                      <small class="text-muted">Koef: {{ number_format($kelompok['koefisien'], 2, ',', '.') }}</small>
                    </td>
                    <td class="text-end text-nowrap">
                      <div class="text-success fw-semibold">Rp {{ number_format($kelompok['realisasi'], 2, ',', '.') }}</div>
                      <small class="text-muted">Koef: <span class="text-success fw-semibold">{{ number_format($kelompok['realisasi_koefisien'], 2, ',', '.') }}</span></small>
                    </td>
                    <td class="text-end text-nowrap">
                      <div class="fw-semibold">Rp {{ number_format($kelompok['sisa'], 2, ',', '.') }}</div>
                      <small class="text-muted">Koef: {{ number_format($kelompok['sisa_koefisien'], 2, ',', '.') }}</small>
                    </td>
                    <td class="text-end text-nowrap">
                      <div><span class="badge bg-label-info">{{ number_format($kelompok['persen'], 1, ',', '.') }}%</span></div>
                      <small class="text-info fw-semibold d-block mt-1">Koef: {{ number_format($kelompok['persen_koefisien'], 1, ',', '.') }}%</small>
                    </td>
                  </tr>
                  @foreach ($kelompok['keterangans'] as $keterangan)
                    <tr style="background-color: #fafcfd;">
                      <td style="padding-left: 2rem;">
                        <span class="badge bg-label-secondary me-1">[-]</span>
                        <span class="fw-semibold text-secondary">{{ $keterangan['nama'] }}</span>
                      </td>
                      <td class="text-end text-nowrap">
                        <div>Rp {{ number_format($keterangan['pagu'], 2, ',', '.') }}</div>
                        <small class="text-muted">Koef: {{ number_format($keterangan['koefisien'], 2, ',', '.') }}</small>
                      </td>
                      <td class="text-end text-nowrap">
                        <div class="text-success">Rp {{ number_format($keterangan['realisasi'], 2, ',', '.') }}</div>
                        <small class="text-muted">Koef: <span class="text-success">{{ number_format($keterangan['realisasi_koefisien'], 2, ',', '.') }}</span></small>
                      </td>
                      <td class="text-end text-nowrap">
                        <div>Rp {{ number_format($keterangan['sisa'], 2, ',', '.') }}</div>
                        <small class="text-muted">Koef: {{ number_format($keterangan['sisa_koefisien'], 2, ',', '.') }}</small>
                      </td>
                      <td class="text-end text-nowrap">
                        <div><span class="badge bg-label-secondary">{{ number_format($keterangan['persen'], 1, ',', '.') }}%</span></div>
                        <small class="text-info d-block mt-1">Koef: {{ number_format($keterangan['persen_koefisien'], 1, ',', '.') }}%</small>
                      </td>
                    </tr>
                    @foreach ($keterangan['rincians'] as $item)
                      <tr>
                        <td style="padding-left: 3rem;">
                          <div class="fw-semibold text-dark">{{ $item['uraian'] }}</div>
                          @if ($item['spesifikasi'])
                            <small class="text-muted d-block">Spek: {{ $item['spesifikasi'] }}</small>
                          @endif
                        </td>
                        <td class="text-end text-nowrap">
                          <div>Rp {{ number_format($item['pagu'], 2, ',', '.') }}</div>
                          <small class="text-muted">Koef: {{ number_format($item['koefisien'], 2, ',', '.') }} {{ $item['satuan'] }}</small>
                        </td>
                        <td class="text-end text-nowrap">
                          <div class="text-success fw-semibold">Rp {{ number_format($item['realisasi'], 2, ',', '.') }}</div>
                          <small class="text-muted">Koef: <span class="text-success fw-semibold">{{ number_format($item['realisasi_koefisien'], 2, ',', '.') }} {{ $item['satuan'] }}</span></small>
                        </td>
                        <td class="text-end text-nowrap">
                          <div>Rp {{ number_format($item['sisa'], 2, ',', '.') }}</div>
                          <small class="text-muted">Koef: {{ number_format($item['sisa_koefisien'], 2, ',', '.') }} {{ $item['satuan'] }}</small>
                        </td>
                        <td class="text-end text-nowrap">
                          <div><span class="badge bg-label-success">{{ number_format($item['persen'], 1, ',', '.') }}%</span></div>
                          <small class="text-muted d-block mt-1">Koef: <span class="text-info fw-semibold">{{ number_format($item['persen_koefisien'], 1, ',', '.') }}%</span></small>
                        </td>
                      </tr>
                    @endforeach
                  @endforeach
                @endforeach
              @endforeach
            </tbody>
            <tfoot class="table-light fw-bold">
              <tr>
                <td class="text-end">Subtotal Sub Kegiatan</td>
                <td class="text-end text-nowrap">
                  <div>Rp {{ number_format($sub['pagu'], 2, ',', '.') }}</div>
                  <small class="text-muted fw-normal">Koef: <strong>{{ number_format($sub['koefisien'], 2, ',', '.') }}</strong></small>
                </td>
                <td class="text-end text-nowrap">
                  <div class="text-success">Rp {{ number_format($sub['realisasi'], 2, ',', '.') }}</div>
                  <small class="text-muted fw-normal">Koef: <strong class="text-success">{{ number_format($sub['realisasi_koefisien'], 2, ',', '.') }}</strong></small>
                </td>
                <td class="text-end text-nowrap">
                  <div>Rp {{ number_format($sub['sisa'], 2, ',', '.') }}</div>
                  <small class="text-muted fw-normal">Koef: <strong>{{ number_format($sub['sisa_koefisien'], 2, ',', '.') }}</strong></small>
                </td>
                <td class="text-end text-nowrap">
                  <div>{{ number_format($sub['persen'], 2, ',', '.') }}%</div>
                  <small class="text-info fw-semibold">Koef: {{ number_format($sub['persen_koefisien'], 2, ',', '.') }}%</small>
                </td>
              </tr>
            </tfoot>
          </table>
        </div>
      </div>
    </div>
  @empty
    <div class="card shadow-sm">
      <div class="card-body text-center text-muted py-4">
        Belum ada data pagu atau realisasi pada Tahun Anggaran ini.
      </div>
    </div>
  @endforelse
@endsection
