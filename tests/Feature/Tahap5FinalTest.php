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
use App\Models\SpjPajak;
use App\Models\SubKegiatan;
use App\Models\TahunAnggaran;
use App\Models\User;
use App\Services\BkuPajakService;
use App\Services\RealisasiService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

function setupTahap5Fixtures(): array
{
    $ta = TahunAnggaran::create([
        'tahun' => 2026,
        'status' => 'terkunci',
        'is_aktif' => true,
        'locked_at' => now(),
    ]);

    PengaturanInstansi::create([
        'nama_pemda' => 'Pemerintah Provinsi Kalimantan Selatan',
        'nama_dinas' => 'Dinas Koperasi dan UKM',
        'nama_unit' => 'Balatkop Kalsel',
        'kota' => 'Banjarbaru',
    ]);

    $admin = User::factory()->create(['name' => 'Admin Sistem', 'role' => 'admin', 'is_aktif' => true]);
    $kpa = User::factory()->create(['name' => 'KPA Balatkop', 'nip' => '197001011995031001', 'role' => 'kpa', 'is_aktif' => true]);
    $bendahara = User::factory()->create(['name' => 'Bendahara Balatkop', 'nip' => '198002022005012002', 'role' => 'bendahara', 'is_aktif' => true]);
    $pptkA = User::factory()->create(['name' => 'PPTK Alpha', 'role' => 'pptk', 'is_aktif' => true]);
    $pptkB = User::factory()->create(['name' => 'PPTK Beta', 'role' => 'pptk', 'is_aktif' => true]);
    $stafA = User::factory()->create(['name' => 'Staf Alpha', 'role' => 'staf', 'pptk_id' => $pptkA->id, 'is_aktif' => true]);

    $program = Program::create(['kode' => '2.17.07', 'nama' => 'Program Pelatihan']);
    $kegiatan = Kegiatan::create(['program_id' => $program->id, 'kode' => '2.17.07.1.01', 'nama' => 'Kegiatan Pelatihan']);
    $subA = SubKegiatan::create(['kegiatan_id' => $kegiatan->id, 'kode' => '2.17.07.1.01.0001', 'nama' => 'Sub Kegiatan Alpha']);
    $subB = SubKegiatan::create(['kegiatan_id' => $kegiatan->id, 'kode' => '2.17.07.1.01.0002', 'nama' => 'Sub Kegiatan Beta']);

    PptkSubKegiatan::create(['tahun_anggaran_id' => $ta->id, 'pptk_id' => $pptkA->id, 'sub_kegiatan_id' => $subA->id]);
    PptkSubKegiatan::create(['tahun_anggaran_id' => $ta->id, 'pptk_id' => $pptkB->id, 'sub_kegiatan_id' => $subB->id]);

    $rekAtk = KodeRekening::create([
        'kode' => '5.1.02.01.01.0024',
        'nama' => 'Belanja ATK',
        'jenis_belanja' => 'Belanja Barang dan Jasa',
    ]);
    $rekModal = KodeRekening::create([
        'kode' => '5.2.02.05.01.0001',
        'nama' => 'Belanja Peralatan Kantor',
        'jenis_belanja' => 'Belanja Modal',
    ]);

    $kelA = KelompokBelanja::create([
        'tahun_anggaran_id' => $ta->id,
        'sub_kegiatan_id' => $subA->id,
        'kode_rekening_id' => $rekAtk->id,
        'nama' => 'Belanja ATK Alpha',
        'subtotal' => 1000000,
    ]);
    $ketA = KeteranganBelanja::create(['kelompok_belanja_id' => $kelA->id, 'nama' => 'Kertas & Tinta', 'subtotal' => 1000000]);
    $rincianA = RincianBelanja::create([
        'keterangan_belanja_id' => $ketA->id,
        'uraian' => 'Kertas A4',
        'volume' => 20,
        'satuan' => 'Rim',
        'harga_satuan' => 50000,
        'ppn_persen' => 0,
        'jumlah' => 1000000,
        'is_locked' => true,
        'is_aktif' => true,
    ]);

    $kelB = KelompokBelanja::create([
        'tahun_anggaran_id' => $ta->id,
        'sub_kegiatan_id' => $subB->id,
        'kode_rekening_id' => $rekModal->id,
        'nama' => 'Belanja Modal Beta',
        'subtotal' => 2000000,
    ]);
    $ketB = KeteranganBelanja::create(['kelompok_belanja_id' => $kelB->id, 'nama' => 'Laptop', 'subtotal' => 2000000]);
    $rincianB = RincianBelanja::create([
        'keterangan_belanja_id' => $ketB->id,
        'uraian' => 'Printer Kantor',
        'volume' => 1,
        'satuan' => 'Unit',
        'harga_satuan' => 2000000,
        'ppn_persen' => 0,
        'jumlah' => 2000000,
        'is_locked' => true,
        'is_aktif' => true,
    ]);

    $rekanan = Rekanan::create(['nama_rekanan' => 'CV Banua Mandiri', 'jenis' => 'toko_cv']);

    return compact(
        'ta',
        'admin',
        'kpa',
        'bendahara',
        'pptkA',
        'pptkB',
        'stafA',
        'subA',
        'subB',
        'rekAtk',
        'rekModal',
        'rincianA',
        'rincianB',
        'rekanan',
    );
}

