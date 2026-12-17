<?php

namespace App\Http\Controllers;

use App\Http\Requests\Bku\StoreBkuTransaksiRequest;
use App\Models\BkuTransaksi;
use App\Models\PengaturanInstansi;
use App\Models\User;
use App\Services\AnggaranService;
use App\Services\BkuPajakService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BkuController extends Controller
{
    public function __construct(
        private readonly AnggaranService $anggaranService,
        private readonly BkuPajakService $bkuPajakService,
    ) {}

    public function index(Request $request): View
    {
        $tahunAnggaran = $this->anggaranService->getSessionTahunAnggaran($request);
        $filters = $this->extractFilters($request);

        if ($tahunAnggaran === null) {
            return view('bku.index', [
                'tahunAnggaran' => null,
                'saldo' => ['saldo_bank' => 0.0, 'saldo_tunai' => 0.0, 'total_kas' => 0.0],
                'ledger' => [
                    'saldo_awal' => 0.0,
                    'total_penerimaan' => 0.0,
                    'total_pengeluaran' => 0.0,
                    'saldo_akhir' => 0.0,
                    'rows' => collect(),
                ],
                'filters' => $filters,
                'canEditBku' => false,
            ]);
        }

        return view('bku.index', [
            'tahunAnggaran' => $tahunAnggaran,
            'saldo' => $this->bkuPajakService->getSaldoKas($tahunAnggaran->id),
            'ledger' => $this->bkuPajakService->getBkuLedger($tahunAnggaran->id, $filters),
            'filters' => $filters,
            'canEditBku' => $request->user()?->role === 'bendahara',
        ]);
    }

    public function store(StoreBkuTransaksiRequest $request): RedirectResponse
    {
        $tahunAnggaran = $this->anggaranService->getSessionTahunAnggaran($request);
        if ($tahunAnggaran === null) {
            return redirect()->route('bendahara.bku-manual')
                ->with('error', 'Tahun Anggaran aktif belum tersedia.');
        }

        $this->bkuPajakService->recordManualTransaksi($tahunAnggaran->id, $request->validated());

        return redirect()->route('bendahara.bku-manual')
            ->with('success', 'Transaksi BKU manual berhasil dicatat.');
    }

    public function destroy(Request $request, BkuTransaksi $bkuTransaksi): RedirectResponse
    {
        $tahunAnggaran = $this->anggaranService->getSessionTahunAnggaran($request);
        abort_if($tahunAnggaran === null, 404);

        $this->bkuPajakService->deleteManualTransaksi($bkuTransaksi, $tahunAnggaran->id);

        return redirect()->route('bendahara.bku-manual')
            ->with('success', 'Transaksi BKU manual berhasil dihapus.');
    }

    public function cetak(Request $request): View|RedirectResponse
    {
        $tahunAnggaran = $this->anggaranService->getSessionTahunAnggaran($request);
        if ($tahunAnggaran === null) {
            return redirect()->route('dashboard')->with('error', 'Tahun Anggaran aktif belum tersedia.');
        }

        $filters = $this->extractFilters($request);

        return view('bku.cetak', [
            'tahunAnggaran' => $tahunAnggaran,
            'saldo' => $this->bkuPajakService->getSaldoKas($tahunAnggaran->id),
            'ledger' => $this->bkuPajakService->getBkuLedger($tahunAnggaran->id, $filters),
            'filters' => $filters,
            'instansi' => PengaturanInstansi::query()->first(),
            'kpaUser' => User::query()->where('role', 'kpa')->where('is_aktif', true)->orderBy('id')->first(),
            'bendaharaUser' => User::query()->where('role', 'bendahara')->where('is_aktif', true)->orderBy('id')->first(),
        ]);
    }

    /**
     * @return array{bulan: int|null, tanggal_dari: string, tanggal_sampai: string, search: string}
     */
    private function extractFilters(Request $request): array
    {
        $tanggalDari = trim((string) $request->query('tanggal_dari', ''));
        $tanggalSampai = trim((string) $request->query('tanggal_sampai', ''));
        $hasCustomPeriod = $tanggalDari !== '' || $tanggalSampai !== '';

        return [
            'bulan' => $hasCustomPeriod ? null : ($request->integer('bulan') ?: null),
            'tanggal_dari' => $tanggalDari,
            'tanggal_sampai' => $tanggalSampai,
            'search' => trim((string) $request->query('search', '')),
        ];
    }
}
