@extends('layouts.app')
@section('title', $competition->exists ? 'Edit competition | SUKI' : 'Create competition | SUKI')
@section('content')
<section class="page-hero"><div class="container"><p class="eyebrow">Organizer workspace</p><h1>{{ $competition->exists ? 'Edit competition' : 'Create a competition' }}</h1><p>Use the cards below to prepare your competition details.</p></div></section>
<section class="section-pad-sm"><div class="container narrow-container">
    @if ($errors->any())<div class="notice-error" role="alert">Please review the fields marked below.</div>@endif
    <form id="competition-form" method="POST" enctype="multipart/form-data" action="{{ $competition->exists ? route('organizer.competitions.update', $competition) : route('organizer.competitions.store') }}" class="competition-editor">
        @csrf
        @if ($competition->exists)@method('PUT')@endif
        <section class="dashboard-panel editor-card">
            <h2>Basics</h2><p>Hosted by <strong>{{ $organization->name }}</strong></p><input type="hidden" name="organization_id" value="{{ $organization->id }}">
            <x-form.grid>
                <x-form.field name="title" label="Competition title" required><input id="title" name="title" value="{{ old('title', $competition->title) }}" required></x-form.field>
                <div class="form-field full category-chip-field"><span class="form-label">Category <span class="required-marker" aria-hidden="true">*</span></span><x-form.chip-group name="category_id" :items="$categories" :selected="$competition->category_id" mode="single" :show-clear="false" id-prefix="competition-category" />@error('category_id')<span class="field-error">{{ $message }}</span>@enderror</div>
                <x-form.field name="description" label="Description (max 140 characters)" required full><textarea id="description" name="description" maxlength="140" rows="4" required>{{ old('description', $competition->description) }}</textarea></x-form.field>
                <x-form.file-upload name="banner" label="Banner" accept="image/jpeg,image/png,image/webp" help="JPG, PNG or WebP, max 2 MB" drop-zone class="full">
                    <img id="banner-preview" class="editor-banner-preview" @if($competition->banner_path) src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($competition->banner_path) }}" alt="Current competition banner" @else hidden alt="Banner preview" @endif>
                </x-form.file-upload>
            </x-form.grid>
        </section>
        <section class="dashboard-panel editor-card">
            <h2>Requirements</h2>
            <x-form.grid>
                <x-form.field name="eligibility" label="Eligibility (one item per line)" full><textarea id="eligibility" name="eligibility" rows="4">{{ old('eligibility', $competition->eligibility) }}</textarea></x-form.field>
                <x-form.field name="requirements" label="Requirements" full><textarea id="requirements" name="requirements" rows="5">{{ old('requirements', $competition->requirements) }}</textarea></x-form.field>
            </x-form.grid>
        </section>
        <section class="dashboard-panel editor-card">
            <h2>Schedule</h2>
            <x-form.grid>
                @foreach(['registration_opens_at'=>'Registration opens','registration_deadline'=>'Registration deadline','starts_at'=>'Competition starts','ends_at'=>'Competition ends','announcement_at'=>'Winner announcement'] as $field => $label)
                    <x-form.field :name="$field" :label="$label"><input id="{{ $field }}" type="datetime-local" name="{{ $field }}" value="{{ old($field, ($field === 'registration_deadline' ? ($competition->registration_deadline ?? $competition->registration_closes_at) : $competition->$field)?->format('Y-m-d\TH:i')) }}"></x-form.field>
                @endforeach
            </x-form.grid>
        </section>
        <section class="dashboard-panel editor-card">
            <h2>Participation</h2>
            <x-form.grid>
                <x-form.field name="participation_type" label="Participation type" required><select id="participation_type" name="participation_type" required><option value="individual" @selected(old('participation_type', $competition->participation_type ?? 'individual')==='individual')>Individual</option><option value="team" @selected(old('participation_type', $competition->participation_type)==='team')>Team</option><option value="both" @selected(old('participation_type', $competition->participation_type)==='both')>Individual or team</option></select></x-form.field>
                <div id="team-size-fields" class="form-grid form-field full">
                    <x-form.field name="team_size_min" label="Minimum team size"><input id="team_size_min" name="team_size_min" type="number" min="1" value="{{ old('team_size_min', $competition->team_size_min) }}"></x-form.field>
                    <x-form.field name="team_size_max" label="Maximum team size"><input id="team_size_max" name="team_size_max" type="number" min="1" value="{{ old('team_size_max', $competition->team_size_max) }}"></x-form.field>
                </div>
            </x-form.grid>
        </section>
        <section class="dashboard-panel editor-card">
            <h2>Details</h2>
            <x-form.grid>
                <x-form.field name="mode" label="Mode" required><select id="mode" name="mode" required><option value="online" @selected(old('mode',$competition->mode)==='online')>Online</option><option value="offline" @selected(old('mode',$competition->mode)==='offline')>Offline</option><option value="hybrid" @selected(old('mode',$competition->mode)==='hybrid')>Hybrid</option></select></x-form.field>
                <x-form.field name="location" label="Location (for offline or hybrid events)"><input id="location" name="location" value="{{ old('location',$competition->location) }}"></x-form.field>
                <x-form.field name="fee" label="Entry fee"><input id="fee" name="fee" type="number" min="0" step="0.01" value="{{ old('fee',$competition->fee ?? 0) }}"></x-form.field>
                <div class="form-field"><span class="form-label">Entry</span><label class="toggle-chip"><input type="checkbox" name="is_free" value="1" @checked(old('is_free', (float)($competition->fee ?? 0) === 0))><span>Free to enter</span></label></div>
                <x-form.field name="prize_description" label="Prize"><input id="prize_description" name="prize_description" value="{{ old('prize_description',$competition->prize_description) }}"></x-form.field>
                <x-form.field name="official_form_url" label="Official form URL"><input id="official_form_url" name="official_form_url" type="url" value="{{ old('official_form_url',$competition->official_form_url) }}"></x-form.field>
                <x-form.field name="guidebook_url" label="Guidebook URL"><input id="guidebook_url" name="guidebook_url" type="url" value="{{ old('guidebook_url',$competition->guidebook_url) }}"></x-form.field>
                <x-form.field name="external_url" label="Website URL"><input id="external_url" name="external_url" type="url" value="{{ old('external_url',$competition->external_url) }}"></x-form.field>
                <x-form.field name="contact_email" label="Contact email"><input id="contact_email" name="contact_email" type="email" value="{{ old('contact_email',$competition->contact_email) }}"></x-form.field>
            </x-form.grid>
        </section>
        <div class="editor-actions"><a class="small-button" href="{{ route('organizer.dashboard') }}">Cancel</a><button class="btn-suki" name="intent" value="draft" type="submit">Save draft</button><button class="btn-suki" name="intent" value="publish" type="submit">Publish</button></div>
    </form>
