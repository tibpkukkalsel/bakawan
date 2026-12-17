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
use App\Services\SpjService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

function setupSpjFixtures(string $taStatus = 'terkunci'): array
{
    $ta = TahunAnggaran::create([
        'tahun' => 2026,
        'status' => $taStatus,
        'is_aktif' => true,
        'locked_at' => $taStatus === 'terkunci' ? now() : null,
    ]);

    PengaturanInstansi::create([
        'nama_pemda' => 'Pemerintah Provinsi Kalimantan Selatan',
        'nama_dinas' => 'Dinas Koperasi dan UKM',
        'nama_unit' => 'Balatkop Kalsel',
        'kota' => 'Banjarbaru',
    ]);

    $admin = User::factory()->create(['role' => 'admin', 'is_aktif' => true]);
    $kpa = User::factory()->create(['name' => 'Drs. KPA Utama', 'nip' => '197001011995031001', 'role' => 'kpa', 'is_aktif' => true]);
    $bendahara = User::factory()->create(['name' => 'Bendahara Pengeluaran', 'nip' => '198002022005012002', 'role' => 'bendahara', 'is_aktif' => true]);
    $pptkA = User::factory()->create(['name' => 'PPTK Alpha', 'nip' => '198503032010011003', 'role' => 'pptk', 'is_aktif' => true]);
    $pptkB = User::factory()->create(['name' => 'PPTK Beta', 'nip' => '198604042011011004', 'role' => 'pptk', 'is_aktif' => true]);
    $stafA = User::factory()->create(['name' => 'Staf Alpha', 'role' => 'staf', 'pptk_id' => $pptkA->id, 'is_aktif' => true]);

    $program = Program::create(['kode' => '2.17.07', 'nama' => 'Program Pelatihan']);
    $kegiatan = Kegiatan::create(['program_id' => $program->id, 'kode' => '2.17.07.1.01', 'nama' => 'Kegiatan Pelatihan']);
    $subA = SubKegiatan::create(['kegiatan_id' => $kegiatan->id, 'kode' => '2.17.07.1.01.0001', 'nama' => 'Sub Kegiatan Alpha']);
    $subB = SubKegiatan::create(['kegiatan_id' => $kegiatan->id, 'kode' => '2.17.07.1.01.0002', 'nama' => 'Sub Kegiatan Beta']);

    PptkSubKegiatan::create([
        'tahun_anggaran_id' => $ta->id,
        'pptk_id' => $pptkA->id,
        'sub_kegiatan_id' => $subA->id,
    ]);
    PptkSubKegiatan::create([
        'tahun_anggaran_id' => $ta->id,
        'pptk_id' => $pptkB->id,
        'sub_kegiatan_id' => $subB->id,
    ]);

    $rek = KodeRekening::create([
        'kode' => '5.1.02.01.01.0024',
        'nama' => 'Belanja Alat/Bahan untuk Kegiatan Kantor-ATK',
        'jenis_belanja' => 'Belanja Barang dan Jasa',
    ]);

    $kelA = KelompokBelanja::create([
        'tahun_anggaran_id' => $ta->id,
        'sub_kegiatan_id' => $subA->id,
        'kode_rekening_id' => $rek->id,
        'nama' => 'Belanja Perlengkapan',
        'sumber_dana' => 'PAD',
        'subtotal' => 2000000,
    ]);
    $ketA = KeteranganBelanja::create([
        'kelompok_belanja_id' => $kelA->id,
        'nama' => 'ATK Pelatihan',
        'subtotal' => 2000000,
    ]);
    $rincianA1 = RincianBelanja::create([
        'keterangan_belanja_id' => $ketA->id,
        'uraian' => 'Kertas A4 70gr',
        'spesifikasi' => 'Sidu',
        'koefisien_teks' => '20 Rim',
        'volume' => 20,
        'satuan' => 'Rim',
        'harga_satuan' => 50000,
        'ppn_persen' => 0,
        'jumlah' => 1000000,
        'is_locked' => $taStatus === 'terkunci',
        'is_aktif' => true,
    ]);
    $rincianA2 = RincianBelanja::create([
        'keterangan_belanja_id' => $ketA->id,
        'uraian' => 'Tinta Printer',
        'volume' => 5,
        'satuan' => 'Botol',
        'harga_satuan' => 200000,
        'ppn_persen' => 0,
        'jumlah' => 1000000,
        'is_locked' => $taStatus === 'terkunci',
        'is_aktif' => true,
    ]);

    $kelB = KelompokBelanja::create([
        'tahun_anggaran_id' => $ta->id,
        'sub_kegiatan_id' => $subB->id,
        'kode_rekening_id' => $rek->id,
        'nama' => 'Belanja Sub B',
        'subtotal' => 500000,
    ]);
    $ketB = KeteranganBelanja::create(['kelompok_belanja_id' => $kelB->id, 'nama' => 'Item Sub B', 'subtotal' => 500000]);
    $rincianB = RincianBelanja::create([
        'keterangan_belanja_id' => $ketB->id,
        'uraian' => 'Spidol Papan Tulis',
        'volume' => 10,
        'satuan' => 'Buah',
        'harga_satuan' => 50000,
        'ppn_persen' => 0,
        'jumlah' => 500000,
        'is_locked' => $taStatus === 'terkunci',
        'is_aktif' => true,
    ]);

    $rekanan = Rekanan::create([
        'nama_rekanan' => 'CV Sinar Borneo',
        'jenis' => 'toko_cv',
        'nama_pimpinan' => 'H. Ahmad',
        'npwp' => '01.234.567.8-731.000',
        'nama_bank' => 'Bank Kalsel',
        'no_rekening' => '0011223344',
        'atas_nama_rekening' => 'CV Sinar Borneo',
    ]);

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
        'rek',
        'rincianA1',
        'rincianA2',
        'rincianB',
        'rekanan',
    );
}

