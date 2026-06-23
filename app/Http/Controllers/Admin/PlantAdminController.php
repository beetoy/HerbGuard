<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Plant;
use App\Models\PlantUse;
use App\Services\DatasetSyncService;
use App\Services\PlantDatasetTransferService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class PlantAdminController extends Controller
{
    public function __construct(
        private DatasetSyncService $syncService,
        private PlantDatasetTransferService $transferService,
    ) {}

    public function index(Request $request)
    {
        $search = trim((string) $request->query('search'));
        $filters = [
            'family' => trim((string) $request->query('family')),
            'habit' => trim((string) $request->query('habit')),
            'region' => trim((string) $request->query('region')),
            'province' => trim((string) $request->query('province')),
            'use' => trim((string) $request->query('use')),
        ];

        $plants = Plant::withCount('uses')
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->where('common_name', 'like', "%{$search}%")
                        ->orWhere('scientific_name', 'like', "%{$search}%")
                        ->orWhere('local_name', 'like', "%{$search}%")
                        ->orWhere('family', 'like', "%{$search}%");
                });
            })
            ->when($filters['family'] !== '', fn ($query) => $query->where('family', $filters['family']))
            ->when($filters['habit'] !== '', fn ($query) => $query->where('habit', $filters['habit']))
            ->when($filters['region'] !== '', fn ($query) => $query->where('regions', 'like', "%{$filters['region']}%"))
            ->when($filters['province'] !== '', fn ($query) => $query->where('provinces', 'like', "%{$filters['province']}%"))
            ->when($filters['use'] !== '', function ($query) use ($filters) {
                $query->whereHas('uses', function ($query) use ($filters) {
                    $query->where('medicinal_use', 'like', "%{$filters['use']}%");
                });
            })
            ->orderBy('common_name')
            ->orderBy('scientific_name')
            ->paginate(20)
            ->withQueryString();

        $filterOptions = [
            'families' => Plant::whereNotNull('family')->where('family', '<>', '')->distinct()->orderBy('family')->pluck('family'),
            'habits' => Plant::whereNotNull('habit')->where('habit', '<>', '')->distinct()->orderBy('habit')->pluck('habit'),
            'regions' => $this->splitDistinctValues(Plant::whereNotNull('regions')->pluck('regions')),
            'provinces' => $this->splitDistinctValues(Plant::whereNotNull('provinces')->pluck('provinces')),
            'uses' => PlantUse::whereNotNull('medicinal_use')->where('medicinal_use', '<>', '')->distinct()->orderBy('medicinal_use')->limit(200)->pluck('medicinal_use'),
        ];

        return view('admin.plants.index', compact('plants', 'search', 'filters', 'filterOptions'));
    }

    public function create()
    {
        $plant = new Plant;

        return view('admin.plants.form', [
            'plant' => $plant,
            'uses' => collect([new PlantUse]),
            'mode' => 'create',
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validatedData($request);

        DB::transaction(function () use ($data) {
            $plant = Plant::create($data['plant']);
            $this->syncUses($plant, $data['uses']);
        });

        $this->syncService->export();

        return redirect()
            ->route('admin.plants.index')
            ->with('status', 'Plant added to the dataset.');
    }

    public function edit(Plant $plant)
    {
        $plant->load(['uses' => fn ($query) => $query->orderByDesc('id')]);

        return view('admin.plants.form', [
            'plant' => $plant,
            'uses' => $plant->uses->isNotEmpty() ? $plant->uses : collect([new PlantUse]),
            'mode' => 'edit',
        ]);
    }

    public function update(Request $request, Plant $plant)
    {
        $data = $this->validatedData($request, $plant);

        DB::transaction(function () use ($plant, $data) {
            $plant->update($data['plant']);
            $this->syncUses($plant, $data['uses']);
        });

        $this->consumeUseRemovalConfirmations($request, $data['uses']);

        $this->syncService->export();

        return redirect()
            ->route('admin.plants.edit', $plant)
            ->with('status', 'Plant dataset record updated.');
    }

    public function confirmUseRemoval(Request $request)
    {
        $validated = $request->validate([
            'password' => ['required', 'current_password'],
            'use_id' => ['nullable', 'integer', 'exists:plant_uses,id'],
        ], [
            'password.current_password' => 'The admin password is incorrect.',
        ]);

        $now = now()->timestamp;
        $confirmations = collect($request->session()->get('admin_use_removal_confirmations', []))
            ->filter(fn ($confirmation) => ($confirmation['expires_at'] ?? 0) > $now)
            ->all();
        $token = Str::random(64);

        $confirmations[$token] = [
            'admin_id' => $request->user()->id,
            'use_id' => $validated['use_id'] ?? null,
            'expires_at' => now()->addMinutes(10)->timestamp,
        ];

        $request->session()->put('admin_use_removal_confirmations', $confirmations);

        return response()->json(['token' => $token]);
    }

    public function destroy(Plant $plant)
    {
        $plant->delete();

        $this->syncService->export();

        return redirect()
            ->route('admin.plants.index')
            ->with('status', 'Plant removed from the dataset.');
    }

    public function importDataset(Request $request)
    {
        $validated = $request->validate([
            'dataset_file' => ['required', 'file', 'mimes:csv,txt,xlsx', 'max:20480'],
        ]);

        $result = $this->transferService->import($validated['dataset_file']);
        $this->syncService->export();

        $message = "Import complete: {$result['created']} created, {$result['updated']} updated";
        if ($result['skipped'] > 0) {
            $message .= ", {$result['skipped']} skipped";
        }

        return redirect()->route('admin.plants.index')->with('status', $message.'.');
    }

    public function exportDataset(Request $request): BinaryFileResponse
    {
        $format = $request->validate([
            'format' => ['required', Rule::in(['csv', 'xlsx', 'json'])],
        ])['format'];
        $filename = 'herbguard-plants-'.now()->format('Y-m-d').'.'.$format;

        if ($format === 'json') {
            $this->syncService->export();

            return response()->download(database_path('data/dataset.json'), $filename, [
                'Content-Type' => 'application/json',
            ]);
        }

        return response()
            ->download($this->transferService->exportSpreadsheet($format), $filename)
            ->deleteFileAfterSend(true);
    }

    private function validatedData(Request $request, ?Plant $plant = null): array
    {
        $validated = $request->validate([
            'common_name' => ['nullable', 'string', 'max:255'],
            'scientific_name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('plants', 'scientific_name')->ignore($plant?->id),
            ],
            'family' => ['nullable', 'string', 'max:255'],
            'local_name' => ['nullable', 'string', 'max:255'],
            'habit' => ['nullable', 'string', 'max:255'],
            'regions' => ['nullable', 'string'],
            'provinces' => ['nullable', 'string'],
            'suggested_duration' => ['nullable', 'integer', 'min:1', 'max:365'],
            'suggested_frequency' => ['nullable', 'string', 'max:255'],
            'usage_notes' => ['nullable', 'string'],
            'uses' => ['nullable', 'array'],
            'uses.*.id' => ['nullable', 'integer', 'exists:plant_uses,id'],
            'uses.*.medicinal_use' => ['nullable', 'string'],
            'uses.*.part_used' => ['nullable', 'string'],
            'uses.*.preparation' => ['nullable', 'string'],
            'uses.*.direction' => ['nullable', 'string'],
            'uses.*._delete' => ['nullable', 'boolean'],
            'uses.*._delete_token' => ['nullable', 'string', 'size:64'],
        ]);

        $this->validateUseRemovalConfirmations($request, $validated['uses'] ?? []);

        return [
            'plant' => collect($validated)->except('uses')->map(fn ($value) => $value === '' ? null : $value)->all(),
            'uses' => $validated['uses'] ?? [],
        ];
    }

    private function validateUseRemovalConfirmations(Request $request, array $uses): void
    {
        $confirmations = $request->session()->get('admin_use_removal_confirmations', []);
        $now = now()->timestamp;
        $errors = [];

        foreach ($uses as $index => $useData) {
            $id = $useData['id'] ?? null;

            if (! $id || empty($useData['_delete'])) {
                continue;
            }

            $token = $useData['_delete_token'] ?? '';
            $confirmation = $confirmations[$token] ?? null;
            $isValid = $confirmation
                && ($confirmation['admin_id'] ?? null) === $request->user()->id
                && (int) ($confirmation['use_id'] ?? 0) === (int) $id
                && ($confirmation['expires_at'] ?? 0) > $now;

            if (! $isValid) {
                $errors["uses.{$index}._delete"] = 'Confirm this removal with your admin password again.';
            }
        }

        if ($errors) {
            throw ValidationException::withMessages($errors);
        }
    }

    private function consumeUseRemovalConfirmations(Request $request, array $uses): void
    {
        $confirmations = $request->session()->get('admin_use_removal_confirmations', []);

        foreach ($uses as $useData) {
            if (! empty($useData['_delete_token'])) {
                unset($confirmations[$useData['_delete_token']]);
            }
        }

        $request->session()->put('admin_use_removal_confirmations', $confirmations);
    }

    private function syncUses(Plant $plant, array $uses): void
    {
        foreach ($uses as $useData) {
            $id = $useData['id'] ?? null;
            $delete = ! empty($useData['_delete']);

            $payload = [
                'medicinal_use' => $this->nullableText($useData['medicinal_use'] ?? null),
                'part_used' => $this->nullableText($useData['part_used'] ?? null),
                'preparation' => $this->nullableText($useData['preparation'] ?? null),
                'direction' => $this->nullableText($useData['direction'] ?? null),
            ];

            if ($id && $delete) {
                $plant->uses()->whereKey($id)->delete();

                continue;
            }

            if (! $payload['medicinal_use']) {
                continue;
            }

            if ($id) {
                $plant->uses()->whereKey($id)->update($payload);
            } else {
                $plant->uses()->create($payload);
            }
        }
    }

    private function nullableText(?string $value): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }

    private function splitDistinctValues($values)
    {
        return $values
            ->flatMap(function ($value) {
                return preg_split('/[,;|]+/', (string) $value) ?: [];
            })
            ->map(fn ($value) => trim($value))
            ->filter()
            ->unique(fn ($value) => mb_strtolower($value))
            ->sort()
            ->values();
    }
}
