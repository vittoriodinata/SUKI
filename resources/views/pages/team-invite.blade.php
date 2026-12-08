@extends('layouts.app')
@section('title','Team invitation | SUKI')
@section('content')
<section class="page-hero"><div class="container"><p class="eyebrow">Team invitation</p><h1>{{ $team->name }}</h1><p>{{ $team->leader->name }} invited you to {{ $team->competition->title }}.</p></div></section>
<section class="section-pad-sm"><div class="container narrow-container"><div class="dashboard-panel">
    <form method="POST" action="{{ route('team-invites.respond',$member) }}" class="invite-form">@csrf<input type="hidden" name="response" value="accepted"><x-form.grid>
        @foreach(['name'=>'Full name','email'=>'Email','university'=>'University','student_id'=>'Student ID','phone'=>'Phone'] as $field=>$label)<x-form.field :name="$field" :label="$label" required><input id="invite_{{ $field }}" name="{{ $field }}" value="{{ old($field,auth()->user()->{$field} ?? '') }}" @if($field==='email') type="email" @endif required></x-form.field>@endforeach
        @if(count([...$team->competition->eligibility_items,...$team->competition->requirement_items]))<fieldset class="form-field full requirement-confirmations"><legend>Confirm requirements</legend>@foreach([...$team->competition->eligibility_items,...$team->competition->requirement_items] as $index=>$item)<label class="check-option"><input type="checkbox" name="confirmed_requirements[]" value="{{ $index }}" required><span>{{ $item }}</span></label>@endforeach</fieldset>@endif
    </x-form.grid><button class="btn-suki mt-3">Accept invitation</button></form>
    <form method="POST" action="{{ route('team-invites.respond',$member) }}" class="mt-3">@csrf<input type="hidden" name="response" value="declined"><button class="small-button">Decline</button></form>
</div></div></section>
@endsection
