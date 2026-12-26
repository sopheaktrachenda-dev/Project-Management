<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Services\AttentionFeedService;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class AttentionFeedController extends Controller
{
    public function __invoke(Project $project, AttentionFeedService $attentionFeed): View
    {
        Gate::authorize('view', $project);

        $feed = $attentionFeed->forProject($project);

        return view('attention.index', compact('project', 'feed'));
    }
}
