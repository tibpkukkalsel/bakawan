<?php

namespace App\Services;

use App\Models\KodeRekening;
use App\Models\PptkSubKegiatan;
use App\Models\RincianBelanja;
use App\Models\Spj;
use App\Models\SpjDetail;
use App\Models\SubKegiatan;
use App\Models\TahunAnggaran;
use App\Models\User;

class RealisasiService
{
    public function __construct(
        private readonly BkuPajakService $bkuPajakService,
    ) {}

    /**
     * @return array{
     *     pagu_aktif: float,
     *     realisasi: float,
     *     sisa_anggaran: float,
     *     persen_serapan: float,
     *     rekap_jenis_belanja: array<string, array{pagu: float, realisasi: float, sisa: float, persen: float}>,
     *     rekap_sub_kegiatan: list<array{
     *         sub_kegiatan_id: int,
     *         kode: string,
     *         nama: string,
     *         program_nama: string,
     *         kegiatan_nama: string,
     *         pptk_nama: string,
     *         pagu: float,
     *         realisasi: float,
     *         sisa: float,
     *         persen: float
     *     }>,
     *     rekap_program: list<array{
     *         program_id: int,
     *         kode: string,
     *         nama: string,
     *         pagu: float,
     *         realisasi: float,
     *         sisa: float,
     *         persen: float,
     *         kegiatans: list<array{
     *             kegiatan_id: int,
     *             kode: string,
     *             nama: string,
     *             pagu: float,
     *             realisasi: float,
     *             sisa: float,
     *             persen: float,
     *             sub_kegiatans: list<array{
     *                 sub_kegiatan_id: int,
     *                 kode: string,
     *                 nama: string,
     *                 pptk_nama: string,
     *                 pagu: float,
     *                 realisasi: float,
     *                 sisa: float,
     *                 persen: float
     *             }>
     *         }>
     *     }>,
     *     realisasi_bulanan: array{labels: list<string>, nominal: list<float>, kumulatif: list<float>, persen_kumulatif: list<float>},
     *     realisasi_triwulan: array{labels: list<string>, nominal: list<float>, persen: list<float>},
     *     kas: array{saldo_bank: float, saldo_tunai: float, total_kas: float}|null,
     *     pajak_summary: array{total_dipungut: float, total_sudah_disetor: float, total_belum_disetor: float, count_belum_disetor: int}|null,
     *     tasks: array<string, mixed>
     * }
     */
    public function getDashboardData(?TahunAnggaran $tahunAnggaran, User $user): array
    {
        $isPptkOrStaf = in_array($user->role, ['pptk', 'staf'], true);
        $isFinanceViewer = in_array($user->role, ['admin', 'kpa', 'bendahara'], true);

        if ($tahunAnggaran === null) {
            $emptyPeriode = $this->emptyPeriodeData();

            return [
                'pagu_aktif' => 0.0,
                'realisasi' => 0.0,
                'sisa_anggaran' => 0.0,
                'persen_serapan' => 0.0,
                'rekap_jenis_belanja' => $this->emptyJenisBelanjaMap(),
                'rekap_sub_kegiatan' => [],
                'rekap_program' => [],
                'realisasi_bulanan' => $emptyPeriode['bulanan'],
                'realisasi_triwulan' => $emptyPeriode['triwulan'],
                'kas' => $isFinanceViewer ? ['saldo_bank' => 0.0, 'saldo_tunai' => 0.0, 'total_kas' => 0.0] : null,
                'pajak_summary' => $isFinanceViewer ? ['total_dipungut' => 0.0, 'total_sudah_disetor' => 0.0, 'total_belum_disetor' => 0.0, 'count_belum_disetor' => 0] : null,
                'tasks' => [],
            ];
        }

        $subKegiatanIds = null;
        if ($isPptkOrStaf) {
            $pptkId = $user->getPptkEfektifId();
            $subKegiatanIds = $pptkId !== null
                ? PptkSubKegiatan::query()
                    ->where('tahun_anggaran_id', $tahunAnggaran->id)
                    ->where('pptk_id', $pptkId)
                    ->pluck('sub_kegiatan_id')
                    ->all()
                : [];
        }

        $paguBySub = RincianBelanja::query()
            ->join('keterangan_belanjas', 'keterangan_belanjas.id', '=', 'rincian_belanjas.keterangan_belanja_id')
            ->join('kelompok_belanjas', 'kelompok_belanjas.id', '=', 'keterangan_belanjas.kelompok_belanja_id')
            ->where('kelompok_belanjas.tahun_anggaran_id', $tahunAnggaran->id)
            ->where('rincian_belanjas.is_aktif', true)
            ->when(
                $subKegiatanIds !== null,
                fn ($q) => $subKegiatanIds === [] ? $q->whereRaw('1 = 0') : $q->whereIn('kelompok_belanjas.sub_kegiatan_id', $subKegiatanIds),
            )
            ->groupBy('kelompok_belanjas.sub_kegiatan_id')
            ->selectRaw('kelompok_belanjas.sub_kegiatan_id, COALESCE(SUM(rincian_belanjas.jumlah), 0) as total_pagu')
            ->pluck('total_pagu', 'kelompok_belanjas.sub_kegiatan_id')
            ->all();

        $realisasiBySub = Spj::query()
            ->where('tahun_anggaran_id', $tahunAnggaran->id)
            ->where('status', 'dibayar')
            ->when(
                $subKegiatanIds !== null,
                fn ($q) => $subKegiatanIds === [] ? $q->whereRaw('1 = 0') : $q->whereIn('sub_kegiatan_id', $subKegiatanIds),
            )
            ->groupBy('sub_kegiatan_id')
            ->selectRaw('sub_kegiatan_id, COALESCE(SUM(total_bruto), 0) as total_realisasi')
            ->pluck('total_realisasi', 'sub_kegiatan_id')
            ->all();

        $allSubIds = array_values(array_unique(array_merge(
            array_map('intval', array_keys($paguBySub)),
            array_map('intval', array_keys($realisasiBySub)),
            $subKegiatanIds ?? [],
        )));

        $subKegiatans = $allSubIds !== []
            ? SubKegiatan::query()
                ->with(['kegiatan.program'])
                ->whereIn('id', $allSubIds)
                ->orderBy('kode')
                ->get()
            : collect();

        $pptkMap = PptkSubKegiatan::query()
            ->with('pptk')
            ->where('tahun_anggaran_id', $tahunAnggaran->id)
            ->get()
            ->keyBy('sub_kegiatan_id');

        $rekapSub = [];
        $programMap = [];
        $totalPagu = 0.0;
        $totalRealisasi = 0.0;

        foreach ($subKegiatans as $sub) {
            $pagu = round((float) ($paguBySub[$sub->id] ?? 0.0), 2);
            $realisasi = round((float) ($realisasiBySub[$sub->id] ?? 0.0), 2);
            $sisa = round($pagu - $realisasi, 2);
            $persen = $pagu > 0 ? round(($realisasi / $pagu) * 100, 2) : 0.0;

            $totalPagu = round($totalPagu + $pagu, 2);
            $totalRealisasi = round($totalRealisasi + $realisasi, 2);

            $kegiatan = $sub->kegiatan;
            $program = $kegiatan?->program;
            $programId = (int) ($program?->id ?? 0);
            $kegiatanId = (int) ($kegiatan?->id ?? 0);
            $pptkNama = (string) ($pptkMap->get($sub->id)?->pptk?->name ?? '-');

            $rekapSub[] = [
                'sub_kegiatan_id' => $sub->id,
                'kode' => (string) $sub->kode,
                'nama' => (string) $sub->nama,
                'program_nama' => (string) ($program?->nama ?? '-'),
                'kegiatan_nama' => (string) ($kegiatan?->nama ?? '-'),
                'pptk_nama' => $pptkNama,
                'pagu' => $pagu,
                'realisasi' => $realisasi,
                'sisa' => $sisa,
                'persen' => $persen,
            ];

            if (! isset($programMap[$programId])) {
                $programMap[$programId] = [
                    'program_id' => $programId,
                    'kode' => (string) ($program?->kode ?? '-'),
                    'nama' => (string) ($program?->nama ?? 'Tanpa Program'),
                    'pagu' => 0.0,
                    'realisasi' => 0.0,
                    'sisa' => 0.0,
                    'persen' => 0.0,
                    'kegiatans' => [],
                ];
            }

            if (! isset($programMap[$programId]['kegiatans'][$kegiatanId])) {
                $programMap[$programId]['kegiatans'][$kegiatanId] = [
                    'kegiatan_id' => $kegiatanId,
                    'kode' => (string) ($kegiatan?->kode ?? '-'),
                    'nama' => (string) ($kegiatan?->nama ?? 'Tanpa Kegiatan'),
                    'pagu' => 0.0,
                    'realisasi' => 0.0,
                    'sisa' => 0.0,
                    'persen' => 0.0,
                    'sub_kegiatans' => [],
                ];
            }

            $programMap[$programId]['kegiatans'][$kegiatanId]['sub_kegiatans'][] = [
                'sub_kegiatan_id' => $sub->id,
                'kode' => (string) $sub->kode,
                'nama' => (string) $sub->nama,
                'pptk_nama' => $pptkNama,
                'pagu' => $pagu,
                'realisasi' => $realisasi,
                'sisa' => $sisa,
                'persen' => $persen,
            ];

            $programMap[$programId]['kegiatans'][$kegiatanId]['pagu'] = round($programMap[$programId]['kegiatans'][$kegiatanId]['pagu'] + $pagu, 2);
            $programMap[$programId]['kegiatans'][$kegiatanId]['realisasi'] = round($programMap[$programId]['kegiatans'][$kegiatanId]['realisasi'] + $realisasi, 2);
            $programMap[$programId]['pagu'] = round($programMap[$programId]['pagu'] + $pagu, 2);
            $programMap[$programId]['realisasi'] = round($programMap[$programId]['realisasi'] + $realisasi, 2);
        }

        $rekapProgram = [];
        foreach ($programMap as $prog) {
            $kegiatanList = array_values($prog['kegiatans']);
            usort($kegiatanList, fn (array $a, array $b): int => strcmp($a['kode'], $b['kode']));

            foreach ($kegiatanList as &$keg) {
                $keg['sisa'] = round($keg['pagu'] - $keg['realisasi'], 2);
                $keg['persen'] = $keg['pagu'] > 0 ? round(($keg['realisasi'] / $keg['pagu']) * 100, 2) : 0.0;
            }
            unset($keg);

            $prog['kegiatans'] = $kegiatanList;
            $prog['sisa'] = round($prog['pagu'] - $prog['realisasi'], 2);
            $prog['persen'] = $prog['pagu'] > 0 ? round(($prog['realisasi'] / $prog['pagu']) * 100, 2) : 0.0;
            $rekapProgram[] = $prog;
        }
        usort($rekapProgram, fn (array $a, array $b): int => strcmp($a['kode'], $b['kode']));

        $rekapJenis = $this->getRekapJenisBelanja($tahunAnggaran->id, $subKegiatanIds);
        $periodeData = $this->getRekapPeriode($tahunAnggaran->id, $subKegiatanIds, $totalPagu);

        $kas = $isFinanceViewer ? $this->bkuPajakService->getSaldoKas($tahunAnggaran->id) : null;
        $pajakSummary = $isFinanceViewer ? $this->bkuPajakService->getPajakSummary($tahunAnggaran->id) : null;
        $tasks = $this->getRoleTasks($tahunAnggaran, $user);

        return [
            'pagu_aktif' => $totalPagu,
            'realisasi' => $totalRealisasi,
            'sisa_anggaran' => round($totalPagu - $totalRealisasi, 2),
            'persen_serapan' => $totalPagu > 0 ? round(($totalRealisasi / $totalPagu) * 100, 2) : 0.0,
            'rekap_jenis_belanja' => $rekapJenis,
            'rekap_sub_kegiatan' => $rekapSub,
            'rekap_program' => $rekapProgram,
            'realisasi_bulanan' => $periodeData['bulanan'],
            'realisasi_triwulan' => $periodeData['triwulan'],
            'kas' => $kas,
            'pajak_summary' => $pajakSummary,
            'tasks' => $tasks,
        ];
    }

