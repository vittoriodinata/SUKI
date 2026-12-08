@extends('layouts.app')
@section('title','My competitions | SUKI')
@section('content')
<section class="page-hero"><div class="container"><p class="eyebrow">Your activity</p><h1>My competitions</h1><p>Track your registrations and deadlines.</p></div></section>
<section class="section-pad-sm"><div class="container">
    <nav class="tabs" aria-label="Competition status">@foreach(['active'=>'Active','completed'=>'Completed','cancelled'=>'Cancelled'] as $key=>$label)<a class="{{ $tab===$key?'active':'' }}" href="{{ route('my-competitions',['tab'=>$key]) }}">{{ $label }}</a>@endforeach</nav>
    @forelse($registrations as $registration)
        @php($competition=$registration->competition)
        <article class="dashboard-row"><div><h2><a href="{{ route('competitions.show',$competition->slug) }}">{{ $competition->title }}</a></h2><p>{{ $competition->organization?->name }} · {{ ucfirst($competition->competition_status) }} · Registered {{ $registration->registered_at?->format('M d, Y') }}</p>
            @if(($competition->registration_deadline ?? $competition->registration_closes_at) && $competition->competition_status!=='completed')<p>{{ max(0,now()->startOfDay()->diffInDays(($competition->registration_deadline ?? $competition->registration_closes_at)->startOfDay(),false)) }} days until registration deadline</p>@endif
            @if($registration->team)<p>Team: {{ $registration->team->name }} · Members: {{ $registration->team->members->where('status','accepted')->map(fn($member)=>$member->user->name)->implode(', ') }}</p>@endif
            @if($competition->official_form_url)<a href="{{ $competition->official_form_url }}" target="_blank" rel="noopener">Open official form</a>@endif
        </div><span class="status-pill">{{ ucfirst($registration->status) }}</span>
        @if($registration->status!=='cancelled' && $competition->competition_status==='open')<form method="POST" action="{{ route('registrations.destroy',$registration) }}">@csrf @method('DELETE')<button class="text-button text-danger" type="submit">Cancel registration</button></form>@endif
        </article>
    @empty
        <div class="empty-panel"><h2>No {{ $tab }} competitions</h2><p>Your registrations will appear here.</p><a href="{{ route('competitions') }}" class="btn-suki">Browse competitions</a></div>
    @endforelse
</div></section>
@endsection
