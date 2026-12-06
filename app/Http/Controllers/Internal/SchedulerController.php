<?php

namespace App\Http\Controllers\Internal;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;

class SchedulerController
{
    public function __invoke(Request $request): JsonResponse
    {
        $token = config('services.scheduler.token');
        if (! is_string($token) || $token === '') {
            abort(503, 'Scheduler endpoint is not configured.');
        }

        $providedToken = $request->bearerToken();
        abort_unless(
            is_string($providedToken) && hash_equals($token, $providedToken),
            403
        );

        $exitCode = Artisan::call('schedule:run');
        if ($exitCode !== 0) {
            return response()->json(['message' => 'Scheduled tasks failed.'], 500);
        }

        return response()->json(['status' => 'ok']);
    }
}
