<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\CarAssignment;
use App\Models\Group;
use App\Models\Show;
use App\Models\User;

class DashboardController extends Controller
{
    public function index()
    {
        // Pending issues: upcoming shows with unassigned passengers
        $upcomingActiveShows = Show::where('start_date', '>=', today())->where('is_active', true)->get();
        $pendingIssuesCount = $upcomingActiveShows->filter(function (Show $show) {
            $passengerCount = $show->signups()->where('role', 'passenger')->where('status', 'confirmed')->count();
            $assignedCount  = CarAssignment::where('show_id', $show->id)->count();
            return $passengerCount > $assignedCount;
        })->count();

        return view('admin.dashboard', [
            'totalUsers'        => User::count(),
            'totalGroups'       => Group::count(),
            'totalShows'        => Show::count(),
            'upcomingShows'     => $upcomingActiveShows->count(),
            'pendingIssues'     => $pendingIssuesCount,
            'recentAuditLogs'   => AuditLog::with('user')->latest('created_at')->take(10)->get(),
        ]);
    }
}
