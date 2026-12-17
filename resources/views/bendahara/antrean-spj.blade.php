@extends('layouts.app')

@section('title', 'Antrean SPJ & Pembayaran')
@section('page_title', 'Antrean SPJ & Pembayaran (Bendahara)')

@section('content')
  <nav aria-label="breadcrumb" class="mb-3">
    <ol class="breadcrumb mb-0">
      <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
      <li class="breadcrumb-item">Menu Bendahara</li>
      <li class="breadcrumb-item active" aria-current="page">Antrean SPJ &amp; Pembayaran</li>
    </ol>
  </nav>

  @if (! $tahunAnggaran)
    <div class="card shadow-sm">
      <div class="card-body">
        <div class="alert alert-warning mb-0">Belum ada Tahun Anggaran aktif.</div>
      </div>
    </div>
  @else
    <div class="card shadow-sm">
      <div class="card-header border-bottom py-3">
        <h5 class="mb-0 fw-bold">
          Antrean Pembayaran SPJ Bendahara
          <span class="badge bg-label-primary ms-2">TA {{ $tahunAnggaran->tahun }}</span>
        </h5>
        <small class="text-muted">Proses pencairan SPJ yang telah disetujui KPA dan catat otomatis ke BKU</small>
      </div>

      <div class="card-body pt-4">
        <ul class="nav nav-pills mb-3 gap-2">
          @php
            $tabs = [
                'disetujui_kpa' => ['label' => 'Antrean Bayar', 'count' => $counts['disetujui_kpa'] ?? 0, 'badge' => 'bg-info'],
                'dibayar' => ['label' => 'Riwayat Lunas', 'count' => $counts['dibayar'] ?? 0, 'badge' => 'bg-success'],
                'ditolak_bendahara' => ['label' => 'Ditolak Bendahara', 'count' => $counts['ditolak_bendahara'] ?? 0, 'badge' => 'bg-danger'],
                'semua' => ['label' => 'Semua', 'count' => null, 'badge' => 'bg-secondary'],
            ];
          @endphp
          @foreach ($tabs as $tabKey => $tabMeta)
            <li class="nav-item">
              <a
                class="nav-link {{ $statusTab === $tabKey ? 'active' : '' }}"
                href="{{ route('bendahara.antrean-spj', array_filter(['status' => $tabKey, 'search' => $search])) }}"
              >
                {{ $tabMeta['label'] }}
                @if ($tabMeta['count'] !== null)
                  <span class="badge {{ $tabMeta['badge'] }} ms-1">{{ $tabMeta['count'] }}</span>
                @endif
              </a>
            </li>
          @endforeach
        </ul>

        <form method="GET" action="{{ route('bendahara.antrean-spj') }}" class="row g-2 mb-4">
          <input type="hidden" name="status" value="{{ $statusTab }}" />
          <div class="col-md-5">
            <input
              type="text"
              name="search"
              class="form-control"
              placeholder="Cari nomor SPJ, nomor BKU, sub kegiatan, rekanan..."
              value="{{ $search }}"
            />
          </div>
          <div class="col-md-2">
            <button type="submit" class="btn btn-outline-primary w-100">
              <i class="bx bx-search me-1"></i> Cari
            </button>
          </div>
        </form>

        <div class="table-responsive">
          <table class="table table-hover align-middle">
            <thead>
              <tr>
                <th style="width: 50px;">No</th>
                <th>Tanggal &amp; Nomor</th>
                <th>Sub Kegiatan &amp; PPTK</th>
                <th>Uraian &amp; Rekanan</th>
                <th class="text-center">Jenis</th>
                <th class="text-end">Bruto / Pajak / Netto</th>
                <th>Status</th>
                <th class="text-end" style="width: 150px;">Aksi</th>
              </tr>
            </thead>
            <tbody>
              @forelse ($spjs as $index => $spj)
                <tr>
                  <td>{{ $spjs->firstItem() + $index }}</td>
                  <td>
                    <div class="fw-semibold">{{ $spj->tanggal_spj?->format('d/m/Y') }}</div>
                    <small class="text-muted d-block">{{ $spj->nomor_spj ?: '(Tanpa No. SPJ)' }}</small>
                    @if ($spj->nomor_bku)
                      <small class="text-success fw-semibold d-block">BKU: {{ $spj->nomor_bku }}</small>
                    @endif
                  </td>
                  <td>
                    <div class="fw-semibold">{{ $spj->subKegiatan?->kode }}</div>
                    <small class="text-muted d-block">{{ \Illuminate\Support\Str::limit((string) $spj->subKegiatan?->nama, 45) }}</small>
                    <small class="text-primary">PPTK: {{ $spj->pptk?->name ?? '-' }}</small>
                  </td>
                  <td>
                    <div>{{ \Illuminate\Support\Str::limit($spj->uraian, 65) }}</div>
                    <small class="text-muted">Rekanan: {{ $spj->rekanan?->nama_rekanan ?? '-' }}</small>
                  </td>
                  <td class="text-center">
                    <span class="badge bg-label-dark">{{ $spj->jenis_pembayaran }}</span>
                    @if ($spj->metode_pembayaran)
                      <small class="d-block text-muted mt-1">{{ strtoupper(str_replace('_', ' ', $spj->metode_pembayaran)) }}</small>
                    @endif
                  </td>
                  <td class="text-end">
                    <div class="fw-semibold">Rp {{ number_format((float) $spj->total_bruto, 2, ',', '.') }}</div>
                    <small class="text-muted d-block">Pajak: Rp {{ number_format((float) $spj->total_pajak, 2, ',', '.') }}</small>
                    <small class="text-primary fw-semibold">Netto: Rp {{ number_format((float) $spj->total_netto, 2, ',', '.') }}</small>
                  </td>
                  <td><span class="badge {{ $spj->statusBadge() }}">{{ $spj->statusLabel() }}</span></td>
                  <td class="text-end">
                    <div class="d-flex justify-content-end gap-1">
                      <a href="{{ route('spj.show', $spj) }}" class="btn btn-sm btn-primary">
                        <i class="bx bx-wallet me-1"></i> {{ $spj->status === 'disetujui_kpa' ? 'Proses' : 'Detail' }}
                      </a>
                      <a href="{{ route('spj.cetak', $spj) }}" target="_blank" class="btn btn-sm btn-outline-secondary" title="Cetak Kuitansi">
                        <i class="bx bx-printer"></i>
                      </a>
                    </div>
                  </td>
                </tr>
              @empty
                <tr>
                  <td colspan="8" class="text-center text-muted py-4">Tidak ada data SPJ pada tab ini.</td>
                </tr>
              @endforelse
            </tbody>
          </table>
        </div>

        <div class="mt-3">
          {{ $spjs->links() }}
        </div>
      </div>
    </div>
  @endif
@endsection
