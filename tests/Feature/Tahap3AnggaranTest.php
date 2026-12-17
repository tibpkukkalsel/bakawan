<?php

use App\Models\ActivityLog;
use App\Models\Kegiatan;
use App\Models\KelompokBelanja;
use App\Models\KeteranganBelanja;
use App\Models\KodeRekening;
use App\Models\PptkSubKegiatan;
use App\Models\Program;
use App\Models\RincianBelanja;
use App\Models\SubKegiatan;
use App\Models\TahunAnggaran;
use App\Models\User;
use App\Services\GeminiDpaParserService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

function setupAnggaranFixtures(): array
{
    $ta = TahunAnggaran::create(['tahun' => 2026, 'status' => 'draft', 'is_aktif' => true]);
    $admin = User::factory()->create(['role' => 'admin', 'is_aktif' => true]);
    $kpa = User::factory()->create(['role' => 'kpa', 'is_aktif' => true]);
    $pptkA = User::factory()->create(['role' => 'pptk', 'is_aktif' => true]);
    $pptkB = User::factory()->create(['role' => 'pptk', 'is_aktif' => true]);

    $program = Program::create(['kode' => '2.17.07', 'nama' => 'Program Pelatihan']);
    $kegiatan = Kegiatan::create(['program_id' => $program->id, 'kode' => '2.17.07.1.01', 'nama' => 'Kegiatan Pelatihan']);
    $subA = SubKegiatan::create(['kegiatan_id' => $kegiatan->id, 'kode' => '2.17.07.1.01.0001', 'nama' => 'Sub Kegiatan A']);
    $subB = SubKegiatan::create(['kegiatan_id' => $kegiatan->id, 'kode' => '2.17.07.1.01.0002', 'nama' => 'Sub Kegiatan B']);

    PptkSubKegiatan::create([
        'tahun_anggaran_id' => $ta->id,
        'pptk_id' => $pptkA->id,
        'sub_kegiatan_id' => $subA->id,
    ]);

    return compact('ta', 'admin', 'kpa', 'pptkA', 'pptkB', 'subA', 'subB');
}

it('parses SIPD PDF via GeminiDpaParserService and handles API errors cleanly', function () {
    Http::preventStrayRequests();

    config(['services.gemini.api_key' => '']);
    $pdfFile = UploadedFile::fake()->createWithContent('rka.pdf', '%PDF-1.4 sample');

    expect(fn () => app(GeminiDpaParserService::class)->parsePdf($pdfFile))
        ->toThrow(RuntimeException::class, 'GEMINI_API_KEY');

    config(['services.gemini.api_key' => 'test-key', 'services.gemini.model' => 'gemini-3.5-flash-lite']);

    Http::fake([
        'generativelanguage.googleapis.com/*' => Http::response([
            'candidates' => [[
                'content' => [
                    'parts' => [[
                        'text' => json_encode([
                            'sub_kegiatan_kode' => '2.17.07.1.01.0001',
                            'sub_kegiatan_nama' => 'Pelatihan Koperasi',
                            'rekenings' => [[
                                'kode' => '5.1.02.01.01.0024',
                                'nama' => 'Belanja ATK',
                                'kelompoks' => [[
                                    'nama' => 'Belanja Perlengkapan Pelatihan',
                                    'sumber_dana' => 'PAD',
                                    'keterangans' => [[
                                        'nama' => 'Angkatan I',
                                        'rincians' => [[
                                            'uraian' => 'Kertas A4',
                                            'spesifikasi' => '70 gsm',
                                            'koefisien_teks' => '10 Rim',
                                            'volume' => 10,
                                            'satuan' => 'Rim',
                                            'harga_satuan' => 50000,
                                            'ppn_persen' => 11,
                                            'jumlah' => 555000,
                                        ]],
                                    ]],
                                ]],
                            ]],
                        ]),
                    ]],
                ],
            ]],
        ], 200),
    ]);

    $parsed = app(GeminiDpaParserService::class)->parsePdf($pdfFile);

    expect($parsed['sub_kegiatan_kode'])->toBe('2.17.07.1.01.0001')
        ->and($parsed['rekenings'])->toHaveCount(1)
        ->and($parsed['rekenings'][0]['jenis_belanja'])->toBe('Belanja Barang dan Jasa')
        ->and($parsed['rekenings'][0]['kelompoks'][0]['keterangans'][0]['rincians'][0]['jumlah'])->toBe(555000.0);
});

