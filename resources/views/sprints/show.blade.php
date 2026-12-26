@extends('layouts.app')

@section('title', "{$project->key} — {$sprint->name}")

@section('project_header')
    @include('partials.project-header', ['project' => $project])
@endsection

@section('content')
    <div class="page-header">
        <div>
            <div class="flex items-center gap-2 flex-wrap">
                <h1 class="page-title">{{ $sprint->name }}</h1>
                <span class="badge {{ $sprint->isActive() ? 'badge-success' : ($sprint->isCompleted() ? 'badge-dark' : 'badge-info') }}">
                    {{ $sprint->status->label() }}
                </span>
                @if($sprint->isReadOnly())
                    <span class="badge">Read-only</span>
                @endif
            </div>
            <p class="page-subtitle">
                {{ $sprint->start_date->format('M j, Y') }} – {{ $sprint->end_date->format('M j, Y') }}
                · {{ $sprint->workItems->count() }} item(s) · {{ $sprint->totalStoryPoints() }} story point(s)
            </p>
        </div>
        <a href="{{ route('projects.sprints.index', $project) }}" class="btn btn-secondary">← All sprints</a>
    </div>

    @if($sprint->isReadOnly())
        <div class="alert alert-info">
            This sprint was completed on {{ $sprint->completed_at?->format('Y-m-d H:i') }} and is <strong>read-only</strong>.
            @if($sprint->over_capacity_note)
                <div class="mt-2"><strong>Over-capacity note:</strong> {{ $sprint->over_capacity_note }}</div>
            @endif
        </div>
    @endif

    <div class="grid grid-3 mb-4">
        <div style="grid-column: span 2;">
            <div class="card mb-4">
                <h2 class="card-title">Sprint Items ({{ $sprint->workItems->count() }})</h2>
                @if($sprint->workItems->isEmpty())
                    <div class="empty-state" style="padding:20px;">No items in this sprint yet.</div>
                @else
                    <div class="table-wrap">
                        <table>
                            <thead>
                                <tr>
                                    <th>Key</th>
                                    <th>Type</th>
                                    <th>Title</th>
                                    <th>Pts</th>
                                    <th>Assignee</th>
                                    <th>Status</th>
                                    @can('update', $sprint)
                                        <th></th>
                                    @endcan
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($sprint->workItems as $item)
                                    <tr>
                                        <td class="font-mono font-semibold text-sm">{{ $item->key }}</td>
                                        <td><span class="badge badge-type-{{ $item->type->value }}">{{ $item->type->label() }}</span></td>
                                        <td>
                                            @if($sprint->isReadOnly())
                                                {{ $item->title }}
                                            @else
                                                <a href="{{ route('projects.items.edit', [$project, $item]) }}" class="font-semibold" style="color:var(--text);">{{ $item->title }}</a>
                                            @endif
                                        </td>
                                        <td>{{ $item->story_points ?? '—' }}</td>
                                        <td>{{ $item->assignee?->name ?? 'Unassigned' }}</td>
                                        <td><span class="badge badge-primary">{{ $item->status->label() }}</span></td>
                                        @can('update', $sprint)
                                            <td style="text-align:right;">
                                                <form method="POST" action="{{ route('projects.sprints.items.remove', [$project, $sprint, $item]) }}">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="btn btn-secondary btn-sm">To backlog</button>
                                                </form>
                                            </td>
                                        @endcan
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif

                @can('update', $sprint)
                    @if($availableBacklog->isNotEmpty())
                        <form method="POST" action="{{ route('projects.sprints.items.add', [$project, $sprint]) }}" class="flex gap-2 mt-4 flex-wrap">
                            @csrf
                            <select class="form-control" name="work_item_id" style="max-width:420px;" required>
                                <option value="">Choose backlog item to add…</option>
                                @foreach($availableBacklog as $item)
                                    <option value="{{ $item->id }}">
                                        {{ $item->key }} — {{ $item->title }} ({{ $item->story_points ?? 0 }} pts)
                                    </option>
                                @endforeach
                            </select>
                            <button type="submit" class="btn btn-primary btn-sm">+ Add to sprint</button>
                        </form>
                    @endif
                @endcan
            </div>

            @can('update', $sprint)
                <div class="card">
                    <h2 class="card-title">Edit Sprint Details</h2>
                    <form method="POST" action="{{ route('projects.sprints.update', [$project, $sprint]) }}">
                        @csrf
                        @method('PUT')
                        <div class="grid grid-3">
                            <div class="form-group">
                                <label class="form-label">Name</label>
                                <input class="form-control" name="name" value="{{ old('name', $sprint->name) }}" required>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Start date</label>
                                <input class="form-control" name="start_date" type="date" value="{{ old('start_date', $sprint->start_date->toDateString()) }}" required>
                            </div>
                            <div class="form-group">
                                <label class="form-label">End date</label>
                                <input class="form-control" name="end_date" type="date" value="{{ old('end_date', $sprint->end_date->toDateString()) }}" required>
                            </div>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Goal</label>
                            <input class="form-control" name="goal" value="{{ old('goal', $sprint->goal) }}">
                        </div>
                        <button type="submit" class="btn btn-secondary btn-sm">Update sprint</button>
                    </form>
                </div>
            @endcan
        </div>

        <div class="grid" style="align-content:start;">
            @if($sprint->isPlanned() && $checklist !== null)
                <div class="card">
                    <h2 class="card-title">Start Sprint Checklist</h2>

                    <div class="flex" style="flex-direction:column;gap:8px;margin-bottom:14px;">
                        <div class="flex items-center justify-between text-sm">
                            <span>Goal set?</span>
                            <span class="badge {{ $checklist['has_goal'] ? 'badge-success' : 'badge-warning' }}">
                                {{ $checklist['has_goal'] ? 'Yes' : 'Missing' }}
                            </span>
                        </div>
                        <div class="flex items-center justify-between text-sm">
                            <span>Total story points</span>
                            <strong>{{ $checklist['total_points'] }} pts</strong>
                        </div>
                        <div class="flex items-center justify-between text-sm">
                            <span>Unassigned items</span>
                            <span class="badge {{ $checklist['unassigned_items']->isEmpty() ? 'badge-success' : 'badge-warning' }}">
                                {{ $checklist['unassigned_items']->count() }}
                            </span>
                        </div>
                    </div>

                    @if($checklist['unassigned_items']->isNotEmpty())
                        <div class="alert alert-warning">
                            <strong>Unassigned:</strong>
                            {{ $checklist['unassigned_items']->pluck('key')->join(', ') }}
                        </div>
                    @endif

                    @can('start', $sprint)
                        @if($hasOtherActive)
                            <div class="alert alert-danger mb-0">
                                Another sprint is currently active. Complete it before starting this one.
                            </div>
                        @else
                            <form method="POST"
                                  action="{{ route('projects.sprints.start', [$project, $sprint]) }}"
                                  data-sprint-start-form
                                  data-total-points="{{ $checklist['total_points'] }}">
                                @csrf
                                <div class="form-group">
                                    <label class="form-label" for="capacity_points">Team capacity (points) *</label>
                                    <input class="form-control" id="capacity_points" name="capacity_points" type="number" min="0" max="1000" value="{{ old('capacity_points', max(20, $checklist['total_points'])) }}" required>
                                    <div class="mt-2">
                                        <span class="badge badge-success" data-capacity-badge>Checking capacity…</span>
                                    </div>
                                </div>

                                <div class="form-group" data-over-capacity-group style="display:none;">
                                    <label class="form-label" for="over_capacity_note">Over-capacity note (required) *</label>
                                    <textarea class="form-control" id="over_capacity_note" name="over_capacity_note" placeholder="Why are we committing above capacity?">{{ old('over_capacity_note') }}</textarea>
                                </div>

                                <button type="submit" class="btn btn-success" style="width:100%;">Start sprint</button>
                            </form>
                        @endif
                    @endcan
                </div>
            @endif

            @if($sprint->isActive())
                <div class="card">
                    <h2 class="card-title">Complete Sprint</h2>
                    <div class="text-sm text-muted mb-3">
                        Capacity: <strong>{{ $sprint->capacity_points ?? '—' }} pts</strong> ·
                        Committed: <strong>{{ $sprint->totalStoryPoints() }} pts</strong>
                        @if($sprint->over_capacity_note)
                            <div class="alert alert-warning mt-2 mb-0">
                                <strong>Over-capacity note:</strong> {{ $sprint->over_capacity_note }}
                            </div>
                        @endif
                    </div>

                    @can('complete', $sprint)
                        <form method="POST" action="{{ route('projects.sprints.complete', [$project, $sprint]) }}">
                            @csrf
                            @if($unfinishedItems->isNotEmpty())
                                <div class="alert alert-warning">
                                    <strong>{{ $unfinishedItems->count() }} unfinished item(s):</strong> Choose where each should go.
                                </div>
                                @foreach($unfinishedItems as $item)
                                    <div class="form-group">
                                        <label class="form-label text-sm">{{ $item->key }} — {{ $item->title }}</label>
                                        <select class="form-control" name="destinations[{{ $item->id }}]">
                                            <option value="backlog">Top of Backlog</option>
                                            @foreach($otherPlannedSprints as $planned)
                                                <option value="{{ $planned->id }}">Next sprint: {{ $planned->name }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                @endforeach
                            @else
                                <div class="alert alert-success">All sprint items are Done!</div>
                            @endif

                            <button type="submit" class="btn btn-primary" style="width:100%;">Complete sprint &amp; lock</button>
                        </form>
                    @endcan
                </div>
            @endif
        </div>
    </div>
@endsection
