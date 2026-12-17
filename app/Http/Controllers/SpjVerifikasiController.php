<?php

namespace App\Http\Controllers;

use App\Http\Requests\Spj\BayarSpjRequest;
use App\Models\Spj;
use App\Services\AnggaranService;
use App\Services\SpjService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SpjVerifikasiController extends Controller
{
    public function __construct(
        private readonly AnggaranService $anggaranService,
        private readonly SpjService $spjService,
    ) {}

    public function kpaIndex(Request $request): View
    {
        $tahunAnggaran = $this->anggaranService->getSessionTahunAnggaran($request);
        $statusTab = (string) $request->query('status', 'diajukan_kpa');
        $search = trim((string) $request->query('search', ''));
        $perPage = in_array($request->integer('per_page'), [10, 25, 50], true) ? $request->integer('per_page') : 10;

        if ($tahunAnggaran === null) {
            return view('kpa.persetujuan-spj', [
                'tahunAnggaran' => null,
                'spjs' => collect(),
                'statusTab' => $statusTab,
                'search' => $search,
                'perPage' => $perPage,
                'counts' => [],
            ]);
        }

        $allowedTabs = ['diajukan_kpa', 'disetujui_kpa', 'ditolak_kpa', 'dibayar', 'semua'];
        if (! in_array($statusTab, $allowedTabs, true)) {
            $statusTab = 'diajukan_kpa';
        }

        $counts = $this->statusCounts($tahunAnggaran->id);

        $query = Spj::query()
            ->with(['subKegiatan', 'pptk', 'rekanan'])
            ->where('tahun_anggaran_id', $tahunAnggaran->id)
            ->orderByDesc('tanggal_spj')
            ->orderByDesc('id');

        if ($statusTab !== 'semua') {
            $query->where('status', $statusTab);
        } else {
            $query->where('status', '!=', 'draft');
        }

        if ($search !== '') {
            $this->applySearch($query, $search);
        }

        return view('kpa.persetujuan-spj', [
            'tahunAnggaran' => $tahunAnggaran,
            'spjs' => $query->paginate($perPage)->withQueryString(),
            'statusTab' => $statusTab,
            'search' => $search,
            'perPage' => $perPage,
            'counts' => $counts,
        ]);
    }

    public function setujuiKpa(Request $request, Spj $spj): RedirectResponse
    {
        $tahunAnggaran = $this->anggaranService->getSessionTahunAnggaran($request);
        abort_if($tahunAnggaran === null, 404);

        $validated = $request->validate([
            'catatan' => ['nullable', 'string', 'max:1000'],
        ]);

        $this->spjService->setujuiKpa($spj, $tahunAnggaran, $request->user(), $validated['catatan'] ?? null);

        return redirect()->route('spj.show', $spj)
            ->with('success', 'SPJ berhasil disetujui KPA dan diteruskan ke antrean pembayaran Bendahara.');
    }

    public function tolakKpa(Request $request, Spj $spj): RedirectResponse
    {
        $tahunAnggaran = $this->anggaranService->getSessionTahunAnggaran($request);
        abort_if($tahunAnggaran === null, 404);

        $validated = $request->validate([
            'catatan' => ['required', 'string', 'max:1000'],
        ], [
            'catatan.required' => 'Alasan penolakan KPA wajib diisi.',
        ]);

        $this->spjService->tolakKpa($spj, $tahunAnggaran, $request->user(), $validated['catatan']);

        return redirect()->route('spj.show', $spj)
            ->with('success', 'SPJ ditolak KPA dan dikembalikan ke PPTK/Staf dengan catatan perbaikan.');
    }

    public function bendaharaIndex(Request $request): View
    {
        $tahunAnggaran = $this->anggaranService->getSessionTahunAnggaran($request);
        $statusTab = (string) $request->query('status', 'disetujui_kpa');
        $search = trim((string) $request->query('search', ''));
        $perPage = in_array($request->integer('per_page'), [10, 25, 50], true) ? $request->integer('per_page') : 10;

        if ($tahunAnggaran === null) {
            return view('bendahara.antrean-spj', [
                'tahunAnggaran' => null,
                'spjs' => collect(),
                'statusTab' => $statusTab,
                'search' => $search,
                'perPage' => $perPage,
                'counts' => [],
            ]);
        }

        $allowedTabs = ['disetujui_kpa', 'dibayar', 'ditolak_bendahara', 'semua'];
        if (! in_array($statusTab, $allowedTabs, true)) {
            $statusTab = 'disetujui_kpa';
        }

        $counts = $this->statusCounts($tahunAnggaran->id);

        $query = Spj::query()
            ->with(['subKegiatan', 'pptk', 'rekanan', 'pembayar'])
            ->where('tahun_anggaran_id', $tahunAnggaran->id)
            ->orderByDesc('tanggal_spj')
            ->orderByDesc('id');

        if ($statusTab !== 'semua') {
            $query->where('status', $statusTab);
        } else {
            $query->whereIn('status', ['disetujui_kpa', 'ditolak_bendahara', 'dibayar']);
        }

        if ($search !== '') {
            $this->applySearch($query, $search);
        }

        return view('bendahara.antrean-spj', [
            'tahunAnggaran' => $tahunAnggaran,
            'spjs' => $query->paginate($perPage)->withQueryString(),
            'statusTab' => $statusTab,
            'search' => $search,
            'perPage' => $perPage,
            'counts' => $counts,
        ]);
    }

    public function tolakBendahara(Request $request, Spj $spj): RedirectResponse
    {
        $tahunAnggaran = $this->anggaranService->getSessionTahunAnggaran($request);
        abort_if($tahunAnggaran === null, 404);

        $validated = $request->validate([
            'catatan' => ['required', 'string', 'max:1000'],
        ], [
            'catatan.required' => 'Alasan penolakan Bendahara wajib diisi.',
        ]);

        $this->spjService->tolakBendahara($spj, $tahunAnggaran, $request->user(), $validated['catatan']);

        return redirect()->route('spj.show', $spj)
            ->with('success', 'SPJ ditolak Bendahara dan dikembalikan ke PPTK/Staf dengan catatan perbaikan.');
    }

    public function bayar(BayarSpjRequest $request, Spj $spj): RedirectResponse
    {
        $tahunAnggaran = $this->anggaranService->getSessionTahunAnggaran($request);
        abort_if($tahunAnggaran === null, 404);

        $this->spjService->bayarSpj($spj, $tahunAnggaran, $request->user(), $request->validated());

        return redirect()->route('spj.show', $spj)
            ->with('success', 'Pembayaran SPJ berhasil diproses, status terkunci permanen (dibayar), dan transaksi BKU otomatis tercatat.');
    }

    /**
     * @return array<string, int>
     */
    private function statusCounts(int $tahunAnggaranId): array
    {
        /** @var array<string, int|string> $raw */
        $raw = Spj::query()
            ->where('tahun_anggaran_id', $tahunAnggaranId)
            ->groupBy('status')
            ->selectRaw('status, COUNT(*) as total')
            ->pluck('total', 'status')
            ->all();

        $counts = [];
        foreach (array_keys(Spj::STATUS_LABELS) as $status) {
            $counts[$status] = (int) ($raw[$status] ?? 0);
        }

        return $counts;
    }

    /**
     * @param  Builder<Spj>  $query
     */
    private function applySearch($query, string $search): void
    {
        $query->where(function ($subQuery) use ($search): void {
            $subQuery->where('nomor_spj', 'like', "%{$search}%")
                ->orWhere('nomor_bku', 'like', "%{$search}%")
                ->orWhere('uraian', 'like', "%{$search}%")
                ->orWhereHas('subKegiatan', fn ($q) => $q->where('nama', 'like', "%{$search}%")->orWhere('kode', 'like', "%{$search}%"))
                ->orWhereHas('rekanan', fn ($q) => $q->where('nama_rekanan', 'like', "%{$search}%"));
        });
    }
}
