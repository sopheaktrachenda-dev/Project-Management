@extends('layouts.app')

@section('title', "{$project->key} — Backlog")

@section('project_header')
    @include('partials.project-header', ['project' => $project])
@endsection

@section('content')
    <div class="page-header">
        <div>
            <h1 class="page-title">Backlog</h1>
            <p class="page-subtitle">Drag rows to reorder — priority order is saved automatically.</p>
        </div>
        <div class="flex gap-2 flex-wrap items-center">
            <form method="GET" action="{{ route('projects.backlog.index', $project) }}" class="flex gap-2 flex-wrap">
                <select name="type" class="form-control" style="width:auto;" onchange="this.form.submit()">
                    <option value="">All types</option>
                    @foreach($types as $type)
                        <option value="{{ $type->value }}" @selected($filterType === $type->value)>{{ $type->label() }}</option>
                    @endforeach
                </select>
                @if($project->supportsSprints())
                    <select name="sprint" class="form-control" style="width:auto;" onchange="this.form.submit()">
                        <option value="all" @selected($filterSprint === 'all')>All locations</option>
                        <option value="backlog" @selected($filterSprint === 'backlog')>Backlog only</option>
                        @foreach($sprints as $sprint)
                            <option value="{{ $sprint->id }}" @selected((string) $filterSprint === (string) $sprint->id)>{{ $sprint->name }}</option>
                        @endforeach
                    </select>
                @endif
            </form>
        </div>
    </div>

    <div class="card mb-4">
        <details>
            <summary class="font-semibold" style="color:var(--primary);">+ Add backlog item (Epic, Story, Task, or Bug)</summary>
            <form method="POST" action="{{ route('projects.backlog.store', $project) }}" class="mt-3">
                @csrf
                <div class="grid grid-4">
                    <div class="form-group">
                        <label class="form-label" for="type">Type *</label>
                        <select class="form-control" id="type" name="type" required>
                            @foreach($types as $type)
                                <option value="{{ $type->value }}" @selected(old('type', 'story') === $type->value)>{{ $type->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="priority">Priority *</label>
                        <select class="form-control" id="priority" name="priority" required>
                            @foreach($priorities as $priority)
                                <option value="{{ $priority->value }}" @selected(old('priority', 'medium') === $priority->value)>{{ $priority->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="story_points">Story points</label>
                        <input class="form-control" id="story_points" name="story_points" type="number" min="0" max="100" value="{{ old('story_points') }}">
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="assignee_id">Assignee</label>
                        <select class="form-control" id="assignee_id" name="assignee_id">
                            <option value="">Unassigned</option>
                            @foreach($members as $member)
                                <option value="{{ $member->id }}" @selected(old('assignee_id') == $member->id)>{{ $member->name }} ({{ $member->role->shortLabel() }})</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="grid grid-3">
                    <div class="form-group" style="grid-column: span 2;">
                        <label class="form-label" for="title">Title *</label>
                        <input class="form-control" id="title" name="title" value="{{ old('title') }}" required placeholder="As a user, I can…">
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="epic_id">Parent Epic</label>
                        <select class="form-control" id="epic_id" name="epic_id">
                            <option value="">None</option>
                            @foreach($epics as $epic)
                                <option value="{{ $epic->id }}" @selected(old('epic_id') == $epic->id)>{{ $epic->key }} — {{ $epic->title }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="grid grid-2">
                    <div class="form-group">
                        <label class="form-label" for="description">Description</label>
                        <textarea class="form-control" id="description" name="description">{{ old('description') }}</textarea>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="acceptance_criteria">Acceptance criteria</label>
                        <textarea class="form-control" id="acceptance_criteria" name="acceptance_criteria">{{ old('acceptance_criteria') }}</textarea>
                    </div>
                </div>

                <div class="flex gap-3 items-center flex-wrap">
                    @if($project->supportsSprints())
                        <div class="form-group mb-0" style="min-width:220px;">
                            <select class="form-control" name="sprint_id">
                                <option value="">Send to Backlog</option>
                                @foreach($sprints as $sprint)
                                    <option value="{{ $sprint->id }}">Sprint: {{ $sprint->name }} ({{ $sprint->status->label() }})</option>
                                @endforeach
                            </select>
                        </div>
                    @endif
                    <button type="submit" class="btn btn-primary">Add item</button>
                </div>
            </form>
        </details>
    </div>

    <div class="card" style="padding:0;">
        @if($items->isEmpty())
            <div class="empty-state">No work items match your filters yet.</div>
        @else
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th style="width:52px;">#</th>
                            <th>Key</th>
                            <th>Type</th>
                            <th>Title &amp; Epic</th>
                            <th>Priority</th>
                            <th>Pts</th>
                            <th>Assignee</th>
                            <th>Status</th>
                            <th>Location</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody data-backlog-reorder data-reorder-url="{{ route('projects.backlog.reorder', $project) }}">
                        @foreach($items as $index => $item)
                            <tr class="backlog-row" draggable="true" data-item-id="{{ $item->id }}">
                                <td>
                                    <span class="drag-handle" title="Drag to reorder">⋮⋮</span>
                                    <span class="backlog-order-num text-soft text-sm">#{{ $index + 1 }}</span>
                                </td>
                                <td class="font-mono font-semibold text-sm">{{ $item->key }}</td>
                                <td><span class="badge badge-type-{{ $item->type->value }}">{{ $item->type->label() }}</span></td>
                                <td>
                                    <a href="{{ route('projects.items.edit', [$project, $item]) }}" class="font-semibold" style="color:var(--text);">{{ $item->title }}</a>
                                    <div class="flex gap-2 flex-wrap mt-2" style="margin-top:3px;">
                                        @if($item->epic)
                                            <span class="badge badge-type-epic">{{ $item->epic->key }}</span>
                                        @endif
                                        @if($item->needs_triage)
                                            <span class="badge badge-warning">Needs triage</span>
                                        @endif
                                        @if($item->is_blocked)
                                            <span class="badge badge-danger">Blocked ({{ $item->blockedWorkingDays() }} wd)</span>
                                        @endif
                                    </div>
                                </td>
                                <td><span class="badge">{{ $item->priority->label() }}</span></td>
                                <td>{{ $item->story_points ?? '—' }}</td>
                                <td>
                                    @if($item->assignee)
                                        <span class="flex items-center gap-2">
                                            <span class="avatar avatar-sm">{{ $item->assignee->initials() }}</span>
                                            <span class="text-sm">{{ $item->assignee->name }}</span>
                                        </span>
                                    @else
                                        <span class="text-soft text-sm">Unassigned</span>
                                    @endif
                                </td>
                                <td><span class="badge badge-primary">{{ $item->status->label() }}</span></td>
                                <td class="text-sm text-muted">{{ $item->sprint?->name ?? 'Backlog' }}</td>
                                <td style="text-align:right;">
                                    <a href="{{ route('projects.items.edit', [$project, $item]) }}" class="btn btn-secondary btn-sm">Edit</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
@endsection
