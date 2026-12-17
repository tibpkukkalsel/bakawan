<?php

namespace App\Http\Controllers;

use App\Http\Requests\Spj\UpsertSpjRequest;
use App\Models\PengaturanInstansi;
use App\Models\Rekanan;
use App\Models\Spj;
use App\Models\SpjLampiran;
use App\Models\SubKegiatan;
use App\Models\User;
use App\Services\AnggaranService;
use App\Services\SpjService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\View\View;

class SpjController extends Controller
{
    public function __construct(
        private readonly AnggaranService $anggaranService,
        private readonly SpjService $spjService,
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $tahunAnggaran = $this->anggaranService->getSessionTahunAnggaran($request);
        $statusFilter = trim((string) $request->query('status', ''));
        $search = trim((string) $request->query('search', ''));
        $perPage = in_array($request->integer('per_page'), [10, 25, 50], true) ? $request->integer('per_page') : 10;

        if ($tahunAnggaran === null) {
            return view('spj.index', [
                'tahunAnggaran' => null,
                'spjs' => collect(),
                'programs' => collect(),
                'kegiatans' => collect(),
                'subKegiatans' => collect(),
                'selectedProgramId' => 0,
                'selectedKegiatanId' => 0,
                'selectedSubKegiatanId' => 0,
                'statusFilter' => $statusFilter,
                'search' => $search,
                'perPage' => $perPage,
                'canCreateSpj' => false,
            ]);
        }

        $allSubKegiatans = $this->spjService->accessibleSubKegiatans($user, $tahunAnggaran->id);

        $selectedProgramId = $request->integer('program_id');
        $selectedKegiatanId = $request->integer('kegiatan_id');
        $selectedSubId = $request->integer('sub_kegiatan_id');

        if ($selectedSubId > 0) {
            $chosenSub = $allSubKegiatans->firstWhere('id', $selectedSubId);
            if ($chosenSub !== null) {
                $selectedKegiatanId = (int) $chosenSub->kegiatan_id;
                $selectedProgramId = (int) $chosenSub->kegiatan?->program_id;
            } else {
                $selectedSubId = 0;
            }
        } elseif ($selectedKegiatanId > 0) {
            $chosenKegiatan = $allSubKegiatans->pluck('kegiatan')->filter()->firstWhere('id', $selectedKegiatanId);
            if ($chosenKegiatan !== null) {
                $selectedProgramId = (int) $chosenKegiatan->program_id;
            } else {
                $selectedKegiatanId = 0;
            }
        }

        $programs = $allSubKegiatans
            ->pluck('kegiatan.program')
            ->filter()
            ->unique('id')
            ->sortBy('kode')
            ->values();

        $kegiatans = $allSubKegiatans
            ->pluck('kegiatan')
            ->filter()
            ->unique('id')
            ->when(
                $selectedProgramId > 0,
                fn ($collection) => $collection->where('program_id', $selectedProgramId),
            )
            ->sortBy('kode')
            ->values();

        $subKegiatans = $allSubKegiatans
            ->when(
                $selectedProgramId > 0,
                fn ($collection) => $collection->filter(
                    fn ($sub): bool => (int) $sub->kegiatan?->program_id === $selectedProgramId,
                ),
            )
            ->when(
                $selectedKegiatanId > 0,
                fn ($collection) => $collection->where('kegiatan_id', $selectedKegiatanId),
            )
            ->sortBy('kode')
            ->values();

        if ($selectedSubId > 0) {
            $query = Spj::query()
                ->with(['subKegiatan', 'rekanan', 'pptk', 'creator'])
                ->where('tahun_anggaran_id', $tahunAnggaran->id)
                ->where('sub_kegiatan_id', $selectedSubId)
                ->orderByDesc('tanggal_spj')
                ->orderByDesc('id');

            if (in_array($user->role, ['pptk', 'staf'], true)) {
                $pptkEfektifId = $user->getPptkEfektifId();
                if ($pptkEfektifId === null) {
                    $query->whereRaw('1 = 0');
                } else {
                    $query->where('pptk_id', $pptkEfektifId);
                }
            }

            if ($statusFilter !== '' && array_key_exists($statusFilter, Spj::STATUS_LABELS)) {
                $query->where('status', $statusFilter);
            }

            if ($search !== '') {
                $query->where(function ($subQuery) use ($search): void {
                    $subQuery->where('nomor_spj', 'like', "%{$search}%")
                        ->orWhere('nomor_bku', 'like', "%{$search}%")
                        ->orWhere('uraian', 'like', "%{$search}%")
                        ->orWhereHas('rekanan', fn ($q) => $q->where('nama_rekanan', 'like', "%{$search}%"));
                });
            }

            $spjs = $query->paginate($perPage)->withQueryString();
        } else {
            $spjs = collect();
        }

        $canCreateSpj = in_array($user->role, ['pptk', 'staf'], true) && $tahunAnggaran->isTerkunci();

        return view('spj.index', [
            'tahunAnggaran' => $tahunAnggaran,
            'spjs' => $spjs,
            'programs' => $programs,
            'kegiatans' => $kegiatans,
            'subKegiatans' => $subKegiatans,
            'selectedProgramId' => $selectedProgramId,
            'selectedKegiatanId' => $selectedKegiatanId,
            'selectedSubKegiatanId' => $selectedSubId,
            'statusFilter' => $statusFilter,
            'search' => $search,
            'perPage' => $perPage,
            'canCreateSpj' => $canCreateSpj,
        ]);
    }

