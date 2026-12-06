<?php

namespace App\Services;

use App\Models\Plant;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Reader\CSV\Reader as CsvReader;
use OpenSpout\Reader\XLSX\Reader as XlsxReader;
use OpenSpout\Writer\CSV\Writer as CsvWriter;
use OpenSpout\Writer\XLSX\Writer as XlsxWriter;

class PlantDatasetTransferService
{
    public const HEADERS = [
        'common_name',
        'scientific_name',
        'family',
        'local_name',
        'habit',
        'regions',
        'provinces',
        'suggested_duration',
        'suggested_frequency',
        'usage_notes',
        'medicinal_use',
        'part_used',
        'preparation',
        'direction',
    ];

    public function import(UploadedFile $file): array
    {
        $extension = strtolower($file->getClientOriginalExtension());
        $path = $file->getRealPath();

        if ($path === false) {
            throw ValidationException::withMessages([
                'dataset_file' => 'The uploaded dataset could not be read.',
            ]);
        }

        return $this->importFile($path, $extension);
    }

    public function importFile(string $path, string $extension): array
    {
        $extension = strtolower($extension);

        if (! in_array($extension, ['csv', 'xlsx'], true)) {
            throw ValidationException::withMessages([
                'dataset_file' => 'The file must be a CSV or XLSX file.',
            ]);
        }

        $reader = $extension === 'csv' ? new CsvReader : new XlsxReader;
        $reader->open($path);

        $records = [];
        $skipped = 0;

        try {
            foreach ($reader->getSheetIterator() as $sheet) {
                $headers = null;

                foreach ($sheet->getRowIterator() as $row) {
                    $values = array_map(
                        fn ($cell) => $this->stringValue($cell->getValue()),
                        $row->getCells()
                    );

                    if ($headers === null) {
                        $headers = $this->normalizeHeaders($values);
                        $this->validateHeaders($headers);

                        continue;
                    }

                    if (collect($values)->every(fn ($value) => $value === '')) {
                        continue;
                    }

                    $data = [];
                    foreach ($headers as $index => $header) {
                        if ($header !== '') {
                            $data[$header] = $values[$index] ?? '';
                        }
                    }

                    $scientificName = trim($data['scientific_name'] ?? '');
                    if ($scientificName === '') {
                        $skipped++;

                        continue;
                    }

                    $key = mb_strtolower($scientificName);
                    $records[$key] ??= ['plant' => [], 'uses' => []];

                    foreach (array_slice(self::HEADERS, 0, 10) as $field) {
                        $value = $this->nullable($data[$field] ?? null);
                        if ($value !== null || ! array_key_exists($field, $records[$key]['plant'])) {
                            $records[$key]['plant'][$field] = $value;
                        }
                    }

                    $records[$key]['plant']['scientific_name'] = $scientificName;
                    $use = collect(array_slice(self::HEADERS, 10))
                        ->mapWithKeys(fn ($field) => [$field => $this->nullable($data[$field] ?? null)])
                        ->all();

                    if ($use['medicinal_use'] !== null) {
                        $useKey = mb_strtolower(implode('|', array_map(fn ($value) => (string) $value, $use)));
                        $records[$key]['uses'][$useKey] = $use;
                    }
                }
            }
        } finally {
            $reader->close();
        }

        if ($records === []) {
            throw ValidationException::withMessages([
                'dataset_file' => 'No valid plant rows were found. Each row needs a scientific_name.',
            ]);
        }

        $created = 0;
        $updated = 0;

        DB::transaction(function () use ($records, &$created, &$updated) {
            foreach ($records as $record) {
                $plantData = $record['plant'];
                $duration = $plantData['suggested_duration'] ?? null;
                $plantData['suggested_duration'] = is_numeric($duration) && (int) $duration >= 1 && (int) $duration <= 365
                    ? (int) $duration
                    : null;

                $plant = Plant::where('scientific_name', $plantData['scientific_name'])->first();
                if ($plant) {
                    $plant->update($plantData);
                    $updated++;
                } else {
                    $plant = Plant::create($plantData);
                    $created++;
                }

                $plant->uses()->delete();
                if ($record['uses'] !== []) {
                    $plant->uses()->createMany(array_values($record['uses']));
                }
            }
        });

        return compact('created', 'updated', 'skipped');
    }

    public function exportSpreadsheet(string $format): string
    {
        $path = tempnam(sys_get_temp_dir(), 'herbguard-export-').'.'.$format;
        $writer = $format === 'csv' ? new CsvWriter : new XlsxWriter;
        $writer->openToFile($path);
        $writer->addRow(Row::fromValues(self::HEADERS));

        Plant::with('uses')->orderBy('common_name')->orderBy('scientific_name')->chunk(200, function ($plants) use ($writer) {
            foreach ($plants as $plant) {
                $uses = $plant->uses->isNotEmpty() ? $plant->uses : [null];
                foreach ($uses as $use) {
                    $writer->addRow(Row::fromValues([
                        $plant->common_name,
                        $plant->scientific_name,
                        $plant->family,
                        $plant->local_name,
                        $plant->habit,
                        $plant->regions,
                        $plant->provinces,
                        $plant->suggested_duration,
                        $plant->suggested_frequency,
                        $plant->usage_notes,
                        $use?->medicinal_use,
                        $use?->part_used,
                        $use?->preparation,
                        $use?->direction,
                    ]));
                }
            }
        });

        $writer->close();

        return $path;
    }

    private function normalizeHeaders(array $headers): array
    {
        return array_map(function ($header) {
            $header = preg_replace('/^\xEF\xBB\xBF/', '', trim($header));

            return str_replace([' ', '-'], '_', mb_strtolower($header));
        }, $headers);
    }

    private function validateHeaders(array $headers): void
    {
        if (! in_array('scientific_name', $headers, true)) {
            throw ValidationException::withMessages([
                'dataset_file' => 'The file must have a scientific_name column in its first row.',
            ]);
        }
    }

    private function nullable(?string $value): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }

    private function stringValue(mixed $value): string
    {
        if ($value instanceof \DateTimeInterface) {
            return $value->format('Y-m-d H:i:s');
        }

        return is_scalar($value) ? trim((string) $value) : '';
    }
}
