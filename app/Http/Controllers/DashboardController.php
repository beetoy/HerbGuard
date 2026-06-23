<?php

namespace App\Http\Controllers;

use App\Models\Plant;
use App\Models\Scan;
use App\Models\Intake;

class DashboardController extends Controller
{
    public function index()
    {
        $user = auth()->user();
        $today = \Carbon\Carbon::today();

        $totalPlants = Plant::count();
        $totalScans = Scan::where('user_id', $user->id)->count();
        $foundScans = Scan::where('user_id', $user->id)
            ->where('found_in_database', true)
            ->count();
        
        // Count active intakes (started and not yet ended)
        $activeIntakes = Intake::where('user_id', $user->id)
            ->whereDate('start_date', '<=', $today)
            ->whereRaw('DATE_ADD(start_date, INTERVAL duration_days - 1 DAY) >= ?', [$today->toDateString()])
            ->count();
        
        $recentScans = Scan::where('user_id', $user->id)
            ->with('plant')
            ->orderBy('created_at', 'desc')
            ->limit(5)
            ->get();

        $recentIntakes = Intake::where('user_id', $user->id)
            ->orderBy('created_at', 'desc')
            ->limit(5)
            ->get();

        $notifications = $user->notifications()
            ->latest()
            ->limit(5)
            ->get();

        $unreadNotificationsCount = $user->notifications()
            ->whereNull('read_at')
            ->count();

        return view('dashboard', compact(
            'totalPlants',
            'totalScans',
            'foundScans',
            'activeIntakes',
            'recentScans',
            'recentIntakes',
            'notifications',
            'unreadNotificationsCount'
        ));
    }
}
