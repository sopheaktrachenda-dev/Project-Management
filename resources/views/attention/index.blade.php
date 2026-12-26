@extends('layouts.app')

@section('title', "{$project->key} — Attention Feed")

@section('project_header')
    @include('partials.project-header', ['project' => $project, 'warningCount' => $feed['total_count']])
@endsection

@section('content')
    <div class="page-header">
        <div>
            <h1 class="page-title">Attention Feed</h1>
            <p class="page-subtitle">Live risk signals: items blocked more than 3 working days (Mon–Fri), WIP limits exceeded, and open S1 bugs.</p>
        </div>
        <span class="badge {{ $feed['total_count'] > 0 ? 'badge-danger' : 'badge-success' }}" style="font-size:13px;padding:6px 12px;">
            {{ $feed['total_count'] }} active warning{{ $feed['total_count'] === 1 ? '' : 's' }}
        </span>
    </div>

    @if($feed['total_count'] === 0)
        <div class="card alert alert-success">
            All clear! No open S1 bugs, no WIP limit breaches, and no items blocked over 3 working days.
        </div>
    @else
        <div class="grid">
            <div class="card">
                <h2 class="card-title">Open S1 Bugs ({{ $feed['open_s1_bugs']->count() }})</h2>
                @if($feed['open_s1_bugs']->isEmpty())
                    <div class="text-soft text-sm">No open S1 bugs.</div>
                @else
                    <div class="flex" style="flex-direction:column;gap:10px;">
                        @foreach($feed['open_s1_bugs'] as $bug)
                            <div class="alert alert-danger mb-0 flex items-center justify-between gap-2 flex-wrap">
                                <div>
                                    <span class="badge badge-s1">S1</span>
                                    <strong>{{ $bug->workItem?->key ?? 'BUG' }}:</strong> {{ $bug->title }}
                                    <div class="text-sm mt-2">
                                        Environment: {{ $bug->environment->label() }}
                                        @if($bug->workItem?->assignee)
                                            · Assigned to {{ $bug->workItem->assignee->name }}
                                        @endif
                                    </div>
                                </div>
                                @if($bug->workItem)
                                    <a href="{{ route('projects.items.edit', [$project, $bug->workItem]) }}" class="btn btn-secondary btn-sm">Open item</a>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

            <div class="card">
                <h2 class="card-title">WIP Limit Exceeded ({{ $feed['wip_exceeded']->count() }})</h2>
                @if($feed['wip_exceeded']->isEmpty())
                    <div class="text-soft text-sm">All columns are within their WIP limits.</div>
                @else
                    <div class="flex" style="flex-direction:column;gap:10px;">
                        @foreach($feed['wip_exceeded'] as $wip)
                            <div class="alert alert-warning mb-0 flex items-center justify-between gap-2 flex-wrap">
                                <div>
                                    <strong>{{ $wip['status']->label() }}</strong> column has
                                    <strong>{{ $wip['count'] }}</strong> items (limit is <strong>{{ $wip['limit'] }}</strong>).
                                </div>
                                <a href="{{ route('projects.board.index', $project) }}" class="btn btn-secondary btn-sm">Open board</a>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

            <div class="card">
                <h2 class="card-title">Blocked &gt; 3 Working Days ({{ $feed['blocked_items']->count() }})</h2>
                @if($feed['blocked_items']->isEmpty())
                    <div class="text-soft text-sm">No items blocked for more than 3 working days.</div>
                @else
                    <div class="flex" style="flex-direction:column;gap:10px;">
                        @foreach($feed['blocked_items'] as $entry)
                            @php($item = $entry['item'])
                            <div class="alert alert-danger mb-0 flex items-center justify-between gap-2 flex-wrap">
                                <div>
                                    <span class="badge badge-danger">{{ $entry['days_blocked'] }} wd blocked</span>
                                    <strong class="font-mono">{{ $item->key }}</strong> {{ $item->title }}
                                    <div class="text-sm mt-2">
                                        Reason: {{ $item->blocked_reason }} · Owner: {{ $item->blockedOwner?->name ?? 'Unassigned' }}
                                    </div>
                                </div>
                                <a href="{{ route('projects.items.edit', [$project, $item]) }}" class="btn btn-secondary btn-sm">Inspect</a>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    @endif
@endsection
