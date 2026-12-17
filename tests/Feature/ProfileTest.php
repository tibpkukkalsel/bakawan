<?php

use App\Models\TahunAnggaran;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

function setupProfileUser(): User
{
    TahunAnggaran::create([
        'tahun' => 2027,
        'status' => 'terkunci',
        'is_aktif' => true,
    ]);

    return User::factory()->create([
        'name' => 'Budi Santoso',
        'email' => 'budi@balatkop.test',
        'nip' => '198801012015011001',
        'jabatan' => 'PPTK Pembinaan',
        'role' => 'pptk',
        'password' => 'rahasia123',
        'is_aktif' => true,
    ]);
}

it('requires authentication to access profile page', function () {
    $this->get(route('profile.edit'))
        ->assertRedirect(route('login'));
});

it('displays profile page with read-only name, email, and nip', function () {
    $user = setupProfileUser();

    $this->actingAs($user)
        ->get(route('profile.edit'))
        ->assertOk()
        ->assertSee('Profil Saya')
        ->assertSee('Budi Santoso')
        ->assertSee('budi@balatkop.test')
        ->assertSee('198801012015011001')
        ->assertDontSee('name="name"', false)
        ->assertDontSee('name="email"', false)
        ->assertDontSee('name="nip"', false);
});

it('allows user to upload, replace, and delete profile photo', function () {
    Storage::fake('public');
    $user = setupProfileUser();

    $firstPhoto = UploadedFile::fake()->image('foto1.jpg', 300, 300);

    $this->actingAs($user)
        ->put(route('profile.update'), [
            'foto_profil' => $firstPhoto,
        ])
        ->assertRedirect(route('profile.edit'))
        ->assertSessionHas('success');

    $firstPath = $user->fresh()->foto_profil_path;
    expect($firstPath)->not->toBeNull()
        ->and($firstPath)->toStartWith('foto-profil/');
    Storage::disk('public')->assertExists($firstPath);

    // Navbar displays custom avatar URL
    $this->actingAs($user->fresh())
        ->get(route('profile.edit'))
        ->assertOk()
        ->assertSee('storage/' . $firstPath, false);

    // Replace photo deletes previous file
    $secondPhoto = UploadedFile::fake()->image('foto2.png', 300, 300);
    $this->actingAs($user->fresh())
        ->put(route('profile.update'), [
            'foto_profil' => $secondPhoto,
        ])
        ->assertRedirect(route('profile.edit'));

    $secondPath = $user->fresh()->foto_profil_path;
    expect($secondPath)->not->toBe($firstPath);
    Storage::disk('public')->assertMissing($firstPath);
    Storage::disk('public')->assertExists($secondPath);

    // Delete photo reverts to default
    $this->actingAs($user->fresh())
        ->put(route('profile.update'), [
            'hapus_foto_profil' => '1',
        ])
        ->assertRedirect(route('profile.edit'));

    expect($user->fresh()->foto_profil_path)->toBeNull();
    Storage::disk('public')->assertMissing($secondPath);
});

it('allows user to change password with valid current password and rejects invalid current password', function () {
    $user = setupProfileUser();

    // Wrong current password rejected
    $this->actingAs($user)
        ->from(route('profile.edit'))
        ->put(route('profile.update'), [
            'current_password' => 'salah-banget',
            'password' => 'passwordbaru123',
            'password_confirmation' => 'passwordbaru123',
        ])
        ->assertSessionHasErrors('current_password');

    expect(Hash::check('rahasia123', $user->fresh()->password))->toBeTrue();

    // Valid current password updates password
    $this->actingAs($user)
        ->put(route('profile.update'), [
            'current_password' => 'rahasia123',
            'password' => 'passwordbaru123',
            'password_confirmation' => 'passwordbaru123',
        ])
        ->assertRedirect(route('profile.edit'))
        ->assertSessionHas('success');

    expect(Hash::check('passwordbaru123', $user->fresh()->password))->toBeTrue();
});

it('prevents user from changing name, email, nip, or role even if tampered in request', function () {
    Storage::fake('public');
    $user = setupProfileUser();

    $this->actingAs($user)
        ->put(route('profile.update'), [
            'name' => 'Hacker Name',
            'email' => 'hacker@example.com',
            'nip' => '999999999999999999',
            'role' => 'admin',
            'jabatan' => 'Admin Palsu',
            'foto_profil' => UploadedFile::fake()->image('avatar.jpg'),
        ])
        ->assertRedirect(route('profile.edit'));

    $fresh = $user->fresh();
    expect($fresh->name)->toBe('Budi Santoso')
        ->and($fresh->email)->toBe('budi@balatkop.test')
        ->and($fresh->nip)->toBe('198801012015011001')
        ->and($fresh->role)->toBe('pptk')
        ->and($fresh->jabatan)->toBe('PPTK Pembinaan');
});
