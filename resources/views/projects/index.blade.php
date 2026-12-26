@extends('layouts.app')

@section('title', 'Projects')

@section('content')
    <div class="page-header">
        <div>
            <h1 class="page-title">Projects</h1>
            <p class="page-subtitle">
                @if(auth()->user()->role->isRestrictedToAssignedProjects())
                    Showing projects you are assigned to.
                @else
                    All workspace projects. Draft projects can be activated by a PM or Admin.
                @endif
            </p>
        </div>
        @can('create', \App\Models\Project::class)
            <a href="{{ route('projects.create') }}" class="btn btn-primary">+ Create project</a>
        @endcan
    </div>

    @if($projects->isEmpty())
        <div class="card empty-state">
            <p class="mb-3">No projects visible yet.</p>
            @can('create', \App\Models\Project::class)
                <a href="{{ route('projects.create') }}" class="btn btn-primary">Create your first project</a>
            @endcan
        </div>
    @else
        <div class="grid grid-3">
            @foreach($projects as $project)
                @php($warnings = $warningCounts[$project->id] ?? 0)
                <div class="card">
                    <div class="flex items-center justify-between gap-2 mb-2">
                        <span class="badge badge-dark font-mono">{{ $project->key }}</span>
                        <div class="flex gap-2">
                            <span class="badge badge-primary">{{ $project->profile->label() }}</span>
                            <span class="badge {{ $project->isActive() ? 'badge-success' : 'badge-warning' }}">
                                {{ $project->status->label() }}
                            </span>
                        </div>
                    </div>

                    <h2 style="margin:6px 0 6px;font-size:17px;">
                        <a href="{{ route('projects.show', $project) }}" style="color:var(--text);">{{ $project->name }}</a>
                    </h2>
                    <p class="text-soft text-sm" style="min-height:36px;margin:0 0 14px;">
                        {{ \Illuminate\Support\Str::limit($project->objective ?: 'No objective recorded yet.', 105) }}
                    </p>

                    <div class="flex items-center justify-between text-sm text-muted mb-3">
                        <span>{{ $project->team_size }} members · {{ $project->duration_weeks }}w</span>
                        <span>{{ $project->work_items_count }} items</span>
                    </div>

                    <div class="flex items-center justify-between gap-2 pt-2" style="border-top:1px solid var(--border);padding-top:12px;">
                        <div class="flex gap-2">
                            <a href="{{ route('projects.backlog.index', $project) }}" class="btn btn-secondary btn-sm">Backlog</a>
                            <a href="{{ route('projects.board.index', $project) }}" class="btn btn-secondary btn-sm">Board</a>
                        </div>
                        @if($warnings > 0)
                            <a href="{{ route('projects.attention.index', $project) }}" class="badge badge-danger">{{ $warnings }} warning{{ $warnings === 1 ? '' : 's' }}</a>
                        @else
                            <span class="badge badge-success">Healthy</span>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    @endif
@endsection