it('retries transient 503 errors and falls back to alternative gemini model', function () {
    Http::preventStrayRequests();
    config([
        'services.gemini.api_key' => 'test-key',
        'services.gemini.model' => 'gemini-3.5-flash-lite',
        'services.gemini.fallback_models' => ['gemini-3.1-flash-lite'],
    ]);

    $pdfFile = UploadedFile::fake()->createWithContent('rka.pdf', '%PDF-1.4 sample');

    Http::fake([
        'generativelanguage.googleapis.com/v1beta/models/gemini-3.5-flash-lite:generateContent' => Http::response([
            'error' => ['message' => 'This model is currently experiencing high demand.'],
        ], 503),
        'generativelanguage.googleapis.com/v1beta/models/gemini-3.1-flash-lite:generateContent' => Http::response([
            'candidates' => [[
                'content' => [
                    'parts' => [[
                        'text' => json_encode([
                            'sub_kegiatan_kode' => '2.17.07.1.01.0001',
                            'sub_kegiatan_nama' => 'Pelatihan Koperasi',
                            'rekenings' => [],
                        ]),
                    ]],
                ],
            ]],
        ], 200),
    ]);

    $fallbackParsed = app(GeminiDpaParserService::class)->parsePdf($pdfFile);
    expect($fallbackParsed['sub_kegiatan_kode'])->toBe('2.17.07.1.01.0001');
});

it('unwraps root array json responses returned by gemini', function () {
    Http::preventStrayRequests();
    config([
        'services.gemini.api_key' => 'test-key',
        'services.gemini.model' => 'gemini-3.5-flash-lite',
    ]);

    $pdfFile = UploadedFile::fake()->createWithContent('rka.pdf', '%PDF-1.4 sample');

    Http::fake([
        'generativelanguage.googleapis.com/*' => Http::response([
            'candidates' => [[
                'content' => [
                    'parts' => [[
                        'text' => json_encode([[
                            'sub_kegiatan_kode' => '.01.1.06.0005',
                            'sub_kegiatan_nama' => 'Penyediaan Barang Cetakan dan Penggandaan',
                            'rekenings' => [[
                                'kode' => '5.1.02.01.001.00026',
                                'nama' => 'Belanja Alat/Bahan untuk Kegiatan Kantor- Bahan Cetak',
                                'kelompoks' => [[
                                    'nama' => 'Belanja Cetak/Penggandaan',
                                    'sumber_dana' => 'PAD',
                                    'keterangans' => [[
                                        'nama' => 'Percetakan',
                                        'rincians' => [[
                                            'uraian' => 'Bahan Cetak',
                                            'spesifikasi' => 'Cetak Map',
                                            'koefisien_teks' => '200 Lembar',
                                            'volume' => 200,
                                            'satuan' => 'Lembar',
                                            'harga_satuan' => 10000,
                                            'ppn_persen' => 0,
                                            'jumlah' => 2000000,
                                        ]],
                                    ]],
                                ]],
                            ]],
                        ]]),
                    ]],
                ],
            ]],
        ], 200),
    ]);

    $parsed = app(GeminiDpaParserService::class)->parsePdf($pdfFile);

    expect($parsed['sub_kegiatan_kode'])->toBe('.01.1.06.0005')
        ->and($parsed['rekenings'])->toHaveCount(1)
        ->and($parsed['rekenings'][0]['kode'])->toBe('5.1.02.01.001.00026');
});

