@extends('layouts.app')
@section('title',$organization->name.' | SUKI')
@section('content')
<section class="page-hero"><div class="container"><p class="eyebrow">{{ ucfirst($organization->type) }} organization @if($organization->verified_at) · Verified @endif</p><h1>{{ $organization->name }}</h1><p>{{ $organization->description }}</p>@if($organization->website_url)<a href="{{ $organization->website_url }}" target="_blank" rel="noopener">Organization website</a>@endif</div></section>
<section class="section-pad-sm"><div class="container"><h2>Competitions</h2><div class="row g-4">@forelse($competitions as $competition)<div class="col-md-6 col-lg-4"><article class="competition-card"><span>{{ $competition->category }}</span><h3><a href="{{ route('competitions.show',$competition->slug) }}">{{ $competition->title }}</a></h3><p>{{ $competition->competition_status }}</p></article></div>@empty<div class="empty-panel"><p>This organization has no published competitions yet.</p></div>@endforelse</div>{{ $competitions->links() }}</div></section>
@endsection
