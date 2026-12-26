@extends('layouts.app')

@section('title', "{$project->key} — Bug Reports")

@section('project_header')
    @include('partials.project-header', ['project' => $project])
@endsection

@section('content')
    <div class="page-header">
        <div>
            <h1 class="page-title">Bug Reports</h1>
            <p class="page-subtitle">S1 routes to active sprint &amp; notifies PM/PO/Dev · S2 flags plan within 1 working day · S3/S4 go to top of backlog as Needs triage.</p>
        </div>
        <a href="{{ route('projects.bugs.create', $project) }}" class="btn btn-primary">+ Report a bug</a>
    </div>

    <div class="card" style="padding:0;">
        @if($bugs->isEmpty())
            <div class="empty-state">No bugs reported yet.</div>
        @else
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Bug Item</th>
                            <th>Severity</th>
                            <th>Title</th>
                            <th>Found in</th>
                            <th>Related</th>
                            <th>Routing</th>
                            <th>Reporter</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($bugs as $bug)
                            <tr>
                                <td class="font-mono font-semibold text-sm">
                                    @if($bug->workItem)
                                        <a href="{{ route('projects.items.edit', [$project, $bug->workItem]) }}">{{ $bug->workItem->key }}</a>
                                    @else
                                        —
                                    @endif
                                </td>
                                <td><span class="badge badge-{{ $bug->severity->value }}">{{ $bug->severity->code() }}</span></td>
                                <td>
                                    <div class="font-semibold">{{ $bug->title }}</div>
                                    <div class="text-soft text-sm">{{ $bug->created_at->format('Y-m-d H:i') }}</div>
                                </td>
                                <td>{{ $bug->environment->label() }}</td>
                                <td class="font-mono text-sm">{{ $bug->relatedItem?->key ?? '—' }}</td>
                                <td>
                                    @if($bug->severity->value === 's2')
                                        <span class="badge badge-warning">{{ $bug->routing_flag }}</span>
                                    @elseif(in_array($bug->severity->value, ['s3', 's4'], true))
                                        <span class="badge">{{ $bug->routing_flag }}</span>
                                    @else
                                        <span class="badge badge-danger">{{ $bug->routing_flag }}</span>
                                    @endif
                                </td>
                                <td class="text-sm">{{ $bug->reporter?->name ?? 'Unknown' }}</td>
                                <td>
                                    @if($bug->workItem)
                                        <span class="badge badge-primary">{{ $bug->workItem->status->label() }}</span>
                                    @else
                                        —
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
@endsection
