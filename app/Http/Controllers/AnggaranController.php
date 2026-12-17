<?php

namespace App\Http\Controllers;

use App\Models\KelompokBelanja;
use App\Models\KeteranganBelanja;
use App\Models\KodeRekening;
use App\Models\RincianBelanja;
use App\Services\AnggaranService;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AnggaranController extends Controller
{
    public function __construct(
        private readonly AnggaranService $anggaranService,
    ) {}

    public function index(Request $request): View
    {
        $tahunAnggaran = $this->anggaranService->getSessionTahunAnggaran($request);

        if ($tahunAnggaran === null) {
            return view('anggaran.index', [
                'tahunAnggaran' => null,
                'programs' => collect(),
                'kegiatans' => collect(),
                'subKegiatans' => collect(),
                'hierarchy' => [
                    'sub_kegiatan_trees' => [],
                    'rekap_jenis_belanja' => [],
                    'total_pagu_keseluruhan' => 0.0,
                ],
                'kodeRekenings' => collect(),
                'selectedProgramId' => 0,
                'selectedKegiatanId' => 0,
                'selectedSubKegiatanId' => 0,
            ]);
        }

        $allSubKegiatans = $this->anggaranService->accessibleSubKegiatans($request->user(), $tahunAnggaran->id);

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
            ->values();

        $filteredSubKegiatans = $selectedSubId > 0
            ? $subKegiatans->where('id', $selectedSubId)->values()
            : $subKegiatans;

        $hierarchy = $this->anggaranService->buildHierarchyData($tahunAnggaran->id, $filteredSubKegiatans);

        return view('anggaran.index', [
            'tahunAnggaran' => $tahunAnggaran,
            'programs' => $programs,
            'kegiatans' => $kegiatans,
            'subKegiatans' => $subKegiatans,
            'hierarchy' => $hierarchy,
            'kodeRekenings' => KodeRekening::query()->orderBy('kode')->get(),
            'selectedProgramId' => $selectedProgramId,
            'selectedKegiatanId' => $selectedKegiatanId,
            'selectedSubKegiatanId' => $selectedSubId,
        ]);
    }

    public function storeKelompok(Request $request): RedirectResponse
    {
        $tahunAnggaran = $this->anggaranService->getSessionTahunAnggaran($request);
        abort_if($tahunAnggaran === null, 404);
        $this->anggaranService->authorizeEditableTahun($tahunAnggaran);

        $validated = $request->validate([
            'sub_kegiatan_id' => ['required', 'integer', 'exists:sub_kegiatans,id'],
            'kode_rekening_id' => ['required', 'integer', 'exists:kode_rekenings,id'],
            'nama' => ['required', 'string', 'max:255'],
            'sumber_dana' => ['nullable', 'string', 'max:150'],
        ]);

        $this->anggaranService->authorizeSubKegiatan($request->user(), $tahunAnggaran->id, (int) $validated['sub_kegiatan_id']);

        KelompokBelanja::create([
            'tahun_anggaran_id' => $tahunAnggaran->id,
            'sub_kegiatan_id' => (int) $validated['sub_kegiatan_id'],
            'kode_rekening_id' => (int) $validated['kode_rekening_id'],
            'nama' => trim($validated['nama']),
            'sumber_dana' => isset($validated['sumber_dana']) && trim((string) $validated['sumber_dana']) !== ''
                ? trim((string) $validated['sumber_dana'])
                : null,
            'subtotal' => 0,
        ]);

        return redirect()->route('anggaran.index', ['sub_kegiatan_id' => $validated['sub_kegiatan_id']])
            ->with('success', 'Kelompok belanja [#] berhasil ditambahkan.');
    }

    public function updateKelompok(Request $request, KelompokBelanja $kelompokBelanja): RedirectResponse
    {
        $tahunAnggaran = $kelompokBelanja->tahunAnggaran;
        $this->anggaranService->authorizeEditableTahun($tahunAnggaran);
        $this->anggaranService->authorizeSubKegiatan($request->user(), $tahunAnggaran->id, $kelompokBelanja->sub_kegiatan_id);

        $validated = $request->validate([
            'kode_rekening_id' => ['required', 'integer', 'exists:kode_rekenings,id'],
            'nama' => ['required', 'string', 'max:255'],
            'sumber_dana' => ['nullable', 'string', 'max:150'],
        ]);

        $kelompokBelanja->update([
            'kode_rekening_id' => (int) $validated['kode_rekening_id'],
            'nama' => trim($validated['nama']),
            'sumber_dana' => isset($validated['sumber_dana']) && trim((string) $validated['sumber_dana']) !== ''
                ? trim((string) $validated['sumber_dana'])
                : null,
        ]);

        return redirect()->route('anggaran.index', ['sub_kegiatan_id' => $kelompokBelanja->sub_kegiatan_id])
            ->with('success', 'Kelompok belanja [#] berhasil diperbarui.');
    }

    public function destroyKelompok(Request $request, KelompokBelanja $kelompokBelanja): RedirectResponse
    {
        $tahunAnggaran = $kelompokBelanja->tahunAnggaran;
        $this->anggaranService->authorizeEditableTahun($tahunAnggaran);
        $this->anggaranService->authorizeSubKegiatan($request->user(), $tahunAnggaran->id, $kelompokBelanja->sub_kegiatan_id);

        $hasLockedChild = RincianBelanja::query()
            ->whereHas('keteranganBelanja', fn ($query) => $query->where('kelompok_belanja_id', $kelompokBelanja->id))
            ->where('is_locked', true)
            ->exists();

        abort_if(
            $hasLockedChild,
            403,
            'Kelompok belanja [#] memiliki rincian terkunci (Lock Level 2) dan tidak dapat dihapus.',
        );

        $subKegiatanId = $kelompokBelanja->sub_kegiatan_id;

        try {
            $kelompokBelanja->delete();
        } catch (QueryException) {
            return redirect()->route('anggaran.index', ['sub_kegiatan_id' => $subKegiatanId])
                ->with('error', 'Kelompok belanja tidak dapat dihapus karena sudah terpakai pada transaksi SPJ.');
        }

        return redirect()->route('anggaran.index', ['sub_kegiatan_id' => $subKegiatanId])
            ->with('success', 'Kelompok belanja [#] berhasil dihapus.');
    }

    public function storeKeterangan(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'kelompok_belanja_id' => ['required', 'integer', 'exists:kelompok_belanjas,id'],
            'nama' => ['required', 'string', 'max:255'],
        ]);

        $kelompok = KelompokBelanja::query()->with('tahunAnggaran')->findOrFail((int) $validated['kelompok_belanja_id']);
        $this->anggaranService->authorizeEditableTahun($kelompok->tahunAnggaran);
        $this->anggaranService->authorizeSubKegiatan($request->user(), $kelompok->tahun_anggaran_id, $kelompok->sub_kegiatan_id);

        KeteranganBelanja::create([
            'kelompok_belanja_id' => $kelompok->id,
            'nama' => trim($validated['nama']),
            'subtotal' => 0,
        ]);

        return redirect()->route('anggaran.index', ['sub_kegiatan_id' => $kelompok->sub_kegiatan_id])
            ->with('success', 'Keterangan belanja [-] berhasil ditambahkan.');
    }

    public function updateKeterangan(Request $request, KeteranganBelanja $keteranganBelanja): RedirectResponse
    {
        $kelompok = $keteranganBelanja->kelompokBelanja;
        $this->anggaranService->authorizeEditableTahun($kelompok->tahunAnggaran);
        $this->anggaranService->authorizeSubKegiatan($request->user(), $kelompok->tahun_anggaran_id, $kelompok->sub_kegiatan_id);

        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:255'],
        ]);

        $keteranganBelanja->update([
            'nama' => trim($validated['nama']),
        ]);

        return redirect()->route('anggaran.index', ['sub_kegiatan_id' => $kelompok->sub_kegiatan_id])
            ->with('success', 'Keterangan belanja [-] berhasil diperbarui.');
    }

    public function destroyKeterangan(Request $request, KeteranganBelanja $keteranganBelanja): RedirectResponse
    {
        $kelompok = $keteranganBelanja->kelompokBelanja;
        $this->anggaranService->authorizeEditableTahun($kelompok->tahunAnggaran);
        $this->anggaranService->authorizeSubKegiatan($request->user(), $kelompok->tahun_anggaran_id, $kelompok->sub_kegiatan_id);

        abort_if(
            $keteranganBelanja->rincianBelanjas()->where('is_locked', true)->exists(),
            403,
            'Keterangan belanja [-] memiliki rincian terkunci (Lock Level 2) dan tidak dapat dihapus.',
        );

        $subKegiatanId = $kelompok->sub_kegiatan_id;

        try {
            DB::transaction(function () use ($keteranganBelanja, $kelompok): void {
                $keteranganBelanja->delete();
                $this->anggaranService->recalculateKelompok($kelompok);
            });
        } catch (QueryException) {
            return redirect()->route('anggaran.index', ['sub_kegiatan_id' => $subKegiatanId])
                ->with('error', 'Keterangan belanja tidak dapat dihapus karena sudah terpakai pada transaksi SPJ.');
        }

        return redirect()->route('anggaran.index', ['sub_kegiatan_id' => $subKegiatanId])
            ->with('success', 'Keterangan belanja [-] berhasil dihapus.');
    }

    public function storeRincian(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'keterangan_belanja_id' => ['required', 'integer', 'exists:keterangan_belanjas,id'],
            'uraian' => ['required', 'string', 'max:255'],
            'spesifikasi' => ['nullable', 'string'],
            'koefisien_teks' => ['nullable', 'string', 'max:100'],
            'volume' => ['required', 'numeric', 'min:0'],
            'satuan' => ['nullable', 'string', 'max:50'],
            'harga_satuan' => ['required', 'numeric', 'min:0'],
            'ppn_persen' => ['nullable', 'numeric', 'min:0', 'max:100'],
        ]);

        $keterangan = KeteranganBelanja::query()
            ->with('kelompokBelanja.tahunAnggaran')
            ->findOrFail((int) $validated['keterangan_belanja_id']);

        $kelompok = $keterangan->kelompokBelanja;
        $this->anggaranService->authorizeEditableTahun($kelompok->tahunAnggaran);
        $this->anggaranService->authorizeSubKegiatan($request->user(), $kelompok->tahun_anggaran_id, $kelompok->sub_kegiatan_id);

        $volume = (float) $validated['volume'];
        $hargaSatuan = (float) $validated['harga_satuan'];
        $ppnPersen = (float) ($validated['ppn_persen'] ?? 0);
        $jumlah = round($volume * $hargaSatuan * (1 + ($ppnPersen / 100)), 2);

        DB::transaction(function () use ($keterangan, $validated, $volume, $hargaSatuan, $ppnPersen, $jumlah): void {
            RincianBelanja::create([
                'keterangan_belanja_id' => $keterangan->id,
                'uraian' => trim($validated['uraian']),
                'spesifikasi' => isset($validated['spesifikasi']) && trim((string) $validated['spesifikasi']) !== ''
                    ? trim((string) $validated['spesifikasi'])
                    : null,
                'koefisien_teks' => isset($validated['koefisien_teks']) && trim((string) $validated['koefisien_teks']) !== ''
                    ? trim((string) $validated['koefisien_teks'])
                    : null,
                'volume' => $volume,
                'satuan' => isset($validated['satuan']) && trim((string) $validated['satuan']) !== ''
                    ? trim((string) $validated['satuan'])
                    : null,
                'harga_satuan' => $hargaSatuan,
                'ppn_persen' => $ppnPersen,
                'jumlah' => $jumlah,
                'is_locked' => false,
                'is_aktif' => true,
            ]);

            $this->anggaranService->recalculateFromKeterangan($keterangan);
        });

        return redirect()->route('anggaran.index', ['sub_kegiatan_id' => $kelompok->sub_kegiatan_id])
            ->with('success', 'Item rincian belanja berhasil ditambahkan.');
    }

    public function updateRincian(Request $request, RincianBelanja $rincianBelanja): RedirectResponse
    {
        $keterangan = $rincianBelanja->keteranganBelanja;
        $kelompok = $keterangan->kelompokBelanja;
        $this->anggaranService->authorizeEditableTahun($kelompok->tahunAnggaran);
        $this->anggaranService->authorizeSubKegiatan($request->user(), $kelompok->tahun_anggaran_id, $kelompok->sub_kegiatan_id);

        $validated = $request->validate([
            'uraian' => ['required', 'string', 'max:255'],
            'spesifikasi' => ['nullable', 'string'],
            'koefisien_teks' => ['nullable', 'string', 'max:100'],
            'volume' => ['required', 'numeric', 'min:0'],
            'satuan' => ['nullable', 'string', 'max:50'],
            'harga_satuan' => ['required', 'numeric', 'min:0'],
            'ppn_persen' => ['nullable', 'numeric', 'min:0', 'max:100'],
        ]);

        $volume = (float) $validated['volume'];
        $hargaSatuan = (float) $validated['harga_satuan'];
        $ppnPersen = (float) ($validated['ppn_persen'] ?? 0);
        $jumlah = round($volume * $hargaSatuan * (1 + ($ppnPersen / 100)), 2);

        DB::transaction(function () use ($rincianBelanja, $keterangan, $validated, $volume, $hargaSatuan, $ppnPersen, $jumlah): void {
            $rincianBelanja->update([
                'uraian' => trim($validated['uraian']),
                'spesifikasi' => isset($validated['spesifikasi']) && trim((string) $validated['spesifikasi']) !== ''
                    ? trim((string) $validated['spesifikasi'])
                    : null,
                'koefisien_teks' => isset($validated['koefisien_teks']) && trim((string) $validated['koefisien_teks']) !== ''
                    ? trim((string) $validated['koefisien_teks'])
                    : null,
                'volume' => $volume,
                'satuan' => isset($validated['satuan']) && trim((string) $validated['satuan']) !== ''
                    ? trim((string) $validated['satuan'])
                    : null,
                'harga_satuan' => $hargaSatuan,
                'ppn_persen' => $ppnPersen,
                'jumlah' => $jumlah,
            ]);

            $this->anggaranService->recalculateFromKeterangan($keterangan);
        });

        return redirect()->route('anggaran.index', ['sub_kegiatan_id' => $kelompok->sub_kegiatan_id])
            ->with('success', 'Item rincian belanja berhasil diperbarui.');
    }

    public function toggleRincianAktif(Request $request, RincianBelanja $rincianBelanja): RedirectResponse
    {
        $keterangan = $rincianBelanja->keteranganBelanja;
        $kelompok = $keterangan->kelompokBelanja;
        $this->anggaranService->authorizeEditableTahun($kelompok->tahunAnggaran);
        $this->anggaranService->authorizeSubKegiatan($request->user(), $kelompok->tahun_anggaran_id, $kelompok->sub_kegiatan_id);

        DB::transaction(function () use ($rincianBelanja, $keterangan): void {
            $rincianBelanja->update([
                'is_aktif' => ! $rincianBelanja->is_aktif,
            ]);

            $this->anggaranService->recalculateFromKeterangan($keterangan);
        });

        $label = $rincianBelanja->fresh()->is_aktif ? 'diaktifkan kembali' : 'dinonaktifkan';

        return redirect()->route('anggaran.index', ['sub_kegiatan_id' => $kelompok->sub_kegiatan_id])
            ->with('success', "Item rincian belanja berhasil {$label}.");
    }

    public function destroyRincian(Request $request, RincianBelanja $rincianBelanja): RedirectResponse
    {
        $keterangan = $rincianBelanja->keteranganBelanja;
        $kelompok = $keterangan->kelompokBelanja;
        $this->anggaranService->authorizeSubKegiatan($request->user(), $kelompok->tahun_anggaran_id, $kelompok->sub_kegiatan_id);

        abort_unless(
            $rincianBelanja->bisaDihapus(),
            403,
            'Item rincian belanja ini terkunci atau Tahun Anggaran tidak dalam mode edit/draft.',
        );

        $subKegiatanId = $kelompok->sub_kegiatan_id;

        try {
            DB::transaction(function () use ($rincianBelanja, $keterangan): void {
                $rincianBelanja->delete();
                $this->anggaranService->recalculateFromKeterangan($keterangan);
            });
        } catch (QueryException) {
            return redirect()->route('anggaran.index', ['sub_kegiatan_id' => $subKegiatanId])
                ->with('error', 'Item rincian tidak dapat dihapus karena sudah digunakan pada detail SPJ.');
        }

        return redirect()->route('anggaran.index', ['sub_kegiatan_id' => $subKegiatanId])
            ->with('success', 'Item rincian belanja berhasil dihapus.');
    }

    public function ajukanKpa(Request $request): RedirectResponse
    {
        $tahunAnggaran = $this->anggaranService->getSessionTahunAnggaran($request);
        abort_if($tahunAnggaran === null, 404);
        $this->anggaranService->authorizeEditableTahun($tahunAnggaran);

        $hasItems = KelompokBelanja::query()
            ->where('tahun_anggaran_id', $tahunAnggaran->id)
            ->exists();

        if (! $hasItems) {
            return redirect()->route('anggaran.index')
                ->with('error', 'Belum ada pagu anggaran yang diinput pada Tahun Anggaran ini.');
        }

        $tahunAnggaran->update([
            'status' => 'menunggu_kpa',
        ]);

        return redirect()->route('anggaran.index')
            ->with('success', "Anggaran TA {$tahunAnggaran->tahun} berhasil diajukan ke KPA untuk pengesahan.");
    }
}
