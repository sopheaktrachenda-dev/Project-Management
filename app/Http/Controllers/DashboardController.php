<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Services\AttentionFeedService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request, AttentionFeedService $attentionFeed): View
    {
        $user = $request->user();

        $projects = Project::query()
            ->visibleTo($user)
            ->with(['activeSprint', 'members'])
            ->withCount(['workItems', 'bugReports'])
            ->orderBy('name')
            ->get();

        $attentionSummary = [];
        $totalWarnings = 0;

        foreach ($projects as $project) {
            $feed = $attentionFeed->forProject($project);
            $attentionSummary[$project->id] = $feed['total_count'];
            $totalWarnings += $feed['total_count'];
        }

        $unreadNotifications = $user->unreadNotifications()->take(5)->get();

        return view('dashboard', [
            'projects' => $projects,
            'attentionSummary' => $attentionSummary,
            'totalWarnings' => $totalWarnings,
            'unreadNotifications' => $unreadNotifications,
        ]);
    }
}
