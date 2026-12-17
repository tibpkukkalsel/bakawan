<?php

namespace App\Http\Controllers;

use App\Models\RincianBelanja;
use App\Services\AnggaranService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PersetujuanAnggaranController extends Controller
{
    public function __construct(
        private readonly AnggaranService $anggaranService,
    ) {}

    public function index(Request $request): View
    {
        $tahunAnggaran = $this->anggaranService->getSessionTahunAnggaran($request);

        if ($tahunAnggaran === null) {
            return view('kpa.persetujuan-anggaran', [
                'tahunAnggaran' => null,
                'hierarchy' => [
                    'sub_kegiatan_trees' => [],
                    'rekap_jenis_belanja' => [],
                    'total_pagu_keseluruhan' => 0.0,
                ],
            ]);
        }

        $subKegiatans = $this->anggaranService->accessibleSubKegiatans($request->user(), $tahunAnggaran->id);
        $hierarchy = $this->anggaranService->buildHierarchyData($tahunAnggaran->id, $subKegiatans);

        return view('kpa.persetujuan-anggaran', [
            'tahunAnggaran' => $tahunAnggaran,
            'hierarchy' => $hierarchy,
        ]);
    }

    public function lock(Request $request): RedirectResponse
    {
        $tahunAnggaran = $this->anggaranService->getSessionTahunAnggaran($request);
        abort_if($tahunAnggaran === null, 404);

        if ($tahunAnggaran->isTerkunci()) {
            return redirect()->route('kpa.persetujuan-anggaran')
                ->with('error', 'Anggaran sudah berstatus terkunci.');
        }

        $oldStatus = $tahunAnggaran->status;

        $lockedCount = DB::transaction(function () use ($tahunAnggaran, $oldStatus): int {
            $tahunAnggaran->update([
                'status' => 'terkunci',
                'locked_at' => now(),
            ]);

            $affected = RincianBelanja::query()
                ->whereHas(
                    'keteranganBelanja.kelompokBelanja',
                    fn ($query) => $query->where('tahun_anggaran_id', $tahunAnggaran->id),
                )
                ->update(['is_locked' => true]);

            $tahunAnggaran->recordAuditLog(
                aksi: 'lock',
                dataLama: ['status' => $oldStatus],
                dataBaru: [
                    'status' => 'terkunci',
                    'rincian_terkunci' => $affected,
                ],
                keterangan: "KPA menyetujui & mengunci anggaran TA {$tahunAnggaran->tahun} ({$affected} item rincian dikunci)",
            );

            return $affected;
        });

        return redirect()->route('kpa.persetujuan-anggaran')
            ->with('success', "Anggaran TA {$tahunAnggaran->tahun} disetujui & dikunci ({$lockedCount} item rincian berstatus terkunci).");
    }

    public function unlock(Request $request): RedirectResponse
    {
        $tahunAnggaran = $this->anggaranService->getSessionTahunAnggaran($request);
        abort_if($tahunAnggaran === null, 404);

        if (! $tahunAnggaran->isTerkunci()) {
            return redirect()->route('kpa.persetujuan-anggaran')
                ->with('error', 'Buka kunci hanya dapat dilakukan saat anggaran berstatus terkunci.');
        }

        $validated = $request->validate([
            'catatan_lock' => ['required', 'string', 'max:255'],
        ], [
            'catatan_lock.required' => 'Catatan alasan buka kunci wajib diisi.',
        ]);

        $catatan = trim($validated['catatan_lock']);

        DB::transaction(function () use ($tahunAnggaran, $catatan): void {
            $tahunAnggaran->update([
                'status' => 'edit',
                'catatan_lock' => $catatan,
            ]);

            $tahunAnggaran->recordAuditLog(
                aksi: 'unlock',
                dataLama: ['status' => 'terkunci'],
                dataBaru: [
                    'status' => 'edit',
                    'catatan_lock' => $catatan,
                ],
                keterangan: $catatan,
            );
        });

        return redirect()->route('kpa.persetujuan-anggaran')
            ->with('success', "Anggaran TA {$tahunAnggaran->tahun} dibuka kembali (Mode Edit / Pergeseran).");
    }
}