it('uploads PDF to editable preview and saves hierarchy into database with subtotal recalculation', function () {
    Http::preventStrayRequests();
    config(['services.gemini.api_key' => 'test-key']);

    $fx = setupAnggaranFixtures();

    Http::fake([
        'generativelanguage.googleapis.com/*' => Http::response([
            'candidates' => [[
                'content' => [
                    'parts' => [[
                        'text' => json_encode([
                            'sub_kegiatan_kode' => $fx['subA']->kode,
                            'sub_kegiatan_nama' => $fx['subA']->nama,
                            'rekenings' => [[
                                'kode' => '5.1.02.01.01.0024',
                                'nama' => 'Belanja ATK',
                                'kelompoks' => [[
                                    'nama' => 'Alat Tulis Peserta',
                                    'sumber_dana' => 'PAD',
                                    'keterangans' => [[
                                        'nama' => 'Kelas Pelatihan',
                                        'rincians' => [[
                                            'uraian' => 'Map Plastik',
                                            'spesifikasi' => null,
                                            'koefisien_teks' => '30 Buah',
                                            'volume' => 30,
                                            'satuan' => 'Buah',
                                            'harga_satuan' => 5000,
                                            'ppn_persen' => 0,
                                            'jumlah' => 150000,
                                        ]],
                                    ]],
                                ]],
                            ]],
                        ]),
                    ]],
                ],
            ]],
        ], 200),
    ]);

    $pdf = UploadedFile::fake()->createWithContent('rka.pdf', '%PDF-1.4 dummy');

    // PPTK A cannot import into Sub Kegiatan B
    $this->actingAs($fx['pptkA'])
        ->post(route('anggaran.import.parse'), [
            'sub_kegiatan_id' => $fx['subB']->id,
            'pdf_file' => $pdf,
        ])
        ->assertForbidden();

    // PPTK A imports into Sub Kegiatan A -> preview -> save
    $this->actingAs($fx['pptkA'])
        ->post(route('anggaran.import.parse'), [
            'sub_kegiatan_id' => $fx['subA']->id,
            'pdf_file' => UploadedFile::fake()->createWithContent('rka.pdf', '%PDF-1.4 dummy'),
        ])
        ->assertRedirect(route('anggaran.import.preview'));

    $this->actingAs($fx['pptkA'])
        ->get(route('anggaran.import.preview'))
        ->assertOk()
        ->assertSee('Map Plastik')
        ->assertSee('5.1.02.01.01.0024');

    $this->actingAs($fx['pptkA'])
        ->post(route('anggaran.import.store'), [
            'sub_kegiatan_id' => $fx['subA']->id,
            'rekenings' => [[
                'kode' => '5.1.02.01.01.0024',
                'nama' => 'Belanja ATK',
                'jenis_belanja' => 'Belanja Barang dan Jasa',
                'kelompoks' => [[
                    'nama' => 'Alat Tulis Peserta (Dikoreksi)',
                    'sumber_dana' => 'PAD',
                    'keterangans' => [[
                        'nama' => 'Kelas Pelatihan',
                        'rincians' => [[
                            'uraian' => 'Map Plastik Tebal',
                            'spesifikasi' => 'F4',
                            'koefisien_teks' => '40 Buah',
                            'volume' => 40,
                            'satuan' => 'Buah',
                            'harga_satuan' => 5000,
                            'ppn_persen' => 10,
                        ]],
                    ]],
                ]],
            ]],
        ])
        ->assertRedirect(route('anggaran.index', ['sub_kegiatan_id' => $fx['subA']->id]));

    $kodeRek = KodeRekening::where('kode', '5.1.02.01.01.0024')->first();
    $kelompok = KelompokBelanja::where('sub_kegiatan_id', $fx['subA']->id)->first();
    $keterangan = KeteranganBelanja::where('kelompok_belanja_id', $kelompok->id)->first();
    $rincian = RincianBelanja::where('keterangan_belanja_id', $keterangan->id)->first();

    expect($kodeRek)->not->toBeNull()
        ->and((float) $rincian->jumlah)->toBe(220000.0)
        ->and((float) $keterangan->subtotal)->toBe(220000.0)
        ->and((float) $kelompok->subtotal)->toBe(220000.0)
        ->and($rincian->is_locked)->toBeFalse();
});

