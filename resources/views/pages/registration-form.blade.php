@extends('layouts.app')
@section('title','Register for '.$competition->title.' | SUKI')
@section('content')
<section class="page-hero"><div class="container"><p class="eyebrow">Competition registration</p><h1>{{ $competition->title }}</h1><p>Complete your profile and confirm each item.</p></div></section>
<section class="section-pad-sm"><div class="container narrow-container">
    @if($errors->any())<div class="notice-error" role="alert">{{ $errors->first() }}</div>@endif
    @if(session('status'))<div class="notice-success" role="status">{{ session('status') }} @if($competition->official_form_url)<a href="{{ $competition->official_form_url }}" target="_blank" rel="noopener">Open official form</a>@endif</div>@endif
    @if(in_array($competition->participation_type,['team','both']))
        <form method="POST" action="{{ route('competition-teams.create',$competition->slug) }}" class="dashboard-panel auth-form registration-card">@csrf<h2>Register as a team</h2><x-form.grid>
            <x-form.field name="team_name" label="Team name" required><input id="team_name" name="team_name" required></x-form.field>
            @foreach(['name'=>'Full name','email'=>'Email','university'=>'University','student_id'=>'Student ID','phone'=>'Phone'] as $field=>$label)<x-form.field :name="$field" :label="$label" required><input id="team_{{ $field }}" name="{{ $field }}" value="{{ old($field,$user->{$field} ?? '') }}" @if($field==='email') type="email" @endif required></x-form.field>@endforeach
            @if(count($confirmationItems))<fieldset class="form-field full requirement-confirmations"><legend>Confirm requirements</legend>@foreach($confirmationItems as $index=>$item)<label class="check-option"><input type="checkbox" name="confirmed_requirements[]" value="{{ $index }}" @checked(in_array($index,old('confirmed_requirements',[]))) required><span>{{ $item }}</span></label>@endforeach @error('confirmed_requirements')<span class="field-error">{{ $message }}</span>@enderror</fieldset>@endif
        </x-form.grid><button class="btn-suki mt-3" type="submit">Create team</button></form>
    @endif
    @if($competition->participation_type!=='team')
        <form method="POST" action="{{ route('competitions.register',$competition->slug) }}" class="dashboard-panel auth-form registration-card">@csrf<h2>Register individually</h2><x-form.grid>
            @foreach(['name'=>'Full name','email'=>'Email','university'=>'University','student_id'=>'Student ID','phone'=>'Phone'] as $field=>$label)<x-form.field :name="$field" :label="$label" required><input id="individual_{{ $field }}" name="{{ $field }}" value="{{ old($field,$user->{$field} ?? $user->name) }}" @if($field==='email') type="email" @endif required></x-form.field>@endforeach
            @if(count($confirmationItems))<fieldset class="form-field full requirement-confirmations"><legend>Confirm requirements</legend>@foreach($confirmationItems as $index=>$item)<label class="check-option"><input type="checkbox" name="confirmed_requirements[]" value="{{ $index }}" @checked(in_array($index,old('confirmed_requirements',[]))) required><span>{{ $item }}</span></label>@endforeach @error('confirmed_requirements')<span class="field-error">{{ $message }}</span>@enderror</fieldset>@endif
        </x-form.grid><button class="btn-suki mt-3" type="submit">Confirm registration</button></form>
    @endif
</div></section>
@endsection