    /**
     * @return array{
     *     sub_kegiatans: list<array{
     *         sub_kegiatan_id: int,
     *         kode: string,
     *         nama: string,
     *         program_nama: string,
     *         kegiatan_nama: string,
     *         pptk_nama: string,
     *         pagu: float,
     *         realisasi: float,
     *         sisa: float,
     *         persen: float,
     *         koefisien: float,
     *         realisasi_koefisien: float,
     *         sisa_koefisien: float,
     *         persen_koefisien: float,
     *         rekenings: list<array{
     *             kode_rekening_id: int,
     *             kode: string,
     *             nama: string,
     *             jenis_belanja: string,
     *             pagu: float,
     *             realisasi: float,
     *             sisa: float,
     *             persen: float,
     *             koefisien: float,
     *             realisasi_koefisien: float,
     *             sisa_koefisien: float,
     *             persen_koefisien: float,
     *             rincians: list<array{
     *                 rincian_id: int,
     *                 kelompok_nama: string,
     *                 keterangan_nama: string,
     *                 uraian: string,
     *                 spesifikasi: string|null,
     *                 satuan: string|null,
     *                 pagu: float,
     *                 realisasi: float,
     *                 sisa: float,
     *                 persen: float,
     *                 koefisien: float,
     *                 realisasi_koefisien: float,
     *                 sisa_koefisien: float,
     *                 persen_koefisien: float
     *             }>,
     *             kelompoks: list<array{
     *                 kelompok_id: int,
     *                 nama: string,
     *                 pagu: float,
     *                 realisasi: float,
     *                 sisa: float,
     *                 persen: float,
     *                 koefisien: float,
     *                 realisasi_koefisien: float,
     *                 sisa_koefisien: float,
     *                 persen_koefisien: float,
     *                 keterangans: list<array{
     *                     keterangan_id: int,
     *                     nama: string,
     *                     pagu: float,
     *                     realisasi: float,
     *                     sisa: float,
     *                     persen: float,
     *                     koefisien: float,
     *                     realisasi_koefisien: float,
     *                     sisa_koefisien: float,
     *                     persen_koefisien: float,
     *                     rincians: list<array{
     *                         rincian_id: int,
     *                         uraian: string,
     *                         spesifikasi: string|null,
     *                         satuan: string|null,
     *                         pagu: float,
     *                         realisasi: float,
     *                         sisa: float,
     *                         persen: float,
     *                         koefisien: float,
     *                         realisasi_koefisien: float,
     *                         sisa_koefisien: float,
     *                         persen_koefisien: float
     *                     }>
     *                 }>
     *             }>
     *         }>
     *     }>,
     *     total_pagu: float,
     *     total_realisasi: float,
     *     total_sisa: float,
     *     persen_serapan: float,
     *     total_koefisien: float,
     *     total_realisasi_koefisien: float,
     *     total_sisa_koefisien: float,
     *     persen_koefisien: float
     * }
     */
    public function getMonitoringHierarchy(?TahunAnggaran $tahunAnggaran): array
    {
        if ($tahunAnggaran === null) {
            return [
                'sub_kegiatans' => [],
                'total_pagu' => 0.0,
                'total_realisasi' => 0.0,
                'total_sisa' => 0.0,
                'persen_serapan' => 0.0,
                'total_koefisien' => 0.0,
                'total_realisasi_koefisien' => 0.0,
                'total_sisa_koefisien' => 0.0,
                'persen_koefisien' => 0.0,
            ];
        }

        $paidByRincian = SpjDetail::query()
            ->join('spjs', 'spjs.id', '=', 'spj_details.spj_id')
            ->where('spjs.tahun_anggaran_id', $tahunAnggaran->id)
            ->where('spjs.status', 'dibayar')
            ->groupBy('spj_details.rincian_belanja_id')
            ->selectRaw('spj_details.rincian_belanja_id, COALESCE(SUM(spj_details.jumlah), 0) as total_realisasi, COALESCE(SUM(spj_details.volume), 0) as total_realisasi_koefisien')
            ->get()
            ->keyBy('rincian_belanja_id');

        $paidRincianIds = $paidByRincian->keys()->map(fn ($id): int => (int) $id)->all();

        $rincianRows = RincianBelanja::query()
            ->join('keterangan_belanjas', 'keterangan_belanjas.id', '=', 'rincian_belanjas.keterangan_belanja_id')
            ->join('kelompok_belanjas', 'kelompok_belanjas.id', '=', 'keterangan_belanjas.kelompok_belanja_id')
            ->where('kelompok_belanjas.tahun_anggaran_id', $tahunAnggaran->id)
            ->where(function ($query) use ($paidRincianIds): void {
                $query->where('rincian_belanjas.is_aktif', true);
                if ($paidRincianIds !== []) {
                    $query->orWhereIn('rincian_belanjas.id', $paidRincianIds);
                }
            })
            ->orderBy('kelompok_belanjas.id')
            ->orderBy('keterangan_belanjas.id')
            ->orderBy('rincian_belanjas.id')
            ->get([
                'kelompok_belanjas.id as kelompok_id',
                'kelompok_belanjas.sub_kegiatan_id',
                'kelompok_belanjas.kode_rekening_id',
                'kelompok_belanjas.nama as kelompok_nama',
                'keterangan_belanjas.id as keterangan_id',
                'keterangan_belanjas.nama as keterangan_nama',
                'rincian_belanjas.id as rincian_id',
                'rincian_belanjas.uraian',
                'rincian_belanjas.spesifikasi',
                'rincian_belanjas.satuan',
                'rincian_belanjas.volume',
                'rincian_belanjas.jumlah',
                'rincian_belanjas.is_aktif',
            ]);

        $subRekBuckets = [];
        $subIds = [];
        $rekIds = [];

        foreach ($rincianRows as $row) {
            $subId = (int) $row->sub_kegiatan_id;
            $rekId = (int) $row->kode_rekening_id;
            $kelompokId = (int) $row->kelompok_id;
            $keteranganId = (int) $row->keterangan_id;
            $rincianId = (int) $row->rincian_id;
            $subIds[$subId] = $subId;
            $rekIds[$rekId] = $rekId;

            $isAktif = (bool) $row->is_aktif;
            $pagu = $isAktif ? round((float) $row->jumlah, 2) : 0.0;
            $koef = $isAktif ? round((float) $row->volume, 2) : 0.0;

            $paid = $paidByRincian->get($rincianId);
            $realisasi = $paid !== null ? round((float) $paid->total_realisasi, 2) : 0.0;
            $realKoef = $paid !== null ? round((float) $paid->total_realisasi_koefisien, 2) : 0.0;

            $sisa = round($pagu - $realisasi, 2);
            $sisaKoef = round($koef - $realKoef, 2);

            if (! isset($subRekBuckets[$subId][$rekId])) {
                $subRekBuckets[$subId][$rekId] = [
                    'pagu' => 0.0,
                    'realisasi' => 0.0,
                    'koefisien' => 0.0,
                    'realisasi_koefisien' => 0.0,
                    'rincians' => [],
                    'kelompoks' => [],
                ];
            }

            $itemPayload = [
                'rincian_id' => $rincianId,
                'uraian' => (string) $row->uraian,
                'spesifikasi' => $row->spesifikasi !== null ? (string) $row->spesifikasi : null,
                'satuan' => $row->satuan !== null ? (string) $row->satuan : null,
                'pagu' => $pagu,
                'realisasi' => $realisasi,
                'sisa' => $sisa,
                'persen' => $pagu > 0 ? round(($realisasi / $pagu) * 100, 2) : 0.0,
                'koefisien' => $koef,
                'realisasi_koefisien' => $realKoef,
                'sisa_koefisien' => $sisaKoef,
                'persen_koefisien' => $koef > 0 ? round(($realKoef / $koef) * 100, 2) : 0.0,
            ];

            $subRekBuckets[$subId][$rekId]['pagu'] = round($subRekBuckets[$subId][$rekId]['pagu'] + $pagu, 2);
            $subRekBuckets[$subId][$rekId]['realisasi'] = round($subRekBuckets[$subId][$rekId]['realisasi'] + $realisasi, 2);
            $subRekBuckets[$subId][$rekId]['koefisien'] = round($subRekBuckets[$subId][$rekId]['koefisien'] + $koef, 2);
            $subRekBuckets[$subId][$rekId]['realisasi_koefisien'] = round($subRekBuckets[$subId][$rekId]['realisasi_koefisien'] + $realKoef, 2);
            $subRekBuckets[$subId][$rekId]['rincians'][] = array_merge($itemPayload, [
                'kelompok_nama' => (string) $row->kelompok_nama,
                'keterangan_nama' => (string) $row->keterangan_nama,
            ]);

            if (! isset($subRekBuckets[$subId][$rekId]['kelompoks'][$kelompokId])) {
                $subRekBuckets[$subId][$rekId]['kelompoks'][$kelompokId] = [
                    'kelompok_id' => $kelompokId,
                    'nama' => (string) $row->kelompok_nama,
                    'pagu' => 0.0,
                    'realisasi' => 0.0,
                    'sisa' => 0.0,
                    'persen' => 0.0,
                    'koefisien' => 0.0,
                    'realisasi_koefisien' => 0.0,
                    'sisa_koefisien' => 0.0,
                    'persen_koefisien' => 0.0,
                    'keterangans' => [],
                ];
            }

            if (! isset($subRekBuckets[$subId][$rekId]['kelompoks'][$kelompokId]['keterangans'][$keteranganId])) {
                $subRekBuckets[$subId][$rekId]['kelompoks'][$kelompokId]['keterangans'][$keteranganId] = [
                    'keterangan_id' => $keteranganId,
                    'nama' => (string) $row->keterangan_nama,
                    'pagu' => 0.0,
                    'realisasi' => 0.0,
                    'sisa' => 0.0,
                    'persen' => 0.0,
                    'koefisien' => 0.0,
                    'realisasi_koefisien' => 0.0,
                    'sisa_koefisien' => 0.0,
                    'persen_koefisien' => 0.0,
                    'rincians' => [],
                ];
            }

            $kelRef = &$subRekBuckets[$subId][$rekId]['kelompoks'][$kelompokId];
            $kelRef['pagu'] = round($kelRef['pagu'] + $pagu, 2);
            $kelRef['realisasi'] = round($kelRef['realisasi'] + $realisasi, 2);
            $kelRef['koefisien'] = round($kelRef['koefisien'] + $koef, 2);
            $kelRef['realisasi_koefisien'] = round($kelRef['realisasi_koefisien'] + $realKoef, 2);

            $ketRef = &$kelRef['keterangans'][$keteranganId];
            $ketRef['pagu'] = round($ketRef['pagu'] + $pagu, 2);
            $ketRef['realisasi'] = round($ketRef['realisasi'] + $realisasi, 2);
            $ketRef['koefisien'] = round($ketRef['koefisien'] + $koef, 2);
            $ketRef['realisasi_koefisien'] = round($ketRef['realisasi_koefisien'] + $realKoef, 2);
            $ketRef['rincians'][] = $itemPayload;
            unset($kelRef, $ketRef);
        }

        $subKegiatans = $subIds !== []
            ? SubKegiatan::query()->with(['kegiatan.program'])->whereIn('id', array_values($subIds))->orderBy('kode')->get()
            : collect();
        $rekenings = $rekIds !== []
            ? KodeRekening::query()->whereIn('id', array_values($rekIds))->orderBy('kode')->get()->keyBy('id')
            : collect();
        $pptkMap = PptkSubKegiatan::query()->with('pptk')->where('tahun_anggaran_id', $tahunAnggaran->id)->get()->keyBy('sub_kegiatan_id');

        $resultSubs = [];
        $grandPagu = 0.0;
        $grandRealisasi = 0.0;
        $grandKoef = 0.0;
        $grandRealKoef = 0.0;

        foreach ($subKegiatans as $sub) {
            $rekItems = [];
            $subPagu = 0.0;
            $subRealisasi = 0.0;
            $subKoef = 0.0;
            $subRealKoef = 0.0;

            $rekMapForSub = $subRekBuckets[$sub->id] ?? [];
            uksort($rekMapForSub, function (int $a, int $b) use ($rekenings): int {
                return strcmp((string) ($rekenings->get($a)?->kode ?? ''), (string) ($rekenings->get($b)?->kode ?? ''));
            });

            foreach ($rekMapForSub as $rekId => $bucket) {
                $rek = $rekenings->get($rekId);
                $pagu = $bucket['pagu'];
                $realisasi = $bucket['realisasi'];
                $sisa = round($pagu - $realisasi, 2);
                $persen = $pagu > 0 ? round(($realisasi / $pagu) * 100, 2) : 0.0;

                $koef = $bucket['koefisien'];
                $realKoef = $bucket['realisasi_koefisien'];
                $sisaKoef = round($koef - $realKoef, 2);
                $persenKoef = $koef > 0 ? round(($realKoef / $koef) * 100, 2) : 0.0;

                $subPagu = round($subPagu + $pagu, 2);
                $subRealisasi = round($subRealisasi + $realisasi, 2);
                $subKoef = round($subKoef + $koef, 2);
                $subRealKoef = round($subRealKoef + $realKoef, 2);

                $kelompokList = [];
                foreach ($bucket['kelompoks'] as $kel) {
                    $kel['sisa'] = round($kel['pagu'] - $kel['realisasi'], 2);
                    $kel['persen'] = $kel['pagu'] > 0 ? round(($kel['realisasi'] / $kel['pagu']) * 100, 2) : 0.0;
                    $kel['sisa_koefisien'] = round($kel['koefisien'] - $kel['realisasi_koefisien'], 2);
                    $kel['persen_koefisien'] = $kel['koefisien'] > 0 ? round(($kel['realisasi_koefisien'] / $kel['koefisien']) * 100, 2) : 0.0;

                    $ketList = [];
                    foreach ($kel['keterangans'] as $ket) {
                        $ket['sisa'] = round($ket['pagu'] - $ket['realisasi'], 2);
                        $ket['persen'] = $ket['pagu'] > 0 ? round(($ket['realisasi'] / $ket['pagu']) * 100, 2) : 0.0;
                        $ket['sisa_koefisien'] = round($ket['koefisien'] - $ket['realisasi_koefisien'], 2);
                        $ket['persen_koefisien'] = $ket['koefisien'] > 0 ? round(($ket['realisasi_koefisien'] / $ket['koefisien']) * 100, 2) : 0.0;
                        $ketList[] = $ket;
                    }
                    $kel['keterangans'] = $ketList;
                    $kelompokList[] = $kel;
                }

                $rekItems[] = [
                    'kode_rekening_id' => $rekId,
                    'kode' => (string) ($rek?->kode ?? '-'),
                    'nama' => (string) ($rek?->nama ?? '-'),
                    'jenis_belanja' => (string) ($rek?->jenis_belanja ?? '-'),
                    'pagu' => $pagu,
                    'realisasi' => $realisasi,
                    'sisa' => $sisa,
                    'persen' => $persen,
                    'koefisien' => $koef,
                    'realisasi_koefisien' => $realKoef,
                    'sisa_koefisien' => $sisaKoef,
                    'persen_koefisien' => $persenKoef,
                    'rincians' => $bucket['rincians'],
                    'kelompoks' => $kelompokList,
                ];
            }

            $grandPagu = round($grandPagu + $subPagu, 2);
            $grandRealisasi = round($grandRealisasi + $subRealisasi, 2);
            $grandKoef = round($grandKoef + $subKoef, 2);
            $grandRealKoef = round($grandRealKoef + $subRealKoef, 2);

            $resultSubs[] = [
                'sub_kegiatan_id' => $sub->id,
                'kode' => (string) $sub->kode,
                'nama' => (string) $sub->nama,
                'program_nama' => (string) ($sub->kegiatan?->program?->nama ?? '-'),
                'kegiatan_nama' => (string) ($sub->kegiatan?->nama ?? '-'),
                'pptk_nama' => (string) ($pptkMap->get($sub->id)?->pptk?->name ?? '-'),
                'pagu' => $subPagu,
                'realisasi' => $subRealisasi,
                'sisa' => round($subPagu - $subRealisasi, 2),
                'persen' => $subPagu > 0 ? round(($subRealisasi / $subPagu) * 100, 2) : 0.0,
                'koefisien' => $subKoef,
                'realisasi_koefisien' => $subRealKoef,
                'sisa_koefisien' => round($subKoef - $subRealKoef, 2),
                'persen_koefisien' => $subKoef > 0 ? round(($subRealKoef / $subKoef) * 100, 2) : 0.0,
                'rekenings' => $rekItems,
            ];
        }

        return [
            'sub_kegiatans' => $resultSubs,
            'total_pagu' => $grandPagu,
            'total_realisasi' => $grandRealisasi,
            'total_sisa' => round($grandPagu - $grandRealisasi, 2),
            'persen_serapan' => $grandPagu > 0 ? round(($grandRealisasi / $grandPagu) * 100, 2) : 0.0,
            'total_koefisien' => $grandKoef,
            'total_realisasi_koefisien' => $grandRealKoef,
            'total_sisa_koefisien' => round($grandKoef - $grandRealKoef, 2),
            'persen_koefisien' => $grandKoef > 0 ? round(($grandRealKoef / $grandKoef) * 100, 2) : 0.0,
        ];
    }

