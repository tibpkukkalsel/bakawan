<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('guests are redirected to login page', function () {
    $this->get('/')->assertRedirect(route('login'));
});

test('authenticated users can access dashboard', function () {
    $user = User::factory()->create(['is_aktif' => true]);

    $this->actingAs($user)
        ->get('/')
        ->assertOk()
        ->assertSee('BAKAWAN');
});
