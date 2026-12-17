<?php

namespace App\Http\Controllers;

use App\Models\KelompokBelanja;
use App\Models\KeteranganBelanja;
use App\Models\KodeRekening;
use App\Models\RincianBelanja;
use App\Models\SubKegiatan;
use App\Services\AnggaranService;
use App\Services\GeminiDpaParserService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use RuntimeException;

class AnggaranImportController extends Controller
{
    public function __construct(
        private readonly AnggaranService $anggaranService,
        private readonly GeminiDpaParserService $geminiParser,
    ) {}

    public function create(Request $request): View|RedirectResponse
    {
        $tahunAnggaran = $this->anggaranService->getSessionTahunAnggaran($request);

        if ($tahunAnggaran === null) {
            return redirect()->route('anggaran.index')
                ->with('error', 'Tahun Anggaran aktif belum tersedia.');
        }

        if (! $tahunAnggaran->bisaDiedit()) {
            return redirect()->route('anggaran.index')
                ->with('error', 'Upload PDF RKA/DPA hanya diizinkan saat Tahun Anggaran berstatus draft atau edit.');
        }

        $subKegiatans = $this->anggaranService->accessibleSubKegiatans($request->user(), $tahunAnggaran->id);

        return view('anggaran.import.create', [
            'tahunAnggaran' => $tahunAnggaran,
            'subKegiatans' => $subKegiatans,
            'selectedSubKegiatanId' => $request->integer('sub_kegiatan_id'),
        ]);
    }

    public function parse(Request $request): RedirectResponse
    {
        $tahunAnggaran = $this->anggaranService->getSessionTahunAnggaran($request);

        if ($tahunAnggaran === null) {
            return redirect()->route('anggaran.index')->with('error', 'Tahun Anggaran aktif belum tersedia.');
        }

        $this->anggaranService->authorizeEditableTahun($tahunAnggaran);

        $validated = $request->validate([
            'sub_kegiatan_id' => ['required', 'integer', 'exists:sub_kegiatans,id'],
            'pdf_file' => ['required', 'file', 'mimes:pdf', 'max:10240'],
        ], [
            'sub_kegiatan_id.required' => 'Sub Kegiatan wajib dipilih.',
            'pdf_file.required' => 'File PDF RKA/DPA wajib diunggah.',
            'pdf_file.mimes' => 'File harus berformat PDF.',
            'pdf_file.max' => 'Ukuran file PDF maksimal 10 MB.',
        ]);

        $subKegiatanId = (int) $validated['sub_kegiatan_id'];
        $this->anggaranService->authorizeSubKegiatan($request->user(), $tahunAnggaran->id, $subKegiatanId);

        @set_time_limit(60);

        try {
            $parsed = $this->geminiParser->parsePdf($request->file('pdf_file'));
        } catch (RuntimeException $exception) {
            return back()->withInput()->with('error', $exception->getMessage());
        }

        $request->session()->put('anggaran_import_preview', [
            'tahun_anggaran_id' => $tahunAnggaran->id,
            'sub_kegiatan_id' => $subKegiatanId,
            'parsed' => $parsed,
            'parts_count' => 1,
            'part_names' => [$request->file('pdf_file')->getClientOriginalName()],
        ]);

        return redirect()->route('anggaran.import.preview');
    }

