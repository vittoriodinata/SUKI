@extends('layouts.app')
@section('title',$team->name.' | SUKI')
@section('content')
<section class="page-hero"><div class="container"><p class="eyebrow">Team for {{ $team->competition->title }}</p><h1>{{ $team->name }}</h1><p>Status: {{ ucfirst($team->status) }}</p></div></section>
<section class="section-pad-sm"><div class="container">
    @if(session('status'))<div class="notice-success" role="status">{{ session('status') }}</div>@endif
    <h2>Members</h2>
    @foreach($team->members as $member)<article class="dashboard-row"><div><strong>{{ $member->user->name }}</strong><p>{{ $member->user->email }} · {{ ucfirst($member->status) }}{{ $member->user_id===$team->leader_id?' · Leader':'' }}</p></div>
        @if(auth()->id()===$team->leader_id && $member->user_id!==$team->leader_id && $member->status!=='removed' && $team->status==='forming')<form method="POST" action="{{ route('teams.members.remove',[$team,$member]) }}">@csrf<button class="text-button" type="submit">Remove</button></form>@endif
    </article>@endforeach
    @if($team->status==='forming' && $team->competition->competition_status==='open')
        @if(auth()->id()===$team->leader_id)
            <div class="dashboard-panel"><h2>Invite a teammate</h2><form method="POST" action="{{ route('teams.invite',$team) }}">@csrf<x-form.grid><x-form.field name="email" label="Existing user's email" required><input type="email" id="invite_email" name="email" required></x-form.field></x-form.grid><button class="btn-suki mt-3" type="submit">Send invitation</button></form>
                <p>Invite link: <a href="{{ route('team-invites.show',$team->invite_code) }}">{{ route('team-invites.show',$team->invite_code) }}</a></p>
                <form method="POST" action="{{ route('teams.submit',$team) }}">@csrf<button class="btn-suki" type="submit">Submit team registration</button></form>
                <form method="POST" action="{{ route('teams.disband',$team) }}">@csrf<button class="text-button text-danger" type="submit">Disband team</button></form>
            </div>
        @else<form method="POST" action="{{ route('teams.leave',$team) }}">@csrf<button class="text-button text-danger" type="submit">Leave team</button></form>@endif
    @endif
</div></section>
@endsection
