@extends('layouts.app')

@section('title', "{$project->key} — Board")

@section('project_header')
    @include('partials.project-header', ['project' => $project])
@endsection

@section('content')
    <div class="page-header">
        <div>
            <h1 class="page-title">Board</h1>
            <p class="page-subtitle">
                @if($activeSprint)
                    Showing active sprint: <strong>{{ $activeSprint->name }}</strong>
                    ({{ $activeSprint->start_date->format('M j') }} – {{ $activeSprint->end_date->format('M j') }}).
                @elseif($project->supportsSprints())
                    No active sprint yet — showing all project items. Start a sprint to focus this board.
                @else
                    Lite project board — showing all project items.
                @endif
                Drag cards to change status; age shows working days (Mon–Fri) in current status.
            </p>
        </div>

        @can('manageWipLimits', $project)
            <details>
                <summary class="btn btn-secondary btn-sm">Configure WIP limits</summary>
                <form method="POST" action="{{ route('projects.board.wip-limits', $project) }}" class="card mt-2" style="min-width:340px;">
                    @csrf
                    @method('PATCH')
                    <div class="grid grid-2">
                        @foreach($statuses as $status)
                            @php($column = $columns[$status->value])
                            <div class="form-group mb-2">
                                <label class="form-label text-sm">{{ $status->label() }}</label>
                                <input class="form-control" type="number" min="1" max="100" name="wip_limits[{{ $status->value }}]" value="{{ $column->wip_limit }}" placeholder="No limit">
                            </div>
                        @endforeach
                    </div>
                    <button type="submit" class="btn btn-primary btn-sm">Save limits</button>
                </form>
            </details>
        @endcan
    </div>

    <div class="board-grid" data-kanban-board>
        @foreach($statuses as $status)
            @php($column = $columns[$status->value])
            @php($colItems = $itemsByStatus[$status->value] ?? collect())
            @php($overWip = $column->isOverWip($colItems->count()))
            <section class="board-column {{ $overWip ? 'wip-exceeded' : '' }}"
                     data-status="{{ $status->value }}"
                     data-wip-limit="{{ $column->wip_limit ?? '' }}">
                <div class="board-col-header">
                    <span class="board-col-title">{{ $status->label() }}</span>
                    <div class="flex items-center gap-2">
                        <span class="badge badge-danger" data-wip-badge style="display: {{ $overWip ? 'inline-flex' : 'none' }};">WIP!</span>
                        <span class="badge" data-col-count>
                            {{ $column->wip_limit !== null ? $colItems->count().' / '.$column->wip_limit : $colItems->count() }}
                        </span>
                    </div>
                </div>

                <div class="board-col-body">
                    @foreach($colItems as $item)
                        @php($age = $item->ageInWorkingDays())
                        @php($blockedDays = $item->blockedWorkingDays())
                        <article class="board-card {{ $item->is_blocked ? 'is-blocked' : '' }}"
                                 draggable="true"
                                 data-item-id="{{ $item->id }}"
                                 data-status="{{ $status->value }}"
                                 data-move-url="{{ route('projects.items.move', [$project, $item]) }}">
                            <div class="board-card-meta">
                                <span class="font-mono font-semibold text-sm">{{ $item->key }}</span>
                                <div class="flex gap-2">
                                    <span class="badge badge-type-{{ $item->type->value }}">{{ $item->type->label() }}</span>
                                    @if($item->story_points !== null)
                                        <span class="badge">{{ $item->story_points }}p</span>
                                    @endif
                                </div>
                            </div>

                            <a href="{{ route('projects.items.edit', [$project, $item]) }}" class="board-card-title">{{ $item->title }}</a>

                            <div class="flex gap-2 flex-wrap mb-2">
                                @if($item->epic)
                                    <span class="badge badge-type-epic">{{ $item->epic->key }}</span>
                                @endif
                                @if($item->needs_triage)
                                    <span class="badge badge-warning">Needs triage</span>
                                @endif
                                <span class="badge badge-danger" data-reopen-badge style="display: {{ $item->reopened_count > 0 ? 'inline-flex' : 'none' }};">
                                    Reopened ×{{ $item->reopened_count }}
                                </span>
                            </div>

                            @if($item->is_blocked)
                                <div class="block-banner">
                                    <strong>Blocked ({{ $blockedDays }} wd):</strong> {{ $item->blocked_reason }}
                                    <div>Owner: {{ $item->blockedOwner?->name ?? 'Unassigned' }}</div>
                                </div>
                            @endif

                            <div class="board-card-footer mt-2">
                                <span class="flex items-center gap-2">
                                    @if($item->assignee)
                                        <span class="avatar avatar-sm" title="{{ $item->assignee->name }}">{{ $item->assignee->initials() }}</span>
                                        <span>{{ $item->assignee->name }}</span>
                                    @else
                                        <span class="text-soft">Unassigned</span>
                                    @endif
                                </span>
                                <span data-card-age title="Working days (Mon–Fri) in current status">{{ $age }} wd</span>
                            </div>

                            <div class="mt-2 pt-2" style="border-top:1px solid var(--border);padding-top:8px;">
                                @if($item->is_blocked)
                                    <form method="POST" action="{{ route('projects.items.unblock', [$project, $item]) }}">
                                        @csrf
                                        <button type="submit" class="btn btn-secondary btn-sm" style="width:100%;">Unblock</button>
                                    </form>
                                @else
                                    <details>
                                        <summary class="text-sm text-soft" style="font-weight:600;">Flag as blocked…</summary>
                                        <form method="POST" action="{{ route('projects.items.block', [$project, $item]) }}" class="mt-2">
                                            @csrf
                                            <div class="form-group mb-2">
                                                <input class="form-control" name="blocked_reason" placeholder="Reason…" required style="font-size:12px;padding:6px 8px;">
                                            </div>
                                            <div class="form-group mb-2">
                                                <select class="form-control" name="blocked_owner_id" required style="font-size:12px;padding:6px 8px;">
                                                    <option value="">Owner…</option>
                                                    @foreach($members as $member)
                                                        <option value="{{ $member->id }}">{{ $member->name }}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                            <button type="submit" class="btn btn-danger btn-sm" style="width:100%;">Block card</button>
                                        </form>
                                    </details>
                                @endif
                            </div>
                        </article>
                    @endforeach
                </div>
            </section>
        @endforeach
    </div>
@endsection
