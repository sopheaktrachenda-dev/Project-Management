@extends('layouts.app')

@section('title', "{$project->key} — Report Bug")

@section('project_header')
    @include('partials.project-header', ['project' => $project])
@endsection

@section('content')
    <div class="page-header">
        <div>
            <h1 class="page-title">Report a Bug</h1>
            <p class="page-subtitle">Review who will be notified and how TrackFlow routes this bug before saving.</p>
        </div>
        <a href="{{ route('projects.bugs.index', $project) }}" class="btn btn-secondary">← Back to bugs</a>
    </div>

    <form method="POST"
          action="{{ route('projects.bugs.store', $project) }}"
          class="card"
          data-bug-preview-form
          data-pm-po='@json($pmAndPo)'
          data-active-sprint="{{ $activeSprint?->name ?? '' }}">
        @csrf

        <div class="grid grid-3">
            <div class="form-group" style="grid-column: span 2;">
                <label class="form-label" for="title">Bug title *</label>
                <input class="form-control" id="title" name="title" value="{{ old('title') }}" required placeholder="Checkout crashes when promo code is expired">
            </div>
            <div class="form-group">
                <label class="form-label" for="severity">Severity *</label>
                <select class="form-control" id="severity" name="severity" required>
                    @foreach($severities as $severity)
                        <option value="{{ $severity->value }}" @selected(old('severity', 's1') === $severity->value)>
                            {{ $severity->label() }}
                        </option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="grid grid-2">
            <div class="form-group">
                <label class="form-label" for="environment">Where found *</label>
                <select class="form-control" id="environment" name="environment" required>
                    @foreach($environments as $env)
                        <option value="{{ $env->value }}" @selected(old('environment', 'staging') === $env->value)>
                            {{ $env->label() }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="form-group">
                <label class="form-label" for="related_item_id">Related item</label>
                <select class="form-control" id="related_item_id" name="related_item_id">
                    <option value="">None</option>
                    @foreach($items as $item)
                        <option value="{{ $item->id }}"
                                data-assignee-id="{{ $item->assignee_id ?? '' }}"
                                data-assignee-name="{{ $item->assignee?->name ?? '' }}"
                                @selected(old('related_item_id') == $item->id)>
                            {{ $item->key }} — {{ $item->title }}
                            @if($item->assignee) (Dev: {{ $item->assignee->name }}) @endif
                        </option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="alert alert-info">
            <div class="font-semibold mb-2" data-routing-preview>Routing preview…</div>
            <div class="text-sm mb-2"><strong>Who will be notified before saving:</strong></div>
            <div class="flex gap-2 flex-wrap" data-notify-preview></div>
        </div>

        <div class="form-group">
            <label class="form-label" for="steps">Steps to reproduce *</label>
            <textarea class="form-control" id="steps" name="steps" required placeholder="1. Go to…&#10;2. Click…">{{ old('steps') }}</textarea>
        </div>

        <div class="grid grid-2">
            <div class="form-group">
                <label class="form-label" for="expected_result">Expected result *</label>
                <textarea class="form-control" id="expected_result" name="expected_result" required>{{ old('expected_result') }}</textarea>
            </div>
            <div class="form-group">
                <label class="form-label" for="actual_result">Actual result *</label>
                <textarea class="form-control" id="actual_result" name="actual_result" required>{{ old('actual_result') }}</textarea>
            </div>
        </div>

        <div class="flex gap-2 mt-3">
            <button type="submit" class="btn btn-primary">Submit bug report</button>
            <a href="{{ route('projects.bugs.index', $project) }}" class="btn btn-secondary">Cancel</a>
        </div>
    </form>
@endsection