it('enforces manual crud, ajukan kpa, kpa lock/unlock, and lock level 2 rules', function () {
    $fx = setupAnggaranFixtures();
    $kr = KodeRekening::create([
        'kode' => '5.1.02.02.01.0001',
        'nama' => 'Honorarium Narasumber',
        'jenis_belanja' => 'Belanja Barang dan Jasa',
    ]);

    $this->actingAs($fx['pptkA']);

    // Manual CRUD
    $this->post(route('anggaran.kelompok.store'), [
        'sub_kegiatan_id' => $fx['subA']->id,
        'kode_rekening_id' => $kr->id,
        'nama' => 'Honorarium Kelas A',
        'sumber_dana' => 'APBD',
    ])->assertRedirect();

    $kelompok = KelompokBelanja::firstOrFail();

    $this->post(route('anggaran.keterangan.store'), [
        'kelompok_belanja_id' => $kelompok->id,
        'nama' => 'Narasumber Provinsi',
    ])->assertRedirect();

    $keterangan = KeteranganBelanja::firstOrFail();

    $this->post(route('anggaran.rincian.store'), [
        'keterangan_belanja_id' => $keterangan->id,
        'uraian' => 'Honor Narasumber',
        'volume' => 2,
        'satuan' => 'OJ',
        'harga_satuan' => 900000,
        'ppn_persen' => 0,
    ])->assertRedirect();

    $rincianLockedTarget = RincianBelanja::firstOrFail();
    expect((float) $kelompok->fresh()->subtotal)->toBe(1800000.0);

    // Ajukan Pengesahan ke KPA
    $this->post(route('anggaran.ajukan-kpa'))->assertRedirect(route('anggaran.index'));
    expect($fx['ta']->fresh()->status)->toBe('menunggu_kpa');

    // While menunggu_kpa, editing is blocked
    $this->post(route('anggaran.rincian.store'), [
        'keterangan_belanja_id' => $keterangan->id,
        'uraian' => 'Tidak Boleh Masuk',
        'volume' => 1,
        'harga_satuan' => 1000,
    ])->assertForbidden();

    // KPA views summary & approves + locks
    $this->actingAs($fx['kpa'])
        ->get(route('kpa.persetujuan-anggaran'))
        ->assertOk()
        ->assertSee('1.800.000,00')
        ->assertSee('Setujui');

    $this->actingAs($fx['kpa'])
        ->post(route('kpa.persetujuan-anggaran.lock'))
        ->assertRedirect(route('kpa.persetujuan-anggaran'));

    expect($fx['ta']->fresh()->status)->toBe('terkunci')
        ->and($rincianLockedTarget->fresh()->is_locked)->toBeTrue();

    expect(ActivityLog::where('model_type', TahunAnggaran::class)->where('aksi', 'lock')->exists())->toBeTrue();

    // Unlock requires catatan_lock
    $this->actingAs($fx['kpa'])
        ->post(route('kpa.persetujuan-anggaran.unlock'), ['catatan_lock' => ''])
        ->assertSessionHasErrors('catatan_lock');

    $this->actingAs($fx['kpa'])
        ->post(route('kpa.persetujuan-anggaran.unlock'), [
            'catatan_lock' => 'Buka kunci untuk Pergeseran Anggaran Perubahan',
        ])
        ->assertRedirect(route('kpa.persetujuan-anggaran'));

    expect($fx['ta']->fresh()->status)->toBe('edit')
        ->and($fx['ta']->fresh()->catatan_lock)->toBe('Buka kunci untuk Pergeseran Anggaran Perubahan')
        ->and(ActivityLog::where('model_type', TahunAnggaran::class)->where('aksi', 'unlock')->exists())->toBeTrue();

    // Lock Level 2 in 'edit' mode
    $this->actingAs($fx['pptkA']);

    // Cannot delete locked item, parent keterangan, or parent kelompok
    $this->delete(route('anggaran.rincian.destroy', $rincianLockedTarget))->assertForbidden();
    $this->delete(route('anggaran.keterangan.destroy', $keterangan))->assertForbidden();
    $this->delete(route('anggaran.kelompok.destroy', $kelompok))->assertForbidden();

    // Can add new unlocked item and delete it
    $this->post(route('anggaran.rincian.store'), [
        'keterangan_belanja_id' => $keterangan->id,
        'uraian' => 'Item Baru Tambahan',
        'volume' => 1,
        'harga_satuan' => 200000,
        'ppn_persen' => 0,
    ])->assertRedirect();

    $newItem = RincianBelanja::where('uraian', 'Item Baru Tambahan')->firstOrFail();
    expect($newItem->is_locked)->toBeFalse()
        ->and((float) $kelompok->fresh()->subtotal)->toBe(2000000.0);

    // Can deactivate locked item -> excluded from subtotal
    $this->post(route('anggaran.rincian.toggle-aktif', $rincianLockedTarget))->assertRedirect();
    expect($rincianLockedTarget->fresh()->is_aktif)->toBeFalse()
        ->and((float) $kelompok->fresh()->subtotal)->toBe(200000.0);

    // New unlocked item CAN be deleted
    $this->delete(route('anggaran.rincian.destroy', $newItem))->assertRedirect();
    expect(RincianBelanja::find($newItem->id))->toBeNull()
        ->and((float) $kelompok->fresh()->subtotal)->toBe(0.0);
});

