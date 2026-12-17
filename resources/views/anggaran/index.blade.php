@extends('layouts.app')

@section('title', 'Anggaran RKA / DPA')
@section('page_title', 'Anggaran RKA / DPA')

@section('content')
  <nav aria-label="breadcrumb" class="mb-3">
    <ol class="breadcrumb mb-0">
      <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
      <li class="breadcrumb-item active" aria-current="page">Anggaran RKA / DPA</li>
    </ol>
  </nav>

  @if (! $tahunAnggaran)
    <div class="card shadow-sm">
      <div class="card-body">
        <div class="alert alert-warning mb-0">
          Belum ada Tahun Anggaran aktif. Silakan buat atau aktifkan Tahun Anggaran terlebih dahulu.
        </div>
      </div>
    </div>
  @else
    @php
      $canEdit = $tahunAnggaran->bisaDiedit();
      $statusBadge = match ($tahunAnggaran->status) {
          'terkunci' => 'bg-label-danger',
          'menunggu_kpa' => 'bg-label-warning',
          'edit' => 'bg-label-info',
          default => 'bg-label-secondary',
      };
    @endphp

    <!-- Header & Ringkasan -->
    <div class="card shadow-sm mb-4">
      <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2 border-bottom py-3">
        <div>
          <h5 class="mb-0 fw-bold">
            Pagu Anggaran TA {{ $tahunAnggaran->tahun }}
            <span class="badge {{ $statusBadge }} text-uppercase ms-2">
              {{ str_replace('_', ' ', $tahunAnggaran->status) }}
            </span>
          </h5>
          <small class="text-muted">
            @if ($tahunAnggaran->nomor_dpa)
              Nomor DPA: {{ $tahunAnggaran->nomor_dpa }}
            @else
              Status RKA (Nomor DPA belum diterbitkan)
            @endif
            @if ($tahunAnggaran->catatan_lock)
              &bull; Catatan: {{ $tahunAnggaran->catatan_lock }}
            @endif
          </small>
        </div>

        @if ($canEdit)
          <div class="d-flex flex-wrap gap-2">
            <a
              href="{{ route('anggaran.import.create', $selectedSubKegiatanId > 0 ? ['sub_kegiatan_id' => $selectedSubKegiatanId] : []) }}"
              class="btn btn-outline-primary btn-sm"
            >
              <i class="bx bx-upload me-1"></i> Upload PDF RKA/DPA
            </a>

            <form
              action="{{ route('anggaran.ajukan-kpa') }}"
              method="POST"
              onsubmit="return confirmActionForm(event, this, { title: 'Ajukan Pengesahan ke KPA?', text: 'Selama menunggu persetujuan KPA, anggaran akan dikunci sementara dari pengeditan.', icon: 'question', confirmColor: '#59c7d8', confirmText: 'Ya, Ajukan ke KPA' });"
            >
              @csrf
              <button type="submit" class="btn btn-primary btn-sm">
                <i class="bx bx-send me-1"></i> Ajukan Pengesahan ke KPA
              </button>
            </form>
          </div>
        @endif
      </div>

      <div class="card-body pt-4">
        @if (! $canEdit)
          <div class="alert alert-info mb-4">
            <i class="bx bx-lock-alt me-1"></i>
            Anggaran berstatus <strong class="text-uppercase">{{ str_replace('_', ' ', $tahunAnggaran->status) }}</strong>.
            Seluruh aksi Upload PDF, Tambah, Edit, dan Hapus dinonaktifkan.
          </div>
        @elseif ($tahunAnggaran->status === 'edit')
          <div class="alert alert-warning mb-4">
            <i class="bx bx-info-circle me-1"></i>
            <strong>Mode Edit / Pergeseran:</strong> Item rincian yang sudah pernah dikunci (<em>Lock Level 2</em>) tidak boleh dihapus, hanya dapat diedit atau dinonaktifkan.
          </div>
        @endif

        <div class="row g-3 align-items-end">
          <div class="col-lg-9">
            <form method="GET" action="{{ route('anggaran.index') }}" id="anggaran-filter-form" class="row g-2 align-items-end">
              <div class="col-md-4">
                <label for="filter-program" class="form-label small text-muted mb-1">Program</label>
                <select
                  id="filter-program"
                  name="program_id"
                  class="form-select form-select-sm"
                >
                  <option value="">Semua Program ({{ $programs->count() }})</option>
                  @foreach ($programs as $progOption)
                    <option
                      value="{{ $progOption->id }}"
                      data-full-text="{{ $progOption->kode }} &ndash; {{ $progOption->nama }}"
                      title="{{ $progOption->kode }} - {{ $progOption->nama }}"
                      @selected($selectedProgramId === $progOption->id)
                    >
                      {{ $progOption->kode }} &ndash; {{ \Illuminate\Support\Str::limit($progOption->nama, 40) }}
                    </option>
                  @endforeach
                </select>
              </div>

              <div class="col-md-4">
                <label for="filter-kegiatan" class="form-label small text-muted mb-1">Kegiatan</label>
                <select
                  id="filter-kegiatan"
                  name="kegiatan_id"
                  class="form-select form-select-sm"
                >
                  <option value="">Semua Kegiatan ({{ $kegiatans->count() }})</option>
                  @foreach ($kegiatans as $kegOption)
                    <option
                      value="{{ $kegOption->id }}"
                      data-program-id="{{ $kegOption->program_id }}"
                      data-full-text="{{ $kegOption->kode }} &ndash; {{ $kegOption->nama }}"
                      title="{{ $kegOption->kode }} - {{ $kegOption->nama }}"
                      @selected($selectedKegiatanId === $kegOption->id)
                    >
                      {{ $kegOption->kode }} &ndash; {{ \Illuminate\Support\Str::limit($kegOption->nama, 40) }}
                    </option>
                  @endforeach
                </select>
              </div>

              <div class="col-md-4">
                <label for="filter-sub-kegiatan" class="form-label small text-muted mb-1">Sub Kegiatan</label>
                <div class="d-flex gap-2">
                  <select
                    id="filter-sub-kegiatan"
                    name="sub_kegiatan_id"
                    class="form-select form-select-sm"
                  >
                    <option value="">Semua Sub Kegiatan ({{ $subKegiatans->count() }})</option>
                    @foreach ($subKegiatans as $subOption)
                      <option
                        value="{{ $subOption->id }}"
                        data-program-id="{{ $subOption->kegiatan?->program_id }}"
                        data-kegiatan-id="{{ $subOption->kegiatan_id }}"
                        data-full-text="{{ $subOption->kode }} &ndash; {{ $subOption->nama }}"
                        title="{{ $subOption->kode }} - {{ $subOption->nama }}"
                        @selected($selectedSubKegiatanId === $subOption->id)
                      >
                        {{ $subOption->kode }} &ndash; {{ \Illuminate\Support\Str::limit($subOption->nama, 40) }}
                      </option>
                    @endforeach
                  </select>
                  @if ($selectedProgramId > 0 || $selectedKegiatanId > 0 || $selectedSubKegiatanId > 0)
                    <a href="{{ route('anggaran.index') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
                  @endif
                </div>
              </div>
            </form>
          </div>
          <div class="col-lg-3 text-lg-end">
            <div class="small text-muted">Total Pagu Aktif</div>
            <h4 class="fw-bold text-primary mb-0">
              Rp {{ number_format($hierarchy['total_pagu_keseluruhan'], 2, ',', '.') }}
            </h4>
          </div>
        </div>
      </div>
    </div>

    <!-- Hierarki Sub Kegiatan -->
    @forelse ($hierarchy['sub_kegiatan_trees'] as $treeIdx => $tree)
      @php
        $sub = $tree['sub_kegiatan'];
        $collapseId = "sub-kegiatan-collapse-{$sub->id}";
      @endphp
      <div class="card shadow-sm mb-3">
        <div class="card-header border-bottom py-3">
          <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div>
              <a
                class="text-decoration-none text-dark d-inline-flex align-items-center gap-2 sub-collapse-toggle"
                data-bs-toggle="collapse"
                href="#{{ $collapseId }}"
                role="button"
                aria-expanded="false"
                aria-controls="{{ $collapseId }}"
              >
                <i class="bx bx-chevron-right text-primary collapse-chevron"></i>
                <span class="fw-bold">{{ $sub->kode }} &ndash; {{ $sub->nama }}</span>
              </a>
              <div class="small text-muted ms-4">
                Program: {{ $sub->kegiatan?->program?->nama ?? '-' }}
                &bull; Kegiatan: {{ $sub->kegiatan?->nama ?? '-' }}
                &bull; PPTK: <strong>{{ $tree['pptk_nama'] ?? 'Belum ditetapkan' }}</strong>
              </div>
            </div>

            <div class="d-flex align-items-center gap-2">
              <span class="badge bg-label-primary fs-6">
                Rp {{ number_format($tree['total_pagu'], 2, ',', '.') }}
              </span>
              @if ($canEdit)
                <button
                  type="button"
                  class="btn btn-sm btn-primary btn-open-kelompok-modal"
                  data-bs-toggle="modal"
                  data-bs-target="#kelompokModal"
                  data-mode="create"
                  data-sub-id="{{ $sub->id }}"
                  data-sub-label="{{ $sub->kode }} - {{ $sub->nama }}"
                >
                  <i class="bx bx-plus me-1"></i> Kelompok [#]
                </button>
              @endif
            </div>
          </div>
        </div>

        <div id="{{ $collapseId }}" class="collapse">
          <div class="card-body pt-4">
            @forelse ($tree['rekenings'] as $rekNode)
              @php
                $rek = $rekNode['kode_rekening'];
                $jenisBadge = match ($rek->jenis_belanja) {
                    'Belanja Pegawai' => 'bg-label-info',
                    'Belanja Barang dan Jasa' => 'bg-label-primary',
                    'Belanja Modal' => 'bg-label-warning',
                    default => 'bg-label-secondary',
                };
              @endphp
              <div class="border rounded mb-4">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 px-3 py-2 bg-light border-bottom">
                  <div>
                    <span class="fw-bold">{{ $rek->kode }}</span>
                    <span class="mx-1">&ndash;</span>
                    <span class="fw-semibold">{{ $rek->nama }}</span>
                    <span class="badge {{ $jenisBadge }} ms-2">{{ $rek->jenis_belanja }}</span>
                  </div>
                  <div class="fw-bold text-primary">
                    Rp {{ number_format($rekNode['total_pagu'], 2, ',', '.') }}
                  </div>
                </div>

                <div class="p-3">
                  @foreach ($rekNode['kelompoks'] as $kelompok)
                    @php
                      $kelompokHasLocked = $kelompok->keteranganBelanjas
                          ->flatMap->rincianBelanjas
                          ->contains('is_locked', true);
                    @endphp
                    <div class="border rounded p-3 mb-3">
                      <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                        <div>
                          <span class="badge bg-label-dark me-1">[#]</span>
                          <strong>{{ $kelompok->nama }}</strong>
                          @if ($kelompok->sumber_dana)
                            <small class="text-muted ms-2">({{ $kelompok->sumber_dana }})</small>
                          @endif
                        </div>

                        <div class="d-flex flex-wrap align-items-center gap-2">
                          <span class="fw-semibold text-dark me-2">
                            Subtotal: Rp {{ number_format((float) $kelompok->subtotal, 2, ',', '.') }}
                          </span>
                          @if ($canEdit)
                            <button
                              type="button"
                              class="btn btn-xs btn-outline-primary btn-open-keterangan-modal"
                              data-bs-toggle="modal"
                              data-bs-target="#keteranganModal"
                              data-mode="create"
                              data-kelompok-id="{{ $kelompok->id }}"
                              data-kelompok-label="{{ $kelompok->nama }}"
                            >
                              <i class="bx bx-plus"></i> Keterangan [-]
                            </button>
                            <button
                              type="button"
                              class="btn btn-xs btn-outline-warning btn-open-kelompok-modal"
                              data-bs-toggle="modal"
                              data-bs-target="#kelompokModal"
                              data-mode="edit"
                              data-id="{{ $kelompok->id }}"
                              data-sub-id="{{ $sub->id }}"
                              data-sub-label="{{ $sub->kode }} - {{ $sub->nama }}"
                              data-kode-rekening-id="{{ $kelompok->kode_rekening_id }}"
                              data-nama="{{ $kelompok->nama }}"
                              data-sumber-dana="{{ $kelompok->sumber_dana }}"
                            >
                              Edit
                            </button>
                            @if (! $kelompokHasLocked)
                              <form
                                action="{{ route('anggaran.kelompok.destroy', $kelompok) }}"
                                method="POST"
                                class="d-inline"
                                onsubmit="return confirmActionForm(event, this, { title: 'Hapus Kelompok [#]?', text: 'Kelompok {{ $kelompok->nama }} beserta isinya akan dihapus.' });"
                              >
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-xs btn-outline-danger">Hapus</button>
                              </form>
                            @endif
                          @endif
                        </div>
                      </div>

                      @forelse ($kelompok->keteranganBelanjas as $keterangan)
                        @php
                          $keteranganHasLocked = $keterangan->rincianBelanjas->contains('is_locked', true);
                        @endphp
                        <div class="bg-light rounded p-2 mb-2">
                          <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2 px-1">
                            <div>
                              <span class="badge bg-label-secondary me-1">[-]</span>
                              <span class="fw-semibold">{{ $keterangan->nama }}</span>
                            </div>
                            <div class="d-flex flex-wrap align-items-center gap-2">
                              <span class="small fw-semibold me-2">
                                Rp {{ number_format((float) $keterangan->subtotal, 2, ',', '.') }}
                              </span>
                              @if ($canEdit)
                                <button
                                  type="button"
                                  class="btn btn-xs btn-primary btn-open-rincian-modal"
                                  data-bs-toggle="modal"
                                  data-bs-target="#rincianModal"
                                  data-mode="create"
                                  data-keterangan-id="{{ $keterangan->id }}"
                                  data-keterangan-label="{{ $keterangan->nama }}"
                                >
                                  <i class="bx bx-plus"></i> Rincian
                                </button>
                                <button
                                  type="button"
                                  class="btn btn-xs btn-outline-warning btn-open-keterangan-modal"
                                  data-bs-toggle="modal"
                                  data-bs-target="#keteranganModal"
                                  data-mode="edit"
                                  data-id="{{ $keterangan->id }}"
                                  data-kelompok-id="{{ $kelompok->id }}"
                                  data-kelompok-label="{{ $kelompok->nama }}"
                                  data-nama="{{ $keterangan->nama }}"
                                >
                                  Edit
                                </button>
                                @if (! $keteranganHasLocked)
                                  <form
                                    action="{{ route('anggaran.keterangan.destroy', $keterangan) }}"
                                    method="POST"
                                    class="d-inline"
                                    onsubmit="return confirmActionForm(event, this, { title: 'Hapus Keterangan [-]?', text: 'Keterangan {{ $keterangan->nama }} beserta rinciannya akan dihapus.' });"
                                  >
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-xs btn-outline-danger">Hapus</button>
                                  </form>
                                @endif
                              @endif
                            </div>
                          </div>

                          <div class="table-responsive">
                            <table class="table table-sm bg-white align-middle mb-0">
                              <thead class="table-light">
                                <tr>
                                  <th class="text-nowrap" style="width: 1%;">No</th>
                                  <th>Uraian &amp; Spesifikasi</th>
                                  <th class="text-nowrap" style="width: 1%;">Koefisien / Vol</th>
                                  <th class="text-end text-nowrap" style="width: 1%;">Harga Satuan</th>
                                  <th class="text-center text-nowrap" style="width: 1%;">PPN</th>
                                  <th class="text-end text-nowrap" style="width: 1%;">Jumlah</th>
                                  <th class="text-nowrap" style="width: 1%;">Status</th>
                                  @if ($canEdit)
                                    <th class="text-end text-nowrap" style="width: 1%;">Aksi</th>
                                  @endif
                                </tr>
                              </thead>
                              <tbody>
                                @forelse ($keterangan->rincianBelanjas as $rinIdx => $rin)
                                  <tr class="{{ ! $rin->is_aktif ? 'table-secondary opacity-75' : '' }}">
                                    <td>{{ $rinIdx + 1 }}</td>
                                    <td>
                                      <div class="fw-semibold {{ ! $rin->is_aktif ? 'text-decoration-line-through text-muted' : '' }}">
                                        {{ $rin->uraian }}
                                      </div>
                                      @if ($rin->spesifikasi)
                                        <small class="text-muted">Spek: {{ $rin->spesifikasi }}</small>
                                      @endif
                                    </td>
                                    <td class="text-nowrap">
                                      @php
                                        $volText = rtrim(rtrim(number_format((float) $rin->volume, 2, ',', '.'), '0'), ',');
                                        $volSatuan = trim("{$volText} {$rin->satuan}");
                                        $koefNorm = preg_replace('/\s+/', ' ', mb_strtolower(trim((string) $rin->koefisien_teks)));
                                        $volNorm = preg_replace('/\s+/', ' ', mb_strtolower($volSatuan));
                                      @endphp
                                      <div>{{ $volSatuan }}</div>
                                      @if ($rin->koefisien_teks && $koefNorm !== $volNorm)
                                        <small class="text-muted">{{ $rin->koefisien_teks }}</small>
                                      @endif
                                    </td>
                                    <td class="text-end text-nowrap">
                                      Rp {{ number_format((float) $rin->harga_satuan, 0, ',', '.') }}
                                    </td>
                                    <td class="text-center text-nowrap">{{ number_format((float) $rin->ppn_persen, 0) }}%</td>
                                    <td class="text-end text-nowrap fw-semibold {{ ! $rin->is_aktif ? 'text-decoration-line-through text-muted' : '' }}">
                                      Rp {{ number_format((float) $rin->jumlah, 2, ',', '.') }}
                                    </td>
                                    <td>
                                      @if (! $rin->is_aktif)
                                        <span class="badge bg-label-danger">Nonaktif</span>
                                      @elseif ($rin->is_locked)
                                        <span class="badge bg-label-warning">Terkunci</span>
                                      @else
                                        <span class="badge bg-label-success">Aktif</span>
                                      @endif
                                    </td>
                                    @if ($canEdit)
                                      <td class="text-end">
                                        <div class="dropdown">
                                          <button
                                            type="button"
                                            class="btn btn-sm btn-icon btn-outline-secondary dropdown-toggle hide-arrow"
                                            data-bs-toggle="dropdown"
                                            aria-expanded="false"
                                          >
                                            <i class="bx bx-dots-vertical-rounded"></i>
                                          </button>
                                          <div class="dropdown-menu dropdown-menu-end">
                                            <button
                                              type="button"
                                              class="dropdown-item btn-open-rincian-modal"
                                              data-bs-toggle="modal"
                                              data-bs-target="#rincianModal"
                                              data-mode="edit"
                                              data-id="{{ $rin->id }}"
                                              data-keterangan-id="{{ $keterangan->id }}"
                                              data-keterangan-label="{{ $keterangan->nama }}"
                                              data-uraian="{{ $rin->uraian }}"
                                              data-spesifikasi="{{ $rin->spesifikasi }}"
                                              data-koefisien="{{ $rin->koefisien_teks }}"
                                              data-volume="{{ (float) $rin->volume }}"
                                              data-satuan="{{ $rin->satuan }}"
                                              data-harga="{{ (float) $rin->harga_satuan }}"
                                              data-ppn="{{ (float) $rin->ppn_persen }}"
                                            >
                                              <i class="bx bx-edit-alt me-2"></i> Edit
                                            </button>

                                            @if ($rin->is_locked || $tahunAnggaran->status === 'edit')
                                              <form
                                                action="{{ route('anggaran.rincian.toggle-aktif', $rin) }}"
                                                method="POST"
                                                onsubmit="return confirmActionForm(event, this, { title: '{{ $rin->is_aktif ? 'Nonaktifkan Item?' : 'Aktifkan Item?' }}', text: 'Item {{ $rin->uraian }} akan {{ $rin->is_aktif ? 'dinonaktifkan dan dicoret dari total pagu aktif' : 'diaktifkan kembali ke total pagu' }}.', icon: 'question', confirmColor: '#ffab00', confirmText: 'Ya, Lanjutkan' });"
                                              >
                                                @csrf
                                                <button type="submit" class="dropdown-item {{ $rin->is_aktif ? 'text-warning' : 'text-success' }}">
                                                  <i class="bx {{ $rin->is_aktif ? 'bx-block' : 'bx-check-circle' }} me-2"></i>
                                                  {{ $rin->is_aktif ? 'Nonaktifkan' : 'Aktifkan' }}
                                                </button>
                                              </form>
                                            @endif

                                            @if ($rin->bisaDihapus())
                                              <form
                                                action="{{ route('anggaran.rincian.destroy', $rin) }}"
                                                method="POST"
                                                onsubmit="return confirmActionForm(event, this, { title: 'Hapus Rincian?', text: 'Item {{ $rin->uraian }} akan dihapus permanen.' });"
                                              >
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="dropdown-item text-danger">
                                                  <i class="bx bx-trash me-2"></i> Hapus
                                                </button>
                                              </form>
                                            @endif
                                          </div>
                                        </div>
                                      </td>
                                    @endif
                                  </tr>
                                @empty
                                  <tr>
                                    <td colspan="{{ $canEdit ? 8 : 7 }}" class="text-center text-muted small py-2">
                                      Belum ada item rincian belanja.
                                    </td>
                                  </tr>
                                @endforelse
                              </tbody>
                            </table>
                          </div>
                        </div>
                      @empty
                        <div class="text-muted small fst-italic">Belum ada keterangan belanja [-] pada kelompok ini.</div>
                      @endforelse
                    </div>
                  @endforeach
                </div>
              </div>
            @empty
              <div class="text-center text-muted py-3">
                Belum ada pagu belanja pada Sub Kegiatan ini. Klik <strong>+ Kelompok [#]</strong> atau gunakan <strong>Upload PDF RKA/DPA</strong>.
              </div>
            @endforelse
          </div>
        </div>
      </div>
    @empty
      <div class="card shadow-sm">
        <div class="card-body text-center py-4 text-muted">
          Tidak ada Sub Kegiatan yang dapat ditampilkan untuk Tahun Anggaran {{ $tahunAnggaran->tahun }}.
        </div>
      </div>
    @endforelse

    @if ($canEdit)
      <!-- Modal Kelompok Belanja [#] -->
      <div class="modal fade" id="kelompokModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
          <div class="modal-content">
            <form method="POST" id="kelompok-modal-form" action="{{ route('anggaran.kelompok.store') }}">
              @csrf
              <input type="hidden" name="_method" id="kelompok-method" value="POST" />
              <input type="hidden" name="sub_kegiatan_id" id="kelompok-sub-id" />

              <div class="modal-header border-bottom">
                <h5 class="modal-title fw-bold" id="kelompok-modal-title">Tambah Kelompok Belanja [#]</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
              </div>
              <div class="modal-body">
                <div class="mb-3">
                  <label class="form-label small text-muted mb-1">Sub Kegiatan</label>
                  <div class="fw-semibold" id="kelompok-sub-label">-</div>
                </div>

                <div class="mb-3">
                  <label for="kelompok-kode-rekening" class="form-label">Kode Rekening <span class="text-danger">*</span></label>
                  <select id="kelompok-kode-rekening" name="kode_rekening_id" class="form-select" required>
                    <option value="">-- Pilih Kode Rekening --</option>
                    @foreach ($kodeRekenings as $kr)
                      <option value="{{ $kr->id }}">{{ $kr->kode }} &ndash; {{ $kr->nama }}</option>
                    @endforeach
                  </select>
                </div>

                <div class="mb-3">
                  <label for="kelompok-nama" class="form-label">Nama Kelompok [#] <span class="text-danger">*</span></label>
                  <input type="text" id="kelompok-nama" name="nama" class="form-control" required />
                </div>

                <div class="mb-0">
                  <label for="kelompok-sumber-dana" class="form-label">Sumber Dana</label>
                  <input type="text" id="kelompok-sumber-dana" name="sumber_dana" class="form-control" placeholder="Contoh: Pendapatan Asli Daerah (PAD)" />
                </div>
              </div>
              <div class="modal-footer border-top">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary">Simpan</button>
              </div>
            </form>
          </div>
        </div>
      </div>

      <!-- Modal Keterangan Belanja [-] -->
      <div class="modal fade" id="keteranganModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
          <div class="modal-content">
            <form method="POST" id="keterangan-modal-form" action="{{ route('anggaran.keterangan.store') }}">
              @csrf
              <input type="hidden" name="_method" id="keterangan-method" value="POST" />
              <input type="hidden" name="kelompok_belanja_id" id="keterangan-kelompok-id" />

              <div class="modal-header border-bottom">
                <h5 class="modal-title fw-bold" id="keterangan-modal-title">Tambah Keterangan Belanja [-]</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
              </div>
              <div class="modal-body">
                <div class="mb-3">
                  <label class="form-label small text-muted mb-1">Kelompok [#]</label>
                  <div class="fw-semibold" id="keterangan-kelompok-label">-</div>
                </div>
                <div class="mb-0">
                  <label for="keterangan-nama" class="form-label">Nama Keterangan [-] <span class="text-danger">*</span></label>
                  <input type="text" id="keterangan-nama" name="nama" class="form-control" required />
                </div>
              </div>
              <div class="modal-footer border-top">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary">Simpan</button>
              </div>
            </form>
          </div>
        </div>
      </div>

      <!-- Modal Rincian Belanja -->
      <div class="modal fade" id="rincianModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
          <div class="modal-content">
            <form method="POST" id="rincian-modal-form" action="{{ route('anggaran.rincian.store') }}">
              @csrf
              <input type="hidden" name="_method" id="rincian-method" value="POST" />
              <input type="hidden" name="keterangan_belanja_id" id="rincian-keterangan-id" />

              <div class="modal-header border-bottom">
                <h5 class="modal-title fw-bold" id="rincian-modal-title">Tambah Item Rincian Belanja</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
              </div>
              <div class="modal-body">
                <div class="mb-3">
                  <label class="form-label small text-muted mb-1">Keterangan [-]</label>
                  <div class="fw-semibold" id="rincian-keterangan-label">-</div>
                </div>

                <div class="row g-3">
                  <div class="col-md-12">
                    <label for="rincian-uraian" class="form-label">Uraian Item <span class="text-danger">*</span></label>
                    <input type="text" id="rincian-uraian" name="uraian" class="form-control" required />
                  </div>
                  <div class="col-md-12">
                    <label for="rincian-spesifikasi" class="form-label">Spesifikasi</label>
                    <input type="text" id="rincian-spesifikasi" name="spesifikasi" class="form-control" />
                  </div>
                  <div class="col-md-4">
                    <label for="rincian-koefisien" class="form-label">Koefisien Teks</label>
                    <input type="text" id="rincian-koefisien" name="koefisien_teks" class="form-control" placeholder="Misal: 10 Rim" />
                  </div>
                  <div class="col-md-4">
                    <label for="rincian-volume" class="form-label">Volume <span class="text-danger">*</span></label>
                    <input type="number" step="0.01" min="0" id="rincian-volume" name="volume" class="form-control rincian-calc" value="1" required />
                  </div>
                  <div class="col-md-4">
                    <label for="rincian-satuan" class="form-label">Satuan</label>
                    <input type="text" id="rincian-satuan" name="satuan" class="form-control" placeholder="Rim, OH, Paket" />
                  </div>
                  <div class="col-md-5">
                    <label for="rincian-harga" class="form-label">Harga Satuan (Rp) <span class="text-danger">*</span></label>
                    <input type="number" step="0.01" min="0" id="rincian-harga" name="harga_satuan" class="form-control rincian-calc" value="0" required />
                  </div>
                  <div class="col-md-3">
                    <label for="rincian-ppn" class="form-label">PPN (%)</label>
                    <input type="number" step="0.01" min="0" max="100" id="rincian-ppn" name="ppn_persen" class="form-control rincian-calc" value="0" />
                  </div>
                  <div class="col-md-4">
                    <label class="form-label">Estimasi Jumlah</label>
                    <input type="text" id="rincian-jumlah-preview" class="form-control fw-bold text-primary" value="Rp 0" readonly />
                  </div>
                </div>
              </div>
              <div class="modal-footer border-top">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary">Simpan</button>
              </div>
            </form>
          </div>
        </div>
      </div>
    @endif
  @endif
@endsection

@push('styles')
  <style>
    .sub-collapse-toggle .collapse-chevron {
      transition: transform 0.2s ease;
    }
    .sub-collapse-toggle[aria-expanded="true"] .collapse-chevron {
      transform: rotate(90deg);
    }
  </style>
@endpush

@push('scripts')
  <script>
    document.addEventListener('DOMContentLoaded', function () {
      const filterForm = document.getElementById('anggaran-filter-form');
      const filterProgram = document.getElementById('filter-program');
      const filterKegiatan = document.getElementById('filter-kegiatan');
      const filterSub = document.getElementById('filter-sub-kegiatan');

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
          if (opt && opt.value !== '') {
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

      const storeKelompokUrl = @js(route('anggaran.kelompok.store'));
      const updateKelompokBaseUrl = @js(url('anggaran/kelompok'));
      const storeKeteranganUrl = @js(route('anggaran.keterangan.store'));
      const updateKeteranganBaseUrl = @js(url('anggaran/keterangan'));
      const storeRincianUrl = @js(route('anggaran.rincian.store'));
      const updateRincianBaseUrl = @js(url('anggaran/rincian'));

      function updateRincianPreview() {
        const vol = parseFloat(document.getElementById('rincian-volume')?.value || 0);
        const harga = parseFloat(document.getElementById('rincian-harga')?.value || 0);
        const ppn = parseFloat(document.getElementById('rincian-ppn')?.value || 0);
        const total = Math.round(vol * harga * (1 + (ppn / 100)) * 100) / 100;
        const el = document.getElementById('rincian-jumlah-preview');
        if (el) {
          el.value = 'Rp ' + new Intl.NumberFormat('id-ID', { minimumFractionDigits: 0, maximumFractionDigits: 2 }).format(total);
        }
      }

      document.querySelectorAll('.rincian-calc').forEach(function (input) {
        input.addEventListener('input', updateRincianPreview);
      });

      document.getElementById('kelompokModal')?.addEventListener('show.bs.modal', function (event) {
        const btn = event.relatedTarget;
        if (! btn) return;

        const mode = btn.getAttribute('data-mode');
        const form = document.getElementById('kelompok-modal-form');
        document.getElementById('kelompok-sub-id').value = btn.getAttribute('data-sub-id') || '';
        document.getElementById('kelompok-sub-label').textContent = btn.getAttribute('data-sub-label') || '-';

        if (mode === 'edit') {
          form.action = `${updateKelompokBaseUrl}/${btn.getAttribute('data-id')}`;
          document.getElementById('kelompok-method').value = 'PUT';
          document.getElementById('kelompok-modal-title').textContent = 'Edit Kelompok Belanja [#]';
          document.getElementById('kelompok-kode-rekening').value = btn.getAttribute('data-kode-rekening-id') || '';
          document.getElementById('kelompok-nama').value = btn.getAttribute('data-nama') || '';
          document.getElementById('kelompok-sumber-dana').value = btn.getAttribute('data-sumber-dana') || '';
        } else {
          form.action = storeKelompokUrl;
          document.getElementById('kelompok-method').value = 'POST';
          document.getElementById('kelompok-modal-title').textContent = 'Tambah Kelompok Belanja [#]';
          document.getElementById('kelompok-kode-rekening').value = '';
          document.getElementById('kelompok-nama').value = '';
          document.getElementById('kelompok-sumber-dana').value = '';
        }
      });

      document.getElementById('keteranganModal')?.addEventListener('show.bs.modal', function (event) {
        const btn = event.relatedTarget;
        if (! btn) return;

        const mode = btn.getAttribute('data-mode');
        const form = document.getElementById('keterangan-modal-form');
        document.getElementById('keterangan-kelompok-id').value = btn.getAttribute('data-kelompok-id') || '';
        document.getElementById('keterangan-kelompok-label').textContent = btn.getAttribute('data-kelompok-label') || '-';

        if (mode === 'edit') {
          form.action = `${updateKeteranganBaseUrl}/${btn.getAttribute('data-id')}`;
          document.getElementById('keterangan-method').value = 'PUT';
          document.getElementById('keterangan-modal-title').textContent = 'Edit Keterangan Belanja [-]';
          document.getElementById('keterangan-nama').value = btn.getAttribute('data-nama') || '';
        } else {
          form.action = storeKeteranganUrl;
          document.getElementById('keterangan-method').value = 'POST';
          document.getElementById('keterangan-modal-title').textContent = 'Tambah Keterangan Belanja [-]';
          document.getElementById('keterangan-nama').value = '';
        }
      });

      document.getElementById('rincianModal')?.addEventListener('show.bs.modal', function (event) {
        const btn = event.relatedTarget;
        if (! btn) return;

        const mode = btn.getAttribute('data-mode');
        const form = document.getElementById('rincian-modal-form');
        document.getElementById('rincian-keterangan-id').value = btn.getAttribute('data-keterangan-id') || '';
        document.getElementById('rincian-keterangan-label').textContent = btn.getAttribute('data-keterangan-label') || '-';

        if (mode === 'edit') {
          form.action = `${updateRincianBaseUrl}/${btn.getAttribute('data-id')}`;
          document.getElementById('rincian-method').value = 'PUT';
          document.getElementById('rincian-modal-title').textContent = 'Edit Item Rincian Belanja';
          document.getElementById('rincian-uraian').value = btn.getAttribute('data-uraian') || '';
          document.getElementById('rincian-spesifikasi').value = btn.getAttribute('data-spesifikasi') || '';
          document.getElementById('rincian-koefisien').value = btn.getAttribute('data-koefisien') || '';
          document.getElementById('rincian-volume').value = btn.getAttribute('data-volume') || '0';
          document.getElementById('rincian-satuan').value = btn.getAttribute('data-satuan') || '';
          document.getElementById('rincian-harga').value = btn.getAttribute('data-harga') || '0';
          document.getElementById('rincian-ppn').value = btn.getAttribute('data-ppn') || '0';
        } else {
          form.action = storeRincianUrl;
          document.getElementById('rincian-method').value = 'POST';
          document.getElementById('rincian-modal-title').textContent = 'Tambah Item Rincian Belanja';
          document.getElementById('rincian-uraian').value = '';
          document.getElementById('rincian-spesifikasi').value = '';
          document.getElementById('rincian-koefisien').value = '';
          document.getElementById('rincian-volume').value = '1';
          document.getElementById('rincian-satuan').value = '';
          document.getElementById('rincian-harga').value = '0';
          document.getElementById('rincian-ppn').value = '0';
        }

        updateRincianPreview();
      });
    });
  </script>
@endpush
