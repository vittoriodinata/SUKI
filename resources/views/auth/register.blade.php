@extends('layouts.app')

@section('title', 'Create account | SUKI')

@section('content')
<section class="auth-section">
    <div class="auth-card">
        <p class="eyebrow">Join the community</p>
        <h1>Create your student account</h1>
        <p class="auth-intro">Your account starts with the student role. Administrators can assign organizer access when needed.</p>

        @if (session('status')) <div class="notice-success" role="status">{{ session('status') }}</div> @endif
        @if ($errors->has('google')) <div class="notice-error" role="alert">{{ $errors->first('google') }}</div> @endif

        <a class="google-button" href="{{ route('google.redirect') }}"><span class="google-g">G</span> Sign up with Google</a>
        <div class="auth-divider"><span>or register with email</span></div>

        <form method="POST" action="{{ route('register.store') }}" class="auth-form">
            @csrf
            <x-form.grid>
                <x-form.field name="name" label="Full name" required><input id="name" name="name" type="text" value="{{ old('name') }}" autocomplete="name" required></x-form.field>
                <x-form.field name="email" label="Email address" required><input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" required></x-form.field>
                <x-form.field name="university" label="University"><input id="university" name="university" type="text" value="{{ old('university') }}" autocomplete="organization"></x-form.field>
                <x-form.field name="password" label="Password" help="12 characters minimum" required><div class="password-field"><input id="password" name="password" type="password" autocomplete="new-password" required><button type="button" class="password-toggle" data-password-toggle="password" aria-label="Show password" title="Show password"><i class="bi bi-eye"></i></button></div></x-form.field>
                <x-form.field name="password_confirmation" label="Confirm password" required><div class="password-field"><input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required><button type="button" class="password-toggle" data-password-toggle="password_confirmation" aria-label="Show password" title="Show password"><i class="bi bi-eye"></i></button></div></x-form.field>
            </x-form.grid>
            <button class="btn-suki auth-submit mt-3" type="submit">Create account</button>
        </form>

        <p class="auth-switch">Already have an account? <a href="{{ route('login') }}">Log in</a></p>
    </div>
</section>
@endsection

@push('scripts')
<script>
    document.querySelectorAll('[data-password-toggle]').forEach((button) => button.addEventListener('click', () => {
        const input = document.getElementById(button.dataset.passwordToggle);
        const visible = input.type === 'password';
        input.type = visible ? 'text' : 'password';
        button.setAttribute('aria-label', visible ? 'Hide password' : 'Show password');
        button.innerHTML = `<i class="bi bi-eye${visible ? '-slash' : ''}"></i>`;
    }));
</script>
@endpush