it('forbids creating SPJ when active TahunAnggaran is not terkunci', function () {
    $fx = setupSpjFixtures('draft');

    $this->actingAs($fx['pptkA'])
        ->get(route('spj.create'))
        ->assertRedirect(route('pptk.pengajuan-spj'))
        ->assertSessionHas('error');

    $this->actingAs($fx['pptkA'])
        ->post(route('spj.store'), [
            'sub_kegiatan_id' => $fx['subA']->id,
            'tanggal_spj' => '2026-06-10',
            'jenis_pembayaran' => 'GU',
            'uraian' => 'Coba buat saat draft',
            'action' => 'draft',
            'details' => [[
                'rincian_belanja_id' => $fx['rincianA1']->id,
                'volume' => 1,
                'harga_satuan' => 50000,
                'ppn_persen' => 0,
            ]],
        ])
        ->assertForbidden();
});

it('validates real-time sisa pagu and blocks overbudget claims across active SPJs', function () {
    $fx = setupSpjFixtures('terkunci');

    // Staf creates draft consuming 700,000 of 1,000,000 on rincianA1
    $this->actingAs($fx['stafA'])
        ->post(route('spj.store'), [
            'sub_kegiatan_id' => $fx['subA']->id,
            'rekanan_id' => $fx['rekanan']->id,
            'nomor_spj' => '001/SPJ-GU/2026',
            'tanggal_spj' => '2026-06-10',
            'jenis_pembayaran' => 'GU',
            'uraian' => 'Pembelian Kertas Tahap 1',
            'action' => 'draft',
            'details' => [[
                'rincian_belanja_id' => $fx['rincianA1']->id,
                'volume' => 14,
                'harga_satuan' => 50000,
                'ppn_persen' => 0,
            ]],
        ])
        ->assertRedirect();

    $firstSpj = Spj::firstOrFail();
    expect($firstSpj->pptk_id)->toBe($fx['pptkA']->id)
        ->and($firstSpj->created_by)->toBe($fx['stafA']->id);

    // JSON endpoint reports sisa_pagu = 300,000 for rincianA1
    $jsonRes = $this->actingAs($fx['pptkA'])
        ->getJson(route('spj.rincian-items', $fx['subA']))
        ->assertOk()
        ->json('items');

    $itemA1 = collect($jsonRes)->firstWhere('id', $fx['rincianA1']->id);
    expect((float) $itemA1['pagu_awal'])->toBe(1000000.0)
        ->and((float) $itemA1['sudah_dipakai'])->toBe(700000.0)
        ->and((float) $itemA1['sisa_pagu'])->toBe(300000.0)
        ->and((float) $itemA1['volume_awal'])->toBe(20.0)
        ->and((float) $itemA1['volume_dipakai'])->toBe(14.0)
        ->and((float) $itemA1['sisa_volume'])->toBe(6.0);

    // Attempting second SPJ claiming 350,000 on rincianA1 is rejected
    $this->actingAs($fx['pptkA'])
        ->post(route('spj.store'), [
            'sub_kegiatan_id' => $fx['subA']->id,
            'tanggal_spj' => '2026-06-11',
            'jenis_pembayaran' => 'GU',
            'uraian' => 'Pembelian Kertas Overbudget',
            'action' => 'draft',
            'details' => [[
                'rincian_belanja_id' => $fx['rincianA1']->id,
                'volume' => 7,
                'harga_satuan' => 50000,
                'ppn_persen' => 0,
            ]],
        ])
        ->assertSessionHasErrors('details');

    // Duplicate rincian_belanja_id in the same SPJ is rejected
    $this->actingAs($fx['pptkA'])
        ->post(route('spj.store'), [
            'sub_kegiatan_id' => $fx['subA']->id,
            'tanggal_spj' => '2026-06-12',
            'jenis_pembayaran' => 'GU',
            'uraian' => 'Coba item ganda',
            'action' => 'draft',
            'details' => [
                [
                    'rincian_belanja_id' => $fx['rincianA1']->id,
                    'volume' => 1,
                    'harga_satuan' => 50000,
                ],
                [
                    'rincian_belanja_id' => $fx['rincianA1']->id,
                    'volume' => 1,
                    'harga_satuan' => 50000,
                ],
            ],
        ])
        ->assertSessionHasErrors('details.1.rincian_belanja_id');

    // Staf/PPTK A cannot access Sub Kegiatan B or PPTK B's data
    $this->actingAs($fx['stafA'])
        ->getJson(route('spj.rincian-items', $fx['subB']))
        ->assertForbidden();
});

