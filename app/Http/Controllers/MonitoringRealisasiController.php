<?php

namespace App\Http\Controllers;

use App\Models\PengaturanInstansi;
use App\Models\User;
use App\Services\AnggaranService;
use App\Services\RealisasiService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MonitoringRealisasiController extends Controller
{
    public function __construct(
        private readonly AnggaranService $anggaranService,
        private readonly RealisasiService $realisasiService,
    ) {}

    public function index(Request $request): View
    {
        $tahunAnggaran = $this->anggaranService->getSessionTahunAnggaran($request);

        return view('kpa.monitoring-realisasi', [
            'tahunAnggaran' => $tahunAnggaran,
            'monitoring' => $this->realisasiService->getMonitoringHierarchy($tahunAnggaran),
        ]);
    }

    public function cetak(Request $request): View|RedirectResponse
    {
        $tahunAnggaran = $this->anggaranService->getSessionTahunAnggaran($request);
        if ($tahunAnggaran === null) {
            return redirect()->route('dashboard')->with('error', 'Tahun Anggaran aktif belum tersedia.');
        }

        return view('kpa.monitoring-realisasi-cetak', [
            'tahunAnggaran' => $tahunAnggaran,
            'monitoring' => $this->realisasiService->getMonitoringHierarchy($tahunAnggaran),
            'instansi' => PengaturanInstansi::query()->first(),
            'kpaUser' => User::query()->where('role', 'kpa')->where('is_aktif', true)->orderBy('id')->first(),
        ]);
    }
}
