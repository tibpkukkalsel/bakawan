<?php

use App\Models\Kegiatan;
use App\Models\KodeRekening;
use App\Models\PengaturanInstansi;
use App\Models\PptkSubKegiatan;
use App\Models\Program;
use App\Models\Spj;
use App\Models\SubKegiatan;
use App\Models\TahunAnggaran;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

it('renders role-appropriate routes and forbids unauthorized access across all 5 roles', function () {
    TahunAnggaran::create(['tahun' => 2026, 'status' => 'draft', 'is_aktif' => true]);

    $admin = User::factory()->create(['role' => 'admin', 'is_aktif' => true]);
    $kpa = User::factory()->create(['role' => 'kpa', 'is_aktif' => true]);
    $bendahara = User::factory()->create(['role' => 'bendahara', 'is_aktif' => true]);
    $pptk = User::factory()->create(['role' => 'pptk', 'is_aktif' => true]);
    $staf = User::factory()->create(['role' => 'staf', 'pptk_id' => $pptk->id, 'is_aktif' => true]);

    // Admin routes
    $this->actingAs($admin)->get(route('dashboard'))->assertOk()->assertSee('Mapping PPTK');
    $this->actingAs($admin)->get(route('pengaturan-instansi.edit'))->assertOk();
    $this->actingAs($admin)->get(route('users.index'))->assertOk();
    $this->actingAs($admin)->get(route('tahun-anggarans.index'))->assertOk();
    $this->actingAs($admin)->get(route('programs.index'))->assertOk();
    $this->actingAs($admin)->get(route('kegiatans.index'))->assertOk();
    $this->actingAs($admin)->get(route('sub-kegiatans.index'))->assertOk();
    $this->actingAs($admin)->get(route('kode-rekenings.index'))->assertOk();
    $this->actingAs($admin)->get(route('pptk-sub-kegiatans.index'))->assertOk();
    $this->actingAs($admin)->get(route('rekanans.index'))->assertOk();
    $this->actingAs($admin)->get(route('activity-logs.index'))->assertOk();
    $this->actingAs($admin)->get(route('kpa.persetujuan-spj'))->assertForbidden();

    // KPA routes
    $this->actingAs($kpa)->get(route('dashboard'))->assertOk()->assertSee('Persetujuan Anggaran');
    $this->actingAs($kpa)->get(route('kpa.persetujuan-anggaran'))->assertOk();
    $this->actingAs($kpa)->get(route('kpa.persetujuan-spj'))->assertOk();
    $this->actingAs($kpa)->get(route('kpa.monitoring-realisasi'))->assertOk();
    $this->actingAs($kpa)->get(route('tahun-anggarans.index'))->assertForbidden();

    // Bendahara routes
    $this->actingAs($bendahara)->get(route('dashboard'))->assertOk()->assertSee('BKU Manual');
    $this->actingAs($bendahara)->get(route('bendahara.antrean-spj'))->assertOk();
    $this->actingAs($bendahara)->get(route('bendahara.bku-manual'))->assertOk();
    $this->actingAs($bendahara)->get(route('bendahara.rekap-pajak'))->assertOk();
    $this->actingAs($bendahara)->get(route('rekanans.index'))->assertOk();
    $this->actingAs($bendahara)->get(route('programs.index'))->assertForbidden();

    // PPTK routes
    $this->actingAs($pptk)->get(route('dashboard'))->assertOk()->assertSee('Kelola Staf Saya');
    $this->actingAs($pptk)->get(route('users.index'))->assertOk();
    $this->actingAs($pptk)->get(route('anggaran.index'))->assertOk();
    $this->actingAs($pptk)->get(route('pptk.pengajuan-spj'))->assertOk();
    $this->actingAs($pptk)->get(route('rekanans.index'))->assertOk();
    $this->actingAs($pptk)->get(route('rekanans.create'))->assertOk();
    $this->actingAs($pptk)->post(route('rekanans.store'), [
        'nama_rekanan' => 'CV Mitra PPTK',
        'jenis' => 'toko_cv',
        'nama_pimpinan' => 'Budi Santoso',
    ])->assertRedirect(route('rekanans.index'));

    // Staf routes
    $this->actingAs($staf)->get(route('dashboard'))->assertOk()->assertSee('Pengajuan SPJ');
    $this->actingAs($staf)->get(route('staf.pengajuan-spj'))->assertOk();
    $this->actingAs($staf)->get(route('users.index'))->assertForbidden();
    $this->actingAs($staf)->get(route('rekanans.index'))->assertForbidden();
});

