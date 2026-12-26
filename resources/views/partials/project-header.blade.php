@php($warningBadge = $warningCount ?? app(\App\Services\AttentionFeedService::class)->forProject($project)['total_count'])
<div class="project-header">
    <div class="project-header-inner">
        <div class="project-title-row">
            <div>
                <div class="flex items-center gap-2 flex-wrap">
                    <span class="badge badge-dark font-mono">{{ $project->key }}</span>
                    <h1 class="page-title" style="font-size:20px;">{{ $project->name }}</h1>
                    <span class="badge {{ $project->status->value === 'active' ? 'badge-success' : 'badge-warning' }}">
                        {{ $project->status->label() }}
                    </span>
                    <span class="badge badge-primary">{{ $project->profile->label() }}</span>
                </div>
                @if($project->objective)
                    <p class="page-subtitle">{{ $project->objective }}</p>
                @endif
            </div>

            <div class="flex items-center gap-2 flex-wrap">
                @can('activate', $project)
                    @if($project->isDraft())
                        <form method="POST" action="{{ route('projects.activate', $project) }}">
                            @csrf
                            <button type="submit" class="btn btn-success btn-sm">Activate project</button>
                        </form>
                    @endif
                @endcan
                @can('update', $project)
                    <a href="{{ route('projects.edit', $project) }}" class="btn btn-secondary btn-sm">Settings</a>
                @endcan
                <a href="{{ route('projects.bugs.create', $project) }}" class="btn btn-primary btn-sm">+ Report bug</a>
            </div>
        </div>

        <nav class="project-tabs">
            <a href="{{ route('projects.show', $project) }}" class="project-tab {{ request()->routeIs('projects.show') ? 'active' : '' }}">Overview</a>
            <a href="{{ route('projects.backlog.index', $project) }}" class="project-tab {{ request()->routeIs('projects.backlog.*') || request()->routeIs('projects.items.edit') ? 'active' : '' }}">Backlog</a>
            <a href="{{ route('projects.board.index', $project) }}" class="project-tab {{ request()->routeIs('projects.board.*') ? 'active' : '' }}">Board</a>
            @if($project->supportsSprints())
                <a href="{{ route('projects.sprints.index', $project) }}" class="project-tab {{ request()->routeIs('projects.sprints.*') ? 'active' : '' }}">Sprints</a>
            @endif
            <a href="{{ route('projects.bugs.index', $project) }}" class="project-tab {{ request()->routeIs('projects.bugs.*') ? 'active' : '' }}">Bug Reports</a>
            <a href="{{ route('projects.attention.index', $project) }}" class="project-tab {{ request()->routeIs('projects.attention.*') ? 'active' : '' }}">
                Attention Feed
                @if($warningBadge > 0)
                    <span class="badge badge-danger">{{ $warningBadge }}</span>
                @endif
            </a>
        </nav>
    </div>
</div>
