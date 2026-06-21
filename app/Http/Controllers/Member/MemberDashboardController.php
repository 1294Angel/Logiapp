<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Models\Show;

class MemberDashboardController extends Controller
{
    public function index()
    {
        $user = auth()->user();

        $upcomingShows = Show::visibleToMember($user)
            ->where('start_date', '>=', today())
            ->orderBy('start_date')
            ->with(['showGroups' => fn ($q) => $q->where('group_id', $user->group_id)])
            ->get()
            ->map(function (Show $show) use ($user) {
                $show->userSignup = $show->signups()->where('user_id', $user->id)->first();

                return $show;
            });

        return view('member.dashboard', compact('upcomingShows'));
    }
}