    public function rincianItems(Request $request, SubKegiatan $subKegiatan): JsonResponse
    {
        $tahunAnggaran = $this->anggaranService->getSessionTahunAnggaran($request);
        abort_if($tahunAnggaran === null, 404);

        $this->spjService->authorizeSubKegiatanPptk($request->user(), $tahunAnggaran->id, $subKegiatan->id);

        $excludeSpjId = $request->integer('exclude_spj_id') ?: null;

        return response()->json([
            'items' => $this->spjService->getRincianItemsWithSisaPagu(
                $tahunAnggaran->id,
                $subKegiatan->id,
                $excludeSpjId,
            ),
        ]);
    }

    public function create(Request $request): View|RedirectResponse
    {
        $tahunAnggaran = $this->anggaranService->getSessionTahunAnggaran($request);
        if ($tahunAnggaran === null) {
            return redirect()->route($this->homeSpjRouteName($request->user()))
                ->with('error', 'Tahun Anggaran aktif belum tersedia.');
        }

        if (! $tahunAnggaran->isTerkunci()) {
            return redirect()->route($this->homeSpjRouteName($request->user()))
                ->with('error', 'Pengajuan SPJ hanya dapat dibuat ketika Tahun Anggaran aktif sudah berstatus terkunci.');
        }

        $subKegiatans = $this->spjService->accessibleSubKegiatans($request->user(), $tahunAnggaran->id);
        $rekanans = Rekanan::query()->orderBy('nama_rekanan')->get();

        $requestedSubId = (int) old('sub_kegiatan_id', $request->integer('sub_kegiatan_id'));
        $selectedSub = $requestedSubId > 0
            ? $subKegiatans->firstWhere('id', $requestedSubId)
            : ($subKegiatans->count() === 1 ? $subKegiatans->first() : null);

        if ($selectedSub === null) {
            return redirect()->route($this->homeSpjRouteName($request->user()))
                ->with('error', 'Silakan pilih Program, Kegiatan, dan Sub Kegiatan terlebih dahulu sebelum membuat SPJ.');
        }

        $initialRincianItems = $this->spjService->getRincianItemsWithSisaPagu($tahunAnggaran->id, $selectedSub->id);

        return view('spj.form', [
            'mode' => 'create',
            'spj' => new Spj([
                'sub_kegiatan_id' => $selectedSub->id,
                'tanggal_spj' => now()->toDateString(),
                'jenis_pembayaran' => 'GU',
            ]),
            'selectedSubKegiatan' => $selectedSub,
            'tahunAnggaran' => $tahunAnggaran,
            'subKegiatans' => $subKegiatans,
            'rekanans' => $rekanans,
            'initialRincianItems' => $initialRincianItems,
            'backRoute' => route($this->homeSpjRouteName($request->user()), ['sub_kegiatan_id' => $selectedSub->id]),
        ]);
    }

    public function store(UpsertSpjRequest $request): RedirectResponse
    {
        $tahunAnggaran = $this->anggaranService->getSessionTahunAnggaran($request);
        if ($tahunAnggaran === null) {
            return redirect()->route($this->homeSpjRouteName($request->user()))
                ->with('error', 'Tahun Anggaran aktif belum tersedia.');
        }

        $validated = $request->validated();
        $action = $validated['action'] ?? 'draft';

        $spj = $this->spjService->saveSpj(
            null,
            $tahunAnggaran,
            $request->user(),
            $validated,
            array_values($validated['details'] ?? []),
            array_values($validated['pajaks'] ?? []),
            $this->extractLampiranUploads($request),
            $action,
        );

        $message = $action === 'ajukan'
            ? 'SPJ berhasil dibuat dan diajukan ke KPA.'
            : 'Draft SPJ berhasil disimpan.';

        return redirect()->route('spj.show', $spj)->with('success', $message);
    }

