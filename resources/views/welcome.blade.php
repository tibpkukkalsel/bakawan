@extends('layouts.app')

@section('title', 'Dashboard')
@section('page_title', 'Dashboard BAKAWAN')

@section('content')
  <nav aria-label="breadcrumb" class="mb-3">
    <ol class="breadcrumb mb-0">
      <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
      <li class="breadcrumb-item active" aria-current="page">Ringkasan Keuangan</li>
    </ol>
  </nav>

  <!-- Banner Selamat Datang -->
  <div
    class="card border-0 shadow-sm mb-4 text-white"
    style="background: linear-gradient(135deg, #0B2545 0%, #143A66 58%, #138A72 100%); border-radius: 14px;"
  >
    <div class="card-body p-4">
      <div class="row align-items-center g-3">
        <div class="col-lg-8">
          <h4 class="text-white fw-bold mb-1">Selamat Datang, {{ auth()->user()->name }}</h4>
          <p class="mb-0" style="color: rgba(255, 255, 255, 0.88); font-size: 14px;">
            {{ $instansi?->nama_unit ?? 'Balai Pelatihan Koperasi dan Usaha Kecil Provinsi Kalimantan Selatan' }}
            &bull; Role: <strong class="text-uppercase">{{ auth()->user()->role }}</strong>
            @if ($tahunAktif)
              &bull; Tahun Anggaran {{ session('tahun_anggaran', $tahunAktif->tahun) }}
            @endif
          </p>
        </div>
        <div class="col-lg-4 text-lg-end">
          @can('viewAny', App\Models\User::class)
            <a href="{{ route('users.index') }}" class="btn btn-light btn-sm fw-semibold me-2">
              <i class="bx bx-user me-1"></i> Kelola Pengguna
            </a>
          @endcan
          @if (auth()->user()->role === 'admin')
            <a href="{{ route('tahun-anggarans.index') }}" class="btn btn-outline-light btn-sm fw-semibold">
              <i class="bx bx-calendar me-1"></i> Tahun Anggaran
            </a>
          @endif
        </div>
      </div>
    </div>
  </div>

  <!-- 4 KPI Cards -->
  <div class="row g-3 mb-4">
    <div class="col-md-6 col-xl-3">
      <div class="card border-0 shadow-sm h-100" style="border-left: 4px solid #696cff !important;">
        <div class="card-body">
          <div class="text-muted small fw-semibold mb-1">Pengguna Aktif</div>
          <h3 class="fw-bold mb-1">{{ number_format($stats['users_aktif']) }}</h3>
          <div class="small text-muted">Total {{ number_format($stats['users_total']) }} akun terdaftar</div>
        </div>
      </div>
    </div>

    <div class="col-md-6 col-xl-3">
      <div class="card border-0 shadow-sm h-100" style="border-left: 4px solid #138A72 !important;">
        <div class="card-body">
          <div class="text-muted small fw-semibold mb-1">Tahun Anggaran</div>
          <h3 class="fw-bold mb-1">
            {{ session('tahun_anggaran', $tahunAktif?->tahun ?? '-') }}
          </h3>
          <div class="small text-muted">
            @if ($tahunAktif)
              Status: <span class="text-uppercase fw-semibold">{{ str_replace('_', ' ', $tahunAktif->status) }}</span>
            @else
              Belum ada tahun anggaran aktif
            @endif
          </div>
        </div>
      </div>
    </div>

    <div class="col-md-6 col-xl-3">
      <div class="card border-0 shadow-sm h-100" style="border-left: 4px solid #03c3ec !important;">
        <div class="card-body">
          <div class="text-muted small fw-semibold mb-1">Master Rekanan</div>
          <h3 class="fw-bold mb-1">{{ number_format($stats['rekanans']) }}</h3>
          <div class="small text-muted">Penyedia barang/jasa &amp; perorangan</div>
        </div>
      </div>
    </div>

    <div class="col-md-6 col-xl-3">
      <div class="card border-0 shadow-sm h-100" style="border-left: 4px solid #ffab00 !important;">
        <div class="card-body">
          <div class="text-muted small fw-semibold mb-1">SPJ &amp; BKU</div>
          <h3 class="fw-bold mb-1">{{ number_format($stats['spjs']) }}</h3>
          <div class="small text-muted">{{ number_format($stats['bku_transaksis']) }} transaksi BKU tercatat</div>
        </div>
      </div>
    </div>
  </div>

  <!-- Log Aktivitas Terbaru -->
  <div class="card shadow-sm">
    <div class="card-header d-flex justify-content-between align-items-center border-bottom py-3">
      <div>
        <h5 class="mb-0 fw-bold">Riwayat Aktivitas Terbaru</h5>
        <small class="text-muted">Audit trail login dan perubahan data sistem</small>
      </div>
      <span class="badge bg-label-primary">{{ $recentLogs->count() }} Entri Terakhir</span>
    </div>
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0">
        <thead class="table-light">
          <tr>
            <th style="width: 60px;">No</th>
            <th>Waktu</th>
            <th>Pengguna</th>
            <th>Aksi</th>
            <th>Objek</th>
            <th>IP Address</th>
            <th>Keterangan</th>
          </tr>
        </thead>
        <tbody>
          @forelse ($recentLogs as $index => $log)
            <tr>
              <td>{{ $index + 1 }}</td>
              <td>{{ $log->created_at?->format('d/m/Y H:i') }}</td>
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
              <td>{{ $log->ip_address ?? '-' }}</td>
              <td>{{ $log->keterangan ?? '-' }}</td>
            </tr>
          @empty
            <tr>
              <td colspan="7" class="text-center py-4 text-muted">Belum ada riwayat aktivitas.</td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>
@endsection
