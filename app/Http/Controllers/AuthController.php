<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Laravel\Socialite\Facades\Socialite;
use Illuminate\Validation\Rules\Password;
use Throwable;

class AuthController extends Controller
{
    public function showLogin(Request $request)
    {
        $redirectTo = (string) $request->query('redirect_to', '');
        $targetHost = parse_url($redirectTo, PHP_URL_HOST);
        $isRelative = str_starts_with($redirectTo, '/') && ! str_starts_with($redirectTo, '//') && ! str_contains($redirectTo, '\\');
        $scheme = parse_url($redirectTo, PHP_URL_SCHEME);
        $isSameHost = $targetHost && in_array($scheme, ['http', 'https'], true) && strcasecmp($targetHost, $request->getHost()) === 0;
        if ($isRelative || $isSameHost) {
            $request->session()->put('url.intended', $redirectTo);
        }
        return view('auth.login');
    }

    public function showRegister()
    {
        return view('auth.register');
    }

    public function login(Request $request): RedirectResponse
    {
        $request->merge(['email' => mb_strtolower(trim((string) $request->input('email')))]);
        $credentials = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'string'],
        ]);

        if (Auth::attempt($credentials + ['is_active' => true], $request->boolean('remember'))) {
            $request->session()->regenerate();

            return redirect()->intended(route('dashboard'));
        }

        return back()->withErrors(['email' => 'These credentials do not match our records.'])->onlyInput('email');
    }

    public function register(Request $request): RedirectResponse
    {
        $request->merge(['email' => mb_strtolower(trim((string) $request->input('email')))]);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'university' => ['nullable', 'string', 'max:180'],
            'student_id' => ['nullable', 'string', 'max:80'],
            'password' => ['required', 'confirmed', Password::min(12)],
        ]);

        $user = User::create([
            'name' => $data['name'],
            'email' => mb_strtolower($data['email']),
            'university' => $data['university'] ?? null,
            'student_id' => $data['student_id'] ?? null,
            'password' => $data['password'],
            'role' => User::ROLE_STUDENT,
            'is_active' => true,
        ]);

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('dashboard')->with('status', 'Your student account is ready.');
    }

    public function googleRedirect(): RedirectResponse
    {
        if (! config('services.google.client_id') || ! config('services.google.client_secret')) {
            return redirect()->route('login')->withErrors(['google' => 'Google sign-in is not configured yet. Add the Google OAuth credentials to the server environment.']);
        }

        return Socialite::driver('google')->redirect();
    }

    public function googleCallback(Request $request): RedirectResponse
    {
        try {
            $googleUser = Socialite::driver('google')->user();
            $email = mb_strtolower((string) $googleUser->getEmail());
            $verified = (bool) ($googleUser->user['email_verified'] ?? $googleUser->user['verified_email'] ?? false);

            if ($email === '' || ! $verified) {
                return redirect()->route('login')->withErrors(['google' => 'Google must confirm your email address before it can be used for SUKI.']);
            }

            $user = User::where('google_id', $googleUser->getId())->first();
            if (! $user) {
                $user = User::where('email', $email)->first();

                if ($user && $user->google_id && $user->google_id !== (string) $googleUser->getId()) {
                    return redirect()->route('login')->withErrors(['google' => 'That email is already linked to another Google account. Sign in with your existing method first.']);
                }

                if (! $user) {
                    $user = new User([
                        'name' => $googleUser->getName() ?: $email,
                        'email' => $email,
                        'role' => User::ROLE_STUDENT,
                        'is_active' => true,
                    ]);
                }

                $user->google_id = (string) $googleUser->getId();
            }

            if (! $user->is_active) {
                return redirect()->route('login')->withErrors(['google' => 'This account is disabled. Contact an administrator.']);
            }

            if (User::where('email', $email)->whereKeyNot($user->id)->exists()) {
                return redirect()->route('login')->withErrors(['google' => 'This Google email is already associated with another SUKI account.']);
            }

            $user->email = $email;
            $user->email_verified_at ??= now();
            $user->avatar_url = $googleUser->getAvatar() ?: $user->avatar_url;
            $user->save();

            Auth::login($user);
            $request->session()->regenerate();

            return redirect()->intended(route('dashboard'))->with('status', 'Signed in with Google.');
        } catch (Throwable) {
            return redirect()->route('login')->withErrors(['google' => 'Google sign-in could not be completed. Please try again.']);
        }
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')->with('status', 'You have been signed out.');
    }
}
