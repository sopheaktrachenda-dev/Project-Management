@extends('layouts.app')

@section('title', "{$project->key} — Overview")

@section('project_header')
    @include('partials.project-header', ['project' => $project, 'warningCount' => $feed['total_count']])
@endsection

@section('content')
    <div class="grid grid-4 mb-4">
        @foreach(\App\Enums\ItemStatus::ordered() as $status)
            <div class="card card-compact">
                <div class="stat-label">{{ $status->label() }}</div>
                <div class="stat-value">{{ $countsByStatus[$status->value] ?? 0 }}</div>
            </div>
        @endforeach
    </div>

    <div class="grid grid-2">
        <div class="card">
            <h2 class="card-title">Governance &amp; Profile</h2>
            <table class="mb-3">
                <tr>
                    <td class="text-soft" style="width:45%;">Status</td>
                    <td><span class="badge {{ $project->isActive() ? 'badge-success' : 'badge-warning' }}">{{ $project->status->label() }}</span></td>
                </tr>
                <tr>
                    <td class="text-soft">Selected profile</td>
                    <td><span class="badge badge-primary">{{ $project->profile->label() }}</span></td>
                </tr>
                <tr>
                    <td class="text-soft">Suggested profile</td>
                    <td>
                        <span class="badge">{{ $project->suggested_profile->label() }}</span>
                        @if($project->profile !== $project->suggested_profile)
                            <span class="text-soft text-sm">(overridden by PM)</span>
                        @endif
                    </td>
                </tr>
                <tr>
                    <td class="text-soft">Team size / Duration</td>
                    <td>{{ $project->team_size }} people · {{ $project->duration_weeks }} weeks</td>
                </tr>
                <tr>
                    <td class="text-soft">Criticality</td>
                    <td>{{ $project->criticality->label() }}</td>
                </tr>
                <tr>
                    <td class="text-soft">External customer / Contract</td>
                    <td>{{ $project->has_external_customer ? 'Yes' : 'No' }} / {{ $project->has_contract ? 'Yes' : 'No' }}</td>
                </tr>
                <tr>
                    <td class="text-soft">Sprints enabled</td>
                    <td>{{ $project->supportsSprints() ? 'Yes' : 'No (hidden for Lite profile)' }}</td>
                </tr>
            </table>
            <div class="alert alert-info mb-0">{{ $profileExplanation }}</div>
        </div>

        <div class="grid" style="align-content:start;">
            <div class="card">
                <div class="flex items-center justify-between mb-3">
                    <h2 class="card-title mb-0">Attention Feed</h2>
                    <a href="{{ route('projects.attention.index', $project) }}" class="text-sm font-semibold">Open feed →</a>
                </div>
                @if($feed['total_count'] === 0)
                    <div class="alert alert-success mb-0">No active warnings. Blocked items, WIP limits, and S1 bugs look healthy!</div>
                @else
                    <div class="flex gap-2 flex-wrap">
                        @if($feed['open_s1_bugs']->isNotEmpty())
                            <span class="badge badge-danger">{{ $feed['open_s1_bugs']->count() }} open S1 bug(s)</span>
                        @endif
                        @if($feed['wip_exceeded']->isNotEmpty())
                            <span class="badge badge-warning">{{ $feed['wip_exceeded']->count() }} WIP column(s) exceeded</span>
                        @endif
                        @if($feed['blocked_items']->isNotEmpty())
                            <span class="badge badge-danger">{{ $feed['blocked_items']->count() }} item(s) blocked &gt; 3 wd</span>
                        @endif
                    </div>
                @endif
            </div>

            <div class="card">
                <h2 class="card-title">Team Members ({{ $project->members->count() }})</h2>
                <div class="flex flex-wrap gap-2">
                    @foreach($project->members as $member)
                        <div class="flex items-center gap-2" style="padding:6px 10px;border:1px solid var(--border);border-radius:var(--radius-sm);">
                            <span class="avatar avatar-sm">{{ $member->initials() }}</span>
                            <div>
                                <div class="text-sm font-semibold">{{ $member->name }}</div>
                                <div class="text-soft" style="font-size:11px;">{{ $member->role->shortLabel() }}</div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
@endsection