    public function preview(Request $request): View|RedirectResponse
    {
        $previewSession = $request->session()->get('anggaran_import_preview');

        if (! is_array($previewSession) || empty($previewSession['parsed'])) {
            return redirect()->route('anggaran.import.create')
                ->with('error', 'Belum ada data hasil parsing PDF. Silakan unggah file PDF RKA/DPA terlebih dahulu.');
        }

        $tahunAnggaran = $this->anggaranService->getSessionTahunAnggaran($request);
        if ($tahunAnggaran === null || (int) $previewSession['tahun_anggaran_id'] !== $tahunAnggaran->id) {
            return redirect()->route('anggaran.import.create')
                ->with('error', 'Sesi preview tidak sesuai dengan Tahun Anggaran aktif.');
        }

        $this->anggaranService->authorizeEditableTahun($tahunAnggaran);

        $subKegiatan = SubKegiatan::query()
            ->with('kegiatan.program')
            ->findOrFail((int) $previewSession['sub_kegiatan_id']);

        $this->anggaranService->authorizeSubKegiatan($request->user(), $tahunAnggaran->id, $subKegiatan->id);

        $oldRekenings = old('rekenings');
        if (! is_array($oldRekenings) && is_string(old('rekenings_json'))) {
            $decodedOld = json_decode(old('rekenings_json'), true);
            if (is_array($decodedOld)) {
                $oldRekenings = $decodedOld;
            }
        }

        return view('anggaran.import.preview', [
            'tahunAnggaran' => $tahunAnggaran,
            'subKegiatan' => $subKegiatan,
            'parsed' => $previewSession['parsed'],
            'rekenings' => is_array($oldRekenings) ? $oldRekenings : ($previewSession['parsed']['rekenings'] ?? []),
            'partsCount' => (int) ($previewSession['parts_count'] ?? 1),
            'partNames' => is_array($previewSession['part_names'] ?? null) ? $previewSession['part_names'] : [],
            'jenisBelanjaOptions' => KodeRekening::JENIS_BELANJA,
            'existingKodes' => KodeRekening::query()->pluck('jenis_belanja', 'kode')->all(),
        ]);
    }

    public function append(Request $request): RedirectResponse
    {
        $previewSession = $request->session()->get('anggaran_import_preview');

        if (! is_array($previewSession) || empty($previewSession['parsed'])) {
            return redirect()->route('anggaran.import.create')
                ->with('error', 'Sesi preview tidak ditemukan. Silakan unggah PDF bagian pertama terlebih dahulu.');
        }

        $tahunAnggaran = $this->anggaranService->getSessionTahunAnggaran($request);
        if ($tahunAnggaran === null || (int) $previewSession['tahun_anggaran_id'] !== $tahunAnggaran->id) {
            return redirect()->route('anggaran.import.create')
                ->with('error', 'Sesi preview tidak sesuai dengan Tahun Anggaran aktif.');
        }

        $this->anggaranService->authorizeEditableTahun($tahunAnggaran);

        $subKegiatan = SubKegiatan::query()
            ->with('kegiatan.program')
            ->findOrFail((int) $previewSession['sub_kegiatan_id']);

        $this->anggaranService->authorizeSubKegiatan($request->user(), $tahunAnggaran->id, $subKegiatan->id);

        $request->validate([
            'pdf_file' => ['required', 'file', 'mimes:pdf', 'max:10240'],
            'rekenings_json' => ['nullable', 'string'],
        ], [
            'pdf_file.required' => 'File PDF bagian lanjutan wajib dipilih.',
            'pdf_file.mimes' => 'File bagian lanjutan harus berformat PDF.',
            'pdf_file.max' => 'Ukuran file PDF maksimal 10 MB.',
        ]);

        $baseParsed = $previewSession['parsed'];
        if ($request->filled('rekenings_json')) {
            $editedRekenings = json_decode((string) $request->input('rekenings_json'), true);
            if (is_array($editedRekenings)) {
                $baseParsed = $this->geminiParser->syncParsedFromPreview($baseParsed, $editedRekenings);
            }
        }

        $continuationContext = $this->geminiParser->buildContinuationContext($baseParsed, [
            'kode' => $subKegiatan->kode,
            'nama' => $subKegiatan->nama,
        ]);

        @set_time_limit(60);

        try {
            $appendParsed = $this->geminiParser->parsePdf($request->file('pdf_file'), $continuationContext);
        } catch (RuntimeException $exception) {
            $previewSession['parsed'] = $baseParsed;
            $request->session()->put('anggaran_import_preview', $previewSession);

            return redirect()
                ->route('anggaran.import.preview')
                ->with('error', $exception->getMessage());
        }

        $addedRincianCount = $this->countRincians($appendParsed);
        $addedRekeningCount = count($appendParsed['rekenings'] ?? []);
        $mergedParsed = $this->geminiParser->mergeParsedParts($baseParsed, $appendParsed);
        $partsCount = ((int) ($previewSession['parts_count'] ?? 1)) + 1;
        $partNames = is_array($previewSession['part_names'] ?? null) ? $previewSession['part_names'] : [];
        $partNames[] = $request->file('pdf_file')->getClientOriginalName();

        $request->session()->put('anggaran_import_preview', [
            'tahun_anggaran_id' => $tahunAnggaran->id,
            'sub_kegiatan_id' => $subKegiatan->id,
            'parsed' => $mergedParsed,
            'parts_count' => $partsCount,
            'part_names' => $partNames,
        ]);

        return redirect()
            ->route('anggaran.import.preview')
            ->with('success', "Berhasil menggabungkan PDF bagian ke-{$partsCount} (+{$addedRincianCount} rincian pada {$addedRekeningCount} kode rekening).");
    }

