@extends('layouts.app')

@section('title', 'Create project')

@section('content')
    <div class="page-header">
        <div>
            <h1 class="page-title">Create project</h1>
            <p class="page-subtitle">New projects start as <strong>Draft</strong>. TrackFlow suggests a governance profile based on your inputs.</p>
        </div>
        <a href="{{ route('projects.index') }}" class="btn btn-secondary">← Back</a>
    </div>

    <form method="POST" action="{{ route('projects.store') }}" class="card" data-profile-suggester>
        @csrf

        <div class="grid grid-2">
            <div class="form-group">
                <label class="form-label" for="key">Project key *</label>
                <input class="form-control font-mono" id="key" name="key" value="{{ old('key') }}" placeholder="TMP" maxlength="10" required style="text-transform:uppercase;">
                <div class="form-hint">2–10 alphanumeric characters. Used for work item keys (e.g. TMP-1).</div>
            </div>

            <div class="form-group">
                <label class="form-label" for="name">Project name *</label>
                <input class="form-control" id="name" name="name" value="{{ old('name') }}" placeholder="Customer Portal Redesign" required>
            </div>
        </div>

        <div class="form-group">
            <label class="form-label" for="objective">Objective</label>
            <textarea class="form-control" id="objective" name="objective" placeholder="What outcome should this project deliver?">{{ old('objective') }}</textarea>
        </div>

        <div class="grid grid-3">
            <div class="form-group">
                <label class="form-label" for="team_size">Team size *</label>
                <input class="form-control" id="team_size" name="team_size" type="number" min="1" max="200" value="{{ old('team_size', 4) }}" required>
            </div>

            <div class="form-group">
                <label class="form-label" for="duration_weeks">Duration (weeks) *</label>
                <input class="form-control" id="duration_weeks" name="duration_weeks" type="number" min="1" max="260" value="{{ old('duration_weeks', 8) }}" required>
            </div>

            <div class="form-group">
                <label class="form-label" for="criticality">Criticality *</label>
                <select class="form-control" id="criticality" name="criticality" required>
                    @foreach($criticalities as $criticality)
                        <option value="{{ $criticality->value }}" @selected(old('criticality', 'medium') === $criticality->value)>
                            {{ $criticality->label() }}
                        </option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="flex gap-4 flex-wrap mb-4">
            <label class="checkbox-row">
                <input type="checkbox" name="has_external_customer" value="1" @checked(old('has_external_customer'))>
                <span>External customer? (Yes)</span>
            </label>
            <label class="checkbox-row">
                <input type="checkbox" name="has_contract" value="1" @checked(old('has_contract'))>
                <span>Formal contract? (Yes)</span>
            </label>
        </div>

        <div class="alert alert-info">
            <div class="flex items-center justify-between gap-2 flex-wrap">
                <div>
                    <strong>Suggested profile:</strong>
                    <span class="badge badge-primary" data-suggested-badge>Standard</span>
                    <div class="text-sm mt-2" data-suggested-text>Calculating based on inputs…</div>
                </div>
                <button type="button" class="btn btn-secondary btn-sm" data-accept-suggestion>Accept suggestion</button>
            </div>
        </div>

        <div class="form-group" style="max-width:340px;">
            <label class="form-label" for="profile">Chosen profile (accept or override)</label>
            <select class="form-control" id="profile" name="profile">
                <option value="">Use suggested profile automatically</option>
                @foreach($profiles as $profile)
                    <option value="{{ $profile->value }}" @selected(old('profile') === $profile->value)>
                        {{ $profile->label() }} — {{ $profile->description() }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="form-group">
            <label class="form-label">Project members (Developers &amp; QA only see projects they belong to)</label>
            <div class="checkbox-grid">
                @foreach($users as $user)
                    <label class="checkbox-card">
                        <input type="checkbox" name="member_ids[]" value="{{ $user->id }}" @checked(in_array($user->id, old('member_ids', [auth()->id()])))>
                        <span>
                            <div class="font-semibold text-sm">{{ $user->name }}</div>
                            <div class="text-soft" style="font-size:11px;">{{ $user->role->label() }}</div>
                        </span>
                    </label>
                @endforeach
            </div>
        </div>

        <div class="flex gap-2 mt-4">
            <button type="submit" class="btn btn-primary">Create project as Draft</button>
            <a href="{{ route('projects.index') }}" class="btn btn-secondary">Cancel</a>
        </div>
    </form>
@endsection
