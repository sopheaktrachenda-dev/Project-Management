@extends('layouts.app')

@section('title', "{$project->key} — Sprints")

@section('project_header')
    @include('partials.project-header', ['project' => $project])
@endsection

@section('content')
    <div class="page-header">
        <div>
            <h1 class="page-title">Sprints</h1>
            <p class="page-subtitle">Only one active sprint per project. Sprint dates cannot overlap. Completed sprints are read-only.</p>
        </div>
    </div>

    @can('create', [\App\Models\Sprint::class, $project])
        <div class="card mb-4">
            <details>
                <summary class="font-semibold" style="color:var(--primary);">+ Create planned sprint</summary>
                <form method="POST" action="{{ route('projects.sprints.store', $project) }}" class="mt-3">
                    @csrf
                    <div class="grid grid-3">
                        <div class="form-group">
                            <label class="form-label" for="name">Sprint name *</label>
                            <input class="form-control" id="name" name="name" value="{{ old('name') }}" required placeholder="Sprint 3">
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="start_date">Start date *</label>
                            <input class="form-control" id="start_date" name="start_date" type="date" value="{{ old('start_date') }}" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="end_date">End date *</label>
                            <input class="form-control" id="end_date" name="end_date" type="date" value="{{ old('end_date') }}" required>
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="goal">Sprint goal</label>
                        <input class="form-control" id="goal" name="goal" value="{{ old('goal') }}" placeholder="Ship checkout flow and stabilize S1 alerts">
                    </div>
                    <button type="submit" class="btn btn-primary">Create sprint</button>
                </form>
            </details>
        </div>
    @endcan

    @if($sprints->isEmpty())
        <div class="card empty-state">No sprints created yet.</div>
    @else
        <div class="grid">
            @foreach($sprints as $sprint)
                @php($points = $sprint->totalStoryPoints())
                <div class="card">
                    <div class="flex items-center justify-between gap-3 flex-wrap">
                        <div>
                            <div class="flex items-center gap-2 flex-wrap">
                                <h2 style="margin:0;font-size:17px;">
                                    <a href="{{ route('projects.sprints.show', [$project, $sprint]) }}" style="color:var(--text);">{{ $sprint->name }}</a>
                                </h2>
                                <span class="badge {{ $sprint->isActive() ? 'badge-success' : ($sprint->isCompleted() ? 'badge-dark' : 'badge-info') }}">
                                    {{ $sprint->status->label() }}
                                </span>
                                @if($sprint->isReadOnly())
                                    <span class="badge">Read-only</span>
                                @endif
                            </div>
                            <div class="text-soft text-sm mt-2">
                                {{ $sprint->start_date->format('M j, Y') }} – {{ $sprint->end_date->format('M j, Y') }}
                                · {{ $sprint->workItems->count() }} items
                                · {{ $points }} pts
                                @if($sprint->capacity_points !== null)
                                    / {{ $sprint->capacity_points }} capacity
                                @endif
                            </div>
                            @if($sprint->goal)
                                <div class="text-sm text-muted mt-2"><strong>Goal:</strong> {{ $sprint->goal }}</div>
                            @endif
                        </div>

                        <div class="flex gap-2">
                            <a href="{{ route('projects.sprints.show', [$project, $sprint]) }}" class="btn btn-secondary btn-sm">
                                {{ $sprint->isReadOnly() ? 'View' : 'Manage' }}
                            </a>
                            @can('delete', $sprint)
                                <form method="POST" action="{{ route('projects.sprints.destroy', [$project, $sprint]) }}" onsubmit="return confirm('Delete planned sprint {{ $sprint->name }}? Its items will move to the top of the backlog.');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                                </form>
                            @endcan
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
@endsection
