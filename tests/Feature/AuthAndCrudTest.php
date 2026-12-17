<?php

use App\Models\ActivityLog;
use App\Models\PengaturanInstansi;
use App\Models\Rekanan;
use App\Models\TahunAnggaran;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('renders login page with asset urls, tahun anggaran dropdown, and no public register route', function () {
    TahunAnggaran::create(['tahun' => 2025, 'status' => 'terkunci', 'is_aktif' => false]);
    $ta2026 = TahunAnggaran::create(['tahun' => 2026, 'status' => 'draft', 'is_aktif' => true]);

    $response = $this->get(route('login'));

    $response->assertOk()
        ->assertDontSee('../assets/')
        ->assertSee('/assets/vendor/css/core.css')
        ->assertSee('/assets/vendor/css/pages/page-auth.css')
        ->assertSeeInOrder(['2026', '2025'])
        ->assertDontSee('(Aktif)')
        ->assertSee('value="'.$ta2026->id.'"', false);

    $this->get('/register')->assertNotFound();
});

it('allows first-time admin login when tahun_anggarans is empty and requires tahun_anggaran_id once populated', function () {
    $admin = User::factory()->create([
        'email' => 'admin@bakawan.test',
        'role' => 'admin',
        'is_aktif' => true,
        'password' => 'rahasia123',
    ]);

    $this->post(route('login.store'), [
        'email' => 'admin@bakawan.test',
        'password' => 'rahasia123',
    ])->assertRedirect(route('dashboard'));

    $this->assertAuthenticatedAs($admin);
    $this->post(route('logout'))->assertRedirect(route('login'));

    $ta = TahunAnggaran::create(['tahun' => 2026, 'status' => 'draft', 'is_aktif' => true]);

    $this->post(route('login.store'), [
        'email' => 'admin@bakawan.test',
        'password' => 'rahasia123',
    ])->assertSessionHasErrors('tahun_anggaran_id');

    $this->assertGuest();

    $oldSessionId = session()->getId();

    $this->post(route('login.store'), [
        'email' => 'admin@bakawan.test',
        'password' => 'rahasia123',
        'tahun_anggaran_id' => $ta->id,
    ])->assertRedirect(route('dashboard'));

    $this->assertAuthenticatedAs($admin);
    expect(session()->getId())->not->toBe($oldSessionId)
        ->and(session('tahun_anggaran_id'))->toBe($ta->id)
        ->and(session('tahun_anggaran'))->toBe(2026);

    $loginLog = ActivityLog::where('user_id', $admin->id)->where('aksi', 'login')->latest('id')->first();
    expect(ActivityLog::where('user_id', $admin->id)->where('aksi', 'login')->count())->toBe(2)
        ->and($loginLog)->not->toBeNull()
        ->and($loginLog->model_type)->toBe(User::class)
        ->and($loginLog->model_id)->toBe($admin->id)
        ->and($loginLog->data_baru['tahun_anggaran'])->toBe(2026);
});

it('rejects inactive users with exact message, rejects nip, and rate limits brute-force attempts', function () {
    $ta = TahunAnggaran::create(['tahun' => 2026, 'status' => 'draft', 'is_aktif' => true]);

    User::factory()->create([
        'email' => 'nonaktif@bakawan.test',
        'nip' => '197001012000011001',
        'role' => 'pptk',
        'is_aktif' => false,
        'password' => 'rahasia123',
    ]);

    $this->post(route('login.store'), [
        'email' => '197001012000011001',
        'password' => 'rahasia123',
        'tahun_anggaran_id' => $ta->id,
    ])->assertSessionHasErrors('email');

    $response = $this->post(route('login.store'), [
        'email' => 'nonaktif@bakawan.test',
        'password' => 'rahasia123',
        'tahun_anggaran_id' => $ta->id,
    ]);

    $response->assertSessionHasErrors([
        'email' => 'Akun Anda telah dinonaktifkan. Hubungi Admin.',
    ]);

    for ($i = 0; $i < 5; $i++) {
        $this->post(route('login.store'), [
            'email' => 'brute@bakawan.test',
            'password' => 'salah',
            'tahun_anggaran_id' => $ta->id,
        ])->assertSessionHasErrors('email');
    }

    $throttled = $this->post(route('login.store'), [
        'email' => 'brute@bakawan.test',
        'password' => 'salah',
        'tahun_anggaran_id' => $ta->id,
    ]);

    $throttled->assertSessionHasErrors('email');
    expect(session('errors')->first('email'))->toContain('Terlalu banyak percobaan login.');
});

it('logs out deactivated users mid-session and enforces role & tahun anggaran middlewares', function () {
    $ta = TahunAnggaran::create(['tahun' => 2026, 'status' => 'draft', 'is_aktif' => true]);

    $staf = User::factory()->create(['role' => 'staf', 'is_aktif' => true]);
    $pptk = User::factory()->create(['role' => 'pptk', 'is_aktif' => true]);

    // EnsureTahunAnggaranSelected fills session when missing
    $this->actingAs($staf)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSessionHas('tahun_anggaran_id', $ta->id)
        ->assertSessionHas('tahun_anggaran', 2026);

    // CheckRole forbids staf from users CRUD and pptk from pengaturan-instansi
    $this->actingAs($staf)
        ->get(route('users.index'))
        ->assertForbidden();

    $this->actingAs($pptk)
        ->get(route('pengaturan-instansi.edit'))
        ->assertForbidden();

    // EnsureUserIsActive logs out user immediately if is_aktif becomes false
    $staf->update(['is_aktif' => false]);

    $this->actingAs($staf->fresh())
        ->get(route('dashboard'))
        ->assertRedirect(route('login'));

    $this->assertGuest();
});

