<?php

use App\Models\ActivityLog;
use App\Models\BkuTransaksi;
use App\Models\Kegiatan;
use App\Models\KelompokBelanja;
use App\Models\KeteranganBelanja;
use App\Models\KodeRekening;
use App\Models\PengaturanInstansi;
use App\Models\PptkSubKegiatan;
use App\Models\Program;
use App\Models\Rekanan;
use App\Models\RincianBelanja;
use App\Models\Spj;
use App\Models\SpjDetail;
use App\Models\SpjLampiran;
use App\Models\SpjPajak;
use App\Models\SpjVerifikasi;
use App\Models\SubKegiatan;
use App\Models\TahunAnggaran;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;

uses(RefreshDatabase::class);

it('creates all 19 bakawan tables and columns', function () {
    $tables = [
        'pengaturan_instansis',
        'users',
        'tahun_anggarans',
        'programs',
        'kegiatans',
        'sub_kegiatans',
        'kode_rekenings',
        'pptk_sub_kegiatans',
        'kelompok_belanjas',
        'keterangan_belanjas',
        'rincian_belanjas',
        'rekanans',
        'spjs',
        'spj_details',
        'spj_pajaks',
        'spj_lampirans',
        'spj_verifikasis',
        'bku_transaksis',
        'activity_logs',
    ];

    foreach ($tables as $table) {
        expect(Schema::hasTable($table))->toBeTrue("Table {$table} should exist");
    }

    expect(Schema::hasColumns('users', ['nip', 'jabatan', 'role', 'pptk_id', 'is_aktif']))->toBeTrue();
    expect(Schema::hasColumns('spjs', ['total_bruto', 'total_pajak', 'total_netto', 'status', 'dibayar_by']))->toBeTrue();
    expect(Schema::hasColumns('activity_logs', ['user_id', 'user_name', 'user_role', 'aksi', 'model_type', 'model_id', 'data_lama', 'data_baru']))->toBeTrue();
});

it('resolves effective pptk id for pptk, staf, and other roles', function () {
    $pptk = User::factory()->create(['role' => 'pptk']);
    $staf = User::factory()->create(['role' => 'staf', 'pptk_id' => $pptk->id]);
    $bendahara = User::factory()->create(['role' => 'bendahara']);

    expect($pptk->getPptkEfektifId())->toBe($pptk->id)
        ->and($staf->getPptkEfektifId())->toBe($pptk->id)
        ->and($bendahara->getPptkEfektifId())->toBeNull()
        ->and($staf->pptk->is($pptk))->toBeTrue()
        ->and($pptk->stafs)->toHaveCount(1);
});

it('enforces tahun anggaran helpers and rincian belanja lock level 2 protection', function () {
    $taDraft = TahunAnggaran::create([
        'tahun' => 2026,
        'status' => 'draft',
        'is_aktif' => true,
    ]);
    $taNonAktif = TahunAnggaran::create([
        'tahun' => 2025,
        'status' => 'terkunci',
        'is_aktif' => false,
    ]);

    expect(TahunAnggaran::aktif()->pluck('id')->all())->toBe([$taDraft->id])
        ->and($taDraft->bisaDiedit())->toBeTrue()
        ->and($taDraft->isTerkunci())->toBeFalse()
        ->and($taNonAktif->bisaDiedit())->toBeFalse()
        ->and($taNonAktif->isTerkunci())->toBeTrue();

    $program = Program::create(['kode' => '1.01', 'nama' => 'Program Uji']);
    $kegiatan = Kegiatan::create(['program_id' => $program->id, 'kode' => '1.01.01', 'nama' => 'Kegiatan Uji']);
    $subKegiatan = SubKegiatan::create(['kegiatan_id' => $kegiatan->id, 'kode' => '1.01.01.001', 'nama' => 'Sub Kegiatan Uji']);
    $kodeRekening = KodeRekening::create(['kode' => '5.1.02.01.01.0024', 'nama' => 'Belanja Alat Tulis Kantor']);

    $kelompok = KelompokBelanja::create([
        'tahun_anggaran_id' => $taDraft->id,
        'sub_kegiatan_id' => $subKegiatan->id,
        'kode_rekening_id' => $kodeRekening->id,
        'nama' => 'Belanja ATK',
    ]);
    $keterangan = KeteranganBelanja::create([
        'kelompok_belanja_id' => $kelompok->id,
        'nama' => 'Kebutuhan Pelatihan',
    ]);

    $rincianUnlocked = RincianBelanja::create([
        'keterangan_belanja_id' => $keterangan->id,
        'uraian' => 'Kertas A4',
        'volume' => 10,
        'harga_satuan' => 50000,
        'jumlah' => 500000,
        'is_locked' => false,
    ]);

    $rincianLocked = RincianBelanja::create([
        'keterangan_belanja_id' => $keterangan->id,
        'uraian' => 'Tinta Printer',
        'volume' => 5,
        'harga_satuan' => 100000,
        'jumlah' => 500000,
        'is_locked' => true,
    ]);

    expect($rincianUnlocked->bisaDihapus())->toBeTrue()
        ->and($rincianLocked->bisaDihapus())->toBeFalse();

    $taDraft->update(['status' => 'terkunci']);
    $rincianUnlocked->refresh();

    expect($rincianUnlocked->bisaDihapus())->toBeFalse();

    $taDraft->update(['status' => 'edit']);
    $rincianUnlocked->refresh();

    expect($rincianUnlocked->bisaDihapus())->toBeTrue()
        ->and($rincianLocked->bisaDihapus())->toBeFalse();
});