    /**
     * @param  list<int>|null  $subKegiatanIds
     * @return array<string, array{pagu: float, realisasi: float, sisa: float, persen: float}>
     */
    private function getRekapJenisBelanja(int $tahunAnggaranId, ?array $subKegiatanIds): array
    {
        $map = $this->emptyJenisBelanjaMap();

        $paguRows = RincianBelanja::query()
            ->join('keterangan_belanjas', 'keterangan_belanjas.id', '=', 'rincian_belanjas.keterangan_belanja_id')
            ->join('kelompok_belanjas', 'kelompok_belanjas.id', '=', 'keterangan_belanjas.kelompok_belanja_id')
            ->join('kode_rekenings', 'kode_rekenings.id', '=', 'kelompok_belanjas.kode_rekening_id')
            ->where('kelompok_belanjas.tahun_anggaran_id', $tahunAnggaranId)
            ->where('rincian_belanjas.is_aktif', true)
            ->when(
                $subKegiatanIds !== null,
                fn ($q) => $subKegiatanIds === [] ? $q->whereRaw('1 = 0') : $q->whereIn('kelompok_belanjas.sub_kegiatan_id', $subKegiatanIds),
            )
            ->groupBy('kode_rekenings.jenis_belanja')
            ->selectRaw('kode_rekenings.jenis_belanja, COALESCE(SUM(rincian_belanjas.jumlah), 0) as total_pagu')
            ->pluck('total_pagu', 'kode_rekenings.jenis_belanja')
            ->all();

        $realisasiRows = SpjDetail::query()
            ->join('spjs', 'spjs.id', '=', 'spj_details.spj_id')
            ->join('rincian_belanjas', 'rincian_belanjas.id', '=', 'spj_details.rincian_belanja_id')
            ->join('keterangan_belanjas', 'keterangan_belanjas.id', '=', 'rincian_belanjas.keterangan_belanja_id')
            ->join('kelompok_belanjas', 'kelompok_belanjas.id', '=', 'keterangan_belanjas.kelompok_belanja_id')
            ->join('kode_rekenings', 'kode_rekenings.id', '=', 'kelompok_belanjas.kode_rekening_id')
            ->where('spjs.tahun_anggaran_id', $tahunAnggaranId)
            ->where('spjs.status', 'dibayar')
            ->when(
                $subKegiatanIds !== null,
                fn ($q) => $subKegiatanIds === [] ? $q->whereRaw('1 = 0') : $q->whereIn('kelompok_belanjas.sub_kegiatan_id', $subKegiatanIds),
            )
            ->groupBy('kode_rekenings.jenis_belanja')
            ->selectRaw('kode_rekenings.jenis_belanja, COALESCE(SUM(spj_details.jumlah), 0) as total_realisasi')
            ->pluck('total_realisasi', 'kode_rekenings.jenis_belanja')
            ->all();

        foreach ($map as $jenis => &$row) {
            $pagu = round((float) ($paguRows[$jenis] ?? 0.0), 2);
            $realisasi = round((float) ($realisasiRows[$jenis] ?? 0.0), 2);
            $row = [
                'pagu' => $pagu,
                'realisasi' => $realisasi,
                'sisa' => round($pagu - $realisasi, 2),
                'persen' => $pagu > 0 ? round(($realisasi / $pagu) * 100, 2) : 0.0,
            ];
        }

        return $map;
    }

