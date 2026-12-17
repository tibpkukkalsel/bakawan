@extends('layouts.app')

@section('title', 'Persetujuan SPJ (KPA)')
@section('page_title', 'Persetujuan SPJ (KPA)')

@section('content')
  <nav aria-label="breadcrumb" class="mb-3">
    <ol class="breadcrumb mb-0">
      <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
      <li class="breadcrumb-item">Menu KPA</li>
      <li class="breadcrumb-item active" aria-current="page">Persetujuan SPJ</li>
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
          Daftar Verifikasi SPJ KPA
          <span class="badge bg-label-primary ms-2">TA {{ $tahunAnggaran->tahun }}</span>
        </h5>
        <small class="text-muted">Periksa rincian belanja, pajak, dan lampiran sebelum menyetujui atau mengembalikan SPJ</small>
      </div>

      <div class="card-body pt-4">
        <ul class="nav nav-pills mb-3 gap-2">
          @php
            $tabs = [
                'diajukan_kpa' => ['label' => 'Menunggu Persetujuan', 'count' => $counts['diajukan_kpa'] ?? 0, 'badge' => 'bg-warning text-dark'],
                'disetujui_kpa' => ['label' => 'Disetujui KPA', 'count' => $counts['disetujui_kpa'] ?? 0, 'badge' => 'bg-info'],
                'ditolak_kpa' => ['label' => 'Ditolak KPA', 'count' => $counts['ditolak_kpa'] ?? 0, 'badge' => 'bg-danger'],
                'dibayar' => ['label' => 'Sudah Dibayar', 'count' => $counts['dibayar'] ?? 0, 'badge' => 'bg-success'],
                'semua' => ['label' => 'Semua (Non-Draft)', 'count' => null, 'badge' => 'bg-secondary'],
            ];
          @endphp
          @foreach ($tabs as $tabKey => $tabMeta)
            <li class="nav-item">
              <a
                class="nav-link {{ $statusTab === $tabKey ? 'active' : '' }}"
                href="{{ route('kpa.persetujuan-spj', array_filter(['status' => $tabKey, 'search' => $search])) }}"
              >
                {{ $tabMeta['label'] }}
                @if ($tabMeta['count'] !== null)
                  <span class="badge {{ $tabMeta['badge'] }} ms-1">{{ $tabMeta['count'] }}</span>
                @endif
              </a>
            </li>
          @endforeach
        </ul>

        <form method="GET" action="{{ route('kpa.persetujuan-spj') }}" class="row g-2 mb-4">
          <input type="hidden" name="status" value="{{ $statusTab }}" />
          <div class="col-md-5">
            <input
              type="text"
              name="search"
              class="form-control"
              placeholder="Cari nomor SPJ, sub kegiatan, uraian, atau rekanan..."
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
                <th class="text-end">Total Bruto</th>
                <th>Status</th>
                <th class="text-end" style="width: 130px;">Aksi</th>
              </tr>
            </thead>
            <tbody>
              @forelse ($spjs as $index => $spj)
                <tr>
                  <td>{{ $spjs->firstItem() + $index }}</td>
                  <td>
                    <div class="fw-semibold">{{ $spj->tanggal_spj?->format('d/m/Y') }}</div>
                    <small class="text-muted">{{ $spj->nomor_spj ?: '(Tanpa No. SPJ)' }}</small>
                  </td>
                  <td>
                    <div class="fw-semibold">{{ $spj->subKegiatan?->kode }}</div>
                    <small class="text-muted d-block">{{ \Illuminate\Support\Str::limit((string) $spj->subKegiatan?->nama, 48) }}</small>
                    <small class="text-primary">PPTK: {{ $spj->pptk?->name ?? '-' }}</small>
                  </td>
                  <td>
                    <div>{{ \Illuminate\Support\Str::limit($spj->uraian, 70) }}</div>
                    <small class="text-muted">Rekanan: {{ $spj->rekanan?->nama_rekanan ?? '-' }}</small>
                  </td>
                  <td class="text-center"><span class="badge bg-label-dark">{{ $spj->jenis_pembayaran }}</span></td>
                  <td class="text-end fw-semibold">Rp {{ number_format((float) $spj->total_bruto, 2, ',', '.') }}</td>
                  <td><span class="badge {{ $spj->statusBadge() }}">{{ $spj->statusLabel() }}</span></td>
                  <td class="text-end">
                    <a href="{{ route('spj.show', $spj) }}" class="btn btn-sm btn-primary">
                      <i class="bx bx-search-alt me-1"></i> Periksa
                    </a>
                  </td>
                </tr>
              @empty
                <tr>
                  <td colspan="8" class="text-center text-muted py-4">Tidak ada SPJ pada status ini.</td>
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