it('runs full SPJ workflow from draft -> ditolak_kpa -> revisi -> disetujui_kpa -> ditolak_bendahara -> revisi -> dibayar with auto BKU and permanent lock', function () {
    Storage::fake('public');
    $fx = setupSpjFixtures('terkunci');

    $this->actingAs($fx['stafA'])
        ->get(route('spj.create'))
        ->assertOk()
        ->assertSee('ID Billing')
        ->assertDontSee('Upload Bukti Dukung')
        ->assertDontSee('Kode Akun');

    // 1. Staf creates draft with details, pajaks, and 2 attachments
    $notaFile = UploadedFile::fake()->image('nota-toko.jpg');
    $kuitansiFile = UploadedFile::fake()->create('kuitansi.pdf', 120, 'application/pdf');

    $this->actingAs($fx['stafA'])
        ->post(route('spj.store'), [
            'sub_kegiatan_id' => $fx['subA']->id,
            'rekanan_id' => $fx['rekanan']->id,
            'nomor_spj' => '002/SPJ-GU/2026',
            'tanggal_spj' => '2026-06-15',
            'jenis_pembayaran' => 'GU',
            'uraian' => 'Belanja ATK Pelatihan Angkatan I',
            'action' => 'draft',
            'details' => [
                [
                    'rincian_belanja_id' => $fx['rincianA1']->id,
                    'volume' => 10,
                    'harga_satuan' => 50000,
                    'ppn_persen' => 10,
                ],
                [
                    'rincian_belanja_id' => $fx['rincianA2']->id,
                    'volume' => 2,
                    'harga_satuan' => 200000,
                    'ppn_persen' => 0,
                ],
            ],
            'pajaks' => [
                [
                    'jenis_pajak' => 'PPN',
                    'kode_akun_pajak' => '411211',
                    'persen' => 11,
                    'nominal' => 50000,
                ],
                [
                    'jenis_pajak' => 'PPh 22',
                    'kode_akun_pajak' => '411122',
                    'persen' => 1.5,
                    'nominal' => 15000,
                ],
            ],
            'lampiran_names' => ['Nota Toko', 'Kuitansi Bertanda Tangan'],
            'lampiran_files' => [$notaFile, $kuitansiFile],
        ])
        ->assertRedirect();

    $spj = Spj::with(['details', 'pajaks', 'lampirans'])->firstOrFail();
    // 10 * 50,000 * 1.1 = 550,000 + 2 * 200,000 = 400,000 => bruto 950,000; pajak 65,000; netto 885,000
    expect($spj->status)->toBe('draft')
        ->and((float) $spj->total_bruto)->toBe(950000.0)
        ->and((float) $spj->total_pajak)->toBe(65000.0)
        ->and((float) $spj->total_netto)->toBe(885000.0)
        ->and($spj->details)->toHaveCount(2)
        ->and($spj->pajaks)->toHaveCount(2)
        ->and($spj->lampirans)->toHaveCount(2);

    Storage::disk('public')->assertExists($spj->lampirans[0]->file_path);

    // Delete 1 attachment while still editable
    $lampiranToDelete = $spj->lampirans[1];
    $this->actingAs($fx['stafA'])
        ->delete(route('spj.lampiran.destroy', [$spj, $lampiranToDelete]))
        ->assertRedirect();
    expect(SpjLampiran::find($lampiranToDelete->id))->toBeNull();
    Storage::disk('public')->assertMissing($lampiranToDelete->file_path);

    // 2. PPTK submits to KPA
    $this->actingAs($fx['pptkA'])
        ->post(route('spj.ajukan', $spj))
        ->assertRedirect(route('spj.show', $spj));
    expect($spj->fresh()->status)->toBe('diajukan_kpa')
        ->and(SpjVerifikasi::where('spj_id', $spj->id)->latest('id')->first()->aksi)->toBe('ajukan');

    // 3. KPA rejects with reason
    $this->actingAs($fx['kpa'])
        ->get(route('kpa.persetujuan-spj'))
        ->assertOk()
        ->assertSee('002/SPJ-GU/2026');

    $this->actingAs($fx['kpa'])
        ->post(route('kpa.persetujuan-spj.tolak', $spj), ['catatan' => ''])
        ->assertSessionHasErrors('catatan');

    $this->actingAs($fx['kpa'])
        ->post(route('kpa.persetujuan-spj.tolak', $spj), ['catatan' => 'Lengkapi tanda tangan pada nota toko.'])
        ->assertRedirect(route('spj.show', $spj));

    expect($spj->fresh()->status)->toBe('ditolak_kpa');

    // Rejected SPJ frees pagu until revised/resubmitted
    expect(app(SpjService::class)->getUsedAmountsByRincianIds($fx['ta']->id, [$fx['rincianA1']->id]))->toBe([]);

    // 4. PPTK revises & resubmits (aksi = 'revisi')
    $this->actingAs($fx['pptkA'])
        ->put(route('spj.update', $spj), [
            'sub_kegiatan_id' => $fx['subA']->id,
            'rekanan_id' => $fx['rekanan']->id,
            'nomor_spj' => '002/SPJ-GU/2026',
            'tanggal_spj' => '2026-06-15',
            'jenis_pembayaran' => 'GU',
            'uraian' => 'Belanja ATK Pelatihan Angkatan I (Revisi)',
            'action' => 'ajukan',
            'details' => [[
                'rincian_belanja_id' => $fx['rincianA1']->id,
                'volume' => 10,
                'harga_satuan' => 50000,
                'ppn_persen' => 0,
            ]],
            'pajaks' => [[
                'jenis_pajak' => 'PPN',
                'kode_akun_pajak' => '411211',
                'persen' => 11,
                'nominal' => 50000,
            ]],
        ])
        ->assertRedirect(route('spj.show', $spj));

    expect($spj->fresh()->status)->toBe('diajukan_kpa')
        ->and((float) $spj->fresh()->total_bruto)->toBe(500000.0)
        ->and((float) $spj->fresh()->total_netto)->toBe(450000.0)
        ->and(SpjVerifikasi::where('spj_id', $spj->id)->latest('id')->first()->aksi)->toBe('revisi');

    // 5. KPA approves -> disetujui_kpa
    $this->actingAs($fx['kpa'])
        ->post(route('kpa.persetujuan-spj.setujui', $spj))
        ->assertRedirect(route('spj.show', $spj));

    expect($spj->fresh()->status)->toBe('disetujui_kpa')
        ->and($spj->fresh()->disetujui_kpa_at)->not->toBeNull();

    // 6. Bendahara rejects -> ditolak_bendahara
    $this->actingAs($fx['bendahara'])
        ->get(route('bendahara.antrean-spj'))
        ->assertOk()
        ->assertSee('002/SPJ-GU/2026');

    $this->actingAs($fx['bendahara'])
        ->post(route('bendahara.antrean-spj.tolak', $spj), ['catatan' => 'Tambah potongan PPh 22.'])
        ->assertRedirect(route('spj.show', $spj));

    expect($spj->fresh()->status)->toBe('ditolak_bendahara');

    // 7. PPTK revises again -> diajukan_kpa -> KPA approves -> disetujui_kpa
    $this->actingAs($fx['pptkA'])
        ->put(route('spj.update', $spj), [
            'sub_kegiatan_id' => $fx['subA']->id,
            'rekanan_id' => $fx['rekanan']->id,
            'nomor_spj' => '002/SPJ-GU/2026',
            'tanggal_spj' => '2026-06-15',
            'jenis_pembayaran' => 'GU',
            'uraian' => 'Belanja ATK Pelatihan Angkatan I (Final)',
            'action' => 'ajukan',
            'details' => [[
                'rincian_belanja_id' => $fx['rincianA1']->id,
                'volume' => 10,
                'harga_satuan' => 50000,
                'ppn_persen' => 0,
            ]],
            'pajaks' => [
                ['jenis_pajak' => 'PPN', 'id_billing' => '820260706000999', 'kode_akun_pajak' => '411211', 'persen' => 11, 'nominal' => 50000],
                ['jenis_pajak' => 'PPh 22', 'id_billing' => '820260706000888', 'kode_akun_pajak' => '411122', 'persen' => 1.5, 'nominal' => 7500],
            ],
        ])
        ->assertRedirect(route('spj.show', $spj));

    $this->actingAs($fx['kpa'])
        ->post(route('kpa.persetujuan-spj.setujui', $spj))
        ->assertRedirect(route('spj.show', $spj));

    // 8. Bendahara processes payment -> dibayar + auto BKU (GU non_tunai -> bank)
    $this->actingAs($fx['bendahara'])
        ->post(route('bendahara.antrean-spj.bayar', $spj), [
            'nomor_bku' => 'BKU-010/2026',
            'metode_pembayaran' => 'non_tunai',
            'tanggal_bayar' => '2026-06-20',
        ])
        ->assertRedirect(route('spj.show', $spj));

    $spjPaid = $spj->fresh();
    expect($spjPaid->status)->toBe('dibayar')
        ->and($spjPaid->nomor_bku)->toBe('BKU-010/2026')
        ->and($spjPaid->metode_pembayaran)->toBe('non_tunai')
        ->and($spjPaid->dibayar_by)->toBe($fx['bendahara']->id)
        ->and($spjPaid->dibayar_at)->not->toBeNull();

    // Auto BKU checks: 1 bayar_spj (pengeluaran 500,000) + 2 pungut_pajak (penerimaan 50,000 + 7,500) => net kas -442,500 (= -total_netto)
    $bkuRows = BkuTransaksi::where('spj_id', $spj->id)->orderBy('id')->get();
    expect($bkuRows)->toHaveCount(3)
        ->and($bkuRows[0]->jenis_transaksi)->toBe('bayar_spj')
        ->and($bkuRows[0]->kanal_kas)->toBe('bank')
        ->and($bkuRows[0]->sumber_dana_kas)->toBe('GU')
        ->and((float) $bkuRows[0]->pengeluaran)->toBe(500000.0)
        ->and($bkuRows[1]->jenis_transaksi)->toBe('pungut_pajak')
        ->and((float) $bkuRows[1]->penerimaan)->toBe(50000.0)
        ->and($bkuRows[2]->jenis_transaksi)->toBe('pungut_pajak')
        ->and((float) $bkuRows[2]->penerimaan)->toBe(7500.0);

    $netKasChange = $bkuRows->sum('penerimaan') - $bkuRows->sum('pengeluaran');
    expect((float) $netKasChange)->toBe(-442500.0);

    // 9. Permanent lock check (routes & model event + UI buttons hidden)
    $this->actingAs($fx['pptkA'])->get(route('spj.edit', $spjPaid))->assertForbidden();
    $this->actingAs($fx['pptkA'])->delete(route('spj.destroy', $spjPaid))->assertForbidden();
    $this->actingAs($fx['bendahara'])->post(route('bendahara.antrean-spj.tolak', $spjPaid), ['catatan' => 'Coba tolak'])->assertForbidden();

    expect(fn () => $spjPaid->update(['uraian' => 'Manipulasi']))->toThrow(RuntimeException::class);
    expect(fn () => $spjPaid->delete())->toThrow(RuntimeException::class);

    // Detail view shows timeline, BKU, grouped hierarchy ([#], [-]), and no Edit/Hapus buttons
    $this->actingAs($fx['admin'])
        ->get(route('spj.show', $spjPaid))
        ->assertOk()
        ->assertSee('Terkunci Permanen')
        ->assertSee('VERIFIKASI DITOLAK')
        ->assertDontSee('TOLAK KPA')
        ->assertSee('[#]')
        ->assertSee('[-]')
        ->assertSee('Belanja Perlengkapan')
        ->assertSee('ATK Pelatihan')
        ->assertSee('5.1.02.01.01.0024')
        ->assertSee('820260706000999')
        ->assertSee('Lengkapi tanda tangan pada nota toko.')
        ->assertSee('Tambah potongan PPh 22.')
        ->assertDontSee(route('spj.edit', $spjPaid), false);

    // Cetak view shows Terbilang, Instansi, PPTK snapshot, and Rekanan
    $this->actingAs($fx['pptkA'])
        ->get(route('spj.cetak', $spjPaid))
        ->assertOk()
        ->assertSee('Balatkop Kalsel')
        ->assertSee('Lima ratus ribu rupiah')
        ->assertSee('PPTK Alpha')
        ->assertSee('820260706000999')
        ->assertSee('198503032010011003')
        ->assertSee('CV Sinar Borneo');

    // HasAuditTrail verified for SPJ, Detail, Pajak, and BKU
    expect(ActivityLog::where('model_type', Spj::class)->exists())->toBeTrue()
        ->and(ActivityLog::where('model_type', SpjDetail::class)->exists())->toBeTrue()
        ->and(ActivityLog::where('model_type', SpjPajak::class)->exists())->toBeTrue()
        ->and(ActivityLog::where('model_type', BkuTransaksi::class)->exists())->toBeTrue();
});

