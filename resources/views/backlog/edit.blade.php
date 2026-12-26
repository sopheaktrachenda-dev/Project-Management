@extends('layouts.app')

@section('title', "{$item->key} — Edit")

@section('project_header')
    @include('partials.project-header', ['project' => $project])
@endsection

@section('content')
    <div class="page-header">
        <div>
            <div class="flex items-center gap-2">
                <span class="badge badge-dark font-mono">{{ $item->key }}</span>
                <span class="badge badge-type-{{ $item->type->value }}">{{ $item->type->label() }}</span>
                @if($item->needs_triage)
                    <span class="badge badge-warning">Needs triage</span>
                @endif
                @if($item->reopened_count > 0)
                    <span class="badge badge-danger">Reopened ×{{ $item->reopened_count }}</span>
                @endif
            </div>
            <h1 class="page-title mt-2">{{ $item->title }}</h1>
        </div>
        <div class="flex gap-2">
            <a href="{{ route('projects.backlog.index', $project) }}" class="btn btn-secondary">← Backlog</a>
            <a href="{{ route('projects.board.index', $project) }}" class="btn btn-secondary">Board</a>
        </div>
    </div>

    <div class="grid grid-3">
        <div style="grid-column: span 2;">
            <form method="POST" action="{{ route('projects.items.update', [$project, $item]) }}" class="card">
                @csrf
                @method('PUT')

                <div class="grid grid-3">
                    <div class="form-group">
                        <label class="form-label">Type</label>
                        <select class="form-control" name="type">
                            @foreach($types as $type)
                                <option value="{{ $type->value }}" @selected(old('type', $item->type->value) === $type->value)>{{ $type->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Status</label>
                        <select class="form-control" name="status">
                            @foreach($statuses as $status)
                                <option value="{{ $status->value }}" @selected(old('status', $item->status->value) === $status->value)>{{ $status->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Priority</label>
                        <select class="form-control" name="priority">
                            @foreach($priorities as $priority)
                                <option value="{{ $priority->value }}" @selected(old('priority', $item->priority->value) === $priority->value)>{{ $priority->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Title *</label>
                    <input class="form-control" name="title" value="{{ old('title', $item->title) }}" required>
                </div>

                <div class="grid grid-3">
                    <div class="form-group">
                        <label class="form-label">Story points</label>
                        <input class="form-control" name="story_points" type="number" min="0" max="100" value="{{ old('story_points', $item->story_points) }}">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Assignee</label>
                        <select class="form-control" name="assignee_id">
                            <option value="">Unassigned</option>
                            @foreach($members as $member)
                                <option value="{{ $member->id }}" @selected(old('assignee_id', $item->assignee_id) == $member->id)>{{ $member->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Parent Epic</label>
                        <select class="form-control" name="epic_id">
                            <option value="">None</option>
                            @foreach($epics as $epic)
                                <option value="{{ $epic->id }}" @selected(old('epic_id', $item->epic_id) == $epic->id)>{{ $epic->key }} — {{ $epic->title }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                @if($project->supportsSprints())
                    <div class="form-group" style="max-width:300px;">
                        <label class="form-label">Sprint</label>
                        <select class="form-control" name="sprint_id">
                            <option value="">Backlog</option>
                            @foreach($sprints as $sprint)
                                <option value="{{ $sprint->id }}" @selected(old('sprint_id', $item->sprint_id) == $sprint->id)>{{ $sprint->name }} ({{ $sprint->status->label() }})</option>
                            @endforeach
                        </select>
                    </div>
                @endif

                <div class="form-group">
                    <label class="form-label">Description</label>
                    <textarea class="form-control" name="description" style="min-height:110px;">{{ old('description', $item->description) }}</textarea>
                </div>

                <div class="form-group">
                    <label class="form-label">Acceptance criteria</label>
                    <textarea class="form-control" name="acceptance_criteria">{{ old('acceptance_criteria', $item->acceptance_criteria) }}</textarea>
                </div>

                <div class="form-group">
                    <input type="hidden" name="needs_triage" value="0">
                    <label class="checkbox-row">
                        <input type="checkbox" name="needs_triage" value="1" @checked(old('needs_triage', $item->needs_triage))>
                        <span>Needs triage</span>
                    </label>
                </div>

                <div class="flex items-center justify-between gap-2 mt-4">
                    <button type="submit" class="btn btn-primary">Save item</button>
                </div>
            </form>

            @can('delete', $item)
                <form method="POST" action="{{ route('projects.items.destroy', [$project, $item]) }}" class="mt-3" onsubmit="return confirm('Delete {{ $item->key }}?');">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-danger btn-sm">Delete item</button>
                </form>
            @endcan
        </div>

        <div class="grid" style="align-content:start;">
            <div class="card">
                <h2 class="card-title">Tracking Metrics</h2>
                <table class="text-sm">
                    <tr>
                        <td class="text-soft">Age in current status</td>
                        <td class="font-semibold">{{ $item->ageInWorkingDays() }} working day(s)</td>
                    </tr>
                    <tr>
                        <td class="text-soft">Started at</td>
                        <td>{{ $item->started_at?->format('Y-m-d H:i') ?? 'Not started' }}</td>
                    </tr>
                    <tr>
                        <td class="text-soft">Done at</td>
                        <td>{{ $item->done_at?->format('Y-m-d H:i') ?? 'Not done' }}</td>
                    </tr>
                    <tr>
                        <td class="text-soft">Reopened count</td>
                        <td>{{ $item->reopened_count }}</td>
                    </tr>
                    <tr>
                        <td class="text-soft">Blocked</td>
                        <td>
                            @if($item->is_blocked)
                                <span class="badge badge-danger">{{ $item->blockedWorkingDays() }} wd</span>
                                <div class="text-sm mt-2">{{ $item->blocked_reason }}</div>
                                <div class="text-soft text-sm">Owner: {{ $item->blockedOwner?->name ?? 'Unassigned' }}</div>
                            @else
                                No
                            @endif
                        </td>
                    </tr>
                </table>
            </div>

            <div class="card">
                <h2 class="card-title">Status History</h2>
                @if($item->statusHistories->isEmpty())
                    <div class="text-soft text-sm">No board transitions recorded yet.</div>
                @else
                    <div class="flex" style="flex-direction:column;gap:8px;">
                        @foreach($item->statusHistories as $history)
                            <div style="padding:8px 10px;border:1px solid var(--border);border-radius:var(--radius-sm);font-size:12px;">
                                <div class="font-semibold">
                                    {{ $history->from_status?->label() ?? 'Created' }} → {{ $history->to_status->label() }}
                                </div>
                                <div class="text-soft">
                                    {{ $history->actor?->name ?? 'System' }} · {{ $history->moved_at->format('Y-m-d H:i') }}
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    </div>
@endsection