it('runs full Tahap 5 flow: SP2D UP -> Tarik Tunai -> Bayar SPJ -> Setor Pajak NTPN -> Balanced Dashboard, BKU, & Cetak', function () {
    Storage::fake('public');
    $fx = setupTahap5Fixtures();
    $bkuService = app(BkuPajakService::class);

    // 1. Bendahara inputs SP2D UP Rp 10.000.000 (June)
    $this->actingAs($fx['bendahara'])
        ->post(route('bendahara.bku-manual.store'), [
            'jenis_transaksi' => 'sp2d_masuk',
            'sumber_dana_kas' => 'UP',
            'nomor_bku' => 'BKU-001',
            'tanggal' => '2026-06-01',
            'nomor_bukti' => 'SP2D-001/UP/2026',
            'nominal' => 10000000,
            'uraian' => 'Penerimaan SP2D UP TA 2026',
        ])
        ->assertRedirect(route('bendahara.bku-manual'));

    expect($bkuService->getSaldoKas($fx['ta']->id))->toBe([
        'saldo_bank' => 10000000.0,
        'saldo_tunai' => 0.0,
        'total_kas' => 10000000.0,
    ]);

    // 2. Overdraft tarik_tunai (> Saldo Bank) is rejected
    $this->actingAs($fx['bendahara'])
        ->post(route('bendahara.bku-manual.store'), [
            'jenis_transaksi' => 'tarik_tunai',
            'nomor_bku' => 'BKU-ERR',
            'tanggal' => '2026-06-02',
            'nominal' => 12000000,
            'uraian' => 'Tarik melebihi saldo bank',
        ])
        ->assertSessionHasErrors('nominal');

    // Valid tarik_tunai Rp 3.000.000 -> paired rows (bank out, tunai in)
    $this->actingAs($fx['bendahara'])
        ->post(route('bendahara.bku-manual.store'), [
            'jenis_transaksi' => 'tarik_tunai',
            'nomor_bku' => 'BKU-002',
            'tanggal' => '2026-06-02',
            'nomor_bukti' => 'CEK-001',
            'nominal' => 3000000,
            'uraian' => 'Pengisian Kas Tunai',
        ])
        ->assertRedirect(route('bendahara.bku-manual'));

    expect($bkuService->getSaldoKas($fx['ta']->id))->toBe([
        'saldo_bank' => 7000000.0,
        'saldo_tunai' => 3000000.0,
        'total_kas' => 10000000.0,
    ]);

    // Overdraft setor_bank (> Saldo Tunai) is rejected, valid Rp 500.000 passes
    $this->actingAs($fx['bendahara'])
        ->post(route('bendahara.bku-manual.store'), [
            'jenis_transaksi' => 'setor_bank',
            'nomor_bku' => 'BKU-ERR2',
            'tanggal' => '2026-06-03',
            'nominal' => 4000000,
            'uraian' => 'Setor melebihi saldo tunai',
        ])
        ->assertSessionHasErrors('nominal');

    $this->actingAs($fx['bendahara'])
        ->post(route('bendahara.bku-manual.store'), [
            'jenis_transaksi' => 'setor_bank',
            'nomor_bku' => 'BKU-003',
            'tanggal' => '2026-06-03',
            'nomor_bukti' => 'SLIP-001',
            'nominal' => 500000,
            'uraian' => 'Setor kelebihan tunai ke bank',
        ])
        ->assertRedirect(route('bendahara.bku-manual'));

    expect($bkuService->getSaldoKas($fx['ta']->id))->toBe([
        'saldo_bank' => 7500000.0,
        'saldo_tunai' => 2500000.0,
        'total_kas' => 10000000.0,
    ]);

    // 3. PPTK creates SPJ Rp 500.000 with PPN Rp 50.000 -> KPA approves -> Bendahara pays Tunai in July
    $this->actingAs($fx['pptkA'])
        ->post(route('spj.store'), [
            'sub_kegiatan_id' => $fx['subA']->id,
            'rekanan_id' => $fx['rekanan']->id,
            'nomor_spj' => '001/SPJ-GU/2026',
            'tanggal_spj' => '2026-07-05',
            'jenis_pembayaran' => 'GU',
            'uraian' => 'Belanja Kertas A4',
            'action' => 'ajukan',
            'details' => [[
                'rincian_belanja_id' => $fx['rincianA']->id,
                'volume' => 10,
                'harga_satuan' => 50000,
            ]],
            'pajaks' => [[
                'jenis_pajak' => 'PPN',
                'kode_akun_pajak' => '411211',
                'persen' => 11,
                'nominal' => 50000,
            ]],
        ])
        ->assertRedirect();

    $spj = Spj::firstOrFail();

    $this->actingAs($fx['kpa'])
        ->post(route('kpa.persetujuan-spj.setujui', $spj))
        ->assertRedirect();

    $this->actingAs($fx['bendahara'])
        ->post(route('bendahara.antrean-spj.bayar', $spj), [
            'nomor_bku' => 'BKU-004',
            'metode_pembayaran' => 'tunai',
            'tanggal_bayar' => '2026-07-05',
        ])
        ->assertRedirect();

    // After tunai payment of bruto 500k & pungut_pajak 50k => tunai = 2,500,000 - 450,000 = 2,050,000
    expect($bkuService->getSaldoKas($fx['ta']->id))->toBe([
        'saldo_bank' => 7500000.0,
        'saldo_tunai' => 2050000.0,
        'total_kas' => 9550000.0,
    ]);

    // Auto-generated SPJ/Pajak BKU rows CANNOT be deleted from BKU
    $protectedBku = BkuTransaksi::whereNotNull('spj_id')->firstOrFail();
    $this->actingAs($fx['bendahara'])
        ->delete(route('bendahara.bku-manual.destroy', $protectedBku))
        ->assertForbidden();

    // 4. Bendahara settles tax via Input Setor Pajak (ID Billing & NTPN) on Bank channel
    $spjPajak = SpjPajak::firstOrFail();
    $buktiFile = UploadedFile::fake()->create('bukti-ntpn.pdf', 100, 'application/pdf');

    $this->actingAs($fx['bendahara'])
        ->post(route('bendahara.rekap-pajak.setor', $spjPajak), [
            'id_billing' => '820260706000111',
            'ntpn' => 'NTPN99887766',
            'tanggal_setor' => '2026-07-06',
            'nomor_bku' => 'BKU-005',
            'kanal_kas' => 'bank',
            'bukti_setor' => $buktiFile,
        ])
        ->assertRedirect(route('bendahara.rekap-pajak'));

    expect($spjPajak->fresh()->status_setor)->toBe('sudah_disetor')
        ->and($spjPajak->fresh()->ntpn)->toBe('NTPN99887766')
        ->and($spjPajak->fresh()->bukti_setor_path)->toStartWith('bukti_pajak/');
    Storage::disk('public')->assertExists($spjPajak->fresh()->bukti_setor_path);

    // Final balanced cash check: Bank = 7,500,000 - 50,000 = 7,450,000; Tunai = 2,050,000; Total = 9,500,000
    expect($bkuService->getSaldoKas($fx['ta']->id))->toBe([
        'saldo_bank' => 7450000.0,
        'saldo_tunai' => 2050000.0,
        'total_kas' => 9500000.0,
    ]);

    // 5. Verify monthly BKU running balance (July starts with saldo_awal = June closing 10,000,000)
    $julyLedger = $bkuService->getBkuLedger($fx['ta']->id, ['bulan' => 7]);
    expect($julyLedger['saldo_awal'])->toBe(10000000.0)
        ->and($julyLedger['total_penerimaan'])->toBe(50000.0)
        ->and($julyLedger['total_pengeluaran'])->toBe(550000.0)
        ->and($julyLedger['saldo_akhir'])->toBe(9500000.0);

    // 6. Dashboard assertions across roles (saldo kas tidak ditampilkan di dashboard, tetap ada di BKU)
    $this->actingAs($fx['kpa'])
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('3.000.000,00')
        ->assertSee('500.000,00')
        ->assertSee('2.500.000,00')
        ->assertDontSee('Saldo Bank')
        ->assertDontSee('Saldo Tunai')
        ->assertDontSee('Total Kas Bendahara')
        ->assertDontSee('Pajak Belum Disetor')
        ->assertSee('Grafik Realisasi Per Bulan')
        ->assertSee('Grafik Realisasi Per Triwulan')
        ->assertSee('Rekap Realisasi per Program')
        ->assertDontSee('Rekap Realisasi per Sub Kegiatan');

    $kpaDashData = app(RealisasiService::class)->getDashboardData($fx['ta'], $fx['kpa']);
    expect($kpaDashData['realisasi_bulanan']['nominal'][6])->toBe(500000.0)
        ->and($kpaDashData['realisasi_triwulan']['nominal'][2])->toBe(500000.0);

    $this->actingAs($fx['bendahara'])
        ->get(route('bku.index'))
        ->assertOk()
        ->assertSee('7.450.000,00')
        ->assertSee('2.050.000,00')
        ->assertSee('9.500.000,00');

    // PPTK Alpha & Staf Alpha only see Sub Kegiatan Alpha (Pagu 1,000,000, Realisasi 500,000, Sisa 500,000)
    $this->actingAs($fx['pptkA'])
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('1.000.000,00')
        ->assertSee('50,00%')
        ->assertDontSee('Sub Kegiatan Beta')
        ->assertDontSee('Saldo Bank');

    // 7. Print views & Monitoring Realisasi
    $this->actingAs($fx['bendahara'])
        ->get(route('bku.cetak', ['bulan' => 7]))
        ->assertOk()
        ->assertSee('Saldo Awal Bulan Sebelumnya')
        ->assertSee('9.500.000,00');

    // Custom period & search filter on BKU index
    $this->actingAs($fx['bendahara'])
        ->get(route('bku.index', [
            'tanggal_dari' => '2026-07-01',
            'tanggal_sampai' => '2026-07-31',
        ]))
        ->assertOk()
        ->assertSee('Saldo Awal Periode Ini')
        ->assertSee('BKU-005');

    $this->actingAs($fx['bendahara'])
        ->get(route('bku.index', ['search' => 'NTPN99887766']))
        ->assertOk()
        ->assertSee('BKU-005')
        ->assertSee('Januari')
        ->assertSee('Agustus')
        ->assertDontSee('January')
        ->assertDontSee('August')
        ->assertDontSee('BKU-002');

    $this->actingAs($fx['bendahara'])
        ->get(route('pajak.cetak', ['bulan' => 8]))
        ->assertOk()
        ->assertSee('Bulan: Agustus')
        ->assertDontSee('August');

    $this->actingAs($fx['bendahara'])
        ->get(route('pajak.cetak'))
        ->assertOk()
        ->assertSee('NTPN99887766')
        ->assertSee('820260706000111');

    $this->actingAs($fx['kpa'])
        ->get(route('kpa.monitoring-realisasi'))
        ->assertOk()
        ->assertSee('Sub Kegiatan Alpha')
        ->assertSee('5.1.02.01.01.0024')
        ->assertSee('Kertas A4')
        ->assertSee('Persentasi')
        ->assertSee('Koef:')
        ->assertDontSee('Program:')
        ->assertDontSee('Jenis Belanja');

    $this->actingAs($fx['admin'])
        ->get(route('monitoring-realisasi.cetak'))
        ->assertOk()
        ->assertSee('LAPORAN REALISASI ANGGARAN');

    // 8. Audit trail verified for BkuTransaksi & SpjPajak
    expect(ActivityLog::where('model_type', BkuTransaksi::class)->exists())->toBeTrue()
        ->and(ActivityLog::where('model_type', SpjPajak::class)->where('aksi', 'update')->exists())->toBeTrue();
});