it('filters pagu rka/dpa by program, kegiatan, and sub kegiatan', function () {
    $fx = setupAnggaranFixtures();

    $program2 = Program::create(['kode' => '9.99.01', 'nama' => 'Program Lainnya']);
    $kegiatan2 = Kegiatan::create(['program_id' => $program2->id, 'kode' => '9.99.01.1.01', 'nama' => 'Kegiatan Lainnya']);
    $subC = SubKegiatan::create(['kegiatan_id' => $kegiatan2->id, 'kode' => '9.99.01.1.01.0001', 'nama' => 'Sub Kegiatan C']);

    $this->actingAs($fx['admin'])
        ->get(route('anggaran.index'))
        ->assertOk()
        ->assertSee('id="sub-kegiatan-collapse-'.$fx['subA']->id.'"', false)
        ->assertSee('id="sub-kegiatan-collapse-'.$fx['subB']->id.'"', false)
        ->assertSee('id="sub-kegiatan-collapse-'.$subC->id.'"', false);

    $this->actingAs($fx['admin'])
        ->get(route('anggaran.index', ['program_id' => $program2->id]))
        ->assertOk()
        ->assertSee('id="sub-kegiatan-collapse-'.$subC->id.'"', false)
        ->assertDontSee('id="sub-kegiatan-collapse-'.$fx['subA']->id.'"', false)
        ->assertSee('Semua Kegiatan (1)');

    $this->actingAs($fx['admin'])
        ->get(route('anggaran.index', ['kegiatan_id' => $kegiatan2->id]))
        ->assertOk()
        ->assertSee('id="sub-kegiatan-collapse-'.$subC->id.'"', false)
        ->assertDontSee('id="sub-kegiatan-collapse-'.$fx['subB']->id.'"', false)
        ->assertSee('value="'.$program2->id.'"', false);

    $this->actingAs($fx['admin'])
        ->get(route('anggaran.index', ['sub_kegiatan_id' => $subC->id]))
        ->assertOk()
        ->assertSee('id="sub-kegiatan-collapse-'.$subC->id.'"', false)
        ->assertDontSee('id="sub-kegiatan-collapse-'.$fx['subA']->id.'"', false)
        ->assertViewHas('selectedProgramId', $program2->id)
        ->assertViewHas('selectedKegiatanId', $kegiatan2->id);
});

