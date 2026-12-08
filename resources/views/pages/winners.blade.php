@extends('layouts.app')

@section('title', 'Winner Highlights | SUKI')

@section('content')
@include('pages.hero', [
    'eyebrow' => 'Hall of excellence',
    'title' => 'Ideas that made an impact.',
    'description' => 'Meet the students whose curiosity, craft, and determination stood out on the global stage.',
])

<section class="page-content section-pad-sm">
    <div class="container">
        <div class="page-section-heading d-flex flex-column flex-sm-row justify-content-between align-items-sm-end gap-3">
            <div>
                <p class="eyebrow">Competition results</p>
                <h2 class="section-title">Top of the leaderboard</h2>
            </div>
            <span class="info-pill">{{ count($winners) }} announced winners</span>
        </div>

        @if (count($winners))<div class="row g-4 podium-grid">
            @foreach (collect($winners)->take(3) as $winner)
                @php($isChampion = $winner['rank'] === '01')
                <div class="col-md-4 {{ $isChampion ? 'order-md-2' : ($winner['rank'] === '02' ? 'order-md-1' : 'order-md-3') }}">
                    <article class="podium-card {{ $isChampion ? 'podium-champion' : '' }}">
                        <div class="d-flex justify-content-between align-items-start">
                            <span class="podium-rank {{ $winner['tone'] }}">{{ $winner['rank'] }}</span>
                            <span class="type-pill"><i class="bi bi-{{ $winner['type'] === 'Team' ? 'people' : 'person' }}"></i> {{ $winner['type'] }}</span>
                        </div>
                        <div class="winner-identity">
                            <span class="winner-avatar tone-{{ $winner['tone'] }}">{{ $winner['initials'] }}</span>
                            <div>
                                <p class="eyebrow mb-1">{{ $winner['label'] }}</p>
                                <h3>{{ $winner['name'] }}</h3>
                            </div>
                        </div>
                        <div class="member-note">
                            <span class="member-label">{{ $winner['type'] === 'Team' ? 'Team members' : 'Participant' }}</span>
                            {{ implode(' · ', $winner['members']) }}
                        </div>
                        <p class="winner-university">{{ $winner['university'] }}</p>
                        <div class="winner-award-row">
                            <span><i class="bi bi-trophy"></i> {{ $winner['competition'] }}</span>
                            <strong>{{ $winner['award'] }}</strong>
                        </div>
                    </article>
                </div>
            @endforeach
        </div>

        <div class="leaderboard-table" role="table" aria-label="Winner leaderboard">
            <div class="leaderboard-head" role="row">
                <span>Rank</span><span>Participant</span><span>Category</span><span>Competition</span><span>Award</span>
            </div>
            @foreach (array_slice($winners, 3) as $winner)
                <div class="leaderboard-row" role="row">
                    <span class="leaderboard-rank">{{ $winner['rank'] }}</span>
                    <div class="leaderboard-person">
                        <span class="winner-avatar tone-{{ $winner['tone'] }}">{{ $winner['initials'] }}</span>
                        <div><strong>{{ $winner['name'] }}</strong><small>{{ implode(' · ', $winner['members']) }}</small></div>
                    </div>
                    <span class="leaderboard-category">{{ $winner['field'] }}</span>
                    <span class="leaderboard-competition">{{ $winner['competition'] }}</span>
                    <strong class="leaderboard-award">{{ $winner['award'] }}</strong>
                </div>
            @endforeach
        </div>@else<div class="empty-panel">Winners will appear here when administrators announce competition results.</div>@endif
        @if(count($winners))<p class="verified-note"><i class="bi bi-patch-check-fill"></i> Results published by SUKI administrators</p>@endif
    </div>
</section>
@endsection