it('enforces read-only access for admin & kpa on BKU/Pajak, deletes manual BKU entries, and filters ActivityLog', function () {
    $fx = setupTahap5Fixtures();

    // Admin & KPA can read BKU & Pajak, but cannot mutate
    $this->actingAs($fx['admin'])->get(route('bku.index'))->assertOk();
    $this->actingAs($fx['kpa'])->get(route('bku.index'))->assertOk();
    $this->actingAs($fx['admin'])->get(route('pajak.index'))->assertOk();
    $this->actingAs($fx['kpa'])->get(route('pajak.index'))->assertOk();

    $this->actingAs($fx['admin'])->post(route('bendahara.bku-manual.store'), [])->assertForbidden();
    $this->actingAs($fx['kpa'])->post(route('bendahara.bku-manual.store'), [])->assertForbidden();

    // PPTK & Staf forbidden on BKU, Pajak, Monitoring, ActivityLogs
    $this->actingAs($fx['pptkA'])->get(route('bku.index'))->assertForbidden();
    $this->actingAs($fx['stafA'])->get(route('pajak.index'))->assertForbidden();
    $this->actingAs($fx['pptkA'])->get(route('monitoring-realisasi.index'))->assertForbidden();
    $this->actingAs($fx['bendahara'])->get(route('activity-logs.index'))->assertForbidden();

    // Bendahara records SP2D then Pengembalian STS, and deletes manual BKU entry
    $this->actingAs($fx['bendahara'])
        ->post(route('bendahara.bku-manual.store'), [
            'jenis_transaksi' => 'sp2d_masuk',
            'sumber_dana_kas' => 'TU',
            'nomor_bku' => 'BKU-TU-1',
            'tanggal' => '2026-08-01',
            'nominal' => 2000000,
            'uraian' => 'SP2D TU',
        ])
        ->assertRedirect();

    $this->actingAs($fx['bendahara'])
        ->post(route('bendahara.bku-manual.store'), [
            'jenis_transaksi' => 'pengembalian_sts',
            'sumber_dana_kas' => 'TU',
            'kanal_kas' => 'bank',
            'nomor_bku' => 'BKU-STS-1',
            'tanggal' => '2026-08-10',
            'nomor_bukti' => 'STS-001',
            'nominal' => 300000,
            'uraian' => 'Pengembalian Sisa TU',
        ])
        ->assertRedirect();

    expect(app(BkuPajakService::class)->getSaldoKas($fx['ta']->id)['saldo_bank'])->toBe(1700000.0);

    $stsRow = BkuTransaksi::where('jenis_transaksi', 'pengembalian_sts')->firstOrFail();
    $this->actingAs($fx['bendahara'])
        ->delete(route('bendahara.bku-manual.destroy', $stsRow))
        ->assertRedirect();

    expect(BkuTransaksi::find($stsRow->id))->toBeNull()
        ->and(app(BkuPajakService::class)->getSaldoKas($fx['ta']->id)['saldo_bank'])->toBe(2000000.0);

    // Admin Activity Logs filters (user_id, aksi, date range) & Detail Perubahan button
    $this->actingAs($fx['admin'])
        ->get(route('activity-logs.index', [
            'user_id' => $fx['bendahara']->id,
            'aksi' => 'create',
            'tanggal_dari' => now()->toDateString(),
            'tanggal_sampai' => now()->toDateString(),
        ]))
        ->assertOk()
        ->assertSee('Detail Perubahan')
        ->assertSee('BkuTransaksi');
});
