@extends('layouts.app')
@section('title', 'Your profile | SUKI')
@section('content')
<section class="page-hero"><div class="container"><p class="eyebrow">Account settings</p><h1>Your profile</h1><p>Manage your personal details and competition preferences.</p></div></section>
<section class="section-pad-sm profile-page-section">
    <div class="container">
        <x-toast />
        @if ($errors->any())<div class="notice-error" role="alert">Please correct the highlighted fields below.</div>@endif
        <div class="row g-4 align-items-start">
            <aside class="col-lg-3">
                <nav class="profile-menu-card" aria-label="Profile menu">
                    <h2>Profile menu</h2>
                    <a class="profile-menu-link active" href="{{ route('profile.edit') }}" aria-current="page">My profile</a>
                    <a class="profile-menu-link" href="{{ route('notifications.index') }}">Notifications</a>
                    <a class="profile-menu-link" href="{{ $dashboardUrl }}">{{ auth()->user()->isAdmin() ? 'Admin dashboard' : (auth()->user()->isOrganizer() ? 'Organizer dashboard' : 'Dashboard') }}</a>
                    <form method="POST" action="{{ route('logout') }}">@csrf<button class="profile-menu-link profile-menu-signout" type="submit">Sign out</button></form>
                    @if ($canApplyAsOrganizer)<a class="profile-menu-link" href="{{ route('organizer-applications.create') }}">Become an organizer</a>@endif
                </nav>
            </aside>
            <div class="col-lg-9">
                <section class="profile-card profile-header-card">
                    <x-user-avatar id="profile-avatar-preview" :url="$avatarUrl" :initials="$initials" :name="$user->name" :size="96" />
                    <div class="profile-header-copy">
                        <p class="eyebrow">ACCOUNT PROFILE</p>
                        <h2>{{ $user->name }}</h2>
                        <p>{{ $user->email }}</p>
                        <div class="profile-role-badges">
                            @foreach ($roleBadges as $badge)<span class="profile-role-badge">{{ $badge }}</span>@endforeach
                            @if ($organization)
                                <span class="organization-role-chip">{{ $organization->name }} @if($organization->verified_at)<span aria-label="Verified organization" title="Verified organization">✓</span>@endif</span>
                            @endif
                        </div>
                    </div>
                    <div class="profile-photo-actions">
                        <form id="avatar-upload-form" method="POST" action="{{ route('profile.avatar.store') }}" enctype="multipart/form-data">
                            @csrf
                            <x-form.grid class="avatar-file-grid"><x-form.file-upload name="avatar" label="Profile photo" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" help="JPG, PNG or WebP, max 2 MB" :full="false" visually-hidden trigger-label="Change photo" class="avatar-upload-field" /></x-form.grid>
                            <div class="avatar-upload-actions" hidden><button class="small-button" type="submit">Save photo</button><button class="text-button" type="button" id="cancel-avatar-preview">Cancel</button></div>
                        </form>
                        @if ($avatarUrl)
                            <button class="text-button text-danger" type="button" data-modal-open="remove-avatar-confirm">Remove</button>
                        @endif
                    </div>
                </section>

                <form id="profile-form" method="POST" action="{{ route('profile.update') }}" class="profile-form-cards">
                    @csrf
                    @method('PUT')
                    <section class="profile-card">
                        <div class="profile-card-heading"><p class="eyebrow">Your account</p><h2>Personal info</h2></div>
                        <x-form.grid class="profile-card-grid">
                            <x-form.field name="name" label="Full name" required><input id="name" name="name" value="{{ old('name', $user->name) }}" autocomplete="name" required></x-form.field>
                            <x-form.field name="email" label="Email" required><input id="email" name="email" type="email" value="{{ old('email', $user->email) }}" autocomplete="email" required></x-form.field>
                            <x-form.field name="phone" label="Phone" help="Used to prefill competition registrations."><input id="phone" name="phone" type="tel" value="{{ old('phone', $user->phone) }}" aria-describedby="phone-help"></x-form.field>
                            <div class="profile-field-spacer" aria-hidden="true"></div>
                            <x-form.field name="bio" label="About" full><textarea id="bio" name="bio" rows="4">{{ old('bio', $user->bio) }}</textarea></x-form.field>
                        </x-form.grid>
                    </section>
                    <section class="profile-card">
                        <div class="profile-card-heading"><p class="eyebrow">Education</p><h2>Academic info</h2></div>
                        <x-form.grid class="profile-card-grid">
                            <x-form.field name="university" label="University"><input id="university" name="university" value="{{ old('university', $user->university) }}"></x-form.field>
                            <x-form.field name="student_id" label="Student ID"><input id="student_id" name="student_id" value="{{ old('student_id', $user->student_id) }}"></x-form.field>
                            <x-form.field name="major" label="Major"><input id="major" name="major" value="{{ old('major', $user->major) }}"></x-form.field>
                            <div class="profile-field-spacer" aria-hidden="true"></div>
                        </x-form.grid>
                    </section>
                    <section class="profile-card">
                        <div class="profile-card-heading"><p class="eyebrow">Personalize discovery</p><h2>Preferences <span class="optional-label">Optional</span></h2><p>Choose categories to tailor the challenges shown on your home page.</p></div>
                        <x-form.grid class="profile-card-grid">
                            <div class="form-field full"><span class="form-label">Preferred categories</span><x-form.chip-group name="preferred_categories" :items="$categories" :selected="$selectedCategoryIds" id-prefix="profile-category" /></div>
                        </x-form.grid>
                    </section>
                    <div class="profile-save-row"><button class="btn-suki" type="submit">Save changes</button></div>
                </form>

                <form id="remove-avatar-form" method="POST" action="{{ route('profile.avatar.destroy') }}" class="visually-hidden">@csrf @method('DELETE')</form>
                <dialog class="confirm-dialog" id="remove-avatar-confirm"><form method="dialog"><h2>Remove profile photo?</h2><p>Your profile will show your initials instead.</p><button class="small-button" type="button" data-modal-close>Cancel</button><button class="btn-danger" type="submit" form="remove-avatar-form">Remove photo</button></form></dialog>
            </div>
        </div>
    </div>
</section>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const picker = document.getElementById('avatar');
    const actions = document.querySelector('.avatar-upload-actions');
    const avatar = document.getElementById('profile-avatar-preview');
    const image = avatar.querySelector('img');
    const initialUrl = @json($avatarUrl);
    let previewUrl = null;
    picker.addEventListener('change', () => {
        if (!picker.files.length) return;
        if (previewUrl) URL.revokeObjectURL(previewUrl);
        previewUrl = URL.createObjectURL(picker.files[0]);
        image.src = previewUrl;
        image.hidden = false;
        avatar.classList.add('has-photo');
        avatar.classList.remove('is-fallback');
        actions.hidden = false;
    });
    document.getElementById('cancel-avatar-preview').addEventListener('click', () => {
        picker.value = '';
        if (previewUrl) URL.revokeObjectURL(previewUrl);
        image.src = initialUrl || '';
        image.hidden = !initialUrl;
        avatar.classList.toggle('has-photo', Boolean(initialUrl));
        avatar.classList.toggle('is-fallback', !initialUrl);
        actions.hidden = true;
    });
    document.querySelectorAll('[data-modal-open]').forEach(button => button.addEventListener('click', () => document.getElementById(button.dataset.modalOpen).showModal()));
    document.querySelectorAll('[data-modal-close]').forEach(button => button.addEventListener('click', () => button.closest('dialog').close()));
});
</script>
@endsection