it('records audit trail on create, update, and delete with creator and updater', function () {
    $pptk = User::factory()->create(['name' => 'Budi PPTK', 'role' => 'pptk']);
    $kpa = User::factory()->create(['name' => 'Sari KPA', 'role' => 'kpa']);

    $this->actingAs($pptk);

    $ta = TahunAnggaran::create([
        'tahun' => 2026,
        'status' => 'draft',
        'is_aktif' => true,
    ]);

    expect($ta->created_by)->toBe($pptk->id)
        ->and($ta->updated_by)->toBeNull()
        ->and($ta->creator->is($pptk))->toBeTrue();

    $createLog = ActivityLog::where('model_type', TahunAnggaran::class)
        ->where('model_id', $ta->id)
        ->where('aksi', 'create')
        ->first();

    expect($createLog)->not->toBeNull()
        ->and($createLog->user_id)->toBe($pptk->id)
        ->and($createLog->user_name)->toBe('Budi PPTK')
        ->and($createLog->user_role)->toBe('pptk')
        ->and($createLog->data_lama)->toBeNull()
        ->and($createLog->data_baru['tahun'])->toBe(2026);

    $this->actingAs($kpa);

    $ta->update([
        'status' => 'terkunci',
        'nomor_dpa' => 'DPA/001/2026',
    ]);

    $ta->refresh();

    expect($ta->updated_by)->toBe($kpa->id)
        ->and($ta->updater->is($kpa))->toBeTrue();

    $updateLog = ActivityLog::where('model_type', TahunAnggaran::class)
        ->where('model_id', $ta->id)
        ->where('aksi', 'update')
        ->first();

    expect($updateLog)->not->toBeNull()
        ->and($updateLog->user_id)->toBe($kpa->id)
        ->and($updateLog->user_role)->toBe('kpa')
        ->and($updateLog->data_lama)->toHaveKeys(['status', 'nomor_dpa'])
        ->and($updateLog->data_lama['status'])->toBe('draft')
        ->and($updateLog->data_baru['status'])->toBe('terkunci')
        ->and($updateLog->data_baru)->not->toHaveKey('tahun');

    $ta->delete();

    $deleteLog = ActivityLog::where('model_type', TahunAnggaran::class)
        ->where('model_id', $ta->id)
        ->where('aksi', 'delete')
        ->first();

    expect($deleteLog)->not->toBeNull()
        ->and($deleteLog->data_lama['nomor_dpa'])->toBe('DPA/001/2026')
        ->and($deleteLog->data_baru)->toBeNull();
});

