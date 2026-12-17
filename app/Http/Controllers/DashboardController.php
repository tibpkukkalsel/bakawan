<?php

namespace App\Http\Controllers;

use App\Models\PengaturanInstansi;
use App\Services\AnggaranService;
use App\Services\RealisasiService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        private readonly AnggaranService $anggaranService,
        private readonly RealisasiService $realisasiService,
    ) {}

    public function __invoke(Request $request): View
    {
        $user = $request->user();
        $tahunAnggaran = $this->anggaranService->getSessionTahunAnggaran($request);

        return view('dashboard', [
            'instansi' => PengaturanInstansi::query()->first(),
            'tahunAnggaran' => $tahunAnggaran,
            'data' => $this->realisasiService->getDashboardData($tahunAnggaran, $user),
        ]);
    }
}
