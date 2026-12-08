@extends('layouts.app')
@section('title','Edit organization | SUKI')
@section('content')
<section class="page-hero"><div class="container"><p class="eyebrow">Administration</p><h1>Edit organization</h1><a href="{{ route('admin.organizations.index') }}">Back to organizations</a></div></section>
<section class="section-pad-sm"><div class="container narrow-container"><x-toast/>@if($errors->any())<div class="notice-error" role="alert">Please review the fields below.</div>@endif
<div class="dashboard-panel"><form method="POST" action="{{ route('admin.organizations.update',$organization) }}">@csrf @method('PATCH')<x-form.grid>
<x-form.field name="name" label="Name" required><input id="name" name="name" value="{{ old('name',$organization->name) }}" required></x-form.field>
<x-form.field name="type" label="Type" required><select id="type" name="type" required>@foreach(['university','nonprofit','research','industry','education','innovation'] as $type)<option value="{{ $type }}" @selected(old('type',$organization->type)===$type)>{{ ucfirst($type) }}</option>@endforeach</select></x-form.field>
<x-form.field name="contact_email" label="Contact email" required><input id="contact_email" name="contact_email" type="email" value="{{ old('contact_email',$organization->contact_email) }}" required></x-form.field>
<x-form.field name="website_url" label="Website"><input id="website_url" name="website_url" type="url" value="{{ old('website_url',$organization->website_url) }}"></x-form.field>
<x-form.field name="description" label="Description" full><textarea id="description" name="description" rows="5">{{ old('description',$organization->description) }}</textarea></x-form.field>
<div class="form-field full"><label class="toggle-chip"><input type="checkbox" name="verified" value="1" @checked(old('verified',(bool)$organization->verified_at)>0)><span>Verified organization</span></label></div>
</x-form.grid><button class="btn-suki mt-3">Save changes</button></form></div></div></section>
@endsection
