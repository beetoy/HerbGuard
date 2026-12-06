<?php

use App\Models\Plant;
use App\Models\User;
use Database\Seeders\AdminUserSeeder;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

test('database seeder imports plants and medicinal uses from the CSV without admin credentials', function () {
    config()->set('herbguard.admin.email', null);
    config()->set('herbguard.admin.password', null);

    $this->seed(DatabaseSeeder::class);

    expect(Plant::count())->toBe(188);

    $plant = Plant::with('uses')
        ->where('scientific_name', 'Schizostachyum lumampao (Blanco) Merr.')
        ->first();

    expect($plant)->not->toBeNull();
    expect($plant->common_name)->toBe('Buho');
    expect($plant->uses->pluck('medicinal_use'))
        ->toContain('Kuku, sipun at lagnat (Cough, Colds)');
});

test('database seeder creates the configured admin account', function () {
    config()->set('herbguard.admin.email', 'admin@example.test');
    config()->set('herbguard.admin.name', 'Test Admin');
    config()->set('herbguard.admin.password', 'test-admin-password');

    $this->seed(DatabaseSeeder::class);

    $admin = User::where('email', 'admin@example.test')->first();

    expect($admin)->not->toBeNull();
    expect($admin->name)->toBe('Test Admin');
    expect($admin->role)->toBe('admin');
    expect(Hash::check('test-admin-password', $admin->password))->toBeTrue();
});

test('admin seeder prompts for credentials when environment settings are absent', function () {
    config()->set('herbguard.admin.email', null);
    config()->set('herbguard.admin.name', 'Administrator');
    config()->set('herbguard.admin.password', null);

    $this->artisan('db:seed', ['--class' => AdminUserSeeder::class])
        ->expectsQuestion('Admin email', 'prompted-admin@example.test')
        ->expectsQuestion('Admin name', 'Prompted Admin')
        ->expectsQuestion('Admin password (at least 12 characters)', 'prompted-admin-password')
        ->expectsQuestion('Confirm admin password', 'prompted-admin-password')
        ->assertExitCode(0);

    $admin = User::where('email', 'prompted-admin@example.test')->first();

    expect($admin)->not->toBeNull();
    expect($admin->name)->toBe('Prompted Admin');
    expect($admin->role)->toBe('admin');
    expect(Hash::check('prompted-admin-password', $admin->password))->toBeTrue();
});