it('switches active session tahun anggaran via navbar and uploads logo to storage/public/logo', function () {
    Storage::fake('public');

    $ta2025 = TahunAnggaran::create(['tahun' => 2025, 'status' => 'terkunci', 'is_aktif' => false]);
    TahunAnggaran::create(['tahun' => 2026, 'status' => 'draft', 'is_aktif' => true]);

    $admin = User::factory()->create(['role' => 'admin', 'is_aktif' => true]);
    $this->actingAs($admin);

    $this->post(route('tahun-anggaran.switch'), [
        'tahun_anggaran_id' => $ta2025->id,
    ])->assertRedirect();

    expect(session('tahun_anggaran_id'))->toBe($ta2025->id)
        ->and(session('tahun_anggaran'))->toBe(2025);

    $file = UploadedFile::fake()->image('logo-balatkop.png');

    $this->put(route('pengaturan-instansi.update'), [
        'nama_pemda' => 'Pemerintah Provinsi Kalimantan Selatan',
        'nama_dinas' => 'Dinas Koperasi dan UKM',
        'nama_unit' => 'Balatkop Kalsel',
        'logo' => $file,
    ])->assertRedirect(route('pengaturan-instansi.edit'));

    $instansi = PengaturanInstansi::firstOrFail();
    expect($instansi->logo_path)->toStartWith('logo/');
    Storage::disk('public')->assertExists($instansi->logo_path);
});

it('supports crud for program, kegiatan, sub kegiatan, and kode rekening with unique kode validation', function () {
    TahunAnggaran::create(['tahun' => 2026, 'status' => 'draft', 'is_aktif' => true]);
    $admin = User::factory()->create(['role' => 'admin', 'is_aktif' => true]);
    $this->actingAs($admin);

    // Program
    $this->post(route('programs.store'), [
        'kode' => '2.17.07',
        'nama' => 'Program Pendidikan dan Latihan',
    ])->assertRedirect(route('programs.index'));

    $this->post(route('programs.store'), [
        'kode' => '2.17.07',
        'nama' => 'Duplikat',
    ])->assertSessionHasErrors('kode');

    $program = Program::where('kode', '2.17.07')->firstOrFail();

    // Kegiatan
    $this->post(route('kegiatans.store'), [
        'program_id' => $program->id,
        'kode' => '2.17.07.1.01',
        'nama' => 'Pelatihan Koperasi',
    ])->assertRedirect(route('kegiatans.index'));

    $kegiatan = Kegiatan::where('kode', '2.17.07.1.01')->firstOrFail();

    // Sub Kegiatan
    $this->post(route('sub-kegiatans.store'), [
        'kegiatan_id' => $kegiatan->id,
        'kode' => '2.17.07.1.01.0001',
        'nama' => 'Peningkatan Kapasitas SDM Koperasi',
    ])->assertRedirect(route('sub-kegiatans.index'));

    $subKegiatan = SubKegiatan::where('kode', '2.17.07.1.01.0001')->firstOrFail();

    // Kode Rekening
    $this->post(route('kode-rekenings.store'), [
        'kode' => '5.1.02.01.01.0024',
        'nama' => 'Belanja Alat/Bahan untuk Kegiatan Kantor-Alat Tulis Kantor',
        'jenis_belanja' => 'Belanja Barang dan Jasa',
    ])->assertRedirect(route('kode-rekenings.index'));

    $kodeRekening = KodeRekening::where('kode', '5.1.02.01.01.0024')->firstOrFail();

    expect($subKegiatan->kegiatan->is($kegiatan))->toBeTrue()
        ->and($kegiatan->program->is($program))->toBeTrue()
        ->and($kodeRekening->jenis_belanja)->toBe('Belanja Barang dan Jasa');

    $this->put(route('kode-rekenings.update', $kodeRekening), [
        'kode' => '5.1.02.01.01.0024',
        'nama' => 'Belanja ATK',
        'jenis_belanja' => 'Belanja Modal',
    ])->assertRedirect(route('kode-rekenings.index'));

    expect($kodeRekening->fresh()->nama)->toBe('Belanja ATK')
        ->and($kodeRekening->fresh()->jenis_belanja)->toBe('Belanja Modal');

    $this->get(route('kode-rekenings.index', ['jenis_belanja' => 'Belanja Modal']))
        ->assertOk()
        ->assertSee('Belanja ATK')
        ->assertSee('bg-label-warning');

    $this->get(route('kode-rekenings.index', ['jenis_belanja' => 'Belanja Pegawai']))
        ->assertOk()
        ->assertDontSee('Belanja ATK');
});

