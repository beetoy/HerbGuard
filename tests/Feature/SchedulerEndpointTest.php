<?php

use Illuminate\Support\Facades\Artisan;

test('scheduler endpoint is unavailable until a token is configured', function () {
    config(['services.scheduler.token' => null]);

    $this->getJson(route('internal.scheduler.run'))
        ->assertServiceUnavailable();
});

test('scheduler endpoint rejects requests without the configured bearer token', function () {
    config(['services.scheduler.token' => 'secret-token']);

    $this->getJson(route('internal.scheduler.run'))
        ->assertForbidden();
});

test('scheduler endpoint runs Laravel scheduled tasks with a valid bearer token', function () {
    config(['services.scheduler.token' => 'secret-token']);
    Artisan::shouldReceive('call')
        ->once()
        ->with('schedule:run')
        ->andReturn(0);

    $this->withToken('secret-token')
        ->getJson(route('internal.scheduler.run'))
        ->assertOk()
        ->assertJsonPath('status', 'ok');
});

test('intake reminders appear in Laravel scheduled tasks', function () {
    $this->artisan('schedule:list')
        ->expectsOutputToContain('intakes:send-notifications')
        ->assertExitCode(0);
});