it('creates sp2d_masuk and bayar_spj BKU entries on bank channel when paying LS SPJ', function () {
    $fx = setupSpjFixtures('terkunci');

    $this->actingAs($fx['pptkA'])
        ->post(route('spj.store'), [
            'sub_kegiatan_id' => $fx['subA']->id,
            'rekanan_id' => $fx['rekanan']->id,
            'nomor_spj' => '003/SPJ-LS/2026',
            'tanggal_spj' => '2026-06-21',
            'jenis_pembayaran' => 'LS',
            'uraian' => 'Belanja Langsung ATK',
            'action' => 'ajukan',
            'details' => [[
                'rincian_belanja_id' => $fx['rincianA2']->id,
                'volume' => 3,
                'harga_satuan' => 200000,
                'ppn_persen' => 0,
            ]],
        ])
        ->assertRedirect();

    $spj = Spj::firstOrFail();

    $this->actingAs($fx['kpa'])
        ->post(route('kpa.persetujuan-spj.setujui', $spj))
        ->assertRedirect();

    $this->actingAs($fx['bendahara'])
        ->post(route('bendahara.antrean-spj.bayar', $spj), [
            'nomor_bku' => 'BKU-011/2026',
            'metode_pembayaran' => 'tunai',
            'tanggal_bayar' => '2026-06-22',
        ])
        ->assertRedirect();

    $bkuRows = BkuTransaksi::where('spj_id', $spj->id)->orderBy('id')->get();
    expect($bkuRows)->toHaveCount(2)
        ->and($bkuRows[0]->jenis_transaksi)->toBe('sp2d_masuk')
        ->and($bkuRows[0]->kanal_kas)->toBe('bank')
        ->and($bkuRows[0]->sumber_dana_kas)->toBe('LS')
        ->and((float) $bkuRows[0]->penerimaan)->toBe(600000.0)
        ->and((float) $bkuRows[0]->pengeluaran)->toBe(0.0)
        ->and($bkuRows[1]->jenis_transaksi)->toBe('bayar_spj')
        ->and($bkuRows[1]->kanal_kas)->toBe('bank')
        ->and($bkuRows[1]->sumber_dana_kas)->toBe('LS')
        ->and((float) $bkuRows[1]->penerimaan)->toBe(0.0)
        ->and((float) $bkuRows[1]->pengeluaran)->toBe(600000.0);

    // Bank balance impact for LS is neutral (0)
    expect((float) ($bkuRows->sum('penerimaan') - $bkuRows->sum('pengeluaran')))->toBe(0.0);
    expect(SpjService::terbilang(1250500))->toBe('Satu juta dua ratus lima puluh ribu lima ratus rupiah');
});

