@extends('layouts.app')

@section('title', 'Detail SPJ')
@section('page_title', 'Detail & Verifikasi SPJ')

@section('content')
  <nav aria-label="breadcrumb" class="mb-3">
    <ol class="breadcrumb mb-0">
      <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
      <li class="breadcrumb-item"><a href="{{ $backRoute }}">Daftar SPJ</a></li>
      <li class="breadcrumb-item active" aria-current="page">{{ $spj->nomor_spj ?: 'Detail SPJ' }}</li>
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

  <!-- Header & Action Card -->
  <div class="card shadow-sm mb-4">
    <div class="card-header border-bottom py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
      <div>
        <h5 class="mb-1 fw-bold">
          {{ $spj->nomor_spj ?: 'Pengajuan SPJ' }}
          <span class="badge {{ $spj->statusBadge() }} ms-2">{{ $spj->statusLabel() }}</span>
          @if ($spj->isPaidLocked())
            <span class="badge bg-label-dark ms-1">
              <i class="bx bx-lock-alt me-1"></i> Terkunci Permanen
            </span>
          @endif
        </h5>
        <small class="text-muted">
          TA {{ $tahunAnggaran->tahun }} &bull;
          Tanggal SPJ: {{ $spj->tanggal_spj?->format('d/m/Y') }} &bull;
          Jenis: <strong>{{ $spj->jenis_pembayaran }}</strong>
          @if ($spj->nomor_bku)
            &bull; No. BKU: <strong class="text-success">{{ $spj->nomor_bku }}</strong>
          @endif
        </small>
      </div>

      <div class="d-flex flex-wrap gap-2">
        <a href="{{ route('spj.cetak', $spj) }}" target="_blank" class="btn btn-outline-secondary btn-sm">
          <i class="bx bx-printer me-1"></i> Cetak Kuitansi
        </a>

        @if (! $spj->isPaidLocked() && $canManageSpj)
          <a href="{{ route('spj.edit', $spj) }}" class="btn btn-outline-warning btn-sm">
            <i class="bx bx-edit-alt me-1"></i> Edit
          </a>

          <form
            method="POST"
            action="{{ route('spj.ajukan', $spj) }}"
            onsubmit="return confirmActionForm(event, this, { title: 'Ajukan SPJ ke KPA?', text: 'Pastikan rincian dan potongan pajak sudah lengkap.', icon: 'question', confirmColor: '#59c7d8', confirmText: 'Ya, Ajukan ke KPA' });"
          >
            @csrf
            <button type="submit" class="btn btn-primary btn-sm">
              <i class="bx bx-send me-1"></i> {{ in_array($spj->status, ['ditolak_kpa', 'ditolak_bendahara'], true) ? 'Ajukan Ulang ke KPA' : 'Ajukan ke KPA' }}
            </button>
          </form>

          <form
            method="POST"
            action="{{ route('spj.destroy', $spj) }}"
            onsubmit="return confirmActionForm(event, this, { title: 'Hapus SPJ?', text: 'Data SPJ ini akan dihapus permanen.', icon: 'warning', confirmColor: '#d33', confirmText: 'Ya, Hapus' });"
          >
            @csrf
            @method('DELETE')
            <button type="submit" class="btn btn-outline-danger btn-sm">
              <i class="bx bx-trash me-1"></i> Hapus
            </button>
          </form>
        @endif

        @if ($canApproveKpa)
          <button
            type="button"
            class="btn btn-danger btn-sm"
            data-bs-toggle="modal"
            data-bs-target="#tolakKpaModal"
          >
            <i class="bx bx-x-circle me-1"></i> Tolak / Kembalikan ke PPTK
          </button>

          <form
            method="POST"
            action="{{ route('kpa.persetujuan-spj.setujui', $spj) }}"
            onsubmit="return confirmActionForm(event, this, { title: 'Setujui SPJ?', text: 'SPJ akan disetujui dan masuk ke antrean pembayaran Bendahara.', icon: 'question', confirmColor: '#71dd37', confirmText: 'Ya, Setujui SPJ' });"
          >
            @csrf
            <button type="submit" class="btn btn-success btn-sm">
              <i class="bx bx-check-circle me-1"></i> Setujui SPJ
            </button>
          </form>
        @endif

        @if ($canPayBendahara)
          <button
            type="button"
            class="btn btn-danger btn-sm"
            data-bs-toggle="modal"
            data-bs-target="#tolakBendaharaModal"
          >
            <i class="bx bx-x-circle me-1"></i> Tolak / Kembalikan ke PPTK
          </button>

          <button
            type="button"
            class="btn btn-success btn-sm"
            data-bs-toggle="modal"
            data-bs-target="#bayarSpjModal"
          >
            <i class="bx bx-wallet me-1"></i> Proses Bayar (Tandai Dibayar)
          </button>
        @endif
      </div>
    </div>

    <div class="card-body pt-4">
      <div class="row g-3">
        <div class="col-md-6">
          <div class="border rounded p-3 h-100 d-flex flex-column">
            <h6 class="text-muted fw-semibold mb-2">Sub Kegiatan</h6>
            <div class="fw-bold text-primary">{{ $spj->subKegiatan?->kode }} &ndash; {{ $spj->subKegiatan?->nama }}</div>
            <div class="flex-grow-1 mb-3">
              <small class="text-muted d-block mt-1">Program: {{ $spj->subKegiatan?->kegiatan?->program?->nama ?? '-' }}</small>
              <small class="text-muted d-block">Kegiatan: {{ $spj->subKegiatan?->kegiatan?->nama ?? '-' }}</small>
            </div>
            <div class="mt-auto pt-2 border-top">
              <div class="small">
                <strong>PPTK:</strong> {{ $spj->pptk?->name ?? '-' }}
              </div>
              <div class="small text-muted">
                <strong>Dibuat oleh:</strong> {{ $spj->creator?->name ?? '-' }}
                @if ($spj->disetujui_kpa_at)
                  &bull; <strong>Disetujui KPA:</strong> {{ $spj->disetujui_kpa_at->format('d/m/Y H:i') }}
                @endif
                @if ($spj->dibayar_at)
                  &bull; <strong>Dibayar:</strong> {{ $spj->dibayar_at->format('d/m/Y H:i') }} oleh {{ $spj->pembayar?->name ?? '-' }}
                @endif
              </div>
            </div>
          </div>
        </div>

        <div class="col-md-6">
          <div class="border rounded p-3 h-100 d-flex flex-column">
            <h6 class="text-muted fw-semibold mb-2">Uraian SPJ</h6>
            <div class="fw-bold flex-grow-1 mb-3">{{ $spj->uraian }}</div>
            <div class="mt-auto pt-2 border-top">
              <div class="small">
                <strong>Penerima:</strong> {{ $spj->rekanan?->nama_rekanan ?? '-' }}
              </div>
              @if ($spj->rekanan)
                <small class="text-muted d-block">
                  NPWP: {{ $spj->rekanan->npwp ?: '-' }} &bull;
                  Bank: {{ $spj->rekanan->nama_bank ?: '-' }} ({{ $spj->rekanan->no_rekening ?: '-' }})
                </small>
              @endif
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- Rincian Item & Potongan Pajak -->
  <div class="row g-4 mb-4">
    <div class="col-lg-8">
      @php
        $hasDetailPpn = $spj->details->contains(fn ($d) => (float) $d->ppn_persen > 0);
        $colCount = $hasDetailPpn ? 6 : 5;
        $groupedRekenings = $spj->details
            ->groupBy(fn ($d) => $d->rincianBelanja?->keteranganBelanja?->kelompokBelanja?->kode_rekening_id ?? 0);
      @endphp
      <div class="card shadow-sm mb-4">
        <div class="card-header border-bottom py-3 d-flex justify-content-between align-items-center">
          <h6 class="mb-0 fw-bold">Rincian Item Belanja (Pemotong Pagu)</h6>
          <span class="fw-bold text-primary">Total: Rp {{ number_format((float) $spj->total_bruto, 2, ',', '.') }}</span>
        </div>
        <div class="table-responsive">
          <table class="table table-sm align-middle mb-0">
            <thead class="table-light">
              <tr>
                <th style="width: 45px;">No</th>
                <th>Uraian Item &amp; Spesifikasi</th>
                <th class="text-end" style="width: 120px;">Vol</th>
                <th class="text-end" style="width: 140px;">Harga Satuan</th>
                @if ($hasDetailPpn)
                  <th class="text-end" style="width: 65px;">PPN</th>
                @endif
                <th class="text-end" style="width: 150px;">Jumlah</th>
              </tr>
            </thead>
            <tbody>
              @forelse ($groupedRekenings as $rekDetails)
                @php
                  $firstRek = $rekDetails->first()?->rincianBelanja?->keteranganBelanja?->kelompokBelanja?->kodeRekening;
                  $rekSubtotal = (float) $rekDetails->sum('jumlah');
                  $groupedKelompoks = $rekDetails->groupBy(
                      fn ($d) => $d->rincianBelanja?->keteranganBelanja?->kelompok_belanja_id ?? 0,
                  );
                @endphp
                <tr class="table-primary bg-opacity-10">
                  <td colspan="{{ $colCount - 1 }}" class="fw-bold text-primary py-2">
                    <i class="bx bx-receipt me-1"></i>
                    {{ $firstRek?->kode ?? '-' }} &ndash; {{ $firstRek?->nama ?? '-' }}
                  </td>
                  <td class="text-end fw-bold text-primary py-2">
                    Rp {{ number_format($rekSubtotal, 2, ',', '.') }}
                  </td>
                </tr>

                @foreach ($groupedKelompoks as $kelDetails)
                  @php
                    $firstKel = $kelDetails->first()?->rincianBelanja?->keteranganBelanja?->kelompokBelanja;
                    $kelSubtotal = (float) $kelDetails->sum('jumlah');
                    $groupedKeterangans = $kelDetails->groupBy(
                        fn ($d) => $d->rincianBelanja?->keterangan_belanja_id ?? 0,
                    );
                  @endphp
                  <tr class="table-light">
                    <td colspan="{{ $colCount - 1 }}" class="fw-semibold ps-3 py-2">
                      <span class="badge bg-label-secondary me-1">[#]</span>
                      {{ $firstKel?->nama ?? 'Kelompok Belanja' }}
                    </td>
                    <td class="text-end fw-semibold py-2">
                      Rp {{ number_format($kelSubtotal, 2, ',', '.') }}
                    </td>
                  </tr>

                  @foreach ($groupedKeterangans as $ketDetails)
                    @php
                      $firstKet = $ketDetails->first()?->rincianBelanja?->keteranganBelanja;
                      $ketSubtotal = (float) $ketDetails->sum('jumlah');
                    @endphp
                    <tr>
                      <td colspan="{{ $colCount - 1 }}" class="fw-semibold text-muted ps-4 py-1 bg-lighter">
                        <span class="badge bg-label-dark me-1">[-]</span>
                        {{ $firstKet?->nama ?? 'Keterangan Belanja' }}
                      </td>
                      <td class="text-end fw-semibold text-muted py-1 bg-lighter">
                        Rp {{ number_format($ketSubtotal, 2, ',', '.') }}
                      </td>
                    </tr>

                    @foreach ($ketDetails as $detail)
                      @php
                        $rb = $detail->rincianBelanja;
                      @endphp
                      <tr>
                        <td class="ps-4">{{ $loop->iteration }}</td>
                        <td>
                          <div class="fw-semibold">{{ $rb?->uraian ?? '-' }}</div>
                          @if ($rb?->spesifikasi)
                            <small class="text-muted d-block">Spek: {{ $rb->spesifikasi }}</small>
                          @endif
                        </td>
                        <td class="text-end">{{ number_format((float) $detail->volume, 2, ',', '.') }} {{ $rb?->satuan }}</td>
                        <td class="text-end">Rp {{ number_format((float) $detail->harga_satuan, 2, ',', '.') }}</td>
                        @if ($hasDetailPpn)
                          <td class="text-end">{{ number_format((float) $detail->ppn_persen, 0) }}%</td>
                        @endif
                        <td class="text-end fw-semibold">Rp {{ number_format((float) $detail->jumlah, 2, ',', '.') }}</td>
                      </tr>
                    @endforeach
                  @endforeach
                @endforeach
              @empty
                <tr>
                  <td colspan="{{ $colCount }}" class="text-center text-muted py-3">Belum ada item rincian belanja.</td>
                </tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </div>

      <div class="card shadow-sm mb-4">
        <div class="card-header border-bottom py-3">
          <h6 class="mb-0 fw-bold">Potongan Pajak SPJ</h6>
        </div>
        <div class="table-responsive">
          <table class="table table-sm align-middle mb-0">
            <thead class="table-light">
              <tr>
                <th>Jenis Pajak</th>
                <th>ID Billing</th>
                <th class="text-end">Tarif</th>
                <th class="text-end">Nominal</th>
                <th>Status Setor</th>
              </tr>
            </thead>
            <tbody>
              @forelse ($spj->pajaks as $pajak)
                <tr>
                  <td class="fw-semibold">{{ $pajak->jenis_pajak }}</td>
                  <td>{{ $pajak->id_billing ?: '-' }}</td>
                  <td class="text-end">{{ number_format((float) $pajak->persen, 2, ',', '.') }}%</td>
                  <td class="text-end fw-semibold">Rp {{ number_format((float) $pajak->nominal, 2, ',', '.') }}</td>
                  <td>
                    <span class="badge {{ $pajak->status_setor === 'sudah_disetor' ? 'bg-label-success' : 'bg-label-warning' }}">
                      {{ $pajak->status_setor === 'sudah_disetor' ? 'Sudah Disetor' : 'Belum Disetor' }}
                    </span>
                  </td>
                </tr>
              @empty
                <tr>
                  <td colspan="5" class="text-center text-muted py-3">Tidak ada potongan pajak pada SPJ ini.</td>
                </tr>
              @endforelse
            </tbody>
            <tfoot class="table-light">
              <tr>
                <th colspan="3" class="text-end">Total Bruto</th>
                <th colspan="2" class="text-end">Rp {{ number_format((float) $spj->total_bruto, 2, ',', '.') }}</th>
              </tr>
              <tr>
                <th colspan="3" class="text-end">Total Potongan Pajak</th>
                <th colspan="2" class="text-end text-danger">Rp {{ number_format((float) $spj->total_pajak, 2, ',', '.') }}</th>
              </tr>
              <tr>
                <th colspan="3" class="text-end">Total Netto</th>
                <th colspan="2" class="text-end text-primary fs-6">Rp {{ number_format((float) $spj->total_netto, 2, ',', '.') }}</th>
              </tr>
            </tfoot>
          </table>
        </div>
      </div>

      @if ($spj->bkuTransaksis->isNotEmpty())
        <div class="card shadow-sm">
          <div class="card-header border-bottom py-3">
            <h6 class="mb-0 fw-bold">Jurnal BKU Otomatis</h6>
          </div>
          <div class="table-responsive">
            <table class="table table-sm align-middle mb-0">
              <thead class="table-light">
                <tr>
                  <th>Tanggal &amp; No. BKU</th>
                  <th>Jenis Transaksi</th>
                  <th>Kanal / Sumber</th>
                  <th class="text-end">Penerimaan</th>
                  <th class="text-end">Pengeluaran</th>
                </tr>
              </thead>
              <tbody>
                @foreach ($spj->bkuTransaksis as $bku)
                  <tr>
                    <td>
                      <div class="fw-semibold">{{ $bku->tanggal?->format('d/m/Y') }}</div>
                      <small class="text-muted">{{ $bku->nomor_bku }}</small>
                    </td>
                    <td>
                      <span class="badge bg-label-secondary">{{ strtoupper(str_replace('_', ' ', $bku->jenis_transaksi)) }}</span>
                      <small class="d-block text-muted">{{ $bku->uraian }}</small>
                    </td>
                    <td>{{ strtoupper($bku->kanal_kas) }} / {{ $bku->sumber_dana_kas }}</td>
                    <td class="text-end text-success">Rp {{ number_format((float) $bku->penerimaan, 2, ',', '.') }}</td>
                    <td class="text-end text-danger">Rp {{ number_format((float) $bku->pengeluaran, 2, ',', '.') }}</td>
                  </tr>
                @endforeach
              </tbody>
            </table>
          </div>
        </div>
      @endif
    </div>

    <!-- Lampiran & Timeline Komunikasi -->
    <div class="col-lg-4">
      @if ($spj->lampirans->isNotEmpty())
        <div class="card shadow-sm mb-4">
          <div class="card-header border-bottom py-3">
            <h6 class="mb-0 fw-bold">Lampiran Bukti Dukung ({{ $spj->lampirans->count() }})</h6>
          </div>
          <div class="card-body pt-3">
            @foreach ($spj->lampirans as $lampiran)
              <div class="d-flex justify-content-between align-items-center {{ $loop->last ? '' : 'border-bottom pb-2 mb-2' }}">
                <div class="text-truncate pe-2">
                  <a href="{{ asset('storage/' . $lampiran->file_path) }}" target="_blank" class="fw-semibold text-decoration-none">
                    <i class="bx bx-paperclip me-1"></i> {{ $lampiran->nama_dokumen }}
                  </a>
                  <small class="d-block text-muted">Diunggah: {{ $lampiran->uploader?->name ?? '-' }}</small>
                </div>
                <div class="d-flex gap-1">
                  <a href="{{ asset('storage/' . $lampiran->file_path) }}" target="_blank" class="btn btn-xs btn-outline-primary">
                    Lihat
                  </a>
                  @if (! $spj->isPaidLocked() && $canManageSpj)
                    <form
                      method="POST"
                      action="{{ route('spj.lampiran.destroy', [$spj, $lampiran]) }}"
                      onsubmit="return confirmActionForm(event, this, { title: 'Hapus Lampiran?', text: 'File lampiran ini akan dihapus permanen.', icon: 'warning', confirmColor: '#d33', confirmText: 'Ya, Hapus' });"
                    >
                      @csrf
                      @method('DELETE')
                      <button type="submit" class="btn btn-xs btn-outline-danger"><i class="bx bx-trash"></i></button>
                    </form>
                  @endif
                </div>
              </div>
            @endforeach
          </div>
        </div>
      @endif

      <div class="card shadow-sm">
        <div class="card-header border-bottom py-3">
          <h6 class="mb-0 fw-bold">Timeline Komunikasi &amp; Verifikasi</h6>
        </div>
        <div class="card-body pt-3">
          @forelse ($spj->verifikasis as $log)
            @php
              $isReject = in_array($log->aksi, ['tolak_kpa', 'tolak_bendahara'], true);
              $badgeClass = match ($log->aksi) {
                  'setujui_kpa', 'bayar' => 'bg-label-success',
                  'tolak_kpa', 'tolak_bendahara' => 'bg-label-danger',
                  'revisi' => 'bg-label-info',
                  default => 'bg-label-warning',
              };
              $accentColor = match ($log->aksi) {
                  'setujui_kpa', 'bayar' => '#71dd37',
                  'tolak_kpa', 'tolak_bendahara' => '#ff3e1d',
                  'revisi' => '#03c3ec',
                  default => '#59c7d8',
              };
              $aksiLabel = match ($log->aksi) {
                  'ajukan' => 'DIAJUKAN KE KPA',
                  'setujui_kpa' => 'VERIFIKASI DISETUJUI',
                  'tolak_kpa' => 'VERIFIKASI DITOLAK',
                  'tolak_bendahara' => 'DITOLAK BENDAHARA',
                  'revisi' => 'REVISI & DIAJUKAN ULANG',
                  'bayar' => 'DIBAYAR BENDAHARA',
                  default => strtoupper(str_replace('_', ' ', (string) $log->aksi)),
              };
            @endphp
            <div
              class="rounded p-3 {{ $loop->last ? 'mb-0' : 'mb-3' }}"
              style="border: 1px solid #eceef1; border-left: 4px solid {{ $accentColor }}; background-color: {{ $isReject ? '#fff8f7' : '#fafbfc' }};"
            >
              <div class="d-flex flex-wrap justify-content-between align-items-center gap-1 mb-2">
                <span class="badge {{ $badgeClass }}">{{ $aksiLabel }}</span>
                <small class="text-muted">{{ $log->created_at?->format('d/m/Y H:i') }}</small>
              </div>
              <div class="fw-semibold small text-body">
                {{ $log->user?->name ?? '-' }}
                <span class="text-muted text-uppercase fw-normal">({{ $log->role }})</span>
              </div>
              @if ($log->catatan)
                <div class="small mt-1 {{ $isReject ? 'text-danger fw-semibold' : 'text-muted' }}">
                  {{ $log->catatan }}
                </div>
              @endif
            </div>
          @empty
            <div class="text-muted small text-center py-3">Belum ada riwayat verifikasi.</div>
          @endforelse
        </div>
      </div>
    </div>
  </div>

  <!-- Modal Tolak KPA -->
  @if ($canApproveKpa)
    <div class="modal fade" id="tolakKpaModal" tabindex="-1" aria-hidden="true">
      <div class="modal-dialog">
        <div class="modal-content">
          <form
            method="POST"
            action="{{ route('kpa.persetujuan-spj.tolak', $spj) }}"
            onsubmit="return confirmActionForm(event, this, { title: 'Tolak Pengajuan SPJ?', text: 'SPJ akan dikembalikan ke PPTK/Staf beserta alasan penolakan.', icon: 'warning', confirmColor: '#d33', confirmText: 'Ya, Tolak SPJ' });"
          >
            @csrf
            <div class="modal-header">
              <h5 class="modal-title fw-bold">Tolak / Kembalikan SPJ ke PPTK (KPA)</h5>
              <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
              <label for="catatan_tolak_kpa" class="form-label">Alasan Penolakan / Perbaikan <span class="text-danger">*</span></label>
              <textarea
                id="catatan_tolak_kpa"
                name="catatan"
                rows="3"
                class="form-control"
                required
                placeholder="Tuliskan bagian yang perlu diperbaiki oleh PPTK/Staf..."
              ></textarea>
            </div>
            <div class="modal-footer">
              <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
              <button type="submit" class="btn btn-danger">Kirim Penolakan</button>
            </div>
          </form>
        </div>
      </div>
    </div>
  @endif

  <!-- Modal Tolak & Bayar Bendahara -->
  @if ($canPayBendahara)
    <div class="modal fade" id="tolakBendaharaModal" tabindex="-1" aria-hidden="true">
      <div class="modal-dialog">
        <div class="modal-content">
          <form
            method="POST"
            action="{{ route('bendahara.antrean-spj.tolak', $spj) }}"
            onsubmit="return confirmActionForm(event, this, { title: 'Tolak SPJ dari Bendahara?', text: 'SPJ akan dikembalikan ke PPTK/Staf untuk direvisi.', icon: 'warning', confirmColor: '#d33', confirmText: 'Ya, Tolak SPJ' });"
          >
            @csrf
            <div class="modal-header">
              <h5 class="modal-title fw-bold">Tolak / Kembalikan SPJ ke PPTK (Bendahara)</h5>
              <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
              <label for="catatan_tolak_bendahara" class="form-label">Alasan Penolakan <span class="text-danger">*</span></label>
              <textarea
                id="catatan_tolak_bendahara"
                name="catatan"
                rows="3"
                class="form-control"
                required
                placeholder="Contoh: Nota toko belum bermaterai / perhitungan pajak belum sesuai..."
              ></textarea>
            </div>
            <div class="modal-footer">
              <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
              <button type="submit" class="btn btn-danger">Kirim Penolakan</button>
            </div>
          </form>
        </div>
      </div>
    </div>

    <div class="modal fade" id="bayarSpjModal" tabindex="-1" aria-hidden="true">
      <div class="modal-dialog">
        <div class="modal-content">
          <form
            method="POST"
            action="{{ route('bendahara.antrean-spj.bayar', $spj) }}"
            onsubmit="return confirmActionForm(event, this, { title: 'Proses Pembayaran SPJ?', text: 'Setelah dibayar, SPJ terkunci permanen dan transaksi BKU otomatis dicatat.', icon: 'question', confirmColor: '#71dd37', confirmText: 'Ya, Tandai Dibayar' });"
          >
            @csrf
            <div class="modal-header">
              <h5 class="modal-title fw-bold">Proses Pembayaran SPJ ({{ $spj->jenis_pembayaran }})</h5>
              <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
              <div class="alert alert-info py-2 small">
                Bruto: <strong>Rp {{ number_format((float) $spj->total_bruto, 2, ',', '.') }}</strong> &bull;
                Pajak: <strong>Rp {{ number_format((float) $spj->total_pajak, 2, ',', '.') }}</strong> &bull;
                Netto: <strong>Rp {{ number_format((float) $spj->total_netto, 2, ',', '.') }}</strong>
              </div>

              <div class="mb-3">
                <label for="nomor_bku" class="form-label">Nomor BKU <span class="text-danger">*</span></label>
                <input
                  type="text"
                  id="nomor_bku"
                  name="nomor_bku"
                  class="form-control"
                  required
                  placeholder="Contoh: BKU-001/2026"
                />
              </div>

              <div class="mb-3">
                <label for="metode_pembayaran" class="form-label">Metode Pembayaran <span class="text-danger">*</span></label>
                <select id="metode_pembayaran" name="metode_pembayaran" class="form-select" required>
                  <option value="non_tunai" @selected($spj->jenis_pembayaran === 'LS')>Non Tunai (Transfer / Kas Bank)</option>
                  <option value="tunai">Tunai (Kas Tunai Bendahara)</option>
                </select>
              </div>

              <div class="mb-0">
                <label for="tanggal_bayar" class="form-label">Tanggal Pembayaran <span class="text-danger">*</span></label>
                <input
                  type="date"
                  id="tanggal_bayar"
                  name="tanggal_bayar"
                  class="form-control"
                  value="{{ now()->toDateString() }}"
                  required
                />
              </div>
            </div>
            <div class="modal-footer">
              <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
              <button type="submit" class="btn btn-success">Proses &amp; Kunci Permanen</button>
            </div>
          </form>
        </div>
      </div>
    </div>
  @endif
@endsection
