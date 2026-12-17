<?php

namespace App\Services;

use App\Models\KelompokBelanja;
use App\Models\KeteranganBelanja;
use App\Models\KodeRekening;
use App\Models\PptkSubKegiatan;
use App\Models\SubKegiatan;
use App\Models\TahunAnggaran;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;

class AnggaranService
{
    public function getSessionTahunAnggaran(Request $request): ?TahunAnggaran
    {
        $id = (int) ($request->session()->get('tahun_anggaran_id')
            ?? TahunAnggaran::aktif()->value('id'));

        return $id > 0 ? TahunAnggaran::query()->find($id) : null;
    }

    /**
     * @return Collection<int, SubKegiatan>
     */
    public function accessibleSubKegiatans(User $user, int $tahunAnggaranId): Collection
    {
        $query = SubKegiatan::query()
            ->with(['kegiatan.program'])
            ->orderBy('kode');

        if ($user->role === 'pptk') {
            $query->whereHas(
                'pptkSubKegiatans',
                fn ($subQuery) => $subQuery
                    ->where('tahun_anggaran_id', $tahunAnggaranId)
                    ->where('pptk_id', $user->id),
            );
        }

        return $query->get();
    }

    public function authorizeSubKegiatan(User $user, int $tahunAnggaranId, int $subKegiatanId): void
    {
        if ($user->role === 'admin') {
            return;
        }

        if ($user->role === 'pptk') {
            $owns = PptkSubKegiatan::query()
                ->where('tahun_anggaran_id', $tahunAnggaranId)
                ->where('sub_kegiatan_id', $subKegiatanId)
                ->where('pptk_id', $user->id)
                ->exists();

            abort_unless($owns, 403, 'Anda tidak memiliki akses ke Sub Kegiatan ini pada Tahun Anggaran aktif.');

            return;
        }

        abort(403, 'Anda tidak memiliki hak akses untuk mengubah anggaran.');
    }

    public function authorizeEditableTahun(TahunAnggaran $tahunAnggaran): void
    {
        abort_unless(
            $tahunAnggaran->bisaDiedit(),
            403,
            'Anggaran tidak dapat diubah karena berstatus '.$tahunAnggaran->status.'.',
        );
    }

    public function recalculateFromKeterangan(KeteranganBelanja $keterangan): void
    {
        $subtotal = (float) $keterangan->rincianBelanjas()
            ->where('is_aktif', true)
            ->sum('jumlah');

        $keterangan->update([
            'subtotal' => round($subtotal, 2),
        ]);

        if ($keterangan->kelompokBelanja !== null) {
            $this->recalculateKelompok($keterangan->kelompokBelanja);
        }
    }

    public function recalculateKelompok(KelompokBelanja $kelompok): void
    {
        $subtotal = (float) $kelompok->keteranganBelanjas()->sum('subtotal');

        $kelompok->update([
            'subtotal' => round($subtotal, 2),
        ]);
    }

    /**
     * @param  Collection<int, SubKegiatan>  $subKegiatans
     * @return array{
     *     sub_kegiatan_trees: list<array{
     *         sub_kegiatan: SubKegiatan,
     *         pptk_nama: string|null,
     *         total_pagu: float,
     *         rekenings: list<array{
     *             kode_rekening: KodeRekening,
     *             total_pagu: float,
     *             kelompoks: list<KelompokBelanja>
     *         }>
     *     }>,
     *     rekap_jenis_belanja: array<string, float>,
     *     total_pagu_keseluruhan: float
     * }
     */
    public function buildHierarchyData(int $tahunAnggaranId, Collection $subKegiatans): array
    {
        $subIds = $subKegiatans->pluck('id')->all();

        $kelompoks = KelompokBelanja::query()
            ->with([
                'kodeRekening',
                'keteranganBelanjas' => fn ($query) => $query->orderBy('id'),
                'keteranganBelanjas.rincianBelanjas' => fn ($query) => $query->orderBy('id'),
            ])
            ->where('tahun_anggaran_id', $tahunAnggaranId)
            ->whereIn('sub_kegiatan_id', $subIds !== [] ? $subIds : [0])
            ->orderBy('id')
            ->get()
            ->groupBy('sub_kegiatan_id');

        $pptkNames = PptkSubKegiatan::query()
            ->with('pptk:id,name')
            ->where('tahun_anggaran_id', $tahunAnggaranId)
            ->whereIn('sub_kegiatan_id', $subIds !== [] ? $subIds : [0])
            ->get()
            ->mapWithKeys(fn (PptkSubKegiatan $mapping): array => [
                $mapping->sub_kegiatan_id => $mapping->pptk?->name,
            ])
            ->all();

        $rekapJenisBelanja = array_fill_keys(KodeRekening::JENIS_BELANJA, 0.0);
        $totalKeseluruhan = 0.0;
        $trees = [];

        foreach ($subKegiatans as $subKegiatan) {
            $subKelompoks = $kelompoks->get($subKegiatan->id, collect());
            $byRekening = $subKelompoks->groupBy('kode_rekening_id');

            $rekeningNodes = [];
            $totalSub = 0.0;

            foreach ($byRekening as $rekeningGroup) {
                /** @var KodeRekening $kodeRekening */
                $kodeRekening = $rekeningGroup->first()->kodeRekening;
                $totalRekening = (float) $rekeningGroup->sum('subtotal');

                $rekeningNodes[] = [
                    'kode_rekening' => $kodeRekening,
                    'total_pagu' => $totalRekening,
                    'kelompoks' => $rekeningGroup->values()->all(),
                ];

                $totalSub += $totalRekening;

                if (isset($rekapJenisBelanja[$kodeRekening->jenis_belanja])) {
                    $rekapJenisBelanja[$kodeRekening->jenis_belanja] += $totalRekening;
                }
            }

            usort(
                $rekeningNodes,
                fn (array $a, array $b): int => strcmp($a['kode_rekening']->kode, $b['kode_rekening']->kode),
            );

            $totalKeseluruhan += $totalSub;

            $trees[] = [
                'sub_kegiatan' => $subKegiatan,
                'pptk_nama' => $pptkNames[$subKegiatan->id] ?? null,
                'total_pagu' => $totalSub,
                'rekenings' => $rekeningNodes,
            ];
        }

        return [
            'sub_kegiatan_trees' => $trees,
            'rekap_jenis_belanja' => $rekapJenisBelanja,
            'total_pagu_keseluruhan' => $totalKeseluruhan,
        ];
    }
}