    /**
     * @param  list<int>|null  $subKegiatanIds
     * @return array{
     *     bulanan: array{labels: list<string>, nominal: list<float>, kumulatif: list<float>, persen_kumulatif: list<float>},
     *     triwulan: array{labels: list<string>, nominal: list<float>, persen: list<float>}
     * }
     */
    private function getRekapPeriode(int $tahunAnggaranId, ?array $subKegiatanIds, float $totalPagu): array
    {
        $bulananNominal = array_fill(1, 12, 0.0);
        $triwulanNominal = array_fill(1, 4, 0.0);

        $spjs = Spj::query()
            ->where('tahun_anggaran_id', $tahunAnggaranId)
            ->where('status', 'dibayar')
            ->when(
                $subKegiatanIds !== null,
                fn ($q) => $subKegiatanIds === [] ? $q->whereRaw('1 = 0') : $q->whereIn('sub_kegiatan_id', $subKegiatanIds),
            )
            ->get(['dibayar_at', 'tanggal_spj', 'total_bruto']);

        foreach ($spjs as $spj) {
            $date = $spj->dibayar_at ?? $spj->tanggal_spj;
            if ($date === null) {
                continue;
            }

            $month = max(1, min(12, (int) $date->month));
            $quarter = (int) ceil($month / 3);
            $amount = round((float) $spj->total_bruto, 2);

            $bulananNominal[$month] = round($bulananNominal[$month] + $amount, 2);
            $triwulanNominal[$quarter] = round($triwulanNominal[$quarter] + $amount, 2);
        }

        $kumulatifList = [];
        $persenKumulatifList = [];
        $running = 0.0;

        for ($m = 1; $m <= 12; $m++) {
            $running = round($running + $bulananNominal[$m], 2);
            $kumulatifList[] = $running;
            $persenKumulatifList[] = $totalPagu > 0 ? round(($running / $totalPagu) * 100, 2) : 0.0;
        }

        $triwulanPersen = [];
        for ($q = 1; $q <= 4; $q++) {
            $triwulanPersen[] = $totalPagu > 0 ? round(($triwulanNominal[$q] / $totalPagu) * 100, 2) : 0.0;
        }

        return [
            'bulanan' => [
                'labels' => ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'],
                'nominal' => array_values($bulananNominal),
                'kumulatif' => $kumulatifList,
                'persen_kumulatif' => $persenKumulatifList,
            ],
            'triwulan' => [
                'labels' => ['Triwulan I', 'Triwulan II', 'Triwulan III', 'Triwulan IV'],
                'nominal' => array_values($triwulanNominal),
                'persen' => $triwulanPersen,
            ],
        ];
    }