it('configures 65536 maxOutputTokens, rejects MAX_TOKENS truncation, and wraps direct kelompok rincians', function () {
    Http::preventStrayRequests();
    config(['services.gemini.api_key' => 'test-key', 'services.gemini.model' => 'gemini-3.5-flash-lite']);

    $pdfFile = UploadedFile::fake()->createWithContent('rka.pdf', '%PDF-1.4 sample');

    Http::fake([
        'generativelanguage.googleapis.com/*' => Http::sequence()
            ->push([
                'candidates' => [[
                    'finishReason' => 'MAX_TOKENS',
                    'content' => ['parts' => [['text' => '{"rekenings":[]']]],
                ]],
            ], 200)
            ->push([
                'candidates' => [[
                    'finishReason' => 'STOP',
                    'content' => [
                        'parts' => [[
                            'text' => json_encode([
                                'sub_kegiatan_kode' => '2.17.07.1.01.0001',
                                'sub_kegiatan_nama' => 'Pelayanan Umum',
                                'rekenings' => [[
                                    'kode' => '5.1.02.01.01.0030',
                                    'nama' => 'Perabot Kantor',
                                    'kelompoks' => [[
                                        'nama' => 'Sub Tata Usaha',
                                        'sumber_dana' => 'PAD',
                                        'rincians' => [[
                                            'uraian' => 'Perabot Kantor',
                                            'spesifikasi' => 'Tisu Gulung',
                                            'koefisien_teks' => '150 Pak',
                                            'volume' => 150,
                                            'satuan' => 'Pak',
                                            'harga_satuan' => 3000,
                                            'ppn_persen' => 0,
                                            'jumlah' => 450000,
                                        ]],
                                    ]],
                                ]],
                            ]),
                        ]],
                    ],
                ]],
            ], 200),
    ]);

    expect(fn () => app(GeminiDpaParserService::class)->parsePdf($pdfFile))
        ->toThrow(RuntimeException::class, 'terpotong');

    $parsed = app(GeminiDpaParserService::class)->parsePdf($pdfFile);

    Http::assertSent(function ($request): bool {
        return ($request['generationConfig']['maxOutputTokens'] ?? null) === 65536;
    });

    expect($parsed['rekenings'][0]['kelompoks'][0]['keterangans'])->toHaveCount(1)
        ->and($parsed['rekenings'][0]['kelompoks'][0]['keterangans'][0]['nama'])->toBe('Sub Tata Usaha')
        ->and($parsed['rekenings'][0]['kelompoks'][0]['keterangans'][0]['rincians'][0]['spesifikasi'])->toBe('Tisu Gulung');
});

it('saves large preview imports submitted via rekenings_json without losing trailing items', function () {
    $fx = setupAnggaranFixtures();

    $rincians = [];
    for ($i = 1; $i <= 160; $i++) {
        $rincians[] = [
            'uraian' => "Item Belanja #{$i}",
            'spesifikasi' => $i === 160 ? 'Item Terakhir Aman' : null,
            'koefisien_teks' => '1 Paket',
            'volume' => 1,
            'satuan' => 'Paket',
            'harga_satuan' => 10000,
            'ppn_persen' => 0,
        ];
    }

    $payload = [[
        'kode' => '5.1.02.02.02.0021',
        'nama' => 'Belanja Jasa Pengolahan Sampah',
        'jenis_belanja' => 'Belanja Barang dan Jasa',
        'kelompoks' => [[
            'nama' => 'Sub Tata Usaha',
            'sumber_dana' => 'PAD',
            'keterangans' => [[
                'nama' => 'Operasional',
                'rincians' => $rincians,
            ]],
        ]],
    ]];

    $this->actingAs($fx['admin'])
        ->post(route('anggaran.import.store'), [
            'sub_kegiatan_id' => $fx['subA']->id,
            'rekenings_json' => json_encode($payload, JSON_THROW_ON_ERROR),
        ])
        ->assertRedirect(route('anggaran.index', ['sub_kegiatan_id' => $fx['subA']->id]));

    expect(RincianBelanja::count())->toBe(160)
        ->and(RincianBelanja::where('spesifikasi', 'Item Terakhir Aman')->exists())->toBeTrue()
        ->and((float) KelompokBelanja::firstOrFail()->subtotal)->toBe(1600000.0);
});