    public function show(Request $request, Spj $spj): View|RedirectResponse
    {
        $tahunAnggaran = $this->anggaranService->getSessionTahunAnggaran($request);
        if ($tahunAnggaran === null) {
            return redirect()->route('dashboard')->with('error', 'Tahun Anggaran aktif belum tersedia.');
        }

        $this->spjService->authorizeView($request->user(), $tahunAnggaran->id, $spj);

        $spj->load([
            'tahunAnggaran',
            'subKegiatan.kegiatan.program',
            'pptk',
            'creator',
            'pembayar',
            'rekanan',
            'details.rincianBelanja.keteranganBelanja.kelompokBelanja.kodeRekening',
            'pajaks',
            'lampirans.uploader',
            'verifikasis' => fn ($q) => $q->with('user')->latest('id'),
            'bkuTransaksis' => fn ($q) => $q->orderBy('id'),
        ]);

        $user = $request->user();
        $canManageSpj = in_array($user->role, ['pptk', 'staf'], true)
            && (int) $spj->pptk_id === $user->getPptkEfektifId()
            && $spj->canBeEdited();

        return view('spj.show', [
            'spj' => $spj,
            'tahunAnggaran' => $tahunAnggaran,
            'canManageSpj' => $canManageSpj,
            'canApproveKpa' => $user->role === 'kpa' && $spj->status === 'diajukan_kpa',
            'canPayBendahara' => $user->role === 'bendahara' && $spj->status === 'disetujui_kpa',
            'backRoute' => route($this->homeSpjRouteName($user), in_array($user->role, ['pptk', 'staf', 'admin'], true) ? ['sub_kegiatan_id' => $spj->sub_kegiatan_id] : []),
        ]);
    }

    public function edit(Request $request, Spj $spj): View|RedirectResponse
    {
        $tahunAnggaran = $this->anggaranService->getSessionTahunAnggaran($request);
        if ($tahunAnggaran === null) {
            return redirect()->route($this->homeSpjRouteName($request->user()))
                ->with('error', 'Tahun Anggaran aktif belum tersedia.');
        }

        $this->spjService->authorizeTahunTerkunci($tahunAnggaran);
        $this->spjService->authorizeManage($request->user(), $tahunAnggaran->id, $spj);

        $spj->load(['details.rincianBelanja', 'pajaks', 'lampirans']);

        $subKegiatans = $this->spjService->accessibleSubKegiatans($request->user(), $tahunAnggaran->id);
        $rekanans = Rekanan::query()->orderBy('nama_rekanan')->get();
        $selectedSubId = (int) old('sub_kegiatan_id', $spj->sub_kegiatan_id);
        $selectedSub = $subKegiatans->firstWhere('id', $selectedSubId)
            ?? SubKegiatan::query()->with('kegiatan.program')->find($selectedSubId);

        $initialRincianItems = $selectedSubId > 0
            ? $this->spjService->getRincianItemsWithSisaPagu($tahunAnggaran->id, $selectedSubId, $spj->id)
            : [];

        return view('spj.form', [
            'mode' => 'edit',
            'spj' => $spj,
            'selectedSubKegiatan' => $selectedSub,
            'tahunAnggaran' => $tahunAnggaran,
            'subKegiatans' => $subKegiatans,
            'rekanans' => $rekanans,
            'initialRincianItems' => $initialRincianItems,
            'backRoute' => route('spj.show', $spj),
        ]);
    }

    public function update(UpsertSpjRequest $request, Spj $spj): RedirectResponse
    {
        $tahunAnggaran = $this->anggaranService->getSessionTahunAnggaran($request);
        if ($tahunAnggaran === null) {
            return redirect()->route($this->homeSpjRouteName($request->user()))
                ->with('error', 'Tahun Anggaran aktif belum tersedia.');
        }

        $validated = $request->validated();
        $action = $validated['action'] ?? 'draft';

        $updated = $this->spjService->saveSpj(
            $spj,
            $tahunAnggaran,
            $request->user(),
            $validated,
            array_values($validated['details'] ?? []),
            array_values($validated['pajaks'] ?? []),
            $this->extractLampiranUploads($request),
            $action,
        );

        $message = $action === 'ajukan'
            ? 'SPJ berhasil diperbarui dan diajukan ke KPA.'
            : 'Perubahan draft SPJ berhasil disimpan.';

        return redirect()->route('spj.show', $updated)->with('success', $message);
    }

