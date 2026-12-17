@extends('layouts.app')

@section('title', 'Persetujuan Anggaran')
@section('page_title', 'Persetujuan & Penguncian Anggaran (KPA)')

@section('content')
  <nav aria-label="breadcrumb" class="mb-3">
    <ol class="breadcrumb mb-0">
      <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
      <li class="breadcrumb-item">Menu KPA</li>
      <li class="breadcrumb-item active" aria-current="page">Persetujuan Anggaran</li>
    </ol>
  </nav>

  @if (! $tahunAnggaran)
    <div class="card shadow-sm">
      <div class="card-body">
        <div class="alert alert-warning mb-0">Belum ada Tahun Anggaran aktif.</div>
      </div>
    </div>
  @else
    @php
      $statusBadge = match ($tahunAnggaran->status) {
          'terkunci' => 'bg-label-danger',
          'menunggu_kpa' => 'bg-label-warning',
          'edit' => 'bg-label-info',
          default => 'bg-label-secondary',
      };
    @endphp

    <!-- Status & Action Bar -->
    <div class="card shadow-sm mb-4">
      <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2 border-bottom py-3">
        <div>
          <h5 class="mb-0 fw-bold">
            Persetujuan Anggaran TA {{ $tahunAnggaran->tahun }}
            <span class="badge {{ $statusBadge }} text-uppercase ms-2">
              {{ str_replace('_', ' ', $tahunAnggaran->status) }}
            </span>
          </h5>
          <small class="text-muted">
            @if ($tahunAnggaran->locked_at)
              Terakhir dikunci: {{ $tahunAnggaran->locked_at->format('d/m/Y H:i') }}
            @endif
            @if ($tahunAnggaran->catatan_lock)
              &bull; Catatan: {{ $tahunAnggaran->catatan_lock }}
            @endif
          </small>
        </div>

        <div class="d-flex flex-wrap gap-2">
          @if (! $tahunAnggaran->isTerkunci())
            <form
              action="{{ route('kpa.persetujuan-anggaran.lock') }}"
              method="POST"
              onsubmit="return confirmActionForm(event, this, { title: 'Setujui & Kunci Anggaran?', text: 'Seluruh item rincian belanja TA {{ $tahunAnggaran->tahun }} akan dikunci permanen (Lock Level 2) dan siap digunakan untuk pengajuan SPJ.', icon: 'question', confirmColor: '#71dd37', confirmText: 'Ya, Setujui & Kunci' });"
            >
              @csrf
              <button type="submit" class="btn btn-success btn-sm">
                <i class="bx bx-lock me-1"></i> Setujui &amp; Kunci Anggaran
              </button>
            </form>
          @else
            <button
              type="button"
              class="btn btn-warning btn-sm"
              data-bs-toggle="modal"
              data-bs-target="#unlockAnggaranModal"
            >
              <i class="bx bx-lock-open me-1"></i> Buka Kunci (Mode Edit / Pergeseran)
            </button>
          @endif
        </div>
      </div>

      <div class="card-body pt-4">
        @if ($tahunAnggaran->status === 'draft')
          <div class="alert alert-secondary mb-4">
            Status saat ini masih <strong>DRAFT</strong> (belum diajukan oleh Admin/PPTK). Anda tetap dapat meninjau rincian di bawah atau langsung menyetujui &amp; mengunci bila sudah siap.
          </div>
        @elseif ($tahunAnggaran->status === 'menunggu_kpa')
          <div class="alert alert-warning mb-4">
            <i class="bx bx-time-five me-1"></i>
            Anggaran telah diajukan oleh Admin/PPTK dan <strong>menunggu persetujuan &amp; penguncian KPA</strong>.
          </div>
        @endif

        <div class="row g-3">
          <div class="col-md-12 col-xl-4">
            <div class="border rounded p-3 h-100 bg-light">
              <div class="small text-muted fw-semibold mb-1">Total Pagu Aktif TA {{ $tahunAnggaran->tahun }}</div>
              <h3 class="fw-bold text-primary mb-0">
                Rp {{ number_format($hierarchy['total_pagu_keseluruhan'], 2, ',', '.') }}
              </h3>
            </div>
          </div>

          <div class="col-md-12 col-xl-8">
            <div class="row g-2">
              @foreach ($hierarchy['rekap_jenis_belanja'] as $jenis => $nominal)
                <div class="col-sm-6 col-md-3">
                  <div class="border rounded p-3 h-100">
                    <div class="small text-muted mb-1">{{ $jenis }}</div>
                    <div class="fw-bold">
                      Rp {{ number_format($nominal, 0, ',', '.') }}
                    </div>
                  </div>
                </div>
              @endforeach
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Ringkasan & Detail per Sub Kegiatan -->
    <div class="card shadow-sm">
      <div class="card-header border-bottom py-3">
        <h5 class="mb-0 fw-bold">Ringkasan Pagu per Sub Kegiatan</h5>
        <small class="text-muted">Klik tombol Detail Rincian untuk memeriksa daftar kode rekening dan item belanja</small>
      </div>

      <div class="card-body pt-4">
        <div class="table-responsive">
          <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
              <tr>
                <th style="width: 55px;">No</th>
                <th style="width: 170px;">Kode Sub Kegiatan</th>
                <th>Sub Kegiatan</th>
                <th>PPTK</th>
                <th class="text-end" style="width: 190px;">Total Pagu Aktif</th>
                <th class="text-end" style="width: 140px;">Detail</th>
              </tr>
            </thead>
            <tbody>
              @forelse ($hierarchy['sub_kegiatan_trees'] as $idx => $tree)
                @php
                  $sub = $tree['sub_kegiatan'];
                  $detailId = "kpa-sub-detail-{$sub->id}";
                @endphp
                <tr>
                  <td>{{ $idx + 1 }}</td>
                  <td><span class="fw-semibold">{{ $sub->kode }}</span></td>
                  <td>
                    <div class="fw-semibold">{{ $sub->nama }}</div>
                    <small class="text-muted">{{ $sub->kegiatan?->program?->nama ?? '-' }}</small>
                  </td>
                  <td>{{ $tree['pptk_nama'] ?? '-' }}</td>
                  <td class="text-end fw-bold text-primary">
                    Rp {{ number_format($tree['total_pagu'], 2, ',', '.') }}
                  </td>
                  <td class="text-end">
                    <button
                      type="button"
                      class="btn btn-sm btn-outline-primary"
                      data-bs-toggle="collapse"
                      data-bs-target="#{{ $detailId }}"
                      aria-expanded="false"
                    >
                      <i class="bx bx-list-ul me-1"></i> Detail
                    </button>
                  </td>
                </tr>
                <tr class="collapse" id="{{ $detailId }}">
                  <td colspan="6" class="bg-light p-3">
                    @forelse ($tree['rekenings'] as $rekNode)
                      @php
                        $rek = $rekNode['kode_rekening'];
                      @endphp
                      <div class="border rounded bg-white p-3 mb-2">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                          <div>
                            <strong>{{ $rek->kode }}</strong> &ndash; {{ $rek->nama }}
                            <span class="badge bg-label-info ms-1">{{ $rek->jenis_belanja }}</span>
                          </div>
                          <strong class="text-primary">
                            Rp {{ number_format($rekNode['total_pagu'], 2, ',', '.') }}
                          </strong>
                        </div>

                        @foreach ($rekNode['kelompoks'] as $kel)
                          <div class="ps-3 border-start mb-2">
                            <div class="small fw-semibold">
                              [#] {{ $kel->nama }}
                              <span class="text-muted ms-2">
                                (Rp {{ number_format((float) $kel->subtotal, 2, ',', '.') }})
                              </span>
                            </div>

                            @foreach ($kel->keteranganBelanjas as $ket)
                              <div class="ps-3 mt-1">
                                <div class="small text-muted fw-semibold">
                                  [-] {{ $ket->nama }} (Rp {{ number_format((float) $ket->subtotal, 2, ',', '.') }})
                                </div>
                                <ul class="small mb-1 ps-3">
                                  @foreach ($ket->rincianBelanjas as $rin)
                                    <li class="{{ ! $rin->is_aktif ? 'text-decoration-line-through text-muted' : '' }}">
                                      {{ $rin->uraian }}
                                      &mdash; {{ number_format((float) $rin->volume, 2, ',', '.') }} {{ $rin->satuan }}
                                      &times; Rp {{ number_format((float) $rin->harga_satuan, 0, ',', '.') }}
                                      @if ((float) $rin->ppn_persen > 0)
                                        (+ PPN {{ number_format((float) $rin->ppn_persen, 0) }}%)
                                      @endif
                                      = <strong>Rp {{ number_format((float) $rin->jumlah, 2, ',', '.') }}</strong>
                                      @if (! $rin->is_aktif)
                                        <span class="badge bg-label-danger ms-1">Nonaktif</span>
                                      @elseif ($rin->is_locked)
                                        <span class="badge bg-label-warning ms-1">Terkunci</span>
                                      @endif
                                    </li>
                                  @endforeach
                                </ul>
                              </div>
                            @endforeach
                          </div>
                        @endforeach
                      </div>
                    @empty
                      <div class="text-muted small text-center py-2">
                        Belum ada rincian belanja pada Sub Kegiatan ini.
                      </div>
                    @endforelse
                  </td>
                </tr>
              @empty
                <tr>
                  <td colspan="6" class="text-center py-4 text-muted">Belum ada Sub Kegiatan.</td>
                </tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <!-- Modal Buka Kunci (Mode Edit / Pergeseran) -->
    @if ($tahunAnggaran->isTerkunci())
      <div class="modal fade" id="unlockAnggaranModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
          <div class="modal-content">
            <form method="POST" action="{{ route('kpa.persetujuan-anggaran.unlock') }}">
              @csrf
              <div class="modal-header border-bottom">
                <h5 class="modal-title fw-bold">Buka Kunci Anggaran (Mode Edit / Pergeseran)</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
              </div>
              <div class="modal-body">
                <div class="alert alert-warning small">
                  Item rincian yang sudah pernah dikunci tetap terlindungi (<strong>Lock Level 2</strong>: tidak dapat dihapus, hanya boleh diedit atau dinonaktifkan).
                </div>
                <div class="mb-0">
                  <label for="catatan_lock" class="form-label">Catatan Alasan Buka Kunci <span class="text-danger">*</span></label>
                  <input
                    type="text"
                    id="catatan_lock"
                    name="catatan_lock"
                    class="form-control @error('catatan_lock') is-invalid @enderror"
                    placeholder="Contoh: Buka kunci untuk Pergeseran Anggaran Perubahan"
                    value="{{ old('catatan_lock') }}"
                    required
                  />
                  @error('catatan_lock')
                    <div class="invalid-feedback">{{ $message }}</div>
                  @enderror
                </div>
              </div>
              <div class="modal-footer border-top">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-warning">
                  <i class="bx bx-lock-open me-1"></i> Buka Kunci Sekarang
                </button>
              </div>
            </form>
          </div>
        </div>
      </div>
    @endif
  @endif
@endsection