</div></section>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('competition-form');
    let dirty = false;
    form.addEventListener('input', () => dirty = true);
    form.addEventListener('change', () => dirty = true);
    form.addEventListener('submit', () => dirty = false);
    window.addEventListener('beforeunload', event => { if (dirty) { event.preventDefault(); event.returnValue = ''; } });
    const mode = document.getElementById('mode');
    const locationInput = document.getElementById('location');
    const syncLocation = () => { locationInput.closest('.form-field').hidden = mode.value === 'online'; if (mode.value === 'online') locationInput.value = ''; };
    mode.addEventListener('change', syncLocation);
    syncLocation();
    const participation = document.getElementById('participation_type');
    const teamSizeFields = document.getElementById('team-size-fields');
    const syncTeamFields = () => { teamSizeFields.hidden = participation.value === 'individual'; };
    participation.addEventListener('change', syncTeamFields);
    syncTeamFields();
    const free = document.querySelector('[name=is_free]');
    const fee = document.getElementById('fee');
    free.addEventListener('change', () => { fee.disabled = free.checked; if (free.checked) fee.value = '0'; });
    fee.disabled = free.checked;
    const input = document.getElementById('banner');
    const zone = input.closest('[data-file-dropzone]');
    const preview = document.getElementById('banner-preview');
    const showPreview = file => {
        if (!file || !file.type.startsWith('image/')) return;
        const transfer = new DataTransfer(); transfer.items.add(file); input.files = transfer.files;
        preview.src = URL.createObjectURL(file); preview.hidden = false; preview.alt = 'Selected banner preview';
    };
    input.addEventListener('change', () => showPreview(input.files[0]));
    zone.addEventListener('dragover', event => { event.preventDefault(); zone.classList.add('is-dragging'); });
    zone.addEventListener('dragleave', () => zone.classList.remove('is-dragging'));
    zone.addEventListener('drop', event => { event.preventDefault(); zone.classList.remove('is-dragging'); showPreview(event.dataTransfer.files[0]); });
});
</script>
@endsection
