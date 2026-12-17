<?php

namespace App\Services;

use App\Models\BkuTransaksi;
use App\Models\PptkSubKegiatan;
use App\Models\RincianBelanja;
use App\Models\Spj;
use App\Models\SpjDetail;
use App\Models\SpjLampiran;
use App\Models\SpjPajak;
use App\Models\SpjVerifikasi;
use App\Models\SubKegiatan;
use App\Models\TahunAnggaran;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class SpjService
{
    public function authorizeTahunTerkunci(TahunAnggaran $tahunAnggaran): void
    {
        abort_unless(
            $tahunAnggaran->isTerkunci(),
            403,
            'Pengajuan SPJ hanya diizinkan saat Tahun Anggaran aktif berstatus terkunci.',
        );
    }

    /**
     * @return Collection<int, SubKegiatan>
     */
    public function accessibleSubKegiatans(User $user, int $tahunAnggaranId): Collection
    {
        $query = SubKegiatan::query()
            ->with(['kegiatan.program'])
            ->orderBy('kode');

        if (in_array($user->role, ['pptk', 'staf'], true)) {
            $pptkEfektifId = $user->getPptkEfektifId();
            if ($pptkEfektifId === null) {
                return new Collection;
            }

            $query->whereHas(
                'pptkSubKegiatans',
                fn ($subQuery) => $subQuery
                    ->where('tahun_anggaran_id', $tahunAnggaranId)
                    ->where('pptk_id', $pptkEfektifId),
            );
        }

        return $query->get();
    }

    public function authorizeSubKegiatanPptk(User $user, int $tahunAnggaranId, int $subKegiatanId): int
    {
        abort_unless(
            in_array($user->role, ['pptk', 'staf'], true),
            403,
            'Hanya PPTK atau Staf yang dapat mengajukan SPJ.',
        );

        $pptkEfektifId = $user->getPptkEfektifId();
        abort_if($pptkEfektifId === null, 403, 'Akun Anda belum terhubung dengan PPTK aktif.');

        $owns = PptkSubKegiatan::query()
            ->where('tahun_anggaran_id', $tahunAnggaranId)
            ->where('sub_kegiatan_id', $subKegiatanId)
            ->where('pptk_id', $pptkEfektifId)
            ->exists();

        abort_unless($owns, 403, 'Anda tidak memiliki akses ke Sub Kegiatan ini pada Tahun Anggaran aktif.');

        return $pptkEfektifId;
    }

    public function authorizeView(User $user, int $tahunAnggaranId, Spj $spj): void
    {
        abort_unless(
            (int) $spj->tahun_anggaran_id === $tahunAnggaranId,
            404,
        );

        if (in_array($user->role, ['admin', 'kpa', 'bendahara'], true)) {
            return;
        }

        if (in_array($user->role, ['pptk', 'staf'], true)) {
            $pptkEfektifId = $user->getPptkEfektifId();
            $ownsSubKegiatan = $pptkEfektifId !== null && (
                (int) $spj->pptk_id === $pptkEfektifId
                || PptkSubKegiatan::query()
                    ->where('tahun_anggaran_id', $tahunAnggaranId)
                    ->where('sub_kegiatan_id', $spj->sub_kegiatan_id)
                    ->where('pptk_id', $pptkEfektifId)
                    ->exists()
            );

            abort_unless($ownsSubKegiatan, 403, 'Anda tidak memiliki akses untuk melihat SPJ ini.');

            return;
        }

        abort(403, 'Anda tidak memiliki akses untuk melihat SPJ ini.');
    }

    public function authorizeManage(User $user, int $tahunAnggaranId, Spj $spj): void
    {
        abort_unless(
            in_array($user->role, ['pptk', 'staf'], true),
            403,
            'Hanya PPTK atau Staf yang dapat mengubah pengajuan SPJ.',
        );

        abort_unless((int) $spj->tahun_anggaran_id === $tahunAnggaranId, 404);

        $pptkEfektifId = $user->getPptkEfektifId();
        abort_unless(
            $pptkEfektifId !== null && (int) $spj->pptk_id === $pptkEfektifId,
            403,
            'Anda tidak memiliki akses untuk mengubah SPJ milik PPTK lain.',
        );

        abort_unless(
            $spj->canBeEdited(),
            403,
            'SPJ berstatus '.$spj->statusLabel().' tidak dapat diubah atau dihapus.',
        );
    }

    /**
     * @return list<array{
     *     id: int,
     *     kelompok_id: int,
     *     keterangan_id: int,
     *     kode_rekening: string,
     *     nama_rekening: string,
     *     kelompok_nama: string,
     *     keterangan_nama: string,
     *     uraian: string,
     *     spesifikasi: string|null,
     *     koefisien_teks: string|null,
     *     satuan: string|null,
     *     volume_awal: float,
     *     volume_dipakai: float,
     *     sisa_volume: float,
     *     harga_satuan: float,
     *     ppn_persen: float,
     *     pagu_awal: float,
     *     sudah_dipakai: float,
     *     sisa_pagu: float
     * }>
     */
    public function getRincianItemsWithSisaPagu(int $tahunAnggaranId, int $subKegiatanId, ?int $excludeSpjId = null): array
    {
        $rincians = RincianBelanja::query()
            ->with(['keteranganBelanja.kelompokBelanja.kodeRekening'])
            ->where('is_aktif', true)
            ->whereHas(
                'keteranganBelanja.kelompokBelanja',
                fn ($query) => $query
                    ->where('tahun_anggaran_id', $tahunAnggaranId)
                    ->where('sub_kegiatan_id', $subKegiatanId),
            )
            ->orderBy('id')
            ->get();

        if ($rincians->isEmpty()) {
            return [];
        }

        $usedSummary = $this->getUsedSummaryByRincianIds(
            $tahunAnggaranId,
            $rincians->pluck('id')->all(),
            $excludeSpjId,
        );

        $items = [];
        foreach ($rincians as $rincian) {
            $paguAwal = round((float) $rincian->jumlah, 2);
            $sudahDipakai = round((float) ($usedSummary[$rincian->id]['jumlah'] ?? 0.0), 2);
            $sisaPagu = max(0.0, round($paguAwal - $sudahDipakai, 2));

            $volumeAwal = round((float) $rincian->volume, 2);
            $volumeDipakai = round((float) ($usedSummary[$rincian->id]['volume'] ?? 0.0), 2);
            $sisaVolume = max(0.0, round($volumeAwal - $volumeDipakai, 2));

            $kelompok = $rincian->keteranganBelanja?->kelompokBelanja;
            $kodeRekening = $kelompok?->kodeRekening;

            $items[] = [
                'id' => $rincian->id,
                'kelompok_id' => (int) ($kelompok?->id ?? 0),
                'keterangan_id' => (int) ($rincian->keterangan_belanja_id ?? 0),
                'kode_rekening' => (string) ($kodeRekening?->kode ?? '-'),
                'nama_rekening' => (string) ($kodeRekening?->nama ?? '-'),
                'kelompok_nama' => (string) ($kelompok?->nama ?? '-'),
                'keterangan_nama' => (string) ($rincian->keteranganBelanja?->nama ?? '-'),
                'uraian' => (string) $rincian->uraian,
                'spesifikasi' => $rincian->spesifikasi,
                'koefisien_teks' => $rincian->koefisien_teks,
                'satuan' => $rincian->satuan,
                'volume_awal' => $volumeAwal,
                'volume_dipakai' => $volumeDipakai,
                'sisa_volume' => $sisaVolume,
                'harga_satuan' => round((float) $rincian->harga_satuan, 2),
                'ppn_persen' => round((float) $rincian->ppn_persen, 2),
                'pagu_awal' => $paguAwal,
                'sudah_dipakai' => $sudahDipakai,
                'sisa_pagu' => $sisaPagu,
            ];
        }

        return $items;
    }

    /**
     * @param  list<int>  $rincianIds
     * @return array<int, float>
     */
    public function getUsedAmountsByRincianIds(int $tahunAnggaranId, array $rincianIds, ?int $excludeSpjId = null): array
    {
        $summary = $this->getUsedSummaryByRincianIds($tahunAnggaranId, $rincianIds, $excludeSpjId);
        $result = [];

        foreach ($summary as $rincianId => $values) {
            $result[$rincianId] = $values['jumlah'];
        }

        return $result;
    }

    /**
     * @param  list<int>  $rincianIds
     * @return array<int, array{jumlah: float, volume: float}>
     */
    public function getUsedSummaryByRincianIds(int $tahunAnggaranId, array $rincianIds, ?int $excludeSpjId = null): array
    {
        if ($rincianIds === []) {
            return [];
        }

        $query = SpjDetail::query()
            ->join('spjs', 'spjs.id', '=', 'spj_details.spj_id')
            ->where('spjs.tahun_anggaran_id', $tahunAnggaranId)
            ->whereNotIn('spjs.status', ['ditolak_kpa', 'ditolak_bendahara'])
            ->whereIn('spj_details.rincian_belanja_id', $rincianIds);

        if ($excludeSpjId !== null) {
            $query->where('spjs.id', '!=', $excludeSpjId);
        }

        $rows = $query
            ->groupBy('spj_details.rincian_belanja_id')
            ->selectRaw('spj_details.rincian_belanja_id, COALESCE(SUM(spj_details.jumlah), 0) as total_dipakai, COALESCE(SUM(spj_details.volume), 0) as total_volume_dipakai')
            ->get();

        $result = [];
        foreach ($rows as $row) {
            $result[(int) $row->rincian_belanja_id] = [
                'jumlah' => round((float) $row->total_dipakai, 2),
                'volume' => round((float) $row->total_volume_dipakai, 2),
            ];
        }

        return $result;
    }

    /**
     * @param  array<string, mixed>  $headerData
     * @param  list<array{rincian_belanja_id: int|string, volume: float|int|string, harga_satuan: float|int|string, ppn_persen?: float|int|string|null}>  $detailInputs
     * @param  list<array{jenis_pajak: string, id_billing?: string|null, kode_akun_pajak?: string|null, persen?: float|int|string|null, nominal: float|int|string}>  $pajakInputs
     * @param  list<array{file: UploadedFile, nama_dokumen?: string|null}>  $lampiranUploads
     */
    public function saveSpj(
        ?Spj $existingSpj,
        TahunAnggaran $tahunAnggaran,
        User $actor,
        array $headerData,
        array $detailInputs,
        array $pajakInputs,
        array $lampiranUploads,
        string $action = 'draft',
    ): Spj {
        $this->authorizeTahunTerkunci($tahunAnggaran);

        $subKegiatanId = (int) $headerData['sub_kegiatan_id'];
        $pptkEfektifId = $this->authorizeSubKegiatanPptk($actor, $tahunAnggaran->id, $subKegiatanId);

        if ($existingSpj !== null) {
            $this->authorizeManage($actor, $tahunAnggaran->id, $existingSpj);
        }

        if ($action === 'ajukan' && count($detailInputs) < 1) {
            throw ValidationException::withMessages([
                'details' => 'Minimal harus terdapat 1 item rincian belanja sebelum diajukan ke KPA.',
            ]);
        }

        $preparedDetails = [];
        $requestedTotalsByRincian = [];
        $totalBruto = 0.0;

        foreach ($detailInputs as $detailRow) {
            $rincianId = (int) $detailRow['rincian_belanja_id'];
            $volume = round((float) $detailRow['volume'], 2);
            $hargaSatuan = round((float) $detailRow['harga_satuan'], 2);
            $ppnPersen = round((float) ($detailRow['ppn_persen'] ?? 0), 2);
            $jumlah = round($volume * $hargaSatuan * (1 + ($ppnPersen / 100)), 2);

            $preparedDetails[] = [
                'rincian_belanja_id' => $rincianId,
                'volume' => $volume,
                'harga_satuan' => $hargaSatuan,
                'ppn_persen' => $ppnPersen,
                'jumlah' => $jumlah,
            ];

            $requestedTotalsByRincian[$rincianId] = round(
                ($requestedTotalsByRincian[$rincianId] ?? 0.0) + $jumlah,
                2,
            );
            $totalBruto = round($totalBruto + $jumlah, 2);
        }

        $preparedPajaks = [];
        $totalPajak = 0.0;

        foreach ($pajakInputs as $pajakRow) {
            $nominal = round((float) $pajakRow['nominal'], 2);
            if ($nominal <= 0 && trim((string) ($pajakRow['jenis_pajak'] ?? '')) === '') {
                continue;
            }

            $preparedPajaks[] = [
                'jenis_pajak' => (string) $pajakRow['jenis_pajak'],
                'id_billing' => isset($pajakRow['id_billing']) && trim((string) $pajakRow['id_billing']) !== ''
                    ? trim((string) $pajakRow['id_billing'])
                    : null,
                'kode_akun_pajak' => isset($pajakRow['kode_akun_pajak']) && trim((string) $pajakRow['kode_akun_pajak']) !== ''
                    ? trim((string) $pajakRow['kode_akun_pajak'])
                    : null,
                'persen' => round((float) ($pajakRow['persen'] ?? 0), 2),
                'nominal' => $nominal,
                'status_setor' => 'belum_disetor',
            ];

            $totalPajak = round($totalPajak + $nominal, 2);
        }

        if ($totalPajak > $totalBruto + 0.001) {
            throw ValidationException::withMessages([
                'pajaks' => 'Total potongan pajak tidak boleh melebihi total bruto SPJ.',
            ]);
        }

        $totalNetto = round($totalBruto - $totalPajak, 2);

        $storedFiles = [];
        foreach ($lampiranUploads as $uploadItem) {
            /** @var UploadedFile $uploadedFile */
            $uploadedFile = $uploadItem['file'];
            $path = $uploadedFile->store('spj_lampiran', 'public');
            $storedFiles[] = [
                'nama_dokumen' => isset($uploadItem['nama_dokumen']) && trim((string) $uploadItem['nama_dokumen']) !== ''
                    ? trim((string) $uploadItem['nama_dokumen'])
                    : $uploadedFile->getClientOriginalName(),
                'file_path' => $path,
            ];
        }

        try {
            return DB::transaction(function () use (
                $existingSpj,
                $tahunAnggaran,
                $subKegiatanId,
                $pptkEfektifId,
                $actor,
                $headerData,
                $preparedDetails,
                $requestedTotalsByRincian,
                $preparedPajaks,
                $totalBruto,
                $totalPajak,
                $totalNetto,
                $storedFiles,
                $action,
            ): Spj {
                $this->validateSisaPagu(
                    $tahunAnggaran->id,
                    $subKegiatanId,
                    $requestedTotalsByRincian,
                    $existingSpj?->id,
                );

                $oldStatus = $existingSpj?->status;
                $targetStatus = $action === 'ajukan' ? 'diajukan_kpa' : 'draft';

                if ($existingSpj === null) {
                    $spj = Spj::create([
                        'tahun_anggaran_id' => $tahunAnggaran->id,
                        'sub_kegiatan_id' => $subKegiatanId,
                        'pptk_id' => $pptkEfektifId,
                        'rekanan_id' => ($headerData['rekanan_id'] ?? null) ?: null,
                        'nomor_spj' => isset($headerData['nomor_spj']) && trim((string) $headerData['nomor_spj']) !== ''
                            ? trim((string) $headerData['nomor_spj'])
                            : null,
                        'tanggal_spj' => $headerData['tanggal_spj'],
                        'uraian' => trim((string) $headerData['uraian']),
                        'jenis_pembayaran' => $headerData['jenis_pembayaran'],
                        'total_bruto' => $totalBruto,
                        'total_pajak' => $totalPajak,
                        'total_netto' => $totalNetto,
                        'status' => $targetStatus,
                    ]);
                } else {
                    $existingSpj->update([
                        'sub_kegiatan_id' => $subKegiatanId,
                        'rekanan_id' => ($headerData['rekanan_id'] ?? null) ?: null,
                        'nomor_spj' => isset($headerData['nomor_spj']) && trim((string) $headerData['nomor_spj']) !== ''
                            ? trim((string) $headerData['nomor_spj'])
                            : null,
                        'tanggal_spj' => $headerData['tanggal_spj'],
                        'uraian' => trim((string) $headerData['uraian']),
                        'jenis_pembayaran' => $headerData['jenis_pembayaran'],
                        'total_bruto' => $totalBruto,
                        'total_pajak' => $totalPajak,
                        'total_netto' => $totalNetto,
                        'status' => $targetStatus,
                    ]);

                    $existingSpj->details()->each(fn (SpjDetail $detail) => $detail->delete());
                    $existingSpj->pajaks()->each(fn (SpjPajak $pajak) => $pajak->delete());

                    $spj = $existingSpj;
                }

                foreach ($preparedDetails as $detailData) {
                    $spj->details()->create($detailData);
                }

                foreach ($preparedPajaks as $pajakData) {
                    $spj->pajaks()->create($pajakData);
                }

                foreach ($storedFiles as $lampiranData) {
                    SpjLampiran::create([
                        'spj_id' => $spj->id,
                        'nama_dokumen' => $lampiranData['nama_dokumen'],
                        'file_path' => $lampiranData['file_path'],
                        'uploaded_by' => $actor->id,
                    ]);
                }

                if ($action === 'ajukan') {
                    $isRevisi = in_array($oldStatus, ['ditolak_kpa', 'ditolak_bendahara'], true);
                    $this->createVerifikasi(
                        $spj,
                        $actor,
                        $isRevisi ? 'revisi' : 'ajukan',
                        $isRevisi
                            ? 'SPJ diperbaiki dan diajukan ulang ke KPA.'
                            : 'SPJ diajukan untuk persetujuan KPA.',
                    );
                }

                return $spj->fresh();
            });
        } catch (\Throwable $throwable) {
            foreach ($storedFiles as $stored) {
                Storage::disk('public')->delete($stored['file_path']);
            }

            throw $throwable;
        }
    }

    public function ajukanExisting(Spj $spj, TahunAnggaran $tahunAnggaran, User $actor): Spj
    {
        $this->authorizeTahunTerkunci($tahunAnggaran);
        $this->authorizeManage($actor, $tahunAnggaran->id, $spj);

        $spj->load('details');
        if ($spj->details->isEmpty()) {
            throw ValidationException::withMessages([
                'details' => 'SPJ harus memiliki minimal 1 item rincian belanja sebelum diajukan ke KPA.',
            ]);
        }

        $requestedTotalsByRincian = [];
        foreach ($spj->details as $detail) {
            $id = (int) $detail->rincian_belanja_id;
            $requestedTotalsByRincian[$id] = round(
                ($requestedTotalsByRincian[$id] ?? 0.0) + (float) $detail->jumlah,
                2,
            );
        }

        return DB::transaction(function () use ($spj, $tahunAnggaran, $actor, $requestedTotalsByRincian): Spj {
            $this->validateSisaPagu(
                $tahunAnggaran->id,
                (int) $spj->sub_kegiatan_id,
                $requestedTotalsByRincian,
                $spj->id,
            );

            $oldStatus = $spj->status;
            $isRevisi = in_array($oldStatus, ['ditolak_kpa', 'ditolak_bendahara'], true);

            $spj->update([
                'status' => 'diajukan_kpa',
            ]);

            $this->createVerifikasi(
                $spj,
                $actor,
                $isRevisi ? 'revisi' : 'ajukan',
                $isRevisi
                    ? 'SPJ diperbaiki dan diajukan ulang ke KPA.'
                    : 'SPJ diajukan untuk persetujuan KPA.',
            );

            return $spj->fresh();
        });
    }

    public function deleteSpj(Spj $spj, TahunAnggaran $tahunAnggaran, User $actor): void
    {
        $this->authorizeManage($actor, $tahunAnggaran->id, $spj);

        $lampiranPaths = $spj->lampirans()->pluck('file_path')->all();

        DB::transaction(function () use ($spj): void {
            $spj->details()->each(fn (SpjDetail $detail) => $detail->delete());
            $spj->pajaks()->each(fn (SpjPajak $pajak) => $pajak->delete());
            $spj->delete();
        });

        foreach ($lampiranPaths as $path) {
            Storage::disk('public')->delete($path);
        }
    }

    public function deleteLampiran(Spj $spj, SpjLampiran $lampiran, TahunAnggaran $tahunAnggaran, User $actor): void
    {
        abort_unless((int) $lampiran->spj_id === (int) $spj->id, 404);
        $this->authorizeManage($actor, $tahunAnggaran->id, $spj);

        $path = $lampiran->file_path;
        $lampiran->delete();

        if ($path !== '') {
            Storage::disk('public')->delete($path);
        }
    }

    public function setujuiKpa(Spj $spj, TahunAnggaran $tahunAnggaran, User $kpa, ?string $catatan = null): Spj
    {
        abort_unless($kpa->role === 'kpa', 403);
        abort_unless((int) $spj->tahun_anggaran_id === $tahunAnggaran->id, 404);
        abort_unless($spj->status === 'diajukan_kpa', 403, 'Hanya SPJ berstatus Menunggu KPA yang dapat disetujui.');

        return DB::transaction(function () use ($spj, $kpa, $catatan): Spj {
            $spj->update([
                'status' => 'disetujui_kpa',
                'disetujui_kpa_at' => now(),
            ]);

            $cleanCatatan = $catatan !== null && trim($catatan) !== '' ? trim($catatan) : 'Disetujui oleh KPA.';
            $this->createVerifikasi($spj, $kpa, 'setujui_kpa', $cleanCatatan);

            return $spj->fresh();
        });
    }

    public function tolakKpa(Spj $spj, TahunAnggaran $tahunAnggaran, User $kpa, string $catatan): Spj
    {
        abort_unless($kpa->role === 'kpa', 403);
        abort_unless((int) $spj->tahun_anggaran_id === $tahunAnggaran->id, 404);
        abort_unless($spj->status === 'diajukan_kpa', 403, 'Hanya SPJ berstatus Menunggu KPA yang dapat ditolak.');

        return DB::transaction(function () use ($spj, $kpa, $catatan): Spj {
            $spj->update([
                'status' => 'ditolak_kpa',
            ]);

            $this->createVerifikasi($spj, $kpa, 'tolak_kpa', trim($catatan));

            return $spj->fresh();
        });
    }

    public function tolakBendahara(Spj $spj, TahunAnggaran $tahunAnggaran, User $bendahara, string $catatan): Spj
    {
        abort_unless($bendahara->role === 'bendahara', 403);
        abort_unless((int) $spj->tahun_anggaran_id === $tahunAnggaran->id, 404);
        abort_unless($spj->status === 'disetujui_kpa', 403, 'Hanya SPJ berstatus Disetujui KPA yang dapat ditolak Bendahara.');

        return DB::transaction(function () use ($spj, $bendahara, $catatan): Spj {
            $spj->update([
                'status' => 'ditolak_bendahara',
            ]);

            $this->createVerifikasi($spj, $bendahara, 'tolak_bendahara', trim($catatan));

            return $spj->fresh();
        });
    }

    /**
     * @param  array{nomor_bku: string, metode_pembayaran: string, tanggal_bayar: string}  $paymentData
     */
    public function bayarSpj(Spj $spj, TahunAnggaran $tahunAnggaran, User $bendahara, array $paymentData): Spj
    {
        abort_unless($bendahara->role === 'bendahara', 403);
        abort_unless((int) $spj->tahun_anggaran_id === $tahunAnggaran->id, 404);
        abort_unless($spj->status === 'disetujui_kpa', 403, 'Hanya SPJ berstatus Disetujui KPA yang dapat dibayar.');

        $nomorBku = trim($paymentData['nomor_bku']);
        $metodePembayaran = $paymentData['metode_pembayaran'];
        $tanggalBayar = Carbon::parse($paymentData['tanggal_bayar'])->toDateString();
        $dibayarAt = Carbon::parse($paymentData['tanggal_bayar'])->setTimeFromTimeString(now()->format('H:i:s'));

        return DB::transaction(function () use ($spj, $bendahara, $nomorBku, $metodePembayaran, $tanggalBayar, $dibayarAt): Spj {
            $spj->loadMissing('pajaks');

            $spj->update([
                'status' => 'dibayar',
                'nomor_bku' => $nomorBku,
                'metode_pembayaran' => $metodePembayaran,
                'dibayar_at' => $dibayarAt,
                'dibayar_by' => $bendahara->id,
            ]);

            $metodeLabel = $metodePembayaran === 'tunai' ? 'Tunai' : 'Non Tunai';
            $this->createVerifikasi(
                $spj,
                $bendahara,
                'bayar',
                "Dibayar melalui {$metodeLabel} (No. BKU: {$nomorBku}, Tanggal: {$tanggalBayar}).",
            );

            $jenisPembayaran = (string) $spj->jenis_pembayaran;
            $kanalKas = $metodePembayaran === 'tunai' ? 'tunai' : 'bank';

            if ($jenisPembayaran === 'LS') {
                BkuTransaksi::create([
                    'tahun_anggaran_id' => $spj->tahun_anggaran_id,
                    'nomor_bku' => $nomorBku,
                    'tanggal' => $tanggalBayar,
                    'jenis_transaksi' => 'sp2d_masuk',
                    'sumber_dana_kas' => 'LS',
                    'kanal_kas' => 'bank',
                    'penerimaan' => round((float) $spj->total_bruto, 2),
                    'pengeluaran' => 0,
                    'spj_id' => $spj->id,
                    'spj_pajak_id' => null,
                    'nomor_bukti' => $spj->nomor_spj,
                    'uraian' => "Penerimaan SP2D LS SPJ: {$spj->uraian}",
                ]);

                BkuTransaksi::create([
                    'tahun_anggaran_id' => $spj->tahun_anggaran_id,
                    'nomor_bku' => $nomorBku,
                    'tanggal' => $tanggalBayar,
                    'jenis_transaksi' => 'bayar_spj',
                    'sumber_dana_kas' => 'LS',
                    'kanal_kas' => 'bank',
                    'penerimaan' => 0,
                    'pengeluaran' => round((float) $spj->total_bruto, 2),
                    'spj_id' => $spj->id,
                    'spj_pajak_id' => null,
                    'nomor_bukti' => $spj->nomor_spj,
                    'uraian' => "Pembayaran SPJ (LS): {$spj->uraian}",
                ]);
            } else {
                BkuTransaksi::create([
                    'tahun_anggaran_id' => $spj->tahun_anggaran_id,
                    'nomor_bku' => $nomorBku,
                    'tanggal' => $tanggalBayar,
                    'jenis_transaksi' => 'bayar_spj',
                    'sumber_dana_kas' => $jenisPembayaran,
                    'kanal_kas' => $kanalKas,
                    'penerimaan' => 0,
                    'pengeluaran' => round((float) $spj->total_bruto, 2),
                    'spj_id' => $spj->id,
                    'spj_pajak_id' => null,
                    'nomor_bukti' => $spj->nomor_spj,
                    'uraian' => "Pembayaran SPJ ({$jenisPembayaran}): {$spj->uraian}",
                ]);

                foreach ($spj->pajaks as $pajak) {
                    BkuTransaksi::create([
                        'tahun_anggaran_id' => $spj->tahun_anggaran_id,
                        'nomor_bku' => $nomorBku,
                        'tanggal' => $tanggalBayar,
                        'jenis_transaksi' => 'pungut_pajak',
                        'sumber_dana_kas' => $jenisPembayaran,
                        'kanal_kas' => $kanalKas,
                        'penerimaan' => round((float) $pajak->nominal, 2),
                        'pengeluaran' => 0,
                        'spj_id' => $spj->id,
                        'spj_pajak_id' => $pajak->id,
                        'nomor_bukti' => $spj->nomor_spj,
                        'uraian' => "Pungutan {$pajak->jenis_pajak} SPJ ({$jenisPembayaran}): {$spj->uraian}",
                    ]);
                }
            }

            return $spj->fresh();
        });
    }

    public static function terbilang(float|int $angka): string
    {
        $angkaFloat = abs((float) $angka);
        $bulat = (int) floor($angkaFloat);
        $sen = (int) round(($angkaFloat - $bulat) * 100);

        $teks = trim((string) preg_replace('/\s+/', ' ', self::terbilangSatuan($bulat)));
        if ($teks === '') {
            $teks = 'nol';
        }

        if ($sen > 0) {
            $senTeks = trim((string) preg_replace('/\s+/', ' ', self::terbilangSatuan($sen)));
            $teks .= ' koma '.$senTeks;
        }

        return ucfirst($teks.' rupiah');
    }

    private static function terbilangSatuan(int $nilai): string
    {
        $huruf = ['', 'satu', 'dua', 'tiga', 'empat', 'lima', 'enam', 'tujuh', 'delapan', 'sembilan', 'sepuluh', 'sebelas'];

        if ($nilai < 12) {
            return ' '.$huruf[$nilai];
        }

        if ($nilai < 20) {
            return self::terbilangSatuan($nilai - 10).' belas';
        }

        if ($nilai < 100) {
            return self::terbilangSatuan(intdiv($nilai, 10)).' puluh'.self::terbilangSatuan($nilai % 10);
        }

        if ($nilai < 200) {
            return ' seratus'.self::terbilangSatuan($nilai - 100);
        }

        if ($nilai < 1000) {
            return self::terbilangSatuan(intdiv($nilai, 100)).' ratus'.self::terbilangSatuan($nilai % 100);
        }

        if ($nilai < 2000) {
            return ' seribu'.self::terbilangSatuan($nilai - 1000);
        }

        if ($nilai < 1000000) {
            return self::terbilangSatuan(intdiv($nilai, 1000)).' ribu'.self::terbilangSatuan($nilai % 1000);
        }

        if ($nilai < 1000000000) {
            return self::terbilangSatuan(intdiv($nilai, 1000000)).' juta'.self::terbilangSatuan($nilai % 1000000);
        }

        if ($nilai < 1000000000000) {
            return self::terbilangSatuan(intdiv($nilai, 1000000000)).' miliar'.self::terbilangSatuan($nilai % 1000000000);
        }

        return self::terbilangSatuan(intdiv($nilai, 1000000000000)).' triliun'.self::terbilangSatuan($nilai % 1000000000000);
    }

    /**
     * @param  array<int, float>  $requestedTotalsByRincian
     */
    private function validateSisaPagu(
        int $tahunAnggaranId,
        int $subKegiatanId,
        array $requestedTotalsByRincian,
        ?int $excludeSpjId = null,
    ): void {
        if ($requestedTotalsByRincian === []) {
            return;
        }

        $rincianIds = array_keys($requestedTotalsByRincian);

        /** @var Collection<int, RincianBelanja> $rincians */
        $rincians = RincianBelanja::query()
            ->whereIn('id', $rincianIds)
            ->where('is_aktif', true)
            ->whereHas(
                'keteranganBelanja.kelompokBelanja',
                fn ($query) => $query
                    ->where('tahun_anggaran_id', $tahunAnggaranId)
                    ->where('sub_kegiatan_id', $subKegiatanId),
            )
            ->lockForUpdate()
            ->get()
            ->keyBy('id');

        foreach ($rincianIds as $rincianId) {
            if (! $rincians->has($rincianId)) {
                throw ValidationException::withMessages([
                    'details' => 'Item rincian belanja tidak ditemukan, nonaktif, atau bukan milik Sub Kegiatan terpilih.',
                ]);
            }
        }

        $usedMap = $this->getUsedAmountsByRincianIds($tahunAnggaranId, $rincianIds, $excludeSpjId);

        foreach ($requestedTotalsByRincian as $rincianId => $requestedTotal) {
            /** @var RincianBelanja $rincian */
            $rincian = $rincians->get($rincianId);
            $paguAwal = round((float) $rincian->jumlah, 2);
            $sudahDipakai = round((float) ($usedMap[$rincianId] ?? 0.0), 2);
            $sisaPagu = max(0.0, round($paguAwal - $sudahDipakai, 2));

            if ($requestedTotal > $sisaPagu + 0.001) {
                $sisaFormatted = number_format($sisaPagu, 2, ',', '.');
                $reqFormatted = number_format($requestedTotal, 2, ',', '.');

                throw ValidationException::withMessages([
                    'details' => "Nominal item \"{$rincian->uraian}\" (Rp {$reqFormatted}) melebihi sisa pagu tersedia (Rp {$sisaFormatted}).",
                ]);
            }
        }
    }

    private function createVerifikasi(Spj $spj, User $actor, string $aksi, ?string $catatan): void
    {
        SpjVerifikasi::create([
            'spj_id' => $spj->id,
            'user_id' => $actor->id,
            'role' => $actor->role,
            'aksi' => $aksi,
            'catatan' => $catatan,
        ]);
    }
}
