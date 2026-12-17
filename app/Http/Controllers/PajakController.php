<?php

namespace App\Http\Controllers;

use App\Http\Requests\Bku\SetorPajakRequest;
use App\Models\PengaturanInstansi;
use App\Models\SpjPajak;
use App\Models\User;
use App\Services\AnggaranService;
use App\Services\BkuPajakService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PajakController extends Controller
{
    public function __construct(
        private readonly AnggaranService $anggaranService,
        private readonly BkuPajakService $bkuPajakService,
    ) {}

    public function index(Request $request): View
    {
        $tahunAnggaran = $this->anggaranService->getSessionTahunAnggaran($request);
        $filters = [
            'bulan' => $request->integer('bulan') ?: null,
            'jenis_pajak' => trim((string) $request->query('jenis_pajak', '')),
            'status_setor' => trim((string) $request->query('status_setor', '')),
        ];

        if ($tahunAnggaran === null) {
            return view('pajak.index', [
                'tahunAnggaran' => null,
                'summary' => [
                    'total_dipungut' => 0.0,
                    'total_sudah_disetor' => 0.0,
                    'total_belum_disetor' => 0.0,
                    'count_belum_disetor' => 0,
                ],
                'pajaks' => collect(),
                'filters' => $filters,
                'canSetorPajak' => false,
            ]);
        }

        return view('pajak.index', [
            'tahunAnggaran' => $tahunAnggaran,
            'summary' => $this->bkuPajakService->getPajakSummary($tahunAnggaran->id),
            'pajaks' => $this->bkuPajakService->getPajakList($tahunAnggaran->id, $filters),
            'filters' => $filters,
            'canSetorPajak' => $request->user()?->role === 'bendahara',
        ]);
    }

    public function setor(SetorPajakRequest $request, SpjPajak $spjPajak): RedirectResponse
    {
        $tahunAnggaran = $this->anggaranService->getSessionTahunAnggaran($request);
        abort_if($tahunAnggaran === null, 404);

        $this->bkuPajakService->setorPajak(
            $spjPajak,
            $tahunAnggaran->id,
            $request->validated(),
            $request->file('bukti_setor'),
        );

        return redirect()->route('bendahara.rekap-pajak')
            ->with('success', 'Penyetoran pajak (NTPN) berhasil disimpan dan dicatat ke BKU.');
    }

    public function cetak(Request $request): View|RedirectResponse
    {
        $tahunAnggaran = $this->anggaranService->getSessionTahunAnggaran($request);
        if ($tahunAnggaran === null) {
            return redirect()->route('dashboard')->with('error', 'Tahun Anggaran aktif belum tersedia.');
        }

        $filters = [
            'bulan' => $request->integer('bulan') ?: null,
            'jenis_pajak' => trim((string) $request->query('jenis_pajak', '')),
            'status_setor' => trim((string) $request->query('status_setor', '')),
        ];

        $pajaks = $this->bkuPajakService->getPajakList($tahunAnggaran->id, $filters);

        return view('pajak.cetak', [
            'tahunAnggaran' => $tahunAnggaran,
            'summary' => $this->bkuPajakService->getPajakSummary($tahunAnggaran->id),
            'pajaks' => $pajaks,
            'filters' => $filters,
            'instansi' => PengaturanInstansi::query()->first(),
            'kpaUser' => User::query()->where('role', 'kpa')->where('is_aktif', true)->orderBy('id')->first(),
            'bendaharaUser' => User::query()->where('role', 'bendahara')->where('is_aktif', true)->orderBy('id')->first(),
        ]);
    }
}