    public function ajukan(Request $request, Spj $spj): RedirectResponse
    {
        $tahunAnggaran = $this->anggaranService->getSessionTahunAnggaran($request);
        if ($tahunAnggaran === null) {
            return redirect()->route($this->homeSpjRouteName($request->user()))
                ->with('error', 'Tahun Anggaran aktif belum tersedia.');
        }

        $this->spjService->ajukanExisting($spj, $tahunAnggaran, $request->user());

        return redirect()->route('spj.show', $spj)
            ->with('success', 'SPJ berhasil diajukan untuk persetujuan KPA.');
    }

    public function destroy(Request $request, Spj $spj): RedirectResponse
    {
        $tahunAnggaran = $this->anggaranService->getSessionTahunAnggaran($request);
        if ($tahunAnggaran === null) {
            return redirect()->route($this->homeSpjRouteName($request->user()))
                ->with('error', 'Tahun Anggaran aktif belum tersedia.');
        }

        $subKegiatanId = (int) $spj->sub_kegiatan_id;
        $this->spjService->deleteSpj($spj, $tahunAnggaran, $request->user());

        return redirect()->route($this->homeSpjRouteName($request->user()), ['sub_kegiatan_id' => $subKegiatanId])
            ->with('success', 'Pengajuan SPJ berhasil dihapus.');
    }

    public function destroyLampiran(Request $request, Spj $spj, SpjLampiran $lampiran): RedirectResponse
    {
        $tahunAnggaran = $this->anggaranService->getSessionTahunAnggaran($request);
        if ($tahunAnggaran === null) {
            return redirect()->route($this->homeSpjRouteName($request->user()))
                ->with('error', 'Tahun Anggaran aktif belum tersedia.');
        }

        $this->spjService->deleteLampiran($spj, $lampiran, $tahunAnggaran, $request->user());

        return back()->with('success', 'Lampiran SPJ berhasil dihapus.');
    }

    public function cetak(Request $request, Spj $spj): View|RedirectResponse
    {
        $tahunAnggaran = $this->anggaranService->getSessionTahunAnggaran($request);
        if ($tahunAnggaran === null) {
            return redirect()->route('dashboard')->with('error', 'Tahun Anggaran aktif belum tersedia.');
        }

        $this->spjService->authorizeView($request->user(), $tahunAnggaran->id, $spj);

        $spj->load([
            'tahunAnggaran',
            'subKegiatan.kegiatan.program',
            'pptk',
            'pembayar',
            'rekanan',
            'details.rincianBelanja.keteranganBelanja.kelompokBelanja.kodeRekening',
            'pajaks',
        ]);

        $instansi = PengaturanInstansi::query()->first();
        $kpaUser = User::query()
            ->where('role', 'kpa')
            ->where('is_aktif', true)
            ->orderBy('id')
            ->first();
        $bendaharaUser = $spj->pembayar ?? User::query()
            ->where('role', 'bendahara')
            ->where('is_aktif', true)
            ->orderBy('id')
            ->first();

        $kodeRekenings = $spj->details
            ->map(fn ($detail) => $detail->rincianBelanja?->keteranganBelanja?->kelompokBelanja?->kodeRekening)
            ->filter()
            ->unique('id')
            ->values();

        return view('spj.cetak', [
            'spj' => $spj,
            'instansi' => $instansi,
            'kpaUser' => $kpaUser,
            'bendaharaUser' => $bendaharaUser,
            'kodeRekenings' => $kodeRekenings,
            'terbilang' => SpjService::terbilang((float) $spj->total_bruto),
        ]);
    }

    /**
     * @return list<array{file: UploadedFile, nama_dokumen: string|null}>
     */
    private function extractLampiranUploads(Request $request): array
    {
        $files = $request->file('lampiran_files', []);
        if (! is_array($files)) {
            return [];
        }

        $names = $request->input('lampiran_names', []);
        $uploads = [];

        foreach ($files as $idx => $file) {
            if (! $file instanceof UploadedFile) {
                continue;
            }

            $uploads[] = [
                'file' => $file,
                'nama_dokumen' => is_array($names) && isset($names[$idx]) ? trim((string) $names[$idx]) : null,
            ];
        }

        return $uploads;
    }

    private function homeSpjRouteName(?User $user): string
    {
        return match ($user?->role) {
            'pptk' => 'pptk.pengajuan-spj',
            'staf' => 'staf.pengajuan-spj',
            'kpa' => 'kpa.persetujuan-spj',
            'bendahara' => 'bendahara.antrean-spj',
            default => 'spj.index',
        };
    }
}