it('allows admin to crud users and pptk to manage only their own staf', function () {
    TahunAnggaran::create(['tahun' => 2026, 'status' => 'draft', 'is_aktif' => true]);

    $admin = User::factory()->create(['role' => 'admin', 'is_aktif' => true]);
    $pptkA = User::factory()->create(['role' => 'pptk', 'is_aktif' => true]);
    $pptkB = User::factory()->create(['role' => 'pptk', 'is_aktif' => true]);

    $this->actingAs($admin)
        ->post(route('users.store'), [
            'name' => 'Staf Baru Admin',
            'email' => 'staf-admin@bakawan.test',
            'nip' => '199901012025011001',
            'jabatan' => 'Staf',
            'role' => 'staf',
            'pptk_id' => $pptkA->id,
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'is_aktif' => '1',
        ])
        ->assertRedirect(route('users.index'));

    $stafA = User::where('email', 'staf-admin@bakawan.test')->first();
    expect($stafA)->not->toBeNull()
        ->and($stafA->pptk_id)->toBe($pptkA->id);

    $this->actingAs($pptkA)
        ->post(route('users.store'), [
            'name' => 'Staf Milik PPTK A',
            'email' => 'staf-pptka@bakawan.test',
            'role' => 'admin',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'is_aktif' => '1',
        ])
        ->assertSessionHasErrors('role');

    $this->actingAs($pptkA)
        ->post(route('users.store'), [
            'name' => 'Staf Milik PPTK A',
            'email' => 'staf-pptka@bakawan.test',
            'role' => 'staf',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'is_aktif' => '1',
        ])
        ->assertRedirect(route('users.index'));

    $stafCreatedByPptk = User::where('email', 'staf-pptka@bakawan.test')->first();
    expect($stafCreatedByPptk)->not->toBeNull()
        ->and($stafCreatedByPptk->role)->toBe('staf')
        ->and($stafCreatedByPptk->pptk_id)->toBe($pptkA->id);

    $this->actingAs($pptkB)
        ->get(route('users.edit', $stafCreatedByPptk))
        ->assertForbidden();

    $this->actingAs($admin)
        ->put(route('users.update', $stafCreatedByPptk), [
            'name' => 'Staf Nonaktif',
            'email' => 'staf-pptka@bakawan.test',
            'role' => 'staf',
            'pptk_id' => $pptkA->id,
        ])
        ->assertRedirect(route('users.index'));

    expect($stafCreatedByPptk->fresh()->is_aktif)->toBeFalse();
});

it('supports crud for tahun anggaran, rekanan, and pengaturan instansi', function () {
    $admin = User::factory()->create(['role' => 'admin', 'is_aktif' => true]);
    $this->actingAs($admin);

    $this->post(route('tahun-anggarans.store'), [
        'tahun' => 2026,
        'nomor_dpa' => 'DPA/01/2026',
        'status' => 'draft',
        'is_aktif' => '1',
    ])->assertRedirect(route('tahun-anggarans.index'));

    $ta = TahunAnggaran::where('tahun', 2026)->firstOrFail();
    expect($ta->is_aktif)->toBeTrue();

    $this->post(route('tahun-anggarans.toggle-lock', $ta), [
        'catatan_lock' => 'Kunci DPA Awal',
    ])->assertRedirect(route('tahun-anggarans.index'));

    expect($ta->fresh()->status)->toBe('terkunci');

    $this->post(route('rekanans.store'), [
        'nama_rekanan' => 'CV Banua Sejahtera',
        'jenis' => 'toko_cv',
        'npwp' => '01.234.567.8-731.000',
    ])->assertRedirect(route('rekanans.index'));

    $rekanan = Rekanan::where('nama_rekanan', 'CV Banua Sejahtera')->firstOrFail();

    $this->put(route('rekanans.update', $rekanan), [
        'nama_rekanan' => 'CV Banua Mandiri',
        'jenis' => 'toko_cv',
    ])->assertRedirect(route('rekanans.index'));

    expect($rekanan->fresh()->nama_rekanan)->toBe('CV Banua Mandiri');

    $this->delete(route('rekanans.destroy', $rekanan))->assertRedirect(route('rekanans.index'));
    expect(Rekanan::find($rekanan->id))->toBeNull();

    $this->put(route('pengaturan-instansi.update'), [
        'nama_pemda' => 'Pemerintah Provinsi Kalimantan Selatan',
        'nama_dinas' => 'Dinas Koperasi dan UKM',
        'nama_unit' => 'Balatkop Kalsel',
        'kota' => 'Banjarbaru',
    ])->assertRedirect(route('pengaturan-instansi.edit'));

    expect(PengaturanInstansi::first()?->nama_unit)->toBe('Balatkop Kalsel');

    $this->get(route('users.index'))->assertOk()->assertSee('Daftar Pengguna')->assertSee('Menampilkan');
    $this->get(route('users.create'))->assertOk()->assertSee('Tambah Pengguna Baru');
    $this->get(route('tahun-anggarans.index'))->assertOk()->assertSee('Daftar Tahun Anggaran')->assertSee('Menampilkan');
    $this->get(route('tahun-anggarans.create'))->assertOk()->assertSee('Tambah Tahun Anggaran');
    $this->get(route('rekanans.index'))->assertOk()->assertSee('Daftar Rekanan')->assertSee('Menampilkan');
    $this->get(route('rekanans.create'))->assertOk()->assertSee('Tambah Rekanan Baru');
    $this->get(route('pengaturan-instansi.edit'))->assertOk()->assertSee('Kop Surat');
});
