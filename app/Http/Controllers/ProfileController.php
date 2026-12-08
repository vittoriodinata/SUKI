<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use App\Models\Category;
use Illuminate\Support\Facades\Storage;

class ProfileController extends Controller
{
    public function edit()
    {
        $user = request()->user();
        $initials = collect(preg_split('/\s+/', trim($user->name)))->filter()->map(fn (string $part) => mb_substr($part, 0, 1))->take(2)->implode('');
        $avatarUrl = $user->avatarUrl();
        $dashboardUrl = $user->isAdmin() ? route('admin.dashboard') : ($user->isOrganizer() ? route('organizer.dashboard') : route('student.dashboard'));
        $organization = $user->isOrganizer() ? $user->organizations()->first() : null;
        $roleBadges = $user->isAdmin() ? ['Admin'] : ($user->isOrganizer() ? ['Organizer'] : ['Participant']);
        $hasPendingApplication = $user->organizerApplications()->where('status', 'pending')->exists();
        return view('account.profile', [
            'user' => $user,
            'categories' => Category::orderBy('name')->get(),
            'initials' => mb_strtoupper($initials ?: 'U'),
            'avatarUrl' => $avatarUrl,
            'dashboardUrl' => $dashboardUrl,
            'roleBadges' => $roleBadges,
            'organization' => $organization,
            'hasPendingApplication' => $hasPendingApplication,
            'canApplyAsOrganizer' => ! $user->isAdmin() && ! $user->isOrganizer() && ! $hasPendingApplication,
            'selectedCategoryIds' => $user->preferredCategories()->pluck('categories.id')->all(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();
        $request->merge(['email' => mb_strtolower(trim((string) $request->input('email')))]);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'university' => ['nullable', 'string', 'max:180'],
            'student_id' => ['nullable', 'string', 'max:80'],
            'phone' => ['nullable','string','max:40'],
            'major' => ['nullable', 'string', 'max:120'],
            'bio' => ['nullable', 'string', 'max:2000'],
            'preferred_categories' => ['nullable', 'array'],
            'preferred_categories.*' => ['integer', 'distinct', 'exists:categories,id'],
        ]);

        if ($data['email'] !== $user->email) {
            $user->email_verified_at = null;
        }

        $user->fill(collect($data)->except(['preferred_categories'])->all());
        $user->save();
        $user->preferredCategories()->sync($data['preferred_categories'] ?? []);

        return back()->with('status', 'Your profile has been updated.');
    }

    public function uploadAvatar(Request $request): RedirectResponse
    {
        $request->validate(['avatar' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048']]);
        $user = $request->user();
        $oldPath = $user->avatar_path;
        $user->forceFill([
            'avatar_path' => $request->file('avatar')->store('avatars', 'public'),
            'avatar_url' => null,
        ])->save();
        if ($oldPath) Storage::disk('public')->delete($oldPath);
        return back()->with('status', 'Profile photo updated.');
    }

    public function removeAvatar(Request $request): RedirectResponse
    {
        $user = $request->user();
        if ($user->avatar_path) {
            Storage::disk('public')->delete($user->avatar_path);
        }
        $user->forceFill(['avatar_path' => null, 'avatar_url' => null])->save();

        return back()->with('status', 'Your profile photo has been removed.');
    }
}