it('requires selecting program, kegiatan, and sub kegiatan before listing SPJs and locks sub kegiatan in create form', function () {
    $fx = setupSpjFixtures('terkunci');

    // Assign pptkA to subB as well so pptkA has 2 sub kegiatans
    PptkSubKegiatan::where('tahun_anggaran_id', $fx['ta']->id)
        ->where('sub_kegiatan_id', $fx['subB']->id)
        ->update(['pptk_id' => $fx['pptkA']->id]);

    // Create one SPJ in subA
    $this->actingAs($fx['pptkA'])
        ->post(route('spj.store'), [
            'sub_kegiatan_id' => $fx['subA']->id,
            'nomor_spj' => '099/FILTER-TEST/2026',
            'tanggal_spj' => '2026-07-01',
            'jenis_pembayaran' => 'GU',
            'uraian' => 'SPJ Khusus Filter Sub A',
            'action' => 'draft',
            'details' => [[
                'rincian_belanja_id' => $fx['rincianA1']->id,
                'volume' => 1,
                'harga_satuan' => 50000,
                'ppn_persen' => 0,
            ]],
        ])
        ->assertRedirect();

    // Without sub_kegiatan_id filter: do NOT show SPJ rows directly
    $this->actingAs($fx['pptkA'])
        ->get(route('pptk.pengajuan-spj'))
        ->assertOk()
        ->assertSee('Filter Program, Kegiatan, &amp; Sub Kegiatan Belum Dipilih', false)
        ->assertDontSee('099/FILTER-TEST/2026');

    // Direct create without sub_kegiatan_id when owning multiple sub kegiatans redirects back
    $this->actingAs($fx['pptkA'])
        ->get(route('spj.create'))
        ->assertRedirect(route('pptk.pengajuan-spj'))
        ->assertSessionHas('error');

    // With sub_kegiatan_id filter: displays SPJ rows and links Buat SPJ Baru with sub_kegiatan_id
    $this->actingAs($fx['pptkA'])
        ->get(route('pptk.pengajuan-spj', ['sub_kegiatan_id' => $fx['subA']->id]))
        ->assertOk()
        ->assertSee('099/FILTER-TEST/2026')
        ->assertSee(route('spj.create', ['sub_kegiatan_id' => $fx['subA']->id]), false);

    // Create form with sub_kegiatan_id renders Sub Kegiatan as a heading and keeps hidden sub_kegiatan_id + Select2 assets
    $this->actingAs($fx['pptkA'])
        ->get(route('spj.create', ['sub_kegiatan_id' => $fx['subA']->id]))
        ->assertOk()
        ->assertSee($fx['subA']->kode)
        ->assertSee($fx['subA']->nama)
        ->assertDontSee('Terkunci')
        ->assertSee('select2.min.js', false)
        ->assertSee('select2.min.css', false)
        ->assertSee('optgroup', false)
        ->assertSee('name="sub_kegiatan_id"', false)
        ->assertSee('value="'.$fx['subA']->id.'"', false);
});

