@extends('layouts.app')

@section('title', 'Preview Import PDF RKA / DPA')
@section('page_title', 'Preview & Koreksi Hasil Parsing RKA / DPA')

@section('content')
  <nav aria-label="breadcrumb" class="mb-3">
    <ol class="breadcrumb mb-0">
      <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
      <li class="breadcrumb-item"><a href="{{ route('anggaran.index') }}">Anggaran RKA / DPA</a></li>
      <li class="breadcrumb-item"><a href="{{ route('anggaran.import.create') }}">Upload PDF</a></li>
      <li class="breadcrumb-item active" aria-current="page">Preview</li>
    </ol>
  </nav>

  @if ($errors->any())
    <div class="alert alert-danger">
      <div class="fw-bold mb-1">Periksa kembali data hasil parsing:</div>
      <ul class="mb-0 small">
        @foreach ($errors->all() as $error)
          <li>{{ $error }}</li>
        @endforeach
      </ul>
    </div>
  @endif

  <div class="card shadow-sm mb-3">
    <div class="card-body">
      <div class="row align-items-center g-3">
        <div class="col-lg-8">
          <div class="small text-muted mb-1 d-flex flex-wrap align-items-center gap-2">
            <span>TA {{ $tahunAnggaran->tahun }} &bull; Sub Kegiatan Tujuan</span>
            <span class="badge bg-label-info">{{ $partsCount }} Bagian PDF Tergabung</span>
          </div>
          <h5 class="fw-bold mb-1">{{ $subKegiatan->kode }} &ndash; {{ $subKegiatan->nama }}</h5>
          @if (! empty($parsed['sub_kegiatan_kode']) || ! empty($parsed['sub_kegiatan_nama']))
            <small class="text-muted d-block">
              Terbaca di PDF: {{ $parsed['sub_kegiatan_kode'] ?? '-' }} &ndash; {{ $parsed['sub_kegiatan_nama'] ?? '-' }}
            </small>
          @endif
          @if (! empty($partNames))
            <small class="text-muted d-block mt-1">
              File tergabung: {{ implode(' + ', $partNames) }}
            </small>
          @endif
        </div>
        <div class="col-lg-4 text-lg-end">
          <div class="small text-muted">Total Pagu Hasil Parsing</div>
          <h4 class="fw-bold text-primary mb-0" id="grand-total-preview">Rp 0</h4>
        </div>
      </div>
    </div>
  </div>

  <div class="card shadow-sm mb-4 border-primary border-opacity-25">
    <div class="card-body py-3">
      <form
        method="POST"
        action="{{ route('anggaran.import.append') }}"
        enctype="multipart/form-data"
        id="preview-append-form"
      >
        @csrf
        <input type="hidden" name="rekenings_json" id="append-rekenings-json-input" value="[]" />

        <div class="row align-items-end g-2">
          <div class="col-lg-7">
            <label for="append_pdf_file" class="form-label fw-semibold mb-1">
              <i class="bx bx-layer-plus me-1 text-primary"></i>
              Tambah Bagian PDF Lanjutan (Opsional &ndash; Bagian ke-{{ $partsCount + 1 }})
            </label>
            <input
              type="file"
              id="append_pdf_file"
              name="pdf_file"
              accept="application/pdf,.pdf"
              class="form-control form-control-sm @error('pdf_file') is-invalid @enderror"
              required
            />
            <div class="form-text mt-1">
              Jika PDF RKA dipisah 2&ndash;3 bagian, unggah bagian berikutnya di sini. AI otomatis membaca konteks rekening &amp; kelompok terakhir agar item tersambung rapi.
            </div>
          </div>
          <div class="col-lg-5 text-lg-end">
            <button type="submit" class="btn btn-outline-primary btn-sm" id="btn-append-pdf">
              <i class="bx bx-bot me-1"></i> Baca &amp; Gabung Bagian {{ $partsCount + 1 }}
            </button>
          </div>
        </div>

        <div id="append-loading-box" class="alert alert-info mt-3 mb-0 py-2 d-none">
          <div class="d-flex align-items-center gap-2">
            <div class="spinner-border spinner-border-sm text-primary" role="status" aria-hidden="true"></div>
            <small class="fw-semibold">Sedang membaca PDF lanjutan dan menggabungkan dengan konteks sebelumnya...</small>
          </div>
        </div>
      </form>
    </div>
  </div>

  <form method="POST" action="{{ route('anggaran.import.store') }}" id="preview-save-form">
    @csrf
    <input type="hidden" name="sub_kegiatan_id" value="{{ $subKegiatan->id }}" />
    <input type="hidden" name="rekenings_json" id="rekenings-json-input" value="[]" />

    <div id="preview-rekenings-container">
      @foreach ($rekenings as $rIdx => $rek)
        @php
          $isNewRek = ! array_key_exists($rek['kode'] ?? '', $existingKodes);
        @endphp
        <div class="card shadow-sm mb-4 preview-rekening-card" data-rekening-index="{{ $rIdx }}">
          <div class="card-header border-bottom py-3 bg-light">
            <div class="row g-2 align-items-center">
              <div class="col-md-3">
                <label class="form-label small mb-1">
                  Kode Rekening
                  @if ($isNewRek)
                    <span class="badge bg-label-warning ms-1">Baru</span>
                  @endif
                </label>
                <input
                  type="text"
                  data-rek-field="kode"
                  class="form-control form-control-sm"
                  value="{{ $rek['kode'] ?? '' }}"
                  required
                />
              </div>
              <div class="col-md-5">
                <label class="form-label small mb-1">Nama Kode Rekening</label>
                <input
                  type="text"
                  data-rek-field="nama"
                  class="form-control form-control-sm"
                  value="{{ $rek['nama'] ?? '' }}"
                  required
                />
              </div>
              <div class="col-md-3">
                <label class="form-label small mb-1">Jenis Belanja</label>
                <select data-rek-field="jenis_belanja" class="form-select form-select-sm" required>
                  @foreach ($jenisBelanjaOptions as $jenis)
                    <option value="{{ $jenis }}" @selected(($rek['jenis_belanja'] ?? 'Belanja Barang dan Jasa') === $jenis)>
                      {{ $jenis }}
                    </option>
                  @endforeach
                </select>
              </div>
              <div class="col-md-1 text-end">
                <label class="form-label small d-block mb-1">&nbsp;</label>
                <button
                  type="button"
                  class="btn btn-sm btn-outline-danger remove-rekening-btn"
                  title="Hapus Rekening"
                >
                  <i class="bx bx-trash"></i>
                </button>
              </div>
            </div>
          </div>

          <div class="card-body pt-3">
            @foreach (($rek['kelompoks'] ?? []) as $kIdx => $kel)
              <div class="border rounded p-3 mb-3 preview-kelompok-block">
                <div class="row g-2 align-items-center mb-3">
                  <div class="col-md-6">
                    <label class="form-label small mb-1">[#] Kelompok Belanja</label>
                    <input
                      type="text"
                      data-kel-field="nama"
                      class="form-control form-control-sm"
                      value="{{ $kel['nama'] ?? '' }}"
                      required
                    />
                  </div>
                  <div class="col-md-5">
                    <label class="form-label small mb-1">Sumber Dana</label>
                    <input
                      type="text"
                      data-kel-field="sumber_dana"
                      class="form-control form-control-sm"
                      value="{{ $kel['sumber_dana'] ?? '' }}"
                      placeholder="Opsional"
                    />
                  </div>
                  <div class="col-md-1 text-end">
                    <label class="form-label small d-block mb-1">&nbsp;</label>
                    <button type="button" class="btn btn-sm btn-outline-danger remove-kelompok-btn" title="Hapus Kelompok">
                      <i class="bx bx-x"></i>
                    </button>
                  </div>
                </div>

                @foreach (($kel['keterangans'] ?? []) as $ketIdx => $ket)
                  <div class="bg-light rounded p-2 mb-3 preview-keterangan-block">
                    <div class="row g-2 align-items-center mb-2">
                      <div class="col-md-11">
                        <label class="form-label small mb-1">[-] Keterangan Belanja</label>
                        <input
                          type="text"
                          data-ket-field="nama"
                          class="form-control form-control-sm"
                          value="{{ $ket['nama'] ?? '' }}"
                          required
                        />
                      </div>
                      <div class="col-md-1 text-end">
                        <label class="form-label small d-block mb-1">&nbsp;</label>
                        <button type="button" class="btn btn-sm btn-outline-danger remove-keterangan-btn" title="Hapus Keterangan">
                          <i class="bx bx-x"></i>
                        </button>
                      </div>
                    </div>

                    <div class="table-responsive">
                      <table class="table table-sm bg-white align-middle mb-0">
                        <thead>
                          <tr>
                            <th style="min-width: 300px;">Uraian &amp; Spesifikasi</th>
                            <th style="width: 105px;">Koefisien</th>
                            <th style="width: 75px;">Volume</th>
                            <th style="width: 80px;">Satuan</th>
                            <th style="width: 120px;">Harga Satuan</th>
                            <th style="width: 70px;">PPN %</th>
                            <th style="width: 125px;" class="text-end">Jumlah</th>
                            <th style="width: 45px;"></th>
                          </tr>
                        </thead>
                        <tbody>
                          @foreach (($ket['rincians'] ?? []) as $rinIdx => $rin)
                            <tr class="preview-rincian-row">
                              <td>
                                <input
                                  type="text"
                                  data-rin-field="uraian"
                                  class="form-control form-control-sm mb-1"
                                  value="{{ $rin['uraian'] ?? '' }}"
                                  required
                                />
                                <input
                                  type="text"
                                  data-rin-field="spesifikasi"
                                  class="form-control form-control-sm text-muted"
                                  value="{{ $rin['spesifikasi'] ?? '' }}"
                                  placeholder="Spesifikasi (opsional)"
                                />
                              </td>
                              <td>
                                <input
                                  type="text"
                                  data-rin-field="koefisien_teks"
                                  class="form-control form-control-sm"
                                  value="{{ $rin['koefisien_teks'] ?? '' }}"
                                />
                              </td>
                              <td>
                                <input
                                  type="number"
                                  step="0.01"
                                  min="0"
                                  data-rin-field="volume"
                                  class="form-control form-control-sm preview-calc-input preview-volume"
                                  value="{{ $rin['volume'] ?? 0 }}"
                                  required
                                />
                              </td>
                              <td>
                                <input
                                  type="text"
                                  data-rin-field="satuan"
                                  class="form-control form-control-sm"
                                  value="{{ $rin['satuan'] ?? '' }}"
                                />
                              </td>
                              <td>
                                <input
                                  type="number"
                                  step="0.01"
                                  min="0"
                                  data-rin-field="harga_satuan"
                                  class="form-control form-control-sm preview-calc-input preview-harga"
                                  value="{{ $rin['harga_satuan'] ?? 0 }}"
                                  required
                                />
                              </td>
                              <td>
                                <input
                                  type="number"
                                  step="0.01"
                                  min="0"
                                  max="100"
                                  data-rin-field="ppn_persen"
                                  class="form-control form-control-sm preview-calc-input preview-ppn"
                                  value="{{ $rin['ppn_persen'] ?? 0 }}"
                                />
                              </td>
                              <td class="text-end fw-semibold preview-row-total">Rp 0</td>
                              <td class="text-end">
                                <button type="button" class="btn btn-sm btn-outline-danger remove-rincian-btn" title="Hapus Baris">
                                  <i class="bx bx-trash"></i>
                                </button>
                              </td>
                            </tr>
                          @endforeach
                        </tbody>
                      </table>
                    </div>
                  </div>
                @endforeach
              </div>
            @endforeach
          </div>
        </div>
      @endforeach
    </div>

    <div class="card shadow-sm">
      <div class="card-footer d-flex flex-wrap justify-content-between align-items-center gap-2">
        <a href="{{ route('anggaran.import.create', ['sub_kegiatan_id' => $subKegiatan->id]) }}" class="btn btn-outline-secondary">
          Upload Ulang PDF
        </a>
        <button type="submit" class="btn btn-primary" onclick="window.syncPreviewJsonPayload?.(); return confirmActionForm(event, document.getElementById('preview-save-form'), { title: 'Simpan ke Database?', text: 'Seluruh item pada halaman preview ini akan disimpan ke pagu anggaran.', icon: 'question', confirmColor: '#696cff', confirmText: 'Ya, Simpan ke Database' });">
          <i class="bx bx-save me-1"></i> Simpan ke Database
        </button>
      </div>
    </div>
  </form>
@endsection

@push('scripts')
  <script>
    document.addEventListener('DOMContentLoaded', function () {
      function formatRupiah(num) {
        return 'Rp ' + new Intl.NumberFormat('id-ID', { minimumFractionDigits: 0, maximumFractionDigits: 2 }).format(num);
      }

      function recalculatePreviewTotals() {
        let grandTotal = 0;

        document.querySelectorAll('.preview-rincian-row').forEach(function (row) {
          const vol = parseFloat(row.querySelector('.preview-volume')?.value || 0);
          const harga = parseFloat(row.querySelector('.preview-harga')?.value || 0);
          const ppn = parseFloat(row.querySelector('.preview-ppn')?.value || 0);
          const rowTotal = Math.round(vol * harga * (1 + (ppn / 100)) * 100) / 100;

          const totalCell = row.querySelector('.preview-row-total');
          if (totalCell) {
            totalCell.textContent = formatRupiah(rowTotal);
          }

          grandTotal += rowTotal;
        });

        const grandTotalEl = document.getElementById('grand-total-preview');
        if (grandTotalEl) {
          grandTotalEl.textContent = formatRupiah(grandTotal);
        }
      }

      function syncPreviewJsonPayload() {
        const container = document.getElementById('preview-rekenings-container');
        const hiddenInput = document.getElementById('rekenings-json-input');
        if (! container || ! hiddenInput) {
          return;
        }

        const rekenings = Array.from(container.querySelectorAll('.preview-rekening-card')).map(function (rekCard) {
          const kelompoks = Array.from(rekCard.querySelectorAll('.preview-kelompok-block')).map(function (kelBlock) {
            const keterangans = Array.from(kelBlock.querySelectorAll('.preview-keterangan-block')).map(function (ketBlock) {
              const rincians = Array.from(ketBlock.querySelectorAll('.preview-rincian-row')).map(function (row) {
                return {
                  uraian: row.querySelector('[data-rin-field="uraian"]')?.value ?? '',
                  spesifikasi: row.querySelector('[data-rin-field="spesifikasi"]')?.value ?? '',
                  koefisien_teks: row.querySelector('[data-rin-field="koefisien_teks"]')?.value ?? '',
                  volume: row.querySelector('[data-rin-field="volume"]')?.value ?? 0,
                  satuan: row.querySelector('[data-rin-field="satuan"]')?.value ?? '',
                  harga_satuan: row.querySelector('[data-rin-field="harga_satuan"]')?.value ?? 0,
                  ppn_persen: row.querySelector('[data-rin-field="ppn_persen"]')?.value ?? 0,
                };
              });

              return {
                nama: ketBlock.querySelector('[data-ket-field="nama"]')?.value ?? '',
                rincians: rincians,
              };
            });

            return {
              nama: kelBlock.querySelector('[data-kel-field="nama"]')?.value ?? '',
              sumber_dana: kelBlock.querySelector('[data-kel-field="sumber_dana"]')?.value ?? '',
              keterangans: keterangans,
            };
          });

          return {
            kode: rekCard.querySelector('[data-rek-field="kode"]')?.value ?? '',
            nama: rekCard.querySelector('[data-rek-field="nama"]')?.value ?? '',
            jenis_belanja: rekCard.querySelector('[data-rek-field="jenis_belanja"]')?.value ?? 'Belanja Barang dan Jasa',
            kelompoks: kelompoks,
          };
        });

        const serialized = JSON.stringify(rekenings);
        hiddenInput.value = serialized;

        const appendInput = document.getElementById('append-rekenings-json-input');
        if (appendInput) {
          appendInput.value = serialized;
        }
      }

      window.syncPreviewJsonPayload = syncPreviewJsonPayload;

      document.getElementById('preview-append-form')?.addEventListener('submit', function () {
        syncPreviewJsonPayload();
        const btn = document.getElementById('btn-append-pdf');
        if (btn) {
          btn.disabled = true;
        }
        document.getElementById('append-loading-box')?.classList.remove('d-none');
      });

      document.getElementById('preview-rekenings-container')?.addEventListener('input', function (event) {
        if (event.target.classList.contains('preview-calc-input')) {
          recalculatePreviewTotals();
        }
        syncPreviewJsonPayload();
      });

      document.getElementById('preview-rekenings-container')?.addEventListener('change', function () {
        syncPreviewJsonPayload();
      });

      document.getElementById('preview-save-form')?.addEventListener('submit', function () {
        syncPreviewJsonPayload();
      });

      document.getElementById('preview-rekenings-container')?.addEventListener('click', function (event) {
        const btn = event.target.closest('button');
        if (! btn) {
          return;
        }

        if (btn.classList.contains('remove-rincian-btn')) {
          btn.closest('.preview-rincian-row')?.remove();
          recalculatePreviewTotals();
          syncPreviewJsonPayload();
        } else if (btn.classList.contains('remove-keterangan-btn')) {
          btn.closest('.preview-keterangan-block')?.remove();
          recalculatePreviewTotals();
          syncPreviewJsonPayload();
        } else if (btn.classList.contains('remove-kelompok-btn')) {
          btn.closest('.preview-kelompok-block')?.remove();
          recalculatePreviewTotals();
          syncPreviewJsonPayload();
        } else if (btn.classList.contains('remove-rekening-btn')) {
          btn.closest('.preview-rekening-card')?.remove();
          recalculatePreviewTotals();
          syncPreviewJsonPayload();
        }
      });

      recalculatePreviewTotals();
      syncPreviewJsonPayload();
    });
  </script>
@endpush
