@extends('layouts.app')

@section('title', 'Log in | SUKI')

@section('content')
<section class="auth-section">
    <div class="auth-card">
        <p class="eyebrow">Welcome back</p>
        <h1>Log in to SUKI</h1>
        <p class="auth-intro">Continue discovering competitions and building your next idea.</p>

        @if (session('status')) <div class="notice-success" role="status">{{ session('status') }}</div> @endif
        @if ($errors->has('google')) <div class="notice-error" role="alert">{{ $errors->first('google') }}</div> @endif

        <a class="google-button" href="{{ route('google.redirect') }}"><span class="google-g">G</span> Continue with Google</a>
        <div class="auth-divider"><span>or sign in with email</span></div>

        <form method="POST" action="{{ route('login.store') }}" class="auth-form">
            @csrf
            <x-form.grid>
                <x-form.field name="email" label="Email address" required><input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" required autofocus></x-form.field>
                <x-form.field name="password" label="Password" required><div class="password-field"><input id="password" name="password" type="password" autocomplete="current-password" required><button type="button" class="password-toggle" data-password-toggle="password" aria-label="Show password" title="Show password"><i class="bi bi-eye"></i></button></div></x-form.field>
                <div class="form-field"><label class="toggle-chip"><input type="checkbox" name="remember" value="1"><span>Remember me</span></label></div>
            </x-form.grid>
            <button class="btn-suki auth-submit mt-3" type="submit">Log in</button>
        </form>

        <p class="auth-switch">New to SUKI? <a href="{{ route('register') }}">Create a student account</a></p>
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