it('toggles user active status, blocks deleting users with transactions, and replaces pptk mid-year cleanly', function () {
    $ta = TahunAnggaran::create(['tahun' => 2026, 'status' => 'draft', 'is_aktif' => true]);
    $admin = User::factory()->create(['role' => 'admin', 'is_aktif' => true]);
    $pptkLama = User::factory()->create(['name' => 'PPTK Lama', 'role' => 'pptk', 'is_aktif' => true]);
    $pptkBaru = User::factory()->create(['name' => 'PPTK Baru', 'role' => 'pptk', 'is_aktif' => true]);
    $staf = User::factory()->create(['name' => 'Staf PPTK', 'role' => 'staf', 'pptk_id' => $pptkLama->id, 'is_aktif' => true]);

    $program = Program::create(['kode' => '2.17', 'nama' => 'Program']);
    $kegiatan = Kegiatan::create(['program_id' => $program->id, 'kode' => '2.17.01', 'nama' => 'Kegiatan']);
    $subKegiatan = SubKegiatan::create(['kegiatan_id' => $kegiatan->id, 'kode' => '2.17.01.001', 'nama' => 'Sub Kegiatan']);

    $this->actingAs($admin)->withSession(['tahun_anggaran_id' => $ta->id, 'tahun_anggaran' => 2026]);

    // First assign PPTK Lama
    $this->post(route('pptk-sub-kegiatans.assign'), [
        'sub_kegiatan_id' => $subKegiatan->id,
        'pptk_id' => $pptkLama->id,
    ])->assertRedirect(route('pptk-sub-kegiatans.index'));

    expect(PptkSubKegiatan::where('tahun_anggaran_id', $ta->id)->where('sub_kegiatan_id', $subKegiatan->id)->value('pptk_id'))
        ->toBe($pptkLama->id);

    // Create draft, ditolak, and dibayar SPJs under PPTK Lama
    $spjDraft = Spj::create([
        'tahun_anggaran_id' => $ta->id,
        'sub_kegiatan_id' => $subKegiatan->id,
        'pptk_id' => $pptkLama->id,
        'tanggal_spj' => '2026-04-01',
        'uraian' => 'SPJ Draft',
        'status' => 'draft',
    ]);

    $spjDitolak = Spj::create([
        'tahun_anggaran_id' => $ta->id,
        'sub_kegiatan_id' => $subKegiatan->id,
        'pptk_id' => $pptkLama->id,
        'tanggal_spj' => '2026-04-02',
        'uraian' => 'SPJ Ditolak KPA',
        'status' => 'ditolak_kpa',
    ]);

    $spjDibayar = Spj::create([
        'tahun_anggaran_id' => $ta->id,
        'sub_kegiatan_id' => $subKegiatan->id,
        'pptk_id' => $pptkLama->id,
        'tanggal_spj' => '2026-03-15',
        'uraian' => 'SPJ Sudah Dibayar',
        'status' => 'dibayar',
        'dibayar_at' => now(),
        'dibayar_by' => $admin->id,
    ]);

    // PPTK Lama has transactions: delete must be blocked, toggleActive works
    $this->delete(route('users.destroy', $pptkLama))
        ->assertRedirect(route('users.index'))
        ->assertSessionHas('error');

    expect(User::find($pptkLama->id))->not->toBeNull();

    $this->post(route('users.toggle-active', $pptkLama))
        ->assertRedirect(route('users.index'))
        ->assertSessionHas('success');

    expect($pptkLama->fresh()->is_aktif)->toBeFalse();

    // Replace PPTK Lama -> PPTK Baru moving Staf and draft/ditolak SPJs (dibayar remains PPTK Lama!)
    $this->post(route('pptk-sub-kegiatans.assign'), [
        'sub_kegiatan_id' => $subKegiatan->id,
        'pptk_id' => $pptkBaru->id,
        'pindahkan_staf' => '1',
        'alihkan_spj' => '1',
    ])->assertRedirect(route('pptk-sub-kegiatans.index'))
        ->assertSessionHas('success');

    expect(PptkSubKegiatan::where('tahun_anggaran_id', $ta->id)->where('sub_kegiatan_id', $subKegiatan->id)->value('pptk_id'))
        ->toBe($pptkBaru->id)
        ->and($staf->fresh()->pptk_id)->toBe($pptkBaru->id)
        ->and($spjDraft->fresh()->pptk_id)->toBe($pptkBaru->id)
        ->and($spjDitolak->fresh()->pptk_id)->toBe($pptkBaru->id)
        ->and($spjDibayar->fresh()->pptk_id)->toBe($pptkLama->id);
});
