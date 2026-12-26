@extends('layouts.app')

@section('title', "Settings — {$project->key}")

@section('project_header')
    @include('partials.project-header', ['project' => $project])
@endsection

@section('content')
    <div class="page-header">
        <div>
            <h1 class="page-title">Project settings</h1>
            <p class="page-subtitle">Update metadata, governance profile, and team members for {{ $project->key }}.</p>
        </div>
    </div>

    <form method="POST" action="{{ route('projects.update', $project) }}" class="card" data-profile-suggester>
        @csrf
        @method('PUT')

        <div class="grid grid-2">
            <div class="form-group">
                <label class="form-label">Project key</label>
                <input class="form-control font-mono" value="{{ $project->key }}" disabled>
            </div>
            <div class="form-group">
                <label class="form-label" for="name">Project name *</label>
                <input class="form-control" id="name" name="name" value="{{ old('name', $project->name) }}" required>
            </div>
        </div>

        <div class="form-group">
            <label class="form-label" for="objective">Objective</label>
            <textarea class="form-control" id="objective" name="objective">{{ old('objective', $project->objective) }}</textarea>
        </div>

        <div class="grid grid-3">
            <div class="form-group">
                <label class="form-label" for="team_size">Team size *</label>
                <input class="form-control" id="team_size" name="team_size" type="number" min="1" max="200" value="{{ old('team_size', $project->team_size) }}" required>
            </div>
            <div class="form-group">
                <label class="form-label" for="duration_weeks">Duration (weeks) *</label>
                <input class="form-control" id="duration_weeks" name="duration_weeks" type="number" min="1" max="260" value="{{ old('duration_weeks', $project->duration_weeks) }}" required>
            </div>
            <div class="form-group">
                <label class="form-label" for="criticality">Criticality *</label>
                <select class="form-control" id="criticality" name="criticality" required>
                    @foreach($criticalities as $criticality)
                        <option value="{{ $criticality->value }}" @selected(old('criticality', $project->criticality->value) === $criticality->value)>
                            {{ $criticality->label() }}
                        </option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="flex gap-4 flex-wrap mb-4">
            <label class="checkbox-row">
                <input type="checkbox" name="has_external_customer" value="1" @checked(old('has_external_customer', $project->has_external_customer))>
                <span>External customer? (Yes)</span>
            </label>
            <label class="checkbox-row">
                <input type="checkbox" name="has_contract" value="1" @checked(old('has_contract', $project->has_contract))>
                <span>Formal contract? (Yes)</span>
            </label>
        </div>

        <div class="alert alert-info">
            <div class="flex items-center justify-between gap-2 flex-wrap">
                <div>
                    <strong>Suggested profile:</strong>
                    <span class="badge badge-primary" data-suggested-badge>{{ $project->suggested_profile->label() }}</span>
                    <div class="text-sm mt-2" data-suggested-text>Calculating…</div>
                </div>
                <button type="button" class="btn btn-secondary btn-sm" data-accept-suggestion>Accept suggestion</button>
            </div>
        </div>

        <div class="form-group" style="max-width:340px;">
            <label class="form-label" for="profile">Active profile *</label>
            <select class="form-control" id="profile" name="profile" required>
                @foreach($profiles as $profile)
                    <option value="{{ $profile->value }}" @selected(old('profile', $project->profile->value) === $profile->value)>
                        {{ $profile->label() }} — {{ $profile->description() }}
                    </option>
                @endforeach
            </select>
        </div>

        @php($currentMemberIds = $project->members->pluck('id')->all())
        <div class="form-group">
            <label class="form-label">Project members</label>
            <div class="checkbox-grid">
                @foreach($users as $user)
                    <label class="checkbox-card">
                        <input type="checkbox" name="member_ids[]" value="{{ $user->id }}" @checked(in_array($user->id, old('member_ids', $currentMemberIds)))>
                        <span>
                            <div class="font-semibold text-sm">{{ $user->name }}</div>
                            <div class="text-soft" style="font-size:11px;">{{ $user->role->label() }}</div>
                        </span>
                    </label>
                @endforeach
            </div>
        </div>

        <div class="flex gap-2 mt-4">
            <button type="submit" class="btn btn-primary">Save changes</button>
            <a href="{{ route('projects.show', $project) }}" class="btn btn-secondary">Cancel</a>
        </div>
    </form>
@endsection
