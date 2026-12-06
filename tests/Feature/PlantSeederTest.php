<?php

use App\Models\Plant;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('database seeder imports plants and medicinal uses from the CSV without admin credentials', function () {
    config()->set('herbguard.admin.email', null);
    config()->set('herbguard.admin.password', null);

    $this->seed(DatabaseSeeder::class);

    $plant = Plant::with('uses')
        ->where('scientific_name', 'Schizostachyum lumampao (Blanco) Merr.')
        ->first();

    expect($plant)->not->toBeNull();
    expect($plant->common_name)->toBe('Buho');
    expect($plant->uses->pluck('medicinal_use'))
        ->toContain('Kuku, sipun at lagnat (Cough, Colds)');
});
