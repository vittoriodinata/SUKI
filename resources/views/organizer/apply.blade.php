@extends('layouts.app')
@section('title','Become an organizer | SUKI')
@section('content')
<section class="page-hero"><div class="container"><p class="eyebrow">Partner with SUKI</p><h1>Become an organizer</h1><p>Organizer access is granted after our team reviews your affiliation documents.</p></div></section>
<section class="section-pad-sm"><div class="container narrow-container">
    <x-toast />
    @if ($errors->any())<div class="notice-error" role="alert">{{ $errors->first() }}</div>@endif
    @if ($pending)
        <div class="dashboard-panel"><h2>Application under review</h2><p>Your application is pending manual review. You cannot submit another application until it is reviewed.</p></div>
    @else
        @if ($latestApplication && $latestApplication->status === 'rejected')<div class="notice-error">Previous application rejected: {{ $latestApplication->rejection_reason }} You may reapply below.</div>@endif
        <form method="POST" action="{{ route('organizer-applications.store') }}" enctype="multipart/form-data" class="dashboard-panel organizer-application-form">
            @csrf
            <x-form.grid>
                <x-form.field name="organization-search" label="Search for your organization" help="Choose a listed organization, or leave the search blank and enter details for a new one." full><input id="organization-search" list="organization-list" placeholder="Start typing an organization name" autocomplete="off"><datalist id="organization-list">@foreach ($organizations as $organization)<option data-id="{{ $organization->id }}" value="{{ $organization->name }}"></option>@endforeach</datalist></x-form.field>
                <input type="hidden" id="organization-id" name="organization_id" value="{{ old('organization_id') }}">
                <div id="new-organization-fields" class="form-grid full">
                    <x-form.field name="organization_name" label="New organization name"><input id="organization_name" name="organization_name" value="{{ old('organization_name') }}"></x-form.field>
                    <x-form.field name="organization_website" label="Organization website"><input id="organization_website" type="url" name="organization_website" value="{{ old('organization_website') }}"></x-form.field>
                    <x-form.field name="organization_type" label="Organization type"><select id="organization_type" name="organization_type"><option value="">Select type</option>@foreach (['university'=>'University','nonprofit'=>'Nonprofit','research'=>'Research','industry'=>'Industry','education'=>'Education','innovation'=>'Innovation'] as $value=>$label)<option value="{{ $value }}" @selected(old('organization_type')===$value)>{{ $label }}</option>@endforeach</select></x-form.field>
                    <x-form.file-upload name="organization_document" label="Organization registration document" accept=".pdf,.jpg,.jpeg,.png" help="PDF or image, up to 10 MB." :full="false" />
                </div>
                <x-form.field name="work_email" label="Work email (optional)"><input id="work_email" type="email" name="work_email" value="{{ old('work_email') }}"></x-form.field>
                <x-form.file-upload name="proof" label="Proof of affiliation" accept=".pdf,.jpg,.jpeg,.png" help="PDF or image, up to 10 MB. Documents are stored privately for admin review." required />
            </x-form.grid>
            <button class="btn-suki mt-3" type="submit">Submit for review</button>
        </form>
    @endif
</div></section>
@endsection
@push('scripts')
<script>
const search=document.getElementById('organization-search');
if(search){
    const list=document.getElementById('organization-list');
    const id=document.getElementById('organization-id');
    const fields=document.getElementById('new-organization-fields');
    function sync(){const option=[...list.options].find(o=>o.value===search.value);id.value=option?.dataset.id||'';fields.hidden=!!id.value;fields.querySelectorAll('[name="organization_name"],[name="organization_type"],[name="organization_document"]').forEach(e=>e.required=!id.value);}
    search.addEventListener('input',sync);sync();
}
</script>
@endpush
