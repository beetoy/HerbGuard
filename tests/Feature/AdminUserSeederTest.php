<?php

use Database\Seeders\AdminUserSeeder;

test('demo admin seeding is blocked in production', function () {
    app()->detectEnvironment(fn () => 'production');

    expect(fn () => app(AdminUserSeeder::class)->run())
        ->toThrow(RuntimeException::class, 'The demo admin CSV must not be used in production.');
});
