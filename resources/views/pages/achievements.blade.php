@extends('layouts.app')
@section('title','Achievements and history | SUKI')
@section('content')
<section class="page-hero"><div class="container"><p class="eyebrow">Your journey</p><h1>Achievements</h1><p>Your competition history and results.</p></div></section>
<section class="section-pad-sm"><div class="container">
    <div class="admin-stats"><article><strong>{{ $summary['joined'] }}</strong><span>Competitions joined</span></article><article><strong>{{ $summary['completed'] }}</strong><span>Completed</span></article><article><strong>{{ $summary['wins'] }}</strong><span>Wins</span></article></div>
    <h2 class="section-title mt-5">Awards</h2>
    @forelse($winners as $winner)<article class="dashboard-row"><div><span class="status-pill">{{ $winner->label ?: 'Winner' }}</span><h3>{{ $winner->competition?->title }}</h3><p>{{ $winner->award }} · {{ $winner->announced_at?->format('M d, Y') }}</p>@if($winner->team_name)<p>{{ $winner->team_name }}</p>@endif</div></article>@empty<div class="empty-panel"><h3>No awards yet</h3><p>Keep joining competitions. Your wins will appear here.</p></div>@endforelse
    <h2 class="section-title mt-5">Competition history</h2>
    <form method="GET" action="{{ route('profile.achievements') }}" class="dashboard-panel admin-filter-panel"><x-form.grid><x-form.field name="year" label="Year"><select id="year" name="year"><option value="">All years</option>@foreach($years as $year)<option value="{{ $year }}" @selected(($filters['year']??'')==$year)>{{ $year }}</option>@endforeach</select></x-form.field><x-form.field name="result" label="Result"><select id="result" name="result"><option value="">All results</option>@foreach(['registered'=>'Registered','participated'=>'Participated','winner'=>'Winner'] as $value=>$label)<option value="{{ $value }}" @selected(($filters['result']??'')===$value)>{{ $label }}</option>@endforeach</select></x-form.field></x-form.grid><button class="btn-suki mt-3" type="submit">Filter history</button></form>
    @forelse($history as $registration)
        @php($result=$registration->winners->isNotEmpty()?'winner':($registration->competition->competition_status==='completed'?'participated':'registered'))
        <article class="dashboard-row"><div><h3><a href="{{ route('competitions.show',$registration->competition->slug) }}">{{ $registration->competition->title }}</a></h3><p>{{ $registration->competition->organization?->name }} · Joined {{ $registration->registered_at?->format('M d, Y') }}</p>@if($registration->team)<p>Team: {{ $registration->team->name }}</p>@endif</div><span class="status-pill">{{ ucfirst($result) }}</span></article>
    @empty<div class="empty-panel"><h3>No competition history</h3><p>Browse competitions and register to start your history.</p><a class="btn-suki" href="{{ route('competitions') }}">Browse competitions</a></div>@endforelse
    {{ $history->links() }}
</div></section>
@endsection