    public function store(Request $request): RedirectResponse
    {
        $tahunAnggaran = $this->anggaranService->getSessionTahunAnggaran($request);

        if ($tahunAnggaran === null) {
            return redirect()->route('anggaran.index')->with('error', 'Tahun Anggaran aktif belum tersedia.');
        }

        $this->anggaranService->authorizeEditableTahun($tahunAnggaran);

        if ($request->filled('rekenings_json')) {
            $decodedRekenings = json_decode((string) $request->input('rekenings_json'), true);
            if (is_array($decodedRekenings)) {
                $request->merge(['rekenings' => $decodedRekenings]);
            }
        }

        $validated = $request->validate([
            'sub_kegiatan_id' => ['required', 'integer', 'exists:sub_kegiatans,id'],
            'rekenings' => ['required', 'array', 'min:1'],
            'rekenings.*.kode' => ['required', 'string', 'max:40'],
            'rekenings.*.nama' => ['required', 'string', 'max:255'],
            'rekenings.*.jenis_belanja' => ['required', 'string', Rule::in(KodeRekening::JENIS_BELANJA)],
            'rekenings.*.kelompoks' => ['required', 'array', 'min:1'],
            'rekenings.*.kelompoks.*.nama' => ['required', 'string', 'max:255'],
            'rekenings.*.kelompoks.*.sumber_dana' => ['nullable', 'string', 'max:150'],
            'rekenings.*.kelompoks.*.keterangans' => ['required', 'array', 'min:1'],
            'rekenings.*.kelompoks.*.keterangans.*.nama' => ['required', 'string', 'max:255'],
            'rekenings.*.kelompoks.*.keterangans.*.rincians' => ['required', 'array', 'min:1'],
            'rekenings.*.kelompoks.*.keterangans.*.rincians.*.uraian' => ['required', 'string', 'max:255'],
            'rekenings.*.kelompoks.*.keterangans.*.rincians.*.spesifikasi' => ['nullable', 'string'],
            'rekenings.*.kelompoks.*.keterangans.*.rincians.*.koefisien_teks' => ['nullable', 'string', 'max:100'],
            'rekenings.*.kelompoks.*.keterangans.*.rincians.*.volume' => ['required', 'numeric', 'min:0'],
            'rekenings.*.kelompoks.*.keterangans.*.rincians.*.satuan' => ['nullable', 'string', 'max:50'],
            'rekenings.*.kelompoks.*.keterangans.*.rincians.*.harga_satuan' => ['required', 'numeric', 'min:0'],
            'rekenings.*.kelompoks.*.keterangans.*.rincians.*.ppn_persen' => ['nullable', 'numeric', 'min:0', 'max:100'],
        ], [
            'rekenings.required' => 'Minimal harus terdapat 1 Kode Rekening untuk disimpan.',
            'rekenings.*.kelompoks.required' => 'Setiap Kode Rekening minimal harus memiliki 1 Kelompok [#].',
            'rekenings.*.kelompoks.*.keterangans.required' => 'Setiap Kelompok [#] minimal harus memiliki 1 Keterangan [-].',
            'rekenings.*.kelompoks.*.keterangans.*.rincians.required' => 'Setiap Keterangan [-] minimal harus memiliki 1 Item Rincian.',
        ]);

        $subKegiatanId = (int) $validated['sub_kegiatan_id'];
        $this->anggaranService->authorizeSubKegiatan($request->user(), $tahunAnggaran->id, $subKegiatanId);

        $totalRincian = 0;

        DB::transaction(function () use ($validated, $tahunAnggaran, $subKegiatanId, &$totalRincian): void {
            foreach ($validated['rekenings'] as $rekData) {
                $kodeRekening = KodeRekening::query()->firstOrCreate(
                    ['kode' => trim($rekData['kode'])],
                    [
                        'nama' => trim($rekData['nama']),
                        'jenis_belanja' => $rekData['jenis_belanja'],
                    ],
                );

                foreach ($rekData['kelompoks'] as $kelData) {
                    $kelompok = KelompokBelanja::create([
                        'tahun_anggaran_id' => $tahunAnggaran->id,
                        'sub_kegiatan_id' => $subKegiatanId,
                        'kode_rekening_id' => $kodeRekening->id,
                        'nama' => trim($kelData['nama']),
                        'sumber_dana' => isset($kelData['sumber_dana']) && trim((string) $kelData['sumber_dana']) !== ''
                            ? trim((string) $kelData['sumber_dana'])
                            : null,
                        'subtotal' => 0,
                    ]);

                    foreach ($kelData['keterangans'] as $ketData) {
                        $keterangan = KeteranganBelanja::create([
                            'kelompok_belanja_id' => $kelompok->id,
                            'nama' => trim($ketData['nama']),
                            'subtotal' => 0,
                        ]);

                        foreach ($ketData['rincians'] as $rinData) {
                            $volume = (float) $rinData['volume'];
                            $hargaSatuan = (float) $rinData['harga_satuan'];
                            $ppnPersen = (float) ($rinData['ppn_persen'] ?? 0);
                            $jumlah = round($volume * $hargaSatuan * (1 + ($ppnPersen / 100)), 2);

                            RincianBelanja::create([
                                'keterangan_belanja_id' => $keterangan->id,
                                'uraian' => trim($rinData['uraian']),
                                'spesifikasi' => isset($rinData['spesifikasi']) && trim((string) $rinData['spesifikasi']) !== ''
                                    ? trim((string) $rinData['spesifikasi'])
                                    : null,
                                'koefisien_teks' => isset($rinData['koefisien_teks']) && trim((string) $rinData['koefisien_teks']) !== ''
                                    ? trim((string) $rinData['koefisien_teks'])
                                    : null,
                                'volume' => $volume,
                                'satuan' => isset($rinData['satuan']) && trim((string) $rinData['satuan']) !== ''
                                    ? trim((string) $rinData['satuan'])
                                    : null,
                                'harga_satuan' => $hargaSatuan,
                                'ppn_persen' => $ppnPersen,
                                'jumlah' => $jumlah,
                                'is_locked' => false,
                                'is_aktif' => true,
                            ]);

                            $totalRincian++;
                        }

                        $this->anggaranService->recalculateFromKeterangan($keterangan);
                    }
                }
            }
        });

        $request->session()->forget('anggaran_import_preview');

        return redirect()
            ->route('anggaran.index', ['sub_kegiatan_id' => $subKegiatanId])
            ->with('success', "Berhasil menyimpan {$totalRincian} rincian belanja dari PDF RKA/DPA.");
    }

    /**
     * @param  array<string, mixed>  $parsed
     */
    private function countRincians(array $parsed): int
    {
        $total = 0;

        foreach (($parsed['rekenings'] ?? []) as $rek) {
            if (! is_array($rek)) {
                continue;
            }
            foreach (($rek['kelompoks'] ?? []) as $kel) {
                if (! is_array($kel)) {
                    continue;
                }
                foreach (($kel['keterangans'] ?? []) as $ket) {
                    if (! is_array($ket)) {
                        continue;
                    }
                    $total += count(is_array($ket['rincians'] ?? null) ? $ket['rincians'] : []);
                }
            }
        }

        return $total;
    }
}
