@extends('layouts.app')

@section('title', 'Declare competition winners | SUKI')

@section('content')
<section class="page-hero">
    <div class="container">
        <p class="eyebrow">Organizer workspace</p>
        <h1>Declare winners</h1>
        <p>{{ $competition->title }}</p>
    </div>
</section>

<section class="section-pad-sm">
    <div class="container narrow-container">
        @if (session('status'))
            <div class="notice-success" role="status">{{ session('status') }}</div>
        @endif

        @if ($errors->any())
            <div class="notice-error" role="alert">{{ $errors->first() }}</div>
        @endif

        @forelse ($participants as $registration)
            <form method="POST" action="{{ route('organizer.competitions.winners.store', $competition) }}" class="dashboard-panel auth-form mb-4">
                @csrf
                <h2>{{ $registration->user->name }}</h2>
                <p>{{ $registration->user->email }} · {{ $registration->user->university ?: 'University not provided' }}</p>
                <input type="hidden" name="user_id" value="{{ $registration->user_id }}">
                <x-form.grid>
                    <x-form.field name="rank" label="Rank" required><input id="rank-{{ $registration->user_id }}" name="rank" type="number" min="1" max="999" value="{{ old('rank', 1) }}" required></x-form.field>
                    <x-form.field name="team_name" label="Team name (optional)"><input id="team-{{ $registration->user_id }}" name="team_name" value="{{ old('team_name') }}"></x-form.field>
                    <x-form.field name="members" label="Team members, separated by commas"><input id="members-{{ $registration->user_id }}" name="members" value="{{ old('members') }}"></x-form.field>
                    <x-form.field name="award" label="Award"><input id="award-{{ $registration->user_id }}" name="award" value="{{ old('award') }}"></x-form.field>
                </x-form.grid>
                <button class="btn-suki mt-3" type="submit">Declare winner</button>
            </form>
        @empty
            <div class="empty-panel">
                <h2>No eligible participants</h2>
                <p>Only registered participants can be declared as winners. This competition may already have all its winners recorded.</p>
            </div>
        @endforelse

        <a class="small-button" href="{{ route('organizer.dashboard') }}">Back to dashboard</a>
    </div>
</section>
@endsection
