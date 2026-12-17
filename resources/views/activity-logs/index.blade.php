@extends('layouts.app')

@section('title', 'Log Aktivitas')
@section('page_title', 'Log Aktivitas Sistem')

@section('content')
  <nav aria-label="breadcrumb" class="mb-3">
    <ol class="breadcrumb mb-0">
      <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
      <li class="breadcrumb-item active" aria-current="page">Log Aktivitas</li>
    </ol>
  </nav>

  <div class="card shadow-sm">
    <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2 border-bottom py-3">
      <div>
        <h5 class="mb-0 fw-bold">Log Aktivitas (Audit Trail)</h5>
        <small class="text-muted">Riwayat login, pembuatan, perubahan, penghapusan, dan kunci data</small>
      </div>
    </div>

    <div class="card-body pt-4">
      <form method="GET" action="{{ route('activity-logs.index') }}" class="mb-4">
        <div class="row g-2 align-items-end">
          <div class="col-md-3">
            <label class="form-label small text-muted mb-1">Pencarian</label>
            <input
              type="text"
              name="search"
              class="form-control form-control-sm"
              placeholder="Cari user, model, keterangan..."
              value="{{ $filters['search'] }}"
            />
          </div>

          <div class="col-md-2">
            <label class="form-label small text-muted mb-1">User</label>
            <select name="user_id" class="form-select form-select-sm" onchange="this.form.submit()">
              <option value="">Semua User</option>
              @foreach ($users as $u)
                <option value="{{ $u->id }}" @selected((int) $filters['user_id'] === $u->id)>
                  {{ $u->name }} ({{ strtoupper($u->role) }})
                </option>
              @endforeach
            </select>
          </div>

          <div class="col-md-2">
            <label class="form-label small text-muted mb-1">Aksi</label>
            <select name="aksi" class="form-select form-select-sm" onchange="this.form.submit()">
              <option value="">Semua Aksi</option>
              @foreach (['login', 'create', 'update', 'delete', 'lock', 'unlock'] as $aksiOption)
                <option value="{{ $aksiOption }}" @selected($filters['aksi'] === $aksiOption)>
                  {{ strtoupper($aksiOption) }}
                </option>
              @endforeach
            </select>
          </div>

          <div class="col-md-2">
            <label class="form-label small text-muted mb-1">Dari Tanggal</label>
            <input type="date" name="tanggal_dari" class="form-control form-control-sm" value="{{ $filters['tanggal_dari'] }}" />
          </div>

          <div class="col-md-2">
            <label class="form-label small text-muted mb-1">Sampai Tanggal</label>
            <input type="date" name="tanggal_sampai" class="form-control form-control-sm" value="{{ $filters['tanggal_sampai'] }}" />
          </div>

          <div class="col-md-1">
            <label class="form-label small text-muted mb-1">Baris</label>
            <select name="per_page" class="form-select form-select-sm" onchange="this.form.submit()">
              @foreach ([10, 25, 50] as $size)
                <option value="{{ $size }}" @selected($filters['per_page'] === $size)>{{ $size }}</option>
              @endforeach
            </select>
          </div>
        </div>

        <div class="d-flex justify-content-end gap-2 mt-2">
          @if ($filters['search'] !== '' || $filters['aksi'] !== '' || (int) $filters['user_id'] > 0 || $filters['tanggal_dari'] !== '' || $filters['tanggal_sampai'] !== '')
            <a href="{{ route('activity-logs.index') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
          @endif
          <button type="submit" class="btn btn-sm btn-outline-primary">
            <i class="bx bx-filter-alt me-1"></i> Terapkan Filter
          </button>
        </div>
      </form>

      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
          <thead class="table-light">
            <tr>
              <th style="width: 55px;">No</th>
              <th>Waktu</th>
              <th>Pengguna</th>
              <th>Aksi</th>
              <th>Objek</th>
              <th>Keterangan</th>
              <th>IP</th>
              <th class="text-end">Detail</th>
            </tr>
          </thead>
          <tbody>
            @forelse ($logs as $index => $log)
              <tr>
                <td>{{ $logs->firstItem() + $index }}</td>
                <td>{{ $log->created_at?->format('d/m/Y H:i:s') }}</td>
                <td>
                  <div class="fw-semibold">{{ $log->user_name ?? 'Sistem' }}</div>
                  @if ($log->user_role)
                    <small class="text-muted text-uppercase">{{ $log->user_role }}</small>
                  @endif
                </td>
                <td>
                  @php
                    $aksiBadge = match ($log->aksi) {
                        'login' => 'bg-label-info',
                        'create' => 'bg-label-success',
                        'update' => 'bg-label-warning',
                        'delete' => 'bg-label-danger',
                        'lock' => 'bg-label-dark',
                        default => 'bg-label-primary',
                    };
                  @endphp
                  <span class="badge {{ $aksiBadge }} text-uppercase">{{ $log->aksi }}</span>
                </td>
                <td>{{ class_basename($log->model_type) }} #{{ $log->model_id }}</td>
                <td style="max-width: 300px;">{{ $log->keterangan ?: '-' }}</td>
                <td>{{ $log->ip_address ?? '-' }}</td>
                <td class="text-end">
                  @if (! empty($log->data_lama) || ! empty($log->data_baru))
                    <button
                      type="button"
                      class="btn btn-xs btn-outline-primary btn-log-detail"
                      data-bs-toggle="modal"
                      data-bs-target="#logDetailModal"
                      data-objek="{{ class_basename($log->model_type) }} #{{ $log->model_id }}"
                      data-aksi="{{ strtoupper($log->aksi) }}"
                      data-user="{{ $log->user_name ?? 'Sistem' }}"
                      data-waktu="{{ $log->created_at?->format('d/m/Y H:i:s') }}"
                      data-lama='@json($log->data_lama ?? [])'
                      data-baru='@json($log->data_baru ?? [])'
                    >
                      Detail Perubahan
                    </button>
                  @else
                    <span class="text-muted small">-</span>
                  @endif
                </td>
              </tr>
            @empty
              <tr>
                <td colspan="8" class="text-center py-4 text-muted">Belum ada log aktivitas.</td>
              </tr>
            @endforelse
          </tbody>
        </table>
      </div>

      <div class="d-flex flex-column flex-md-row justify-content-between align-items-center pt-3 mt-2 border-top gap-2">
        <div class="text-muted small">
          @if ($logs->total() > 0)
            Menampilkan {{ $logs->firstItem() }} sampai {{ $logs->lastItem() }} dari {{ $logs->total() }} data
          @else
            Menampilkan 0 data
          @endif
        </div>
        <div>
          {{ $logs->links('pagination::bootstrap-5') }}
        </div>
      </div>
    </div>
  </div>

  <!-- Modal Detail Perubahan -->
  <div class="modal fade" id="logDetailModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
      <div class="modal-content">
        <div class="modal-header border-bottom">
          <h5 class="modal-title fw-bold">Detail Perubahan Data</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body pt-3">
          <div class="small text-muted mb-3" id="modal-log-meta"></div>
          <div class="table-responsive">
            <table class="table table-bordered table-sm align-middle mb-0">
              <thead class="table-light">
                <tr>
                  <th style="width: 28%;">Kolom</th>
                  <th style="width: 36%;">Nilai Lama</th>
                  <th style="width: 36%;">Nilai Baru</th>
                </tr>
              </thead>
              <tbody id="modal-log-diff-body"></tbody>
            </table>
          </div>
        </div>
        <div class="modal-footer border-top">
          <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Tutup</button>
        </div>
      </div>
    </div>
  </div>
