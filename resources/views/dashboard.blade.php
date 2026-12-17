@extends('layouts.app')

@section('title', 'Dashboard Realisasi')
@section('page_title', 'Dashboard Realisasi')

@push('styles')
    <link rel="stylesheet" href="{{ asset('assets/vendor/libs/apex-charts/apex-charts.css') }}" />
    <link rel="stylesheet" href="{{ asset('assets/css/dashboard.css') }}" />
@endpush

@section('content')
    @php
        $user = auth()->user();
        $role = $user?->role;
        $twColors = ['#59c7d8', '#138a72', '#ffab00', '#71dd37'];
    @endphp

    <nav aria-label="breadcrumb" class="mb-3">
        <ol class="breadcrumb mb-0">
            <li class="breadcrumb-item active" aria-current="page"><a href="{{ route('dashboard') }}">Dashboard</a></li>
        </ol>
    </nav>

    <!-- Banner Utama Dashboard -->
    <div class="card border-0 mb-4 text-white dashboard-hero-banner">
        <div class="dashboard-hero-decor" aria-hidden="true"></div>
        <div class="dashboard-hero-glow-ring" aria-hidden="true"></div>
        <div class="dashboard-hero-office" aria-hidden="true">
            <img src="{{ asset('assets/img/kantor-balai.jpg') }}"
                alt="Kantor Balai Pelatihan Koperasi dan Usaha Kecil Provinsi Kalimantan Selatan" />
        </div>

        <div class="card-body p-4 position-relative" style="z-index: 2;">
            <div class="row align-items-center g-3">
                <div class="col-md-8 col-lg-8">
                    <h4 class="text-white fw-bold mb-1 lh-base">
                        SI-BAKAWAN BALATKOP-UK KALSEL<br>
                        <span class="fw-semibold" style="font-size: 0.95rem; color: #ccf4fa;">
                            Sistem Informasi Buku Kas Keuangan Balai Pelatihan Koperasi dan Usaha Kecil Provinsi Kalimantan
                            Selatan
                        </span>
                    </h4>

                    <div class="mt-3">
                        <span
                            class="d-inline-flex align-items-center gap-2 px-3 py-1 rounded-pill fw-semibold dashboard-hero-badge">
                            <i class="bx bx-bar-chart-alt-2"></i>
                            <span>Dashboard Realisasi Tahun Anggaran {{ $tahunAnggaran?->tahun ?? '-' }}</span>
                        </span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Kartu Ringkasan Anggaran -->
    <div class="row g-3 mb-4">
        <div class="col-md-6">
            <div class="card shadow-sm h-100 dashboard-kpi-card dashboard-kpi-card--pagu">
                <div class="card-body d-flex justify-content-between align-items-center gap-3">
                    <div>
                        <div class="text-muted small fw-semibold mb-1">Total Pagu Anggaran</div>
                        <h4 class="fw-bold mb-1 text-nowrap">Rp {{ number_format($data['pagu_aktif'], 2, ',', '.') }}</h4>
                        <small
                            class="text-muted">{{ in_array($role, ['pptk', 'staf'], true) ? 'Sub Kegiatan Anda' : 'Seluruh Sub Kegiatan' }}</small>
                    </div>
                    <div
                        class="rounded-3 bg-label-primary d-flex align-items-center justify-content-center flex-shrink-0 dashboard-kpi-icon">
                        <i class="bx bx-spreadsheet fs-2"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-6">
            <div class="card shadow-sm h-100 dashboard-kpi-card dashboard-kpi-card--realisasi">
                <div class="card-body d-flex justify-content-between align-items-center gap-3">
                    <div>
                        <div class="text-muted small fw-semibold mb-1">Realisasi Anggaran</div>
                        <h4 class="fw-bold text-success mb-1 text-nowrap">Rp
                            {{ number_format($data['realisasi'], 2, ',', '.') }}</h4>
                    </div>
                    <div
                        class="rounded-3 bg-label-success d-flex align-items-center justify-content-center flex-shrink-0 dashboard-kpi-icon">
                        <i class="bx bx-badge-check fs-2"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-6">
            <div class="card shadow-sm h-100 dashboard-kpi-card dashboard-kpi-card--sisa">
                <div class="card-body d-flex justify-content-between align-items-center gap-3">
                    <div>
                        <div class="text-muted small fw-semibold mb-1">Sisa Pagu Anggaran</div>
                        <h4 class="fw-bold text-info mb-1 text-nowrap">Rp
                            {{ number_format($data['sisa_anggaran'], 2, ',', '.') }}</h4>
                        <small class="text-muted">Total Pagu &minus; Realisasi</small>
                    </div>
                    <div
                        class="rounded-3 bg-label-info d-flex align-items-center justify-content-center flex-shrink-0 dashboard-kpi-icon">
                        <i class="bx bx-coin-stack fs-2"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-6">
            <div class="card shadow-sm h-100 dashboard-kpi-card dashboard-kpi-card--persen">
                <div class="card-body d-flex justify-content-between align-items-center gap-3">
                    <div class="flex-grow-1">
                        <div class="text-muted small fw-semibold mb-1">Persentase Realisasi</div>
                        <h4 class="fw-bold text-warning mb-2">{{ number_format($data['persen_serapan'], 2, ',', '.') }}%
                        </h4>
                        <div class="progress" style="height: 8px; background-color: rgba(255, 171, 0, 0.2);">
                            <div class="progress-bar bg-warning" role="progressbar"
                                style="width: {{ min(100, $data['persen_serapan']) }}%;"
                                aria-valuenow="{{ $data['persen_serapan'] }}" aria-valuemin="0" aria-valuemax="100"></div>
                        </div>
                    </div>
                    <div
                        class="rounded-3 bg-label-warning d-flex align-items-center justify-content-center flex-shrink-0 dashboard-kpi-icon">
                        <i class="bx bx-pie-chart-alt-2 fs-2"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Grafik Rekap Realisasi Per Bulan & Per Triwulan -->
    <div class="row g-3 mb-4">
        <div class="col-lg-7">
            <div class="card shadow-sm h-100">
                <div
                    class="card-header border-bottom py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <div>
                        <h5 class="mb-0 fw-bold">Grafik Realisasi Per Bulan</h5>
                        <small class="text-muted">Penyerapan SPJ berstatus dibayar TA
                            {{ $tahunAnggaran?->tahun ?? '-' }}</small>
                    </div>
                    <div class="btn-group btn-group-sm" role="group" aria-label="Mode Grafik Bulanan">
                        <button type="button" class="btn btn-primary active" id="btn-chart-bulanan">Bulanan</button>
                        <button type="button" class="btn btn-outline-primary" id="btn-chart-kumulatif">Kumulatif</button>
                    </div>
                </div>
                <div class="card-body pt-3 pb-2">
                    <div id="chart-realisasi-bulanan" style="min-height: 310px;"
                        data-bulanan='@json($data['realisasi_bulanan'])'></div>
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="card shadow-sm h-100">
                <div class="card-header border-bottom py-3">
                    <h5 class="mb-0 fw-bold">Grafik Realisasi Per Triwulan</h5>
                    <small class="text-muted">Akumulasi realisasi per kuartal terhadap Pagu Anggaran</small>
                </div>
                <div class="card-body pt-3 pb-3 d-flex flex-column justify-content-between">
                    <div id="chart-realisasi-triwulan" style="min-height: 245px;"
                        data-triwulan='@json($data['realisasi_triwulan'])'></div>

                    <div class="row g-2 mt-2">
                        @foreach ($data['realisasi_triwulan']['labels'] as $idx => $twLabel)
                            <div class="col-6">
                                <div
                                    class="p-2 rounded-2 border bg-light bg-opacity-50 d-flex align-items-center justify-content-between">
                                    <div>
                                        <div class="small fw-bold d-flex align-items-center gap-1 text-nowrap">
                                            <span class="rounded-circle d-inline-block"
                                                style="width: 8px; height: 8px; background-color: {{ $twColors[$idx] }};"></span>
                                            <span>TW {{ $idx + 1 }}</span>
                                        </div>
                                        <div class="small fw-semibold text-dark text-nowrap">
                                            Rp
                                            {{ number_format($data['realisasi_triwulan']['nominal'][$idx], 0, ',', '.') }}
                                        </div>
                                    </div>
                                    <span class="badge bg-label-secondary">
                                        {{ number_format($data['realisasi_triwulan']['persen'][$idx], 1, ',', '.') }}%
                                    </span>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Rekap Realisasi per Program (Dropdown Kegiatan & Sub Kegiatan) -->
    <div class="card shadow-sm">
        <div class="card-header border-bottom py-3 d-flex justify-content-between align-items-center">
            <div>
                <h5 class="mb-0 fw-bold">Rekap Realisasi per Program</h5>
                <small class="text-muted">Klik program untuk melihat kelompok kegiatan beserta sub kegiatannya</small>
            </div>
        </div>
        <div class="card-body p-3">
            @forelse ($data['rekap_program'] as $progIdx => $prog)
                @php
                    $progCollapseId = 'dashboard-program-' . ($prog['program_id'] ?: $progIdx);
                    $subCount = collect($prog['kegiatans'])->sum(fn(array $k): int => count($k['sub_kegiatans']));
                @endphp
                <div class="program-dropdown-item mb-3 overflow-hidden bg-white">
                    <button type="button" class="btn w-100 text-start rounded-0 program-dropdown-trigger collapsed"
                        data-bs-toggle="collapse" data-bs-target="#{{ $progCollapseId }}" aria-expanded="false"
                        aria-controls="{{ $progCollapseId }}">
                        <div class="d-flex flex-column gap-3 w-100">
                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                                <div class="d-flex align-items-center gap-3">
                                    <span class="program-chevron">
                                        <i class="bx bx-chevron-down fs-5"></i>
                                    </span>
                                    <div class="fw-bold text-dark fs-6 lh-sm">
                                        {{ $prog['kode'] }} &ndash; {{ $prog['nama'] }}
                                    </div>
                                </div>
                                <span class="badge bg-label-primary fw-semibold flex-shrink-0">
                                    {{ count($prog['kegiatans']) }} Kegiatan &bull; {{ $subCount }} Sub Kegiatan
                                </span>
                            </div>

                            <div class="pt-2 border-top" style="border-color: rgba(89, 199, 216, 0.25) !important;">
                                <div class="row g-3 align-items-center">
                                    <div class="col-6 col-md-3">
                                        <div class="text-muted small">Pagu Anggaran</div>
                                        <div class="fw-bold text-dark text-nowrap">Rp
                                            {{ number_format($prog['pagu'], 2, ',', '.') }}</div>
                                    </div>
                                    <div class="col-6 col-md-3">
                                        <div class="text-muted small">Realisasi</div>
                                        <div class="fw-bold text-success text-nowrap">Rp
                                            {{ number_format($prog['realisasi'], 2, ',', '.') }}</div>
                                    </div>
                                    <div class="col-6 col-md-3">
                                        <div class="text-muted small">Sisa</div>
                                        <div class="fw-bold text-dark text-nowrap">Rp
                                            {{ number_format($prog['sisa'], 2, ',', '.') }}</div>
                                    </div>
                                    <div class="col-6 col-md-3">
                                        <div class="d-flex justify-content-between align-items-center mb-1">
                                            <span class="text-muted small">Persentasi</span>
                                            <small
                                                class="fw-bold text-primary">{{ number_format($prog['persen'], 1, ',', '.') }}%</small>
                                        </div>
                                        <div class="progress"
                                            style="height: 8px; background-color: rgba(89, 199, 216, 0.22);">
                                            <div class="progress-bar bg-primary"
                                                style="width: {{ min(100, $prog['persen']) }}%;"></div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </button>

                    <div id="{{ $progCollapseId }}" class="collapse border-top">
                        <div class="p-3 bg-light bg-opacity-25 d-flex flex-column gap-3">
                            @foreach ($prog['kegiatans'] as $keg)
                                <div class="border rounded-3 overflow-hidden bg-white shadow-none">
                                    <div
                                        class="px-3 py-2 program-kegiatan-header border-bottom d-flex flex-wrap justify-content-between align-items-center gap-2">
                                        <div>
                                            <span class="badge bg-label-primary me-1">Kegiatan</span>
                                            <strong class="text-dark">{{ $keg['kode'] }} &ndash;
                                                {{ $keg['nama'] }}</strong>
                                        </div>
                                        <div class="d-flex flex-wrap align-items-center gap-3 small">
                                            <span>Total Pagu Anggaran: <strong>Rp
                                                    {{ number_format($keg['pagu'], 2, ',', '.') }}</strong></span>
                                            <span class="text-success">Realisasi: <strong>Rp
                                                    {{ number_format($keg['realisasi'], 2, ',', '.') }}</strong></span>
                                            <span>Sisa Anggaran: <strong>Rp
                                                    {{ number_format($keg['sisa'], 2, ',', '.') }}</strong></span>
                                            <span
                                                class="badge bg-label-success">{{ number_format($keg['persen'], 1, ',', '.') }}%</span>
                                        </div>
                                    </div>
                                    <div class="table-responsive">
                                        <table class="table table-hover table-sm align-middle mb-0">
                                            <thead class="table-light">
                                                <tr>
                                                    <th style="width: 45px;">No</th>
                                                    <th>Sub Kegiatan</th>
                                                    <th class="text-end">Pagu Anggaran</th>
                                                    <th class="text-end">Realisasi</th>
                                                    <th class="text-end">Sisa</th>
                                                    <th class="text-end" style="width: 95px;">Persentasi</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach ($keg['sub_kegiatans'] as $sub)
                                                    <tr>
                                                        <td>{{ $loop->iteration }}</td>
                                                        <td class="fw-semibold">{{ $sub['kode'] }} &ndash;
                                                            {{ $sub['nama'] }}</td>
                                                        <td class="text-end text-nowrap">Rp
                                                            {{ number_format($sub['pagu'], 2, ',', '.') }}</td>
                                                        <td class="text-end text-success fw-semibold text-nowrap">Rp
                                                            {{ number_format($sub['realisasi'], 2, ',', '.') }}</td>
                                                        <td class="text-end text-nowrap">Rp
                                                            {{ number_format($sub['sisa'], 2, ',', '.') }}</td>
                                                        <td class="text-end text-nowrap">
                                                            <span class="badge bg-label-success fw-semibold">
                                                                {{ number_format($sub['persen'], 1, ',', '.') }}%
                                                            </span>
                                                        </td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            @empty
                <div class="text-center text-muted py-4">Belum ada data pagu / realisasi Program.</div>
            @endforelse
        </div>
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('assets/vendor/libs/apex-charts/apexcharts.js') }}"></script>
    <script src="{{ asset('assets/js/dashboard.js') }}"></script>
@endpush