it('appends continuation PDF on preview with AI continuation context, preserves preview edits, and smart-merges hierarchy', function () {
    Http::preventStrayRequests();
    config(['services.gemini.api_key' => 'test-key', 'services.gemini.model' => 'gemini-3.5-flash-lite']);

    $fx = setupAnggaranFixtures();

    Http::fake([
        'generativelanguage.googleapis.com/*' => Http::sequence()
            ->push([
                'candidates' => [[
                    'finishReason' => 'STOP',
                    'content' => [
                        'parts' => [[
                            'text' => json_encode([
                                'sub_kegiatan_kode' => '2.17.07.1.01.0001',
                                'sub_kegiatan_nama' => 'Pelayanan Umum',
                                'rekenings' => [[
                                    'kode' => '5.1.02.01.001.00030',
                                    'nama' => 'Belanja Perabot Kantor',
                                    'kelompoks' => [[
                                        'nama' => 'Sub Tata Usaha',
                                        'sumber_dana' => 'PAD',
                                        'keterangans' => [[
                                            'nama' => 'Kebersihan',
                                            'rincians' => [[
                                                'uraian' => 'Perabot Kantor',
                                                'spesifikasi' => 'Tisu Gulung',
                                                'koefisien_teks' => '10 Pak',
                                                'volume' => 10,
                                                'satuan' => 'Pak',
                                                'harga_satuan' => 5000,
                                                'ppn_persen' => 0,
                                                'jumlah' => 50000,
                                            ]],
                                        ]],
                                    ]],
                                ]],
                            ]),
                        ]],
                    ],
                ]],
            ], 200)
            ->push([
                'candidates' => [[
                    'finishReason' => 'STOP',
                    'content' => [
                        'parts' => [[
                            'text' => json_encode([
                                'sub_kegiatan_kode' => '2.17.07.1.01.0001',
                                'sub_kegiatan_nama' => 'Pelayanan Umum',
                                'rekenings' => [
                                    [
                                        'kode' => '5.1.02.01.001.00030',
                                        'nama' => 'Belanja Perabot Kantor',
                                        'kelompoks' => [[
                                            'nama' => 'Sub Tata Usaha',
                                            'sumber_dana' => 'PAD',
                                            'keterangans' => [[
                                                'nama' => 'Kebersihan',
                                                'rincians' => [[
                                                    'uraian' => 'Sapu Lantai',
                                                    'spesifikasi' => 'Plastik',
                                                    'koefisien_teks' => '5 Buah',
                                                    'volume' => 5,
                                                    'satuan' => 'Buah',
                                                    'harga_satuan' => 20000,
                                                    'ppn_persen' => 0,
                                                    'jumlah' => 100000,
                                                ]],
                                            ]],
                                        ]],
                                    ],
                                    [
                                        'kode' => '5.1.02.02.001.00088',
                                        'nama' => 'Belanja Jasa Tenaga Keamanan',
                                        'kelompoks' => [[
                                            'nama' => 'Sub Tata Usaha',
                                            'sumber_dana' => 'PAD',
                                            'keterangans' => [[
                                                'nama' => 'Tenaga Keamanan',
                                                'rincians' => [[
                                                    'uraian' => 'Jasa Satpam',
                                                    'spesifikasi' => null,
                                                    'koefisien_teks' => '2 x 12 Bulan',
                                                    'volume' => 24,
                                                    'satuan' => 'OB',
                                                    'harga_satuan' => 100000,
                                                    'ppn_persen' => 0,
                                                    'jumlah' => 2400000,
                                                ]],
                                            ]],
                                        ]],
                                    ],
                                ],
                            ]),
                        ]],
                    ],
                ]],
            ], 200),
    ]);

    $part1 = UploadedFile::fake()->createWithContent('bagian1.pdf', '%PDF-1.4 part1');
    $part2 = UploadedFile::fake()->createWithContent('bagian2.pdf', '%PDF-1.4 part2');

    $this->actingAs($fx['admin'])
        ->post(route('anggaran.import.parse'), [
            'sub_kegiatan_id' => $fx['subA']->id,
            'pdf_file' => $part1,
        ])
        ->assertRedirect(route('anggaran.import.preview'));

    $editedPart1 = [[
        'kode' => '5.1.02.01.001.00030',
        'nama' => 'Belanja Perabot Kantor',
        'jenis_belanja' => 'Belanja Modal',
        'kelompoks' => [[
            'nama' => 'Sub Tata Usaha',
            'sumber_dana' => 'PAD',
            'keterangans' => [[
                'nama' => 'Kebersihan',
                'rincians' => [[
                    'uraian' => 'Perabot Kantor (Diedit)',
                    'spesifikasi' => 'Tisu Gulung',
                    'koefisien_teks' => '10 Pak',
                    'volume' => 10,
                    'satuan' => 'Pak',
                    'harga_satuan' => 6000,
                    'ppn_persen' => 0,
                ]],
            ]],
        ]],
    ]];

    $this->actingAs($fx['admin'])
        ->post(route('anggaran.import.append'), [
            'pdf_file' => $part2,
            'rekenings_json' => json_encode($editedPart1, JSON_THROW_ON_ERROR),
        ])
        ->assertRedirect(route('anggaran.import.preview'));

    Http::assertSentCount(2);
    $recorded = Http::recorded();
    $secondPrompt = (string) ($recorded[1][0]['contents'][0]['parts'][0]['text'] ?? '');

    expect($secondPrompt)
        ->toContain('KONTEKS LANJUTAN')
        ->toContain('5.1.02.01.001.00030')
        ->toContain('Sub Tata Usaha')
        ->toContain('Kebersihan')
        ->toContain('Perabot Kantor (Diedit) (Tisu Gulung)');

    $this->actingAs($fx['admin'])
        ->get(route('anggaran.import.preview'))
        ->assertOk()
        ->assertSee('2 Bagian PDF Tergabung')
        ->assertSee('bagian1.pdf + bagian2.pdf')
        ->assertSee('Perabot Kantor (Diedit)')
        ->assertSee('Sapu Lantai')
        ->assertSee('5.1.02.02.001.00088');

    $mergedRekenings = session('anggaran_import_preview.parsed.rekenings');

    $this->actingAs($fx['admin'])
        ->post(route('anggaran.import.store'), [
            'sub_kegiatan_id' => $fx['subA']->id,
            'rekenings_json' => json_encode($mergedRekenings, JSON_THROW_ON_ERROR),
        ])
        ->assertRedirect(route('anggaran.index', ['sub_kegiatan_id' => $fx['subA']->id]));

    expect(KelompokBelanja::count())->toBe(2)
        ->and(KeteranganBelanja::count())->toBe(2)
        ->and(RincianBelanja::count())->toBe(3)
        ->and(RincianBelanja::where('uraian', 'Perabot Kantor (Diedit)')->exists())->toBeTrue()
        ->and((float) RincianBelanja::sum('jumlah'))->toBe(2560000.0);
});