    /**
     * @return array{
     *     bulanan: array{labels: list<string>, nominal: list<float>, kumulatif: list<float>, persen_kumulatif: list<float>},
     *     triwulan: array{labels: list<string>, nominal: list<float>, persen: list<float>}
     * }
     */
    private function emptyPeriodeData(): array
    {
        return [
            'bulanan' => [
                'labels' => ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'],
                'nominal' => array_fill(0, 12, 0.0),
                'kumulatif' => array_fill(0, 12, 0.0),
                'persen_kumulatif' => array_fill(0, 12, 0.0),
            ],
            'triwulan' => [
                'labels' => ['Triwulan I', 'Triwulan II', 'Triwulan III', 'Triwulan IV'],
                'nominal' => array_fill(0, 4, 0.0),
                'persen' => array_fill(0, 4, 0.0),
            ],
        ];
    }

    /**
     * @return array<string, array{pagu: float, realisasi: float, sisa: float, persen: float}>
     */
    private function emptyJenisBelanjaMap(): array
    {
        $map = [];
        foreach (KodeRekening::JENIS_BELANJA as $jenis) {
            $map[$jenis] = [
                'pagu' => 0.0,
                'realisasi' => 0.0,
                'sisa' => 0.0,
                'persen' => 0.0,
            ];
        }

        return $map;
    }

