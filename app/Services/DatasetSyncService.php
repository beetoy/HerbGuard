<?php

namespace App\Services;

use App\Models\Plant;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\DB;

class DatasetSyncService
{
    private string $filePath;

    public function __construct()
    {
        // Store in database/data/dataset.json
        $this->filePath = database_path('data/dataset.json');
    }

    public function export(): void
    {
        $plants = Plant::with('uses')->get();
        
        $data = $plants->map(function ($plant) {
            return [
                'common_name' => $plant->common_name,
                'scientific_name' => $plant->scientific_name,
                'family' => $plant->family,
                'local_name' => $plant->local_name,
                'habit' => $plant->habit,
                'regions' => $plant->regions,
                'provinces' => $plant->provinces,
                'suggested_duration' => $plant->suggested_duration,
                'suggested_frequency' => $plant->suggested_frequency,
                'usage_notes' => $plant->usage_notes,
                'uses' => $plant->uses->map(function ($use) {
                    return [
                        'medicinal_use' => $use->medicinal_use,
                        'part_used' => $use->part_used,
                        'preparation' => $use->preparation,
                        'direction' => $use->direction,
                    ];
                })->toArray(),
            ];
        });

        // Ensure directory exists
        $dir = dirname($this->filePath);
        if (!File::isDirectory($dir)) {
            File::makeDirectory($dir, 0755, true);
        }

        File::put($this->filePath, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
    }

    public function import(): void
    {
        if (!File::exists($this->filePath)) {
            return;
        }

        $json = File::get($this->filePath);
        $plantsData = json_decode($json, true);

        if (!is_array($plantsData)) {
            return;
        }

        DB::transaction(function () use ($plantsData) {
            $scientificNamesInJson = [];

            foreach ($plantsData as $plantData) {
                if (empty($plantData['scientific_name'])) {
                    continue; // Scientific name is required
                }

                $scientificNamesInJson[] = $plantData['scientific_name'];

                // Update or Create the plant
                $plant = Plant::updateOrCreate(
                    ['scientific_name' => $plantData['scientific_name']],
                    [
                        'common_name' => $plantData['common_name'] ?? null,
                        'family' => $plantData['family'] ?? null,
                        'local_name' => $plantData['local_name'] ?? null,
                        'habit' => $plantData['habit'] ?? null,
                        'regions' => $plantData['regions'] ?? null,
                        'provinces' => $plantData['provinces'] ?? null,
                        'suggested_duration' => $plantData['suggested_duration'] ?? null,
                        'suggested_frequency' => $plantData['suggested_frequency'] ?? null,
                        'usage_notes' => $plantData['usage_notes'] ?? null,
                    ]
                );

                // Clear existing uses and recreate
                $plant->uses()->delete();

                if (!empty($plantData['uses']) && is_array($plantData['uses'])) {
                    foreach ($plantData['uses'] as $useData) {
                        if (empty($useData['medicinal_use'])) {
                            continue;
                        }
                        $plant->uses()->create([
                            'medicinal_use' => $useData['medicinal_use'] ?? null,
                            'part_used' => $useData['part_used'] ?? null,
                            'preparation' => $useData['preparation'] ?? null,
                            'direction' => $useData['direction'] ?? null,
                        ]);
                    }
                }
            }

            // Remove plants that are no longer in the JSON to keep it perfectly synced
            if (!empty($scientificNamesInJson)) {
                Plant::whereNotIn('scientific_name', $scientificNamesInJson)->delete();
            }
        });
    }
}
