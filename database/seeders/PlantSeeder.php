<?php

namespace Database\Seeders;

use App\Services\PlantDatasetTransferService;
use Illuminate\Database\Seeder;

class PlantSeeder extends Seeder
{
    public function __construct(private PlantDatasetTransferService $transferService) {}

    public function run(): void
    {
        $path = database_path('data/herbal_plants_dataset.csv');

        if (! is_readable($path)) {
            throw new \RuntimeException("Plant dataset CSV is missing or unreadable: {$path}");
        }

        $this->command?->info('Importing plant dataset from CSV...');
        $result = $this->transferService->importFile($path, 'csv');
        $this->command?->info(sprintf(
            'Plant dataset imported: %d created, %d updated, %d skipped.',
            $result['created'],
            $result['updated'],
            $result['skipped']
        ));
    }
}
