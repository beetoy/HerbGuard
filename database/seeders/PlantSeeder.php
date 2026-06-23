<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Services\DatasetSyncService;

class PlantSeeder extends Seeder
{
    public function __construct(private DatasetSyncService $syncService)
    {
    }

    public function run(): void
    {
        $this->command->info('Importing dataset from JSON...');
        $this->syncService->import();
        $this->command->info('✅ Dataset imported successfully.');
    }
}