it('uses 32-char hashed SPJ route keys and rejects raw numeric IDs or tampered hashes', function () {
    $fx = setupSpjFixtures('terkunci');

    $this->actingAs($fx['pptkA'])
        ->post(route('spj.store'), [
            'sub_kegiatan_id' => $fx['subA']->id,
            'nomor_spj' => '100/HASH-TEST/2026',
            'tanggal_spj' => '2026-07-02',
            'jenis_pembayaran' => 'GU',
            'uraian' => 'Uji Hash Route SPJ',
            'action' => 'draft',
            'details' => [[
                'rincian_belanja_id' => $fx['rincianA1']->id,
                'volume' => 1,
                'harga_satuan' => 50000,
            ]],
        ])
        ->assertRedirect();

    $spj = Spj::firstOrFail();
    $hashedUrl = route('spj.show', $spj);
    $pathSegment = basename((string) parse_url($hashedUrl, PHP_URL_PATH));

    expect($pathSegment)->toMatch('/^[0-9a-f]{32}$/')
        ->and($pathSegment)->not->toBe((string) $spj->id);

    $this->actingAs($fx['pptkA'])
        ->get($hashedUrl)
        ->assertOk()
        ->assertSee('100/HASH-TEST/2026');

    $this->actingAs($fx['pptkA'])
        ->get('/spj/'.$spj->id)
        ->assertNotFound();

    $tampered = substr($pathSegment, 0, -1).($pathSegment[-1] === '0' ? '1' : '0');
    $this->actingAs($fx['pptkA'])
        ->get('/spj/'.$tampered)
        ->assertNotFound();
});