@endsection

@push('scripts')
  <script>
    document.addEventListener('DOMContentLoaded', function () {
      const metaEl = document.getElementById('modal-log-meta');
      const bodyEl = document.getElementById('modal-log-diff-body');

      function formatValue(val) {
        if (val === null || val === undefined || val === '') {
          return '<span class="text-muted fst-italic">(kosong)</span>';
        }
        if (typeof val === 'object') {
          return '<span class="small">' + JSON.stringify(val) + '</span>';
        }
        return String(val)
          .replace(/&/g, '&amp;')
          .replace(/</g, '&lt;')
          .replace(/>/g, '&gt;');
      }

      document.querySelectorAll('.btn-log-detail').forEach(function (btn) {
        btn.addEventListener('click', function () {
          let dataLama = {};
          let dataBaru = {};
          try { dataLama = JSON.parse(this.dataset.lama || '{}') || {}; } catch (e) {}
          try { dataBaru = JSON.parse(this.dataset.baru || '{}') || {}; } catch (e) {}

          metaEl.innerHTML =
            '<strong>' + (this.dataset.objek || '-') + '</strong> &bull; ' +
            'Aksi: <strong>' + (this.dataset.aksi || '-') + '</strong> &bull; ' +
            'Oleh: ' + (this.dataset.user || '-') + ' (' + (this.dataset.waktu || '-') + ')';

          const keys = Array.from(new Set([...Object.keys(dataLama), ...Object.keys(dataBaru)]));
          if (keys.length === 0) {
            bodyEl.innerHTML = '<tr><td colspan="3" class="text-center text-muted py-3">Tidak ada detail perubahan kolom.</td></tr>';
            return;
          }

          bodyEl.innerHTML = keys.map(function (key) {
            const oldVal = Object.prototype.hasOwnProperty.call(dataLama, key) ? dataLama[key] : null;
            const newVal = Object.prototype.hasOwnProperty.call(dataBaru, key) ? dataBaru[key] : null;
            const changed = JSON.stringify(oldVal) !== JSON.stringify(newVal);

            return `
              <tr class="${changed ? 'table-warning bg-opacity-10' : ''}">
                <td class="fw-semibold">${key}</td>
                <td class="text-danger">${formatValue(oldVal)}</td>
                <td class="text-success fw-semibold">${formatValue(newVal)}</td>
              </tr>
            `;
          }).join('');
        });
      });
    });
  </script>
@endpush
