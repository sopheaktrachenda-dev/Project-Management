<?php

namespace App\Http\Controllers;

use App\Enums\Criticality;
use App\Enums\ItemStatus;
use App\Enums\ProjectProfile;
use App\Enums\ProjectStatus;
use App\Http\Requests\StoreProjectRequest;
use App\Http\Requests\UpdateProjectRequest;
use App\Models\Project;
use App\Models\User;
use App\Services\AttentionFeedService;
use App\Services\ProjectProfileSuggester;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ProjectController extends Controller
{
    public function index(Request $request, AttentionFeedService $attentionFeed): View
    {
        $projects = Project::query()
            ->visibleTo($request->user())
            ->with(['members', 'activeSprint'])
            ->withCount('workItems')
            ->orderByDesc('created_at')
            ->get();

        $warningCounts = $projects->mapWithKeys(
            fn (Project $project) => [$project->id => $attentionFeed->forProject($project)['total_count']],
        );

        return view('projects.index', compact('projects', 'warningCounts'));
    }

    public function create(): View
    {
        Gate::authorize('create', Project::class);

        $users = User::query()->orderBy('name')->get();
        $criticalities = Criticality::cases();
        $profiles = ProjectProfile::cases();

        return view('projects.create', compact('users', 'criticalities', 'profiles'));
    }

    public function store(StoreProjectRequest $request, ProjectProfileSuggester $suggester): RedirectResponse
    {
        $data = $request->validated();
        $criticality = Criticality::from($data['criticality']);

        $suggested = $suggester->suggest(
            teamSize: (int) $data['team_size'],
            durationWeeks: (int) $data['duration_weeks'],
            hasExternalCustomer: (bool) $data['has_external_customer'],
            hasContract: (bool) $data['has_contract'],
            criticality: $criticality,
        );

        $chosenProfile = ! empty($data['profile'])
            ? ProjectProfile::from($data['profile'])
            : $suggested;

        $project = DB::transaction(function () use ($request, $data, $criticality, $suggested, $chosenProfile): Project {
            $project = Project::create([
                'key' => $data['key'],
                'name' => $data['name'],
                'objective' => $data['objective'] ?? null,
                'team_size' => (int) $data['team_size'],
                'duration_weeks' => (int) $data['duration_weeks'],
                'has_external_customer' => (bool) $data['has_external_customer'],
                'has_contract' => (bool) $data['has_contract'],
                'criticality' => $criticality,
                'suggested_profile' => $suggested,
                'profile' => $chosenProfile,
                'status' => ProjectStatus::Draft,
                'created_by' => $request->user()->id,
            ]);

            foreach (ItemStatus::ordered() as $status) {
                $project->boardColumns()->create([
                    'status' => $status,
                    'wip_limit' => $status === ItemStatus::InProgress ? 3 : null,
                    'position' => $status->position(),
                ]);
            }

            $memberIds = collect($data['member_ids'] ?? [])
                ->push($request->user()->id)
                ->unique()
                ->values()
                ->all();
            $project->members()->sync($memberIds);

            return $project;
        });

        $explanation = $suggester->explain(
            $project->team_size,
            $project->duration_weeks,
            $project->has_external_customer,
            $project->has_contract,
            $project->criticality,
        );

        return redirect()
            ->route('projects.show', $project)
            ->with('status', "Project {$project->key} created as Draft. {$explanation}");
    }

    public function show(Project $project, AttentionFeedService $attentionFeed, ProjectProfileSuggester $suggester): View
    {
        Gate::authorize('view', $project);

        $project->load(['members', 'creator', 'activeSprint', 'boardColumns']);

        $countsByStatus = $project->workItems()
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $feed = $attentionFeed->forProject($project);
        $profileExplanation = $suggester->explain(
            $project->team_size,
            $project->duration_weeks,
            $project->has_external_customer,
            $project->has_contract,
            $project->criticality,
        );

        return view('projects.show', [
            'project' => $project,
            'countsByStatus' => $countsByStatus,
            'feed' => $feed,
            'profileExplanation' => $profileExplanation,
        ]);
    }

    public function edit(Project $project): View
    {
        Gate::authorize('update', $project);

        $project->load('members');
        $users = User::query()->orderBy('name')->get();
        $criticalities = Criticality::cases();
        $profiles = ProjectProfile::cases();

        return view('projects.edit', compact('project', 'users', 'criticalities', 'profiles'));
    }

    public function update(UpdateProjectRequest $request, Project $project, ProjectProfileSuggester $suggester): RedirectResponse
    {
        $data = $request->validated();
        $criticality = Criticality::from($data['criticality']);

        $suggested = $suggester->suggest(
            teamSize: (int) $data['team_size'],
            durationWeeks: (int) $data['duration_weeks'],
            hasExternalCustomer: (bool) $data['has_external_customer'],
            hasContract: (bool) $data['has_contract'],
            criticality: $criticality,
        );

        $project->update([
            'name' => $data['name'],
            'objective' => $data['objective'] ?? null,
            'team_size' => (int) $data['team_size'],
            'duration_weeks' => (int) $data['duration_weeks'],
            'has_external_customer' => (bool) $data['has_external_customer'],
            'has_contract' => (bool) $data['has_contract'],
            'criticality' => $criticality,
            'suggested_profile' => $suggested,
            'profile' => ProjectProfile::from($data['profile']),
        ]);

        if (array_key_exists('member_ids', $data)) {
            $project->members()->sync($data['member_ids'] ?? []);
        }

        return redirect()
            ->route('projects.show', $project)
            ->with('status', 'Project settings updated.');
    }

    public function activate(Project $project): RedirectResponse
    {
        Gate::authorize('activate', $project);

        $project->update(['status' => ProjectStatus::Active]);

        return redirect()
            ->route('projects.show', $project)
            ->with('status', "Project {$project->key} is now Active.");
    }
}
