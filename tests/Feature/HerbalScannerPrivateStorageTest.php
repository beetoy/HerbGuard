<?php

use App\Models\Plant;
use App\Models\Scan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

function useS3PrivateStorage(): void
{
    config(['filesystems.private_disk' => 's3']);
    Storage::fake('s3');
}

function validPlantImage(): UploadedFile
{
    $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+j+8sAAAAASUVORK5CYII=');

    return UploadedFile::fake()->createWithContent('leaf.png', $png);
}

function successfulPlantIdResponse(): array
{
    return [
        'result' => [
            'classification' => [
                'suggestions' => [[
                    'plant_name' => 'Test plant',
                    'probability' => 0.9,
                    'details' => [
                        'common_names' => ['Test plant'],
                        'taxonomy' => ['scientific_name' => 'Testus plantus'],
                    ],
                ]],
            ],
        ],
    ];
}

test('scanner stores successful uploads on the configured private disk', function () {
    useS3PrivateStorage();
    config(['services.plant_id.api_key' => 'test-key']);
    config(['services.plant_id.api_url' => 'https://plant.example.test/v3/identification']);
    Http::fake(['*' => Http::response(successfulPlantIdResponse(), 200)]);

    $response = $this->actingAs(User::factory()->create())
        ->post(route('herbal-scanner.upload'), ['image' => validPlantImage()]);

    $response->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('scanned_name', 'Test plant')
        ->assertJsonPath('confidence', 0.9);
    Http::assertSent(function (\Illuminate\Http\Client\Request $request) {
        return $request->url() === 'https://plant.example.test/v3/identification'
            && $request->hasHeader('Api-Key', 'test-key')
            && str_starts_with($request['images'][0], 'data:image/png;base64,')
            && $request['similar_images'] === true;
    });
    $scan = Scan::firstOrFail();

    Storage::disk('s3')->assertExists($scan->image_path);
    expect($scan->image_url)->toBe(route('scan.image', $scan));
});

test('scanner uses the v3 suggestion name when common names are omitted', function () {
    useS3PrivateStorage();
    config(['services.plant_id.api_key' => 'test-key']);
    Plant::create([
        'common_name' => 'Japanese maple',
        'scientific_name' => 'Acer palmatum',
    ]);

    Http::fake(['*' => Http::response([
        'result' => [
            'classification' => [
                'suggestions' => [[
                    'name' => 'Acer palmatum',
                    'probability' => 0.82,
                    'details' => [],
                ]],
            ],
        ],
    ], 200)]);

    $this->actingAs(User::factory()->create())
        ->post(route('herbal-scanner.upload'), ['image' => validPlantImage()])
        ->assertOk()
        ->assertJsonPath('scanned_name', 'Acer palmatum')
        ->assertJsonPath('plant.common_name', 'Japanese maple')
        ->assertJsonPath('found_in_database', true);
});

test('scanner removes the private upload when plant identification fails', function () {
    useS3PrivateStorage();
    config(['services.plant_id.api_key' => 'test-key']);
    Http::fake(['*' => Http::response(['error' => 'unavailable'], 503)]);

    $response = $this->actingAs(User::factory()->create())
        ->post(route('herbal-scanner.upload'), ['image' => validPlantImage()]);

    $response->assertStatus(400)->assertJsonPath('success', false);
    expect(Storage::disk('s3')->allFiles('scans'))->toBe([]);
});

test('scanner removes the private upload when saving the scan fails', function () {
    useS3PrivateStorage();
    config(['services.plant_id.api_key' => 'test-key']);
    Http::fake(['*' => Http::response(successfulPlantIdResponse(), 200)]);
    Scan::creating(fn () => throw new RuntimeException('database unavailable'));

    $response = $this->actingAs(User::factory()->create())
        ->post(route('herbal-scanner.upload'), ['image' => validPlantImage()]);

    $response->assertOk()->assertJsonPath('success', true);
    expect(Storage::disk('s3')->allFiles('scans'))->toBe([]);
});

test('scan image responses read from private object storage and remain user-scoped', function () {
    useS3PrivateStorage();
    $owner = User::factory()->create();
    $scan = Scan::create([
        'user_id' => $owner->id,
        'scanned_name' => 'Test plant',
        'image_path' => 'scans/private.png',
    ]);
    Storage::disk('s3')->put($scan->image_path, 'private image bytes');

    $response = $this->actingAs($owner)
        ->get(route('scan.image', $scan))
        ->assertOk();

    ob_start();
    $response->baseResponse->sendContent();
    $content = ob_get_clean();
    expect($content)->toBe('private image bytes');

    $this->actingAs(User::factory()->create())
        ->get(route('scan.image', $scan))
        ->assertForbidden();
});

test('profile photos use the configured private disk', function () {
    useS3PrivateStorage();
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post(route('profile.uploadPhoto'), ['photo' => validPlantImage()])
        ->assertRedirect();

    $user->refresh();
    Storage::disk('s3')->assertExists($user->profile_photo);
    expect($user->profile_photo_url)->toBe(route('profile.photo'));

    $this->actingAs($user)
        ->get(route('profile.photo'))
        ->assertOk();
});