it('permanently locks spj after status becomes dibayar and enforces restrictOnDelete', function () {
    $pptk = User::factory()->create(['role' => 'pptk']);
    $bendahara = User::factory()->create(['role' => 'bendahara']);
    $this->actingAs($pptk);

    PengaturanInstansi::create([
        'nama_pemda' => 'Provinsi Kalimantan Selatan',
        'nama_dinas' => 'Dinas Koperasi dan UKM',
        'nama_unit' => 'Balatkop Kalsel',
    ]);

    $ta = TahunAnggaran::create(['tahun' => 2026, 'status' => 'terkunci', 'is_aktif' => true]);
    $program = Program::create(['kode' => '2.17', 'nama' => 'Program Pelatihan']);
    $kegiatan = Kegiatan::create(['program_id' => $program->id, 'kode' => '2.17.01', 'nama' => 'Pelatihan Koperasi']);
    $subKegiatan = SubKegiatan::create(['kegiatan_id' => $kegiatan->id, 'kode' => '2.17.01.001', 'nama' => 'Fasilitasi']);
    $kodeRekening = KodeRekening::create(['kode' => '5.1.02.02.01.0001', 'nama' => 'Honorarium']);

    PptkSubKegiatan::create([
        'tahun_anggaran_id' => $ta->id,
        'pptk_id' => $pptk->id,
        'sub_kegiatan_id' => $subKegiatan->id,
    ]);

    $kelompok = KelompokBelanja::create([
        'tahun_anggaran_id' => $ta->id,
        'sub_kegiatan_id' => $subKegiatan->id,
        'kode_rekening_id' => $kodeRekening->id,
        'nama' => 'Honor Narasumber',
    ]);
    $keterangan = KeteranganBelanja::create(['kelompok_belanja_id' => $kelompok->id, 'nama' => 'Kelas A']);
    $rincian = RincianBelanja::create([
        'keterangan_belanja_id' => $keterangan->id,
        'uraian' => 'Narasumber',
        'volume' => 2,
        'harga_satuan' => 900000,
        'jumlah' => 1800000,
    ]);

    $rekanan = Rekanan::create(['nama_rekanan' => 'CV Borneo Jaya', 'jenis' => 'toko_cv']);

    $spj = Spj::create([
        'tahun_anggaran_id' => $ta->id,
        'sub_kegiatan_id' => $subKegiatan->id,
        'pptk_id' => $pptk->id,
        'rekanan_id' => $rekanan->id,
        'tanggal_spj' => '2026-06-15',
        'uraian' => 'Pembayaran honorarium pelatihan',
        'jenis_pembayaran' => 'GU',
        'total_bruto' => 1800000,
        'total_pajak' => 90000,
        'total_netto' => 1710000,
        'status' => 'disetujui_kpa',
    ]);

    $detail = SpjDetail::create([
        'spj_id' => $spj->id,
        'rincian_belanja_id' => $rincian->id,
        'volume' => 2,
        'harga_satuan' => 900000,
        'jumlah' => 1800000,
    ]);

    $pajak = SpjPajak::create([
        'spj_id' => $spj->id,
        'jenis_pajak' => 'PPh 21',
        'persen' => 5,
        'nominal' => 90000,
    ]);

    SpjLampiran::create([
        'spj_id' => $spj->id,
        'nama_dokumen' => 'Kuitansi',
        'file_path' => 'lampiran/kuitansi.pdf',
        'uploaded_by' => $pptk->id,
    ]);

    SpjVerifikasi::create([
        'spj_id' => $spj->id,
        'user_id' => $bendahara->id,
        'role' => 'bendahara',
        'aksi' => 'bayar',
        'catatan' => 'Lunas',
    ]);

    BkuTransaksi::create([
        'tahun_anggaran_id' => $ta->id,
        'nomor_bku' => 'BKU-001',
        'tanggal' => '2026-06-16',
        'jenis_transaksi' => 'bayar_spj',
        'sumber_dana_kas' => 'GU',
        'kanal_kas' => 'bank',
        'pengeluaran' => 1710000,
        'spj_id' => $spj->id,
        'spj_pajak_id' => $pajak->id,
        'uraian' => 'Pembayaran SPJ 001',
    ]);

    expect(fn () => $rekanan->delete())->toThrow(QueryException::class);
    expect(fn () => $rincian->delete())->toThrow(QueryException::class);

    $this->actingAs($bendahara);
    $spj->update([
        'status' => 'dibayar',
        'dibayar_at' => now(),
        'dibayar_by' => $bendahara->id,
    ]);

    $spj->refresh();

    expect(fn () => $spj->update(['uraian' => 'Ubah setelah dibayar']))->toThrow(RuntimeException::class);
    expect(fn () => $spj->delete())->toThrow(RuntimeException::class);
    expect($spj->details)->toHaveCount(1)
        ->and($spj->pajaks)->toHaveCount(1)
        ->and($spj->lampirans)->toHaveCount(1)
        ->and($spj->verifikasis)->toHaveCount(1)
        ->and($spj->bkuTransaksis)->toHaveCount(1);
});
