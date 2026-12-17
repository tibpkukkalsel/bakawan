<?php

namespace App\Services;

use App\Models\BkuTransaksi;
use App\Models\SpjPajak;
use App\Models\TahunAnggaran;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class BkuPajakService
{
    /**
     * @return array{saldo_bank: float, saldo_tunai: float, total_kas: float}
     */
    public function getSaldoKas(int $tahunAnggaranId): array
    {
        $rows = BkuTransaksi::query()
            ->where('tahun_anggaran_id', $tahunAnggaranId)
            ->groupBy('kanal_kas')
            ->selectRaw('kanal_kas, COALESCE(SUM(penerimaan - pengeluaran), 0) as saldo')
            ->pluck('saldo', 'kanal_kas')
            ->all();

        $saldoBank = round((float) ($rows['bank'] ?? 0.0), 2);
        $saldoTunai = round((float) ($rows['tunai'] ?? 0.0), 2);

        return [
            'saldo_bank' => $saldoBank,
            'saldo_tunai' => $saldoTunai,
            'total_kas' => round($saldoBank + $saldoTunai, 2),
        ];
    }

    /**
     * @param  array{bulan?: int|null, tanggal_dari?: string|null, tanggal_sampai?: string|null, search?: string|null, kanal_kas?: string, jenis_transaksi?: string, sumber_dana_kas?: string}  $filters
     * @return array{
     *     saldo_awal: float,
     *     total_penerimaan: float,
     *     total_pengeluaran: float,
     *     saldo_akhir: float,
     *     rows: Collection<int, BkuTransaksi>
     * }
     */
    public function getBkuLedger(int $tahunAnggaranId, array $filters = []): array
    {
        $tanggalDari = $this->parseDateFilter($filters['tanggal_dari'] ?? null);
        $tanggalSampai = $this->parseDateFilter($filters['tanggal_sampai'] ?? null);
        if ($tanggalDari !== null && $tanggalSampai !== null && $tanggalDari > $tanggalSampai) {
            [$tanggalDari, $tanggalSampai] = [$tanggalSampai, $tanggalDari];
        }

        $hasCustomPeriod = $tanggalDari !== null || $tanggalSampai !== null;
        $bulan = ! $hasCustomPeriod && isset($filters['bulan']) && (int) $filters['bulan'] >= 1 && (int) $filters['bulan'] <= 12
            ? (int) $filters['bulan']
            : null;
        $search = trim((string) ($filters['search'] ?? ''));
        $kanalKas = trim((string) ($filters['kanal_kas'] ?? ''));
        $jenisTransaksi = trim((string) ($filters['jenis_transaksi'] ?? ''));
        $sumberDana = trim((string) ($filters['sumber_dana_kas'] ?? ''));

        $tahun = (int) (TahunAnggaran::query()->whereKey($tahunAnggaranId)->value('tahun') ?? now()->year);

        $applyAttributeFilters = function (Builder $query) use ($kanalKas, $jenisTransaksi, $sumberDana): void {
            if (in_array($kanalKas, ['bank', 'tunai'], true)) {
                $query->where('kanal_kas', $kanalKas);
            }

            if ($jenisTransaksi !== '') {
                $query->where('jenis_transaksi', $jenisTransaksi);
            }

            if (in_array($sumberDana, ['UP', 'GU', 'TU', 'LS'], true)) {
                $query->where('sumber_dana_kas', $sumberDana);
            }
        };

        $periodStart = null;
        $periodEnd = null;
        if ($hasCustomPeriod) {
            $periodStart = $tanggalDari;
            $periodEnd = $tanggalSampai;
        } elseif ($bulan !== null) {
            $periodStart = Carbon::create($tahun, $bulan, 1)->toDateString();
            $periodEnd = Carbon::create($tahun, $bulan, 1)->endOfMonth()->toDateString();
        }

        $saldoAwal = 0.0;
        if ($periodStart !== null && $search === '') {
            $saldoAwalQuery = BkuTransaksi::query()
                ->where('tahun_anggaran_id', $tahunAnggaranId)
                ->whereDate('tanggal', '<', $periodStart);
            $applyAttributeFilters($saldoAwalQuery);
            $saldoAwal = round((float) $saldoAwalQuery->selectRaw('COALESCE(SUM(penerimaan - pengeluaran), 0) as saldo')->value('saldo'), 2);
        }

        $ledgerQuery = BkuTransaksi::query()
            ->with(['spj', 'spjPajak'])
            ->where('tahun_anggaran_id', $tahunAnggaranId);
        $applyAttributeFilters($ledgerQuery);

        if ($periodStart !== null && $periodEnd !== null) {
            $ledgerQuery->whereBetween('tanggal', [$periodStart, $periodEnd]);
        } elseif ($periodStart !== null) {
            $ledgerQuery->whereDate('tanggal', '>=', $periodStart);
        } elseif ($periodEnd !== null) {
            $ledgerQuery->whereDate('tanggal', '<=', $periodEnd);
        }

        if ($search !== '') {
            $like = '%'.$search.'%';
            $ledgerQuery->where(function (Builder $query) use ($like): void {
                $query->where('nomor_bku', 'like', $like)
                    ->orWhere('nomor_bukti', 'like', $like)
                    ->orWhere('uraian', 'like', $like)
                    ->orWhere('jenis_transaksi', 'like', $like)
                    ->orWhere('sumber_dana_kas', 'like', $like)
                    ->orWhere('kanal_kas', 'like', $like);
            });
        }

        $rows = $ledgerQuery
            ->orderBy('tanggal')
            ->orderBy('id')
            ->get();

        $running = $saldoAwal;
        $totalPenerimaan = 0.0;
        $totalPengeluaran = 0.0;

        foreach ($rows as $row) {
            $penerimaan = round((float) $row->penerimaan, 2);
            $pengeluaran = round((float) $row->pengeluaran, 2);
            $running = round($running + $penerimaan - $pengeluaran, 2);
            $row->setAttribute('saldo_berjalan', $running);
            $totalPenerimaan = round($totalPenerimaan + $penerimaan, 2);
            $totalPengeluaran = round($totalPengeluaran + $pengeluaran, 2);
        }

        return [
            'saldo_awal' => $saldoAwal,
            'total_penerimaan' => $totalPenerimaan,
            'total_pengeluaran' => $totalPengeluaran,
            'saldo_akhir' => $running,
            'rows' => $rows,
        ];
    }

    private function parseDateFilter(mixed $value): ?string
    {
        $raw = trim((string) $value);
        if ($raw === '') {
            return null;
        }

        try {
            return Carbon::createFromFormat('Y-m-d', $raw)->toDateString();
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function recordManualTransaksi(int $tahunAnggaranId, array $data): void
    {
        $jenis = (string) $data['jenis_transaksi'];
        $nomorBku = trim((string) $data['nomor_bku']);
        $tanggal = Carbon::parse((string) $data['tanggal'])->toDateString();
        $nomorBukti = isset($data['nomor_bukti']) && trim((string) $data['nomor_bukti']) !== ''
            ? trim((string) $data['nomor_bukti'])
            : null;
        $uraian = trim((string) $data['uraian']);
        $nominal = round((float) $data['nominal'], 2);

        DB::transaction(function () use (
            $tahunAnggaranId,
            $jenis,
            $nomorBku,
            $tanggal,
            $nomorBukti,
            $uraian,
            $nominal,
            $data,
        ): void {
            $saldo = $this->getSaldoKas($tahunAnggaranId);

            if ($jenis === 'sp2d_masuk') {
                BkuTransaksi::create([
                    'tahun_anggaran_id' => $tahunAnggaranId,
                    'nomor_bku' => $nomorBku,
                    'tanggal' => $tanggal,
                    'jenis_transaksi' => 'sp2d_masuk',
                    'sumber_dana_kas' => (string) $data['sumber_dana_kas'],
                    'kanal_kas' => 'bank',
                    'penerimaan' => $nominal,
                    'pengeluaran' => 0,
                    'nomor_bukti' => $nomorBukti,
                    'uraian' => $uraian,
                ]);

                return;
            }

            if ($jenis === 'tarik_tunai') {
                if ($nominal > $saldo['saldo_bank'] + 0.001) {
                    $formatted = number_format($saldo['saldo_bank'], 2, ',', '.');
                    throw ValidationException::withMessages([
                        'nominal' => "Nominal penarikan melebihi Saldo Rekening Bank saat ini (Rp {$formatted}).",
                    ]);
                }

                BkuTransaksi::create([
                    'tahun_anggaran_id' => $tahunAnggaranId,
                    'nomor_bku' => $nomorBku,
                    'tanggal' => $tanggal,
                    'jenis_transaksi' => 'tarik_tunai',
                    'sumber_dana_kas' => null,
                    'kanal_kas' => 'bank',
                    'penerimaan' => 0,
                    'pengeluaran' => $nominal,
                    'nomor_bukti' => $nomorBukti,
                    'uraian' => $uraian.' (Keluar Bank)',
                ]);

                BkuTransaksi::create([
                    'tahun_anggaran_id' => $tahunAnggaranId,
                    'nomor_bku' => $nomorBku,
                    'tanggal' => $tanggal,
                    'jenis_transaksi' => 'tarik_tunai',
                    'sumber_dana_kas' => null,
                    'kanal_kas' => 'tunai',
                    'penerimaan' => $nominal,
                    'pengeluaran' => 0,
                    'nomor_bukti' => $nomorBukti,
                    'uraian' => $uraian.' (Masuk Kas Tunai)',
                ]);

                return;
            }

            if ($jenis === 'setor_bank') {
                if ($nominal > $saldo['saldo_tunai'] + 0.001) {
                    $formatted = number_format($saldo['saldo_tunai'], 2, ',', '.');
                    throw ValidationException::withMessages([
                        'nominal' => "Nominal setor ke bank melebihi Saldo Kas Tunai saat ini (Rp {$formatted}).",
                    ]);
                }

                BkuTransaksi::create([
                    'tahun_anggaran_id' => $tahunAnggaranId,
                    'nomor_bku' => $nomorBku,
                    'tanggal' => $tanggal,
                    'jenis_transaksi' => 'setor_bank',
                    'sumber_dana_kas' => null,
                    'kanal_kas' => 'tunai',
                    'penerimaan' => 0,
                    'pengeluaran' => $nominal,
                    'nomor_bukti' => $nomorBukti,
                    'uraian' => $uraian.' (Keluar Kas Tunai)',
                ]);

                BkuTransaksi::create([
                    'tahun_anggaran_id' => $tahunAnggaranId,
                    'nomor_bku' => $nomorBku,
                    'tanggal' => $tanggal,
                    'jenis_transaksi' => 'setor_bank',
                    'sumber_dana_kas' => null,
                    'kanal_kas' => 'bank',
                    'penerimaan' => $nominal,
                    'pengeluaran' => 0,
                    'nomor_bukti' => $nomorBukti,
                    'uraian' => $uraian.' (Masuk Bank)',
                ]);

                return;
            }

            if ($jenis === 'pengembalian_sts') {
                $kanalKas = (string) $data['kanal_kas'];
                $sumberDana = (string) $data['sumber_dana_kas'];
                $saldoKanal = $kanalKas === 'tunai' ? $saldo['saldo_tunai'] : $saldo['saldo_bank'];

                if ($nominal > $saldoKanal + 0.001) {
                    $kanalLabel = $kanalKas === 'tunai' ? 'Kas Tunai' : 'Rekening Bank';
                    $formatted = number_format($saldoKanal, 2, ',', '.');
                    throw ValidationException::withMessages([
                        'nominal' => "Nominal pengembalian STS melebihi Saldo {$kanalLabel} saat ini (Rp {$formatted}).",
                    ]);
                }

                BkuTransaksi::create([
                    'tahun_anggaran_id' => $tahunAnggaranId,
                    'nomor_bku' => $nomorBku,
                    'tanggal' => $tanggal,
                    'jenis_transaksi' => 'pengembalian_sts',
                    'sumber_dana_kas' => $sumberDana,
                    'kanal_kas' => $kanalKas,
                    'penerimaan' => 0,
                    'pengeluaran' => $nominal,
                    'nomor_bukti' => $nomorBukti,
                    'uraian' => $uraian,
                ]);
            }
        });
    }

    public function deleteManualTransaksi(BkuTransaksi $bkuTransaksi, int $tahunAnggaranId): void
    {
        abort_unless((int) $bkuTransaksi->tahun_anggaran_id === $tahunAnggaranId, 404);
        abort_if(
            $bkuTransaksi->spj_id !== null || $bkuTransaksi->spj_pajak_id !== null,
            403,
            'Transaksi BKU yang berasal dari SPJ atau Penyetoran Pajak tidak dapat dihapus dari halaman BKU.',
        );

        DB::transaction(function () use ($bkuTransaksi): void {
            if (in_array($bkuTransaksi->jenis_transaksi, ['tarik_tunai', 'setor_bank'], true)) {
                BkuTransaksi::query()
                    ->where('tahun_anggaran_id', $bkuTransaksi->tahun_anggaran_id)
                    ->where('jenis_transaksi', $bkuTransaksi->jenis_transaksi)
                    ->where('nomor_bku', $bkuTransaksi->nomor_bku)
                    ->whereDate('tanggal', $bkuTransaksi->tanggal?->toDateString())
                    ->whereNull('spj_id')
                    ->whereNull('spj_pajak_id')
                    ->get()
                    ->each(fn (BkuTransaksi $row) => $row->delete());

                return;
            }

            $bkuTransaksi->delete();
        });
    }

    /**
     * @return array{total_dipungut: float, total_sudah_disetor: float, total_belum_disetor: float, count_belum_disetor: int}
     */
    public function getPajakSummary(int $tahunAnggaranId): array
    {
        $rows = SpjPajak::query()
            ->join('spjs', 'spjs.id', '=', 'spj_pajaks.spj_id')
            ->where('spjs.tahun_anggaran_id', $tahunAnggaranId)
            ->where('spjs.status', 'dibayar')
            ->groupBy('spj_pajaks.status_setor')
            ->selectRaw('spj_pajaks.status_setor, COALESCE(SUM(spj_pajaks.nominal), 0) as total_nominal, COUNT(*) as total_count')
            ->get()
            ->keyBy('status_setor');

        $sudah = round((float) ($rows->get('sudah_disetor')->total_nominal ?? 0.0), 2);
        $belum = round((float) ($rows->get('belum_disetor')->total_nominal ?? 0.0), 2);
        $countBelum = (int) ($rows->get('belum_disetor')->total_count ?? 0);

        return [
            'total_dipungut' => round($sudah + $belum, 2),
            'total_sudah_disetor' => $sudah,
            'total_belum_disetor' => $belum,
            'count_belum_disetor' => $countBelum,
        ];
    }

    /**
     * @param  array{bulan?: int|null, jenis_pajak?: string, status_setor?: string}  $filters
     * @return Collection<int, SpjPajak>
     */
    public function getPajakList(int $tahunAnggaranId, array $filters = []): Collection
    {
        $bulan = isset($filters['bulan']) && (int) $filters['bulan'] >= 1 && (int) $filters['bulan'] <= 12
            ? (int) $filters['bulan']
            : null;
        $jenisPajak = trim((string) ($filters['jenis_pajak'] ?? ''));
        $statusSetor = trim((string) ($filters['status_setor'] ?? ''));

        $tahun = (int) (TahunAnggaran::query()->whereKey($tahunAnggaranId)->value('tahun') ?? now()->year);

        $query = SpjPajak::query()
            ->with(['spj.subKegiatan', 'spj.rekanan'])
            ->whereHas('spj', function (Builder $spjQuery) use ($tahunAnggaranId, $bulan, $tahun): void {
                $spjQuery->where('tahun_anggaran_id', $tahunAnggaranId)
                    ->where('status', 'dibayar');

                if ($bulan !== null) {
                    $start = Carbon::create($tahun, $bulan, 1)->toDateString();
                    $end = Carbon::create($tahun, $bulan, 1)->endOfMonth()->toDateString();
                    $spjQuery->whereBetween('tanggal_spj', [$start, $end]);
                }
            });

        if (in_array($jenisPajak, SpjPajak::JENIS_PAJAK, true)) {
            $query->where('jenis_pajak', $jenisPajak);
        }

        if (in_array($statusSetor, ['belum_disetor', 'sudah_disetor'], true)) {
            $query->where('status_setor', $statusSetor);
        }

        return $query
            ->orderByRaw("CASE WHEN status_setor = 'belum_disetor' THEN 0 ELSE 1 END")
            ->orderByDesc('id')
            ->get();
    }

    /**
     * @param  array{id_billing: string, ntpn: string, tanggal_setor: string, nomor_bku: string, kanal_kas: string}  $data
     */
    public function setorPajak(SpjPajak $spjPajak, int $tahunAnggaranId, array $data, ?UploadedFile $buktiFile = null): SpjPajak
    {
        $spjPajak->loadMissing('spj');
        abort_if($spjPajak->spj === null || (int) $spjPajak->spj->tahun_anggaran_id !== $tahunAnggaranId, 404);
        abort_unless($spjPajak->spj->status === 'dibayar', 403, 'Pajak hanya dapat disetor untuk SPJ yang sudah berstatus dibayar.');
        abort_unless($spjPajak->status_setor === 'belum_disetor', 403, 'Pajak ini sudah berstatus sudah disetor.');

        $storedPath = $buktiFile?->store('bukti_pajak', 'public');
        $tanggalSetor = Carbon::parse($data['tanggal_setor'])->toDateString();
        $ntpn = trim($data['ntpn']);
        $nomorBku = trim($data['nomor_bku']);

        try {
            return DB::transaction(function () use ($spjPajak, $data, $storedPath, $tanggalSetor, $ntpn, $nomorBku): SpjPajak {
                $spjPajak->update([
                    'id_billing' => trim($data['id_billing']),
                    'ntpn' => $ntpn,
                    'tanggal_setor' => $tanggalSetor,
                    'status_setor' => 'sudah_disetor',
                    'bukti_setor_path' => $storedPath ?? $spjPajak->bukti_setor_path,
                ]);

                BkuTransaksi::create([
                    'tahun_anggaran_id' => $spjPajak->spj->tahun_anggaran_id,
                    'nomor_bku' => $nomorBku,
                    'tanggal' => $tanggalSetor,
                    'jenis_transaksi' => 'setor_pajak',
                    'sumber_dana_kas' => $spjPajak->spj->jenis_pembayaran,
                    'kanal_kas' => $data['kanal_kas'],
                    'penerimaan' => 0,
                    'pengeluaran' => round((float) $spjPajak->nominal, 2),
                    'spj_id' => $spjPajak->spj_id,
                    'spj_pajak_id' => $spjPajak->id,
                    'nomor_bukti' => $ntpn,
                    'uraian' => "Setor Pajak {$spjPajak->jenis_pajak} (NTPN: {$ntpn}) SPJ ".($spjPajak->spj->nomor_spj ?: '#'.$spjPajak->spj_id),
                ]);

                return $spjPajak->fresh();
            });
        } catch (\Throwable $throwable) {
            if ($storedPath !== null) {
                Storage::disk('public')->delete($storedPath);
            }

            throw $throwable;
        }
    }
}
