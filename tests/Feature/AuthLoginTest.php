<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('locked login displays one lockout message without an attempts warning', function () {
    $user = User::factory()->create([
        'login_attempts' => 4,
        'locked_until' => now()->addMinutes(3),
    ]);

    $response = $this->from(route('login'))->post(route('login'), [
        'name' => $user->name,
        'password' => 'incorrect-password',
    ]);

    $response->assertRedirect(route('login'));
    $response->assertSessionHasErrors('login');
    $page = $this->get(route('login'));
    $page->assertOk();
    expect(substr_count($page->getContent(), 'Account locked due to too many failed login attempts.'))
        ->toBe(1);
    $page->assertDontSee('attempts remaining');
});

test('first failed login shows four remaining attempts', function () {
    $user = User::factory()->create();

    $response = $this->post(route('login'), [
        'name' => $user->name,
        'password' => 'incorrect-password',
    ]);

    $response->assertSessionHasErrors([
        'attempts_remaining' => 'Attempts remaining: 4',
    ]);
});

test('fifth failed login locks the account', function () {
    $user = User::factory()->create(['login_attempts' => 4]);

    $response = $this->post(route('login'), [
        'name' => $user->name,
        'password' => 'incorrect-password',
    ]);

    $response->assertSessionHasErrors('login');
    $user->refresh();

    expect($user->login_attempts)->toBe(User::MAX_LOGIN_ATTEMPTS)
        ->and($user->isLocked())->toBeTrue();
});

test('successful login resets failed attempts and expired lockout', function () {
    $user = User::factory()->create([
        'password' => 'correct-password',
        'login_attempts' => 2,
        'locked_until' => now()->subMinute(),
    ]);

    $response = $this->post(route('login'), [
        'name' => $user->email,
        'password' => 'correct-password',
    ]);

    $response->assertRedirect();
    $this->assertAuthenticatedAs($user);
    $user->refresh();

    expect($user->login_attempts)->toBe(0)
        ->and($user->locked_until)->toBeNull();
});
