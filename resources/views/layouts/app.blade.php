<!DOCTYPE html>
<html lang="id" class="light-style layout-menu-fixed" dir="ltr" data-theme="theme-default"
    data-assets-path="{{ asset('assets') }}/" data-template="vertical-menu-template-free">

<head>
    <meta charset="utf-8" />
    <meta name="viewport"
        content="width=device-width, initial-scale=1.0, user-scalable=no, minimum-scale=1.0, maximum-scale=1.0" />

    <title>@yield('title', 'Dashboard') | BAKAWAN</title>

    <meta name="description" content="BAKAWAN - Buku Kas Keuangan Balatkop Kalimantan Selatan" />

    <!-- Favicon -->
    <link rel="icon" type="image/x-icon" href="{{ asset('assets/img/favicon/favicon.ico') }}" />

    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link
        href="https://fonts.googleapis.com/css2?family=Public+Sans:ital,wght@0,300;0,400;0,500;0,600;0,700;1,300;1,400;1,500;1,600;1,700&display=swap"
        rel="stylesheet" />

    <!-- Icons -->
    <link rel="stylesheet" href="{{ asset('assets/vendor/fonts/boxicons.css') }}" />

    <!-- Core CSS -->
    <link rel="stylesheet" href="{{ asset('assets/vendor/css/core.css') }}" class="template-customizer-core-css" />
    <link rel="stylesheet" href="{{ asset('assets/vendor/css/theme-default.css') }}?v=59c7d8"
        class="template-customizer-theme-css" />
    <link rel="stylesheet" href="{{ asset('assets/css/demo.css') }}?v=59c7d8" />

    <!-- Vendors CSS -->
    <link rel="stylesheet" href="{{ asset('assets/vendor/libs/perfect-scrollbar/perfect-scrollbar.css') }}" />
    <style>
        .table-responsive .dropdown-menu {
            z-index: 1080;
        }

        .swal2-container {
            z-index: 2050 !important;
        }

        .tooltip-inner {
            max-width: 440px;
            text-align: left;
            white-space: normal;
            word-break: break-word;
            padding: 0.5rem 0.75rem;
            box-shadow: 0 6px 18px rgba(15, 23, 42, 0.22);
        }

        .tooltip.fade {
            transition: opacity 0.35s ease, transform 0.35s ease;
            transform: translateY(4px);
        }

        .tooltip.fade.show {
            transform: translateY(0);
        }

        @media (min-width: 1200px) {
            .layout-menu {
                transition: transform 0.25s ease;
            }

            .layout-page {
                transition: padding-left 0.25s ease;
            }

            html.layout-sidebar-hidden .layout-menu {
                transform: translate3d(-100%, 0, 0) !important;
                pointer-events: none;
            }

            html.layout-sidebar-hidden .layout-page {
                padding-left: 0 !important;
            }
        }
    </style>
    @stack('styles')

    <!-- Helpers -->
    <script src="{{ asset('assets/vendor/js/helpers.js') }}"></script>
    <script src="{{ asset('assets/js/config.js') }}"></script>
    <script>
        try {
            if (window.innerWidth >= 1200 && localStorage.getItem('bakawan_sidebar_hidden') === '1') {
                document.documentElement.classList.add('layout-sidebar-hidden');
            }
        } catch (e) {}
    </script>
</head>