    /**
     * @return array{
     *     badge_count: int,
     *     items: list<array{
     *         title: string,
     *         subtitle: string,
     *         url: string,
     *         icon: string,
     *         color: string,
     *         active: bool
     *     }>
     * }
     */
    public function getNavbarNotifications(?TahunAnggaran $tahunAnggaran, ?User $user): array
    {
        if ($tahunAnggaran === null || $user === null) {
            return ['badge_count' => 0, 'items' => []];
        }

        $tasks = $this->getRoleTasks($tahunAnggaran, $user);

        if ($user->role === 'kpa') {
            $spjCount = (int) ($tasks['spj_menunggu_kpa'] ?? 0);
            $anggaranPending = (bool) ($tasks['anggaran_menunggu_kpa'] ?? false);
            $statusAnggaran = strtoupper(str_replace('_', ' ', (string) ($tasks['anggaran_status'] ?? '-')));

            return [
                'badge_count' => $spjCount + ($anggaranPending ? 1 : 0),
                'items' => [
                    [
                        'title' => "{$spjCount} SPJ Menunggu Persetujuan",
                        'subtitle' => $spjCount > 0 ? 'Klik untuk memeriksa pengajuan SPJ' : 'Belum ada pengajuan SPJ baru',
                        'url' => route('kpa.persetujuan-spj'),
                        'icon' => 'bx-file',
                        'color' => $spjCount > 0 ? 'warning' : 'secondary',
                        'active' => $spjCount > 0,
                    ],
                    [
                        'title' => "Status Anggaran TA {$tahunAnggaran->tahun}",
                        'subtitle' => "Status saat ini: {$statusAnggaran}",
                        'url' => route('kpa.persetujuan-anggaran'),
                        'icon' => 'bx-lock-alt',
                        'color' => $anggaranPending ? 'warning' : 'secondary',
                        'active' => $anggaranPending,
                    ],
                ],
            ];
        }

        if ($user->role === 'bendahara') {
            $siapBayar = (int) ($tasks['spj_siap_bayar'] ?? 0);
            $pajakCount = (int) ($tasks['pajak_belum_disetor_count'] ?? 0);

            return [
                'badge_count' => $siapBayar + $pajakCount,
                'items' => [
                    [
                        'title' => "{$siapBayar} SPJ Siap Dibayar",
                        'subtitle' => $siapBayar > 0 ? 'Disetujui KPA, lanjutkan pembayaran' : 'Tidak ada antrean SPJ siap bayar',
                        'url' => route('bendahara.antrean-spj'),
                        'icon' => 'bx-wallet',
                        'color' => $siapBayar > 0 ? 'primary' : 'secondary',
                        'active' => $siapBayar > 0,
                    ],
                    [
                        'title' => "{$pajakCount} Item Pajak Belum Disetor",
                        'subtitle' => $pajakCount > 0 ? 'Input ID Billing & NTPN penyetoran' : 'Seluruh pajak sudah disetor',
                        'url' => route('bendahara.rekap-pajak'),
                        'icon' => 'bx-receipt',
                        'color' => $pajakCount > 0 ? 'warning' : 'secondary',
                        'active' => $pajakCount > 0,
                    ],
                ],
            ];
        }

        if (in_array($user->role, ['pptk', 'staf'], true)) {
            $ditolak = (int) ($tasks['spj_ditolak'] ?? 0);
            $targetRoute = $user->role === 'pptk' ? route('pptk.pengajuan-spj') : route('staf.pengajuan-spj');

            return [
                'badge_count' => $ditolak,
                'items' => [
                    [
                        'title' => "{$ditolak} SPJ Ditolak Perlu Revisi",
                        'subtitle' => $ditolak > 0 ? 'Periksa catatan penolakan KPA/Bendahara' : 'Tidak ada SPJ yang ditolak',
                        'url' => $targetRoute,
                        'icon' => 'bx-error-circle',
                        'color' => $ditolak > 0 ? 'danger' : 'secondary',
                        'active' => $ditolak > 0,
                    ],
                ],
            ];
        }

        $menungguKpa = (int) ($tasks['spj_menunggu_kpa'] ?? 0);
        $siapBayar = (int) ($tasks['spj_siap_bayar'] ?? 0);

        return [
            'badge_count' => $menungguKpa + $siapBayar,
            'items' => [
                [
                    'title' => "{$menungguKpa} SPJ Menunggu KPA",
                    'subtitle' => 'Pantau daftar SPJ berstatus diajukan',
                    'url' => route('spj.index', ['status' => 'diajukan_kpa']),
                    'icon' => 'bx-file',
                    'color' => $menungguKpa > 0 ? 'warning' : 'secondary',
                    'active' => $menungguKpa > 0,
                ],
                [
                    'title' => "{$siapBayar} SPJ Siap Dibayar",
                    'subtitle' => 'Pantau daftar SPJ disetujui KPA',
                    'url' => route('spj.index', ['status' => 'disetujui_kpa']),
                    'icon' => 'bx-wallet',
                    'color' => $siapBayar > 0 ? 'primary' : 'secondary',
                    'active' => $siapBayar > 0,
                ],
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function getRoleTasks(TahunAnggaran $tahunAnggaran, User $user): array
    {
        if ($user->role === 'kpa') {
            return [
                'spj_menunggu_kpa' => Spj::query()
                    ->where('tahun_anggaran_id', $tahunAnggaran->id)
                    ->where('status', 'diajukan_kpa')
                    ->count(),
                'anggaran_menunggu_kpa' => $tahunAnggaran->status === 'menunggu_kpa',
                'anggaran_status' => $tahunAnggaran->status,
            ];
        }

        if ($user->role === 'bendahara') {
            $pajakSummary = $this->bkuPajakService->getPajakSummary($tahunAnggaran->id);

            return [
                'spj_siap_bayar' => Spj::query()
                    ->where('tahun_anggaran_id', $tahunAnggaran->id)
                    ->where('status', 'disetujui_kpa')
                    ->count(),
                'pajak_belum_disetor_count' => $pajakSummary['count_belum_disetor'],
            ];
        }

        if (in_array($user->role, ['pptk', 'staf'], true)) {
            $pptkId = $user->getPptkEfektifId();
            $ditolakCount = $pptkId !== null
                ? Spj::query()
                    ->where('tahun_anggaran_id', $tahunAnggaran->id)
                    ->where('pptk_id', $pptkId)
                    ->whereIn('status', ['ditolak_kpa', 'ditolak_bendahara'])
                    ->count()
                : 0;

            return [
                'spj_ditolak' => $ditolakCount,
            ];
        }

        return [
            'spj_menunggu_kpa' => Spj::query()
                ->where('tahun_anggaran_id', $tahunAnggaran->id)
                ->where('status', 'diajukan_kpa')
                ->count(),
            'spj_siap_bayar' => Spj::query()
                ->where('tahun_anggaran_id', $tahunAnggaran->id)
                ->where('status', 'disetujui_kpa')
                ->count(),
        ];
    }
}
