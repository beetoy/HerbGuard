<?php

use Database\Seeders\AdminUserSeeder;

test('admin seeding requires explicit credentials', function () {
    config()->set('herbguard.admin.email', null);
    config()->set('herbguard.admin.password', null);

    expect(fn () => app(AdminUserSeeder::class)->run())
        ->toThrow(RuntimeException::class, 'Set ADMIN_EMAIL and ADMIN_PASSWORD');
});