<body>
    @php
        $authUser = auth()->user();
        $userRole = $authUser?->role;
        $daftarTahunSidebar = \App\Models\TahunAnggaran::query()->orderByDesc('tahun')->get();
        $tahunNavbar = session('tahun_anggaran_id')
            ? $daftarTahunSidebar->firstWhere('id', (int) session('tahun_anggaran_id'))
            : $daftarTahunSidebar->firstWhere('is_aktif', true);
        $isMasterAnggaranActive = request()->routeIs(
            'programs.*',
            'kegiatans.*',
            'sub-kegiatans.*',
            'kode-rekenings.*',
        );
        $navbarNotifications = $authUser
            ? app(\App\Services\RealisasiService::class)->getNavbarNotifications($tahunNavbar, $authUser)
            : ['badge_count' => 0, 'items' => []];
    @endphp

    <div class="layout-wrapper layout-content-navbar">
        <div class="layout-container">
            <!-- Menu -->
            <aside id="layout-menu" class="layout-menu menu-vertical menu bg-menu-theme">
                <div class="app-brand demo">
                    <a href="{{ route('dashboard') }}" class="app-brand-link">
                        <span class="app-brand-logo demo">
                            <svg width="25" viewBox="0 0 25 42" version="1.1" xmlns="http://www.w3.org/2000/svg"
                                xmlns:xlink="http://www.w3.org/1999/xlink">
                                <defs>
                                    <path
                                        d="M13.7918663,0.358365126 L3.39788168,7.44174259 C0.566865006,9.69408886 -0.379795268,12.4788597 0.557900856,15.7960551 C0.68998853,16.2305145 1.09562888,17.7872135 3.12357076,19.2293357 C3.8146334,19.7207684 5.32369333,20.3834223 7.65075054,21.2172976 L7.59773219,21.2525164 L2.63468769,24.5493413 C0.445452254,26.3002124 0.0884951797,28.5083815 1.56381646,31.1738486 C2.83770406,32.8170431 5.20850219,33.2640127 7.09180128,32.5391577 C8.347334,32.0559211 11.4559176,30.0011079 16.4175519,26.3747182 C18.0338572,24.4997857 18.6973423,22.4544883 18.4080071,20.2388261 C17.963753,17.5346866 16.1776345,15.5799961 13.0496516,14.3747546 L10.9194936,13.4715819 L18.6192054,7.984237 L13.7918663,0.358365126 Z"
                                        id="path-1"></path>
                                    <path
                                        d="M5.47320593,6.00457225 C4.05321814,8.216144 4.36334763,10.0722806 6.40359441,11.5729822 C8.61520715,12.571656 10.0999176,13.2171421 10.8577257,13.5094407 L15.5088241,14.433041 L18.6192054,7.984237 C15.5364148,3.11535317 13.9273018,0.573395879 13.7918663,0.358365126 C13.5790555,0.511491653 10.8061687,2.3935607 5.47320593,6.00457225 Z"
                                        id="path-3"></path>
                                    <path
                                        d="M7.50063644,21.2294429 L12.3234468,23.3159332 C14.1688022,24.7579751 14.397098,26.4880487 13.008334,28.506154 C11.6195701,30.5242593 10.3099883,31.790241 9.07958868,32.3040991 C5.78142938,33.4346997 4.13234973,34 4.13234973,34 C4.13234973,34 2.75489982,33.0538207 2.37032616e-14,31.1614621 C-0.55822714,27.8186216 -0.55822714,26.0572515 -4.05231404e-15,25.8773518 C0.83734071,25.6075023 2.77988457,22.8248993 3.3049379,22.52991 C3.65497346,22.3332504 5.05353963,21.8997614 7.50063644,21.2294429 Z"
                                        id="path-4"></path>
                                    <path
                                        d="M20.6,7.13333333 L25.6,13.8 C26.2627417,14.6836556 26.0836556,15.9372583 25.2,16.6 C24.8538077,16.8596443 24.4327404,17 24,17 L14,17 C12.8954305,17 12,16.1045695 12,15 C12,14.5672596 12.1403557,14.1461923 12.4,13.8 L17.4,7.13333333 C18.0627417,6.24967773 19.3163444,6.07059163 20.2,6.73333333 C20.3516113,6.84704183 20.4862915,6.981722 20.6,7.13333333 Z"
                                        id="path-5"></path>
                                </defs>
                                <g id="g-app-brand" stroke="none" stroke-width="1" fill="none" fill-rule="evenodd">
                                    <g id="Brand-Logo" transform="translate(-27.000000, -15.000000)">
                                        <g id="Icon" transform="translate(27.000000, 15.000000)">
                                            <g id="Mask" transform="translate(0.000000, 8.000000)">
                                                <mask id="mask-2" fill="white">
                                                    <use xlink:href="#path-1"></use>
                                                </mask>
                                                <use fill="#59c7d8" xlink:href="#path-1"></use>
                                                <g id="Path-3" mask="url(#mask-2)">
                                                    <use fill="#59c7d8" xlink:href="#path-3"></use>
                                                    <use fill-opacity="0.2" fill="#FFFFFF" xlink:href="#path-3"></use>
                                                </g>
                                                <g id="Path-4" mask="url(#mask-2)">
                                                    <use fill="#59c7d8" xlink:href="#path-4"></use>
                                                    <use fill-opacity="0.2" fill="#FFFFFF" xlink:href="#path-4"></use>
                                                </g>
                                            </g>
                                            <g id="Triangle"
                                                transform="translate(19.000000, 11.000000) rotate(-300.000000) translate(-19.000000, -11.000000) ">
                                                <use fill="#59c7d8" xlink:href="#path-5"></use>
                                                <use fill-opacity="0.2" fill="#FFFFFF" xlink:href="#path-5"></use>
                                            </g>
                                        </g>
                                    </g>
                                </g>
                            </svg>
                        </span>
                        <span class="app-brand-text demo menu-text fw-bolder ms-2 text-uppercase">BAKAWAN</span>
                    </a>

                    <a href="javascript:void(0);"
                        class="layout-menu-toggle menu-link text-large ms-auto d-block d-xl-none">
                        <i class="bx bx-chevron-left bx-sm align-middle"></i>
                    </a>
                </div>

                <div class="menu-inner-shadow"></div>

                <ul class="menu-inner py-1">
                    <li class="menu-header small text-uppercase">
                        <span class="menu-header-text">Home</span>
                    </li>

                    <li class="menu-item {{ request()->routeIs('dashboard') ? 'active' : '' }}">
                        <a href="{{ route('dashboard') }}" class="menu-link">
                            <i class="menu-icon tf-icons bx bx-home-circle"></i>
                            <div>Dashboard</div>
                        </a>
                    </li>

                    @if (in_array($userRole, ['admin', 'kpa'], true))
                        <li class="menu-item {{ request()->routeIs('kpa.monitoring-realisasi', 'monitoring-realisasi.*') ? 'active' : '' }}">
                            <a href="{{ $userRole === 'kpa' ? route('kpa.monitoring-realisasi') : route('monitoring-realisasi.index') }}" class="menu-link">
                                <i class="menu-icon tf-icons bx bx-line-chart"></i>
                                <div>Monitoring Realisasi</div>
                            </a>
                        </li>
                    @endif

                    @if ($userRole === 'admin')
                        <li class="menu-header small text-uppercase">
                            <span class="menu-header-text">Master</span>
                        </li>

                        <li class="menu-item {{ request()->routeIs('tahun-anggarans.*') ? 'active' : '' }}">
                            <a href="{{ route('tahun-anggarans.index') }}" class="menu-link">
                                <i class="menu-icon tf-icons bx bx-calendar"></i>
                                <div>Tahun Anggaran</div>
                            </a>
                        </li>

                        <li class="menu-item {{ $isMasterAnggaranActive ? 'active open' : '' }}">
                            <a href="javascript:void(0);" class="menu-link menu-toggle">
                                <i class="menu-icon tf-icons bx bx-layer"></i>
                                <div>Anggaran</div>
                            </a>
                            <ul class="menu-sub">
                                <li class="menu-item {{ request()->routeIs('programs.*') ? 'active' : '' }}">
                                    <a href="{{ route('programs.index') }}" class="menu-link">
                                        <div>Program</div>
                                    </a>
                                </li>
                                <li class="menu-item {{ request()->routeIs('kegiatans.*') ? 'active' : '' }}">
                                    <a href="{{ route('kegiatans.index') }}" class="menu-link">
                                        <div>Kegiatan</div>
                                    </a>
                                </li>
                                <li class="menu-item {{ request()->routeIs('sub-kegiatans.*') ? 'active' : '' }}">
                                    <a href="{{ route('sub-kegiatans.index') }}" class="menu-link">
                                        <div>Sub Kegiatan</div>
                                    </a>
                                </li>
                                <li class="menu-item {{ request()->routeIs('kode-rekenings.*') ? 'active' : '' }}">
                                    <a href="{{ route('kode-rekenings.index') }}" class="menu-link">
                                        <div>Kode Rekening</div>
                                    </a>
                                </li>
                            </ul>
                        </li>

                        <li class="menu-item {{ request()->routeIs('pptk-sub-kegiatans.*') ? 'active' : '' }}">
                            <a href="{{ route('pptk-sub-kegiatans.index') }}" class="menu-link">
                                <i class="menu-icon tf-icons bx bx-transfer-alt"></i>
                                <div>Mapping PPTK &ndash; Sub Kegiatan</div>
                            </a>
                        </li>

                        <li class="menu-item {{ request()->routeIs('rekanans.*') ? 'active' : '' }}">
                            <a href="{{ route('rekanans.index') }}" class="menu-link">
                                <i class="menu-icon tf-icons bx bx-buildings"></i>
                                <div>Rekanan</div>
                            </a>
                        </li>

                        <li class="menu-header small text-uppercase">
                            <span class="menu-header-text">Main</span>
                        </li>

                        <li class="menu-item {{ request()->routeIs('anggaran.*') ? 'active' : '' }}">
                            <a href="{{ route('anggaran.index') }}" class="menu-link">
                                <i class="menu-icon tf-icons bx bx-spreadsheet"></i>
                                <div>Pagu RKA / DPA</div>
                            </a>
                        </li>

                        <li class="menu-item {{ request()->routeIs('spj.*') ? 'active' : '' }}">
                            <a href="{{ route('spj.index') }}" class="menu-link">
                                <i class="menu-icon tf-icons bx bx-receipt"></i>
                                <div>Daftar SPJ</div>
                            </a>
                        </li>

                        <li class="menu-item {{ request()->routeIs('bku.*') ? 'active' : '' }}">
                            <a href="{{ route('bku.index') }}" class="menu-link">
                                <i class="menu-icon tf-icons bx bx-book-open"></i>
                                <div>BKU Manual</div>
                            </a>
                        </li>

                        <li class="menu-item {{ request()->routeIs('pajak.*') ? 'active' : '' }}">
                            <a href="{{ route('pajak.index') }}" class="menu-link">
                                <i class="menu-icon tf-icons bx bx-credit-card"></i>
                                <div>Rekap Pajak</div>
                            </a>
                        </li>

                        <li class="menu-header small text-uppercase">
                            <span class="menu-header-text">Sistem</span>
                        </li>

                        <li class="menu-item {{ request()->routeIs('pengaturan-instansi.*') ? 'active' : '' }}">
                            <a href="{{ route('pengaturan-instansi.edit') }}" class="menu-link">
                                <i class="menu-icon tf-icons bx bx-cog"></i>
                                <div>Pengaturan</div>
                            </a>
                        </li>

                        <li class="menu-item {{ request()->routeIs('users.*') ? 'active' : '' }}">
                            <a href="{{ route('users.index') }}" class="menu-link">
                                <i class="menu-icon tf-icons bx bx-user"></i>
                                <div>Pengguna</div>
                            </a>
                        </li>

                        <li class="menu-item {{ request()->routeIs('activity-logs.*') ? 'active' : '' }}">
                            <a href="{{ route('activity-logs.index') }}" class="menu-link">
                                <i class="menu-icon tf-icons bx bx-history"></i>
                                <div>Log Aktivitas</div>
                            </a>
                        </li>
                    @elseif ($userRole === 'kpa')
                        <li class="menu-header small text-uppercase">
                            <span class="menu-header-text">Main</span>
                        </li>

                        <li class="menu-item {{ request()->routeIs('kpa.persetujuan-anggaran') ? 'active' : '' }}">
                            <a href="{{ route('kpa.persetujuan-anggaran') }}" class="menu-link">
                                <i class="menu-icon tf-icons bx bx-check-shield"></i>
                                <div>Persetujuan Anggaran</div>
                            </a>
                        </li>

                        <li class="menu-item {{ request()->routeIs('kpa.persetujuan-spj*', 'spj.show', 'spj.cetak') ? 'active' : '' }}">
                            <a href="{{ route('kpa.persetujuan-spj') }}" class="menu-link">
                                <i class="menu-icon tf-icons bx bx-file"></i>
                                <div>Persetujuan SPJ</div>
                            </a>
                        </li>

                        <li class="menu-item {{ request()->routeIs('bku.*') ? 'active' : '' }}">
                            <a href="{{ route('bku.index') }}" class="menu-link">
                                <i class="menu-icon tf-icons bx bx-book-open"></i>
                                <div>BKU Bendahara</div>
                            </a>
                        </li>

                        <li class="menu-item {{ request()->routeIs('pajak.*') ? 'active' : '' }}">
                            <a href="{{ route('pajak.index') }}" class="menu-link">
                                <i class="menu-icon tf-icons bx bx-credit-card"></i>
                                <div>Rekap Pajak</div>
                            </a>
                        </li>
                    @elseif ($userRole === 'bendahara')
                        <li class="menu-header small text-uppercase">
                            <span class="menu-header-text">Master</span>
                        </li>

                        <li class="menu-item {{ request()->routeIs('rekanans.*') ? 'active' : '' }}">
                            <a href="{{ route('rekanans.index') }}" class="menu-link">
                                <i class="menu-icon tf-icons bx bx-buildings"></i>
                                <div>Rekanan</div>
                            </a>
                        </li>

                        <li class="menu-header small text-uppercase">
                            <span class="menu-header-text">Main</span>
                        </li>

                        <li class="menu-item {{ request()->routeIs('bendahara.antrean-spj*', 'spj.show', 'spj.cetak') ? 'active' : '' }}">
                            <a href="{{ route('bendahara.antrean-spj') }}" class="menu-link">
                                <i class="menu-icon tf-icons bx bx-wallet"></i>
                                <div>Antrean SPJ &amp; Pembayaran</div>
                            </a>
                        </li>

                        <li class="menu-item {{ request()->routeIs('bendahara.bku-manual*', 'bku.*') ? 'active' : '' }}">
                            <a href="{{ route('bendahara.bku-manual') }}" class="menu-link">
                                <i class="menu-icon tf-icons bx bx-book-open"></i>
                                <div>BKU Manual</div>
                            </a>
                        </li>

                        <li class="menu-item {{ request()->routeIs('bendahara.rekap-pajak*', 'pajak.*') ? 'active' : '' }}">
                            <a href="{{ route('bendahara.rekap-pajak') }}" class="menu-link">
                                <i class="menu-icon tf-icons bx bx-receipt"></i>
                                <div>Rekap Pajak</div>
                            </a>
                        </li>
                    @elseif ($userRole === 'pptk')
                        <li class="menu-header small text-uppercase">
                            <span class="menu-header-text">Master</span>
                        </li>

                        <li class="menu-item {{ request()->routeIs('rekanans.*') ? 'active' : '' }}">
                            <a href="{{ route('rekanans.index') }}" class="menu-link">
                                <i class="menu-icon tf-icons bx bx-buildings"></i>
                                <div>Rekanan</div>
                            </a>
                        </li>

                        <li class="menu-header small text-uppercase">
                            <span class="menu-header-text">Main</span>
                        </li>

                        <li class="menu-item {{ request()->routeIs('anggaran.*') ? 'active' : '' }}">
                            <a href="{{ route('anggaran.index') }}" class="menu-link">
                                <i class="menu-icon tf-icons bx bx-spreadsheet"></i>
                                <div>Anggaran RKA / DPA</div>
                            </a>
                        </li>

                        <li class="menu-item {{ request()->routeIs('pptk.pengajuan-spj', 'spj.*') ? 'active' : '' }}">
                            <a href="{{ route('pptk.pengajuan-spj') }}" class="menu-link">
                                <i class="menu-icon tf-icons bx bx-receipt"></i>
                                <div>Pengajuan SPJ</div>
                            </a>
                        </li>

                        <li class="menu-header small text-uppercase">
                            <span class="menu-header-text">Sistem</span>
                        </li>

                        <li class="menu-item {{ request()->routeIs('users.*') ? 'active' : '' }}">
                            <a href="{{ route('users.index') }}" class="menu-link">
                                <i class="menu-icon tf-icons bx bx-group"></i>
                                <div>Kelola Staf Saya</div>
                            </a>
                        </li>
                    @elseif ($userRole === 'staf')
                        <li class="menu-header small text-uppercase">
                            <span class="menu-header-text">Main</span>
                        </li>

                        <li class="menu-item {{ request()->routeIs('staf.pengajuan-spj', 'spj.*') ? 'active' : '' }}">
                            <a href="{{ route('staf.pengajuan-spj') }}" class="menu-link">
                                <i class="menu-icon tf-icons bx bx-receipt"></i>
                                <div>Pengajuan SPJ</div>
                            </a>
                        </li>
                    @endif
                </ul>
            </aside>
            <!-- / Menu -->

            <!-- Layout container -->
            <div class="layout-page">
                <!-- Navbar -->
                <nav class="layout-navbar container-xxl navbar navbar-expand-xl navbar-detached align-items-center bg-navbar-theme"
                    id="layout-navbar">
                    <div class="navbar-nav align-items-center me-3">
                        <button
                            type="button"
                            id="sidebar-toggle-btn"
                            class="btn btn-sm btn-icon btn-outline-secondary border-0"
                            title="Sembunyikan / Tampilkan Sidebar"
                            aria-label="Toggle Sidebar"
                        >
                            <i class="bx bx-menu-alt-left bx-sm"></i>
                        </button>
                    </div>

                    <div class="navbar-nav-right d-flex align-items-center" id="navbar-collapse">
                        <div class="navbar-nav align-items-center">
                            <div class="nav-item d-flex align-items-center">
                                <span class="fw-semibold text-muted d-none d-sm-inline">
                                    @yield('page_title', 'Dashboard')
                                </span>
                            </div>
                        </div>

                        <ul class="navbar-nav flex-row align-items-center ms-auto">
                            @if ($daftarTahunSidebar->isNotEmpty())
                                <li class="nav-item dropdown me-3">
                                    <a class="btn btn-sm btn-outline-primary dropdown-toggle"
                                        href="javascript:void(0);" data-bs-toggle="dropdown" aria-expanded="false">
                                        <i class="bx bx-calendar me-1"></i>
                                        {{ $tahunNavbar?->tahun ?? '-' }}
                                    </a>
                                    <ul class="dropdown-menu dropdown-menu-end">
                                        <li>
                                            <h6 class="dropdown-header">Ganti Tahun Anggaran Sesi</h6>
                                        </li>
                                        @foreach ($daftarTahunSidebar as $taOption)
                                            <li>
                                                <form method="POST" action="{{ route('tahun-anggaran.switch') }}">
                                                    @csrf
                                                    <input type="hidden" name="tahun_anggaran_id"
                                                        value="{{ $taOption->id }}" />
                                                    <button type="submit"
                                                        class="dropdown-item d-flex justify-content-between align-items-center {{ $tahunNavbar?->id === $taOption->id ? 'active' : '' }}">
                                                        <span>{{ $taOption->tahun }}</span>
                                                    </button>
                                                </form>
                                            </li>
                                        @endforeach
                                    </ul>
                                </li>
                            @endif

                            <li class="nav-item dropdown-notifications navbar-dropdown dropdown me-2">
                                <a
                                    class="nav-link dropdown-toggle hide-arrow position-relative"
                                    href="javascript:void(0);"
                                    data-bs-toggle="dropdown"
                                    data-bs-auto-close="outside"
                                    aria-expanded="false"
                                    title="Notifikasi Tugas"
                                >
                                    <i class="bx bx-bell bx-sm"></i>
                                    @if (($navbarNotifications['badge_count'] ?? 0) > 0)
                                        <span
                                            class="badge rounded-pill bg-danger badge-notifications position-absolute"
                                            style="top: 2px; right: 0; font-size: 0.65rem; padding: 0.22rem 0.42rem;"
                                        >
                                            {{ $navbarNotifications['badge_count'] }}
                                        </span>
                                    @endif
                                </a>
                                <ul class="dropdown-menu dropdown-menu-end py-0" style="min-width: 320px; max-width: 360px;">
                                    <li class="dropdown-menu-header border-bottom">
                                        <div class="dropdown-header d-flex align-items-center py-3">
                                            <h6 class="text-body mb-0 me-auto fw-bold">Notifikasi Tugas</h6>
                                            <span class="badge {{ ($navbarNotifications['badge_count'] ?? 0) > 0 ? 'bg-label-danger' : 'bg-label-secondary' }}">
                                                {{ $navbarNotifications['badge_count'] ?? 0 }} Aktif
                                            </span>
                                        </div>
                                    </li>
                                    <li>
                                        <ul class="list-group list-group-flush">
                                            @forelse ($navbarNotifications['items'] ?? [] as $notif)
                                                <li class="list-group-item list-group-item-action dropdown-notifications-item p-0">
                                                    <a href="{{ $notif['url'] }}" class="d-flex align-items-start gap-3 px-3 py-2 text-decoration-none">
                                                        <div class="flex-shrink-0 mt-1">
                                                            <span class="avatar-initial rounded-circle bg-label-{{ $notif['color'] }} d-inline-flex align-items-center justify-content-center" style="width: 36px; height: 36px;">
                                                                <i class="bx {{ $notif['icon'] }}"></i>
                                                            </span>
                                                        </div>
                                                        <div class="flex-grow-1">
                                                            <div class="fw-semibold text-heading small mb-0">{{ $notif['title'] }}</div>
                                                            <small class="text-muted d-block">{{ $notif['subtitle'] }}</small>
                                                        </div>
                                                    </a>
                                                </li>
                                            @empty
                                                <li class="list-group-item text-center text-muted small py-3">
                                                    Tidak ada notifikasi tugas.
                                                </li>
                                            @endforelse
                                        </ul>
                                    </li>
                                </ul>
                            </li>

                            <li class="nav-item navbar-dropdown dropdown-user dropdown">
                                <a class="nav-link dropdown-toggle hide-arrow" href="javascript:void(0);"
                                    data-bs-toggle="dropdown">
                                    <div class="avatar avatar-online">
                                        <img src="{{ $authUser?->avatarUrl() ?? asset('assets/img/avatars/1.png') }}"
                                            alt="{{ $authUser?->name ?? 'Avatar' }}"
                                            class="rounded-circle"
                                            style="width: 40px; height: 40px; object-fit: cover;" />
                                    </div>
                                </a>
                                <ul class="dropdown-menu dropdown-menu-end">
                                    <li>
                                        <a class="dropdown-item" href="{{ route('profile.edit') }}">
                                            <div class="d-flex">
                                                <div class="flex-shrink-0 me-3">
                                                    <div class="avatar avatar-online">
                                                        <img src="{{ $authUser?->avatarUrl() ?? asset('assets/img/avatars/1.png') }}"
                                                            alt="{{ $authUser?->name ?? 'Avatar' }}"
                                                            class="rounded-circle"
                                                            style="width: 40px; height: 40px; object-fit: cover;" />
                                                    </div>
                                                </div>
                                                <div class="flex-grow-1">
                                                    <span class="fw-semibold d-block">{{ $authUser?->name }}</span>
                                                    <small class="text-muted text-uppercase">
                                                        {{ $userRole }}
                                                        @if ($authUser?->jabatan)
                                                            &middot; {{ $authUser->jabatan }}
                                                        @endif
                                                    </small>
                                                </div>
                                            </div>
                                        </a>
                                    </li>
                                    <li>
                                        <div class="dropdown-divider"></div>
                                    </li>
                                    <li>
                                        <form method="POST" action="{{ route('logout') }}">
                                            @csrf
                                            <button type="submit" class="dropdown-item text-danger">
                                                <i class="bx bx-power-off me-2"></i>
                                                <span class="align-middle">Keluar (Log Out)</span>
                                            </button>
                                        </form>
                                    </li>
                                </ul>
                            </li>
                        </ul>
                    </div>
                </nav>
                <!-- / Navbar -->

                <!-- Content wrapper -->
                <div class="content-wrapper">
                    <div class="container-xxl flex-grow-1 container-p-y">
                        @if (session('success'))
                            <div class="alert alert-success alert-dismissible" role="alert">
                                {{ session('success') }}
                                <button type="button" class="btn-close" data-bs-dismiss="alert"
                                    aria-label="Close"></button>
                            </div>
                        @endif

                        @if (session('error'))
                            <div class="alert alert-danger alert-dismissible" role="alert">
                                {{ session('error') }}
                                <button type="button" class="btn-close" data-bs-dismiss="alert"
                                    aria-label="Close"></button>
                            </div>
                        @endif

                        @yield('content')
                    </div>

                    <footer class="content-footer footer bg-footer-theme">
                        <div
                            class="container-xxl d-flex flex-wrap justify-content-between py-2 flex-md-row flex-column">
                            <div class="mb-2 mb-md-0">
                                &copy; 2027 <strong>BAKAWAN</strong> &mdash; Balai Pelatihan Koperasi dan Usaha Kecil
                                Prov. Kalimantan Selatan
                            </div>
                        </div>
                    </footer>

                    <div class="content-backdrop fade"></div>
                </div>
            </div>
        </div>

        <div class="layout-overlay layout-menu-toggle"></div>
    </div>

    <!-- Core JS -->
    <script src="{{ asset('assets/vendor/libs/jquery/jquery.js') }}"></script>
    <script src="{{ asset('assets/vendor/libs/popper/popper.js') }}"></script>
    <script src="{{ asset('assets/vendor/js/bootstrap.js') }}"></script>
    <script src="{{ asset('assets/vendor/libs/perfect-scrollbar/perfect-scrollbar.js') }}"></script>
    <script src="{{ asset('assets/vendor/js/menu.js') }}"></script>
    <script src="{{ asset('assets/vendor/libs/sweetalert2/sweetalert2.all.min.js') }}"></script>

    @stack('scripts')

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const sidebarToggleBtn = document.getElementById('sidebar-toggle-btn');
            const syncSidebarToggleIcon = function() {
                if (!sidebarToggleBtn) return;
                const icon = sidebarToggleBtn.querySelector('i');
                if (!icon) return;
                const isDesktopHidden = window.innerWidth >= 1200 && document.documentElement.classList.contains('layout-sidebar-hidden');
                icon.className = isDesktopHidden ? 'bx bx-menu bx-sm' : 'bx bx-menu-alt-left bx-sm';
                sidebarToggleBtn.title = isDesktopHidden ? 'Tampilkan Sidebar' : 'Sembunyikan Sidebar';
            };

            if (sidebarToggleBtn) {
                syncSidebarToggleIcon();
                sidebarToggleBtn.addEventListener('click', function(e) {
                    e.preventDefault();
                    if (window.innerWidth >= 1200) {
                        const isHidden = document.documentElement.classList.toggle('layout-sidebar-hidden');
                        try {
                            localStorage.setItem('bakawan_sidebar_hidden', isHidden ? '1' : '0');
                        } catch (err) {}
                        syncSidebarToggleIcon();
                    } else if (window.Helpers && typeof window.Helpers.toggleCollapsed === 'function') {
                        window.Helpers.toggleCollapsed();
                    }
                });
                window.addEventListener('resize', syncSidebarToggleIcon);
            }

            const DropdownClass = (window.bootstrap && window.bootstrap.Dropdown) || window.Dropdown;
            if (DropdownClass && typeof DropdownClass.getOrCreateInstance === 'function') {
                document.querySelectorAll('.table-responsive [data-bs-toggle="dropdown"]').forEach(function(
                    toggle) {
                    DropdownClass.getOrCreateInstance(toggle, {
                        popperConfig: {
                            strategy: 'fixed',
                        },
                    });
                });
            }

            const TooltipClass = (window.bootstrap && window.bootstrap.Tooltip) || window.Tooltip;
            if (TooltipClass && typeof TooltipClass.getOrCreateInstance === 'function') {
                function getHoverFullText(target) {
                    if (!target) return '';

                    if (target.tagName === 'SELECT') {
                        const selectedOpt = target.options[target.selectedIndex];
                        if (selectedOpt && selectedOpt.value !== '') {
                            return selectedOpt.getAttribute('data-full-text') || selectedOpt.textContent.trim();
                        }
                        return '';
                    }

                    const explicit = target.getAttribute('data-full-text');
                    if (explicit) {
                        return explicit.trim();
                    }

                    if (target.tagName === 'TD') {
                        const text = (target.innerText || target.textContent || '').replace(/\s+/g, ' ').trim();
                        const isOverflowing = target.scrollWidth > target.clientWidth + 2 || target.scrollHeight >
                            target.clientHeight + 2;
                        if (text.length >= 35 || text.includes('...') || isOverflowing) {
                            return text;
                        }
                    }

                    return '';
                }

                function bindAnimatedTooltip(el) {
                    if (el.dataset.tooltipBound === '1') return;
                    el.dataset.tooltipBound = '1';

                    let hoverTimer = null;

                    el.addEventListener('mouseenter', function() {
                        clearTimeout(hoverTimer);

                        const fullText = getHoverFullText(el);
                        if (!fullText) return;

                        hoverTimer = setTimeout(function() {
                            const existing = TooltipClass.getInstance(el);
                            if (existing) {
                                existing.dispose();
                            }

                            const tip = TooltipClass.getOrCreateInstance(el, {
                                title: fullText,
                                trigger: 'manual',
                                placement: 'top',
                                container: 'body',
                                animation: true,
                            });
                            tip.show();
                        }, 2000);
                    });

                    ['mouseleave', 'click', 'change'].forEach(function(evt) {
                        el.addEventListener(evt, function() {
                            clearTimeout(hoverTimer);
                            hoverTimer = null;

                            const tip = TooltipClass.getInstance(el);
                            if (tip) {
                                tip.hide();
                            }
                        });
                    });
                }

                document.querySelectorAll('table tbody td, [data-full-text], select.form-select').forEach(function(
                    el) {
                    if (el.tagName === 'TD' && (el.querySelector('button, .dropdown, input, select') || el
                            .classList.contains('text-end'))) {
                        if (!el.hasAttribute('data-full-text')) {
                            return;
                        }
                    }
                    if (el.tagName === 'OPTION') {
                        return;
                    }
                    bindAnimatedTooltip(el);
                });
            }

            @if (session('success'))
                if (window.Swal) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Berhasil',
                        text: @js(session('success')),
                        timer: 2600,
                        showConfirmButton: false,
                    });
                }
            @endif

            @if (session('error'))
                if (window.Swal) {
                    Swal.fire({
                        icon: 'error',
                        title: 'Gagal',
                        text: @js(session('error')),
                    });
                }
            @endif
        });

        document.addEventListener('focusin', function(e) {
            if (e.target && e.target.closest && e.target.closest('.swal2-container')) {
                e.stopImmediatePropagation();
            }
        }, true);

        window.confirmActionForm = function(event, form, options) {
            if (!window.Swal) {
                return confirm(options?.text || 'Apakah Anda yakin?');
            }

            event.preventDefault();

            Swal.fire({
                target: document.body,
                title: options?.title || 'Konfirmasi Aksi',
                text: options?.text || 'Lanjutkan proses ini?',
                icon: options?.icon || 'warning',
                showCancelButton: true,
                confirmButtonColor: options?.confirmColor || '#d33',
                cancelButtonColor: '#6c757d',
                confirmButtonText: options?.confirmText || 'Ya, Lanjutkan',
                cancelButtonText: 'Batal',
            }).then(function(result) {
                if (result.isConfirmed) {
                    HTMLFormElement.prototype.submit.call(form);
                }
            });

            return false;
        };
    </script>

    <!-- Main JS -->
    <script src="{{ asset('assets/js/main.js') }}"></script>
</body>

</html>
