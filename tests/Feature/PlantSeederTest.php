<?php

use App\Models\Plant;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

test('plant seeder imports plants and medicinal uses from the CSV', function () {
    $this->seed(PlantSeeder::class);

    expect(Plant::count())->toBe(188);

    $plant = Plant::with('uses')
        ->where('scientific_name', 'Schizostachyum lumampao (Blanco) Merr.')
        ->first();

    expect($plant)->not->toBeNull();
    expect($plant->common_name)->toBe('Buho');
    expect($plant->uses->pluck('medicinal_use'))
        ->toContain('Kuku, sipun at lagnat (Cough, Colds)');
});

test('database seeder creates the demo admin from CSV', function () {
    $this->artisan('db:seed', ['--class' => DatabaseSeeder::class])
        ->assertExitCode(0);

    $admin = User::where('email', 'admin@herbguard.app')->first();

    expect($admin)->not->toBeNull();
    expect($admin->name)->toBe('Admin');
    expect($admin->role)->toBe('admin');
    expect(Hash::check('admin1234', $admin->password))->toBeTrue();
});
