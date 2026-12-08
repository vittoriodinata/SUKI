@extends('layouts.app')

@section('title', 'Student dashboard | SUKI')

@section('content')
<section class="page-hero"><div class="container"><p class="eyebrow">Student dashboard</p><h1>Welcome back, {{ auth()->user()->name }}.</h1><p>Keep your profile up to date and track the competitions you have joined.</p></div></section>
<section class="section-pad-sm"><div class="container">
    @if (session('status')) <div class="notice-success" role="status">{{ session('status') }}</div> @endif
    <div class="dashboard-heading"><div><p class="eyebrow">Your activity</p><h2 class="section-title">My registrations</h2></div><a href="{{ route('competitions') }}" class="btn-suki">Browse competitions</a></div>
    @forelse ($registrations as $registration)
        <article class="dashboard-row">
            <div><h3>{{ $registration->competition->title }}</h3><p>{{ $registration->competition->organization->name }} · Registered {{ $registration->registered_at?->format('M d, Y') }}</p></div>
            <span class="status-pill">{{ ucfirst($registration->status) }}</span>
            <form method="POST" action="{{ route('registrations.destroy', $registration) }}" onsubmit="return confirm('Cancel this registration?')">@csrf @method('DELETE')<button class="text-button text-danger" type="submit">Cancel</button></form>
        </article>
    @empty
        <div class="empty-panel"><h3>No registrations yet</h3><p>Explore open competitions and join the ones that fit your interests.</p><a href="{{ route('competitions') }}" class="btn-suki">Explore competitions</a></div>
    @endforelse
</div></section>
@endsection
