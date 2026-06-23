<?php

namespace App\Http\Controllers;

use App\Models\Intake;
use App\Notifications\IntakeNotification;
use Carbon\Carbon;
use Illuminate\Http\Request;

class IntakeController extends Controller
{
    /**
     * Store a newly created intake record in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'herb_name' => 'required|string',
            'medicinal_use' => 'required|string',
            'start_date' => 'nullable|date',
            'duration_days' => 'required|integer|min:1',
            'frequency' => 'required|string',
            'preparation' => 'nullable|string',
            'direction' => 'nullable|string',
            'notes' => 'nullable|string',
        ]);
        // Use provided start_date or default to today
        if (empty($validated['start_date'])) {
            $validated['start_date'] = Carbon::today()->toDateString();
        }

        $intake = Intake::create([
            'user_id' => auth()->id(),
            ...$validated,
        ]);

        // Send notification to user about new intake
        auth()->user()->notify(new IntakeNotification($intake, 'intake_created'));

        return response()->json([
            'success' => true,
            'message' => 'Intake record saved successfully',
            'intake' => $intake,
        ]);
    }

    /**
     * Display a listing of the user's intake records.
     */
    public function index()
    {
        $intakes = Intake::where('user_id', auth()->id())
            ->orderBy('start_date', 'desc')
            ->get();

        return response()->json($intakes);
    }

    public function history(Request $request)
    {
        $status = $request->query('status', 'all');
        $search = trim((string) $request->query('search'));
        $today = Carbon::today();

        $intakes = Intake::where('user_id', auth()->id())
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->where('herb_name', 'like', "%{$search}%")
                        ->orWhere('medicinal_use', 'like', "%{$search}%")
                        ->orWhere('frequency', 'like', "%{$search}%");
                });
            })
            ->get()
            ->filter(function (Intake $intake) use ($status, $today) {
                $start = $intake->start_date->copy();
                $end = $intake->end_date;

                return match ($status) {
                    'active' => $start->lte($today) && $end->gte($today),
                    'upcoming' => $start->gt($today),
                    'completed' => $end->lt($today),
                    default => true,
                };
            })
            ->sortByDesc('start_date')
            ->values();

        $summary = [
            'all' => Intake::where('user_id', auth()->id())->count(),
            'active' => 0,
            'upcoming' => 0,
            'completed' => 0,
        ];

        Intake::where('user_id', auth()->id())->get()->each(function (Intake $intake) use (&$summary, $today) {
            if ($intake->start_date->gt($today)) {
                $summary['upcoming']++;
            } elseif ($intake->end_date->lt($today)) {
                $summary['completed']++;
            } else {
                $summary['active']++;
            }
        });

        return view('herbal-intake-history', compact('intakes', 'summary', 'status', 'search'));
    }

    /**
     * Delete an intake record.
     */
    public function destroy($id)
    {
        $intake = Intake::where('user_id', auth()->id())->findOrFail($id);
        $intake->delete();

        return response()->json([
            'success' => true,
            'message' => 'Intake record deleted successfully',
        ]);
    }

    /**
     * Update an intake record.
     */
    public function update(Request $request, $id)
    {
        $intake = Intake::where('user_id', auth()->id())->findOrFail($id);

        $validated = $request->validate([
            'herb_name' => 'sometimes|string',
            'medicinal_use' => 'sometimes|string',
            'start_date' => 'nullable|date',
            'duration_days' => 'sometimes|integer|min:1',
            'frequency' => 'sometimes|string',
            'preparation' => 'nullable|string',
            'direction' => 'nullable|string',
            'notes' => 'nullable|string',
            'completed_dates' => 'nullable|array',
            'completed_dates.*' => 'date',
        ]);
        // Only update start_date if explicitly provided
        if (empty($validated['start_date'])) {
            unset($validated['start_date']);
        }

        $intake->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Intake record updated successfully',
            'intake' => $intake,
        ]);
    }

    public function updateCompletedDates(Request $request, $id)
    {
        $intake = Intake::where('user_id', auth()->id())->findOrFail($id);

        $validated = $request->validate([
            'completed_dates' => 'nullable|array',
            'completed_dates.*' => 'date_format:Y-m-d',
        ]);

        $completedDates = collect($validated['completed_dates'] ?? [])
            ->map(fn ($date) => Carbon::parse($date)->toDateString())
            ->unique()
            ->sort()
            ->values()
            ->toArray();

        $intake->update([
            'completed_dates' => $completedDates,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Completed dates updated successfully',
            'completed_dates' => $completedDates,
        ]);
    }
}
