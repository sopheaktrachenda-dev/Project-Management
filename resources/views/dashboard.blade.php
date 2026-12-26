@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
    <div class="page-header">
        <div>
            <h1 class="page-title">Welcome back, {{ auth()->user()->name }}</h1>
            <p class="page-subtitle">Signed in as <strong>{{ auth()->user()->role->label() }}</strong>. Overview of your visible projects and alerts.</p>
        </div>
        @can('create', \App\Models\Project::class)
            <a href="{{ route('projects.create') }}" class="btn btn-primary">+ New project</a>
        @endcan
    </div>

    <div class="grid grid-4 mb-4">
        <div class="card card-compact">
            <div class="stat-label">Visible Projects</div>
            <div class="stat-value">{{ $projects->count() }}</div>
            <div class="text-soft text-sm">{{ $projects->where('status.value', 'active')->count() }} active</div>
        </div>
        <div class="card card-compact">
            <div class="stat-label">Total Work Items</div>
            <div class="stat-value">{{ $projects->sum('work_items_count') }}</div>
            <div class="text-soft text-sm">Across visible projects</div>
        </div>
        <div class="card card-compact">
            <div class="stat-label">Attention Warnings</div>
            <div class="stat-value {{ $totalWarnings > 0 ? 'text-danger' : 'text-success' }}">{{ $totalWarnings }}</div>
            <div class="text-soft text-sm">Blocked, WIP, or open S1</div>
        </div>
        <div class="card card-compact">
            <div class="stat-label">Unread Alerts</div>
            <div class="stat-value">{{ $unreadNotifications->count() }}</div>
            <div class="text-soft text-sm"><a href="{{ route('notifications.index') }}">View inbox</a></div>
        </div>
    </div>

    <div class="grid grid-3">
        <div style="grid-column: span 2;">
            <div class="card">
                <div class="flex items-center justify-between mb-3">
                    <h2 class="card-title mb-0">Your Projects</h2>
                    <a href="{{ route('projects.index') }}" class="text-sm font-semibold">View all →</a>
                </div>
                @if($projects->isEmpty())
                    <div class="empty-state">No projects assigned to you yet.</div>
                @else
                    <div class="table-wrap">
                        <table>
                            <thead>
                                <tr>
                                    <th>Project</th>
                                    <th>Profile</th>
                                    <th>Status</th>
                                    <th>Items</th>
                                    <th>Warnings</th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($projects as $project)
                                    <tr>
                                        <td>
                                            <div class="flex items-center gap-2">
                                                <span class="badge badge-dark font-mono">{{ $project->key }}</span>
                                                <a href="{{ route('projects.show', $project) }}" class="font-semibold">{{ $project->name }}</a>
                                            </div>
                                            @if($project->activeSprint)
                                                <div class="text-soft text-sm">Active: {{ $project->activeSprint->name }}</div>
                                            @endif
                                        </td>
                                        <td><span class="badge badge-primary">{{ $project->profile->label() }}</span></td>
                                        <td>
                                            <span class="badge {{ $project->isActive() ? 'badge-success' : 'badge-warning' }}">
                                                {{ $project->status->label() }}
                                            </span>
                                        </td>
                                        <td>{{ $project->work_items_count }}</td>
                                        <td>
                                            @php($count = $attentionSummary[$project->id] ?? 0)
                                            @if($count > 0)
                                                <a href="{{ route('projects.attention.index', $project) }}" class="badge badge-danger">{{ $count }} alert{{ $count === 1 ? '' : 's' }}</a>
                                            @else
                                                <span class="badge badge-success">Clear</span>
                                            @endif
                                        </td>
                                        <td style="text-align:right;">
                                            <a href="{{ route('projects.board.index', $project) }}" class="btn btn-secondary btn-sm">Board</a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>

        <div class="card">
            <div class="flex items-center justify-between mb-3">
                <h2 class="card-title mb-0">Recent Notifications</h2>
                <a href="{{ route('notifications.index') }}" class="text-sm font-semibold">All →</a>
            </div>
            @if($unreadNotifications->isEmpty())
                <div class="empty-state" style="padding:24px 10px;">You're all caught up!</div>
            @else
                <div class="flex" style="flex-direction:column;gap:10px;">
                    @foreach($unreadNotifications as $notification)
                        <div style="padding:10px;border:1px solid var(--border);border-radius:var(--radius-sm);background:var(--bg);">
                            <div class="flex items-center justify-between gap-2 mb-2">
                                <span class="badge badge-{{ $notification->data['severity'] ?? 's3' }}">{{ $notification->data['severity_code'] ?? 'ALERT' }}</span>
                                <span class="text-soft" style="font-size:11px;">{{ $notification->created_at->diffForHumans() }}</span>
                            </div>
                            <div class="text-sm font-semibold">{{ $notification->data['message'] ?? 'Notification' }}</div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
@endsection
