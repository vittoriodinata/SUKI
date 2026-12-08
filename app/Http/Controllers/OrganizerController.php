<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Competition;
use App\Models\Registration;
use App\Models\User;
use App\Models\UserNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class OrganizerController extends Controller
{
    public function dashboard(): View
    {
        $organization = auth()->user()->organizations()->with(['competitions' => fn ($query) => $query->withCount('registrations')->latest()])->firstOrFail();

        return view('dashboards.organizer', compact('organization'));
    }

    public function createCompetition(): View
    {
        return $this->competitionForm(new Competition());
    }

    public function editCompetition(Competition $competition): View
    {
        $this->ensureOwns($competition);
        return $this->competitionForm($competition);
    }

    private function competitionForm(Competition $competition): View
    {
        $organization = auth()->user()->organizations()->firstOrFail();
        return view('organizer.competition-form', [
            'competition' => $competition,
            'organization' => $organization,
            'categories' => Category::orderBy('name')->get(),
        ]);
    }

    public function storeCompetition(Request $request): RedirectResponse
    {
        $organization = $request->user()->organizations()->firstOrFail();
        $data = $this->validatedCompetition($request);
        $data['organization_id'] = $organization->id;
        $data['slug'] = $this->uniqueSlug($data['title']);
        $data['created_by'] = $request->user()->id;
        $data['status'] = $request->input('intent', 'draft') === 'publish' ? 'published' : 'draft';
        if ($request->hasFile('banner')) $data['banner_path'] = $request->file('banner')->store('competition-banners', 'public');
        unset($data['banner'], $data['intent'], $data['is_free']);

        $competition = Competition::create($data);
        if ($competition->status === 'published') $competition->update(['published_at' => now()]);
        return redirect()->route('organizer.dashboard')->with('status', 'Competition saved.');
    }

    public function updateCompetition(Request $request, Competition $competition): RedirectResponse
    {
        $this->ensureOwns($competition);
        $data = $this->validatedCompetition($request, $competition);
        $data['slug'] = $this->uniqueSlug($data['title'], $competition->id);
        $data['status'] = $request->input('intent', 'draft') === 'publish' ? 'published' : 'draft';
        if ($request->hasFile('banner')) {
            if ($competition->banner_path) Storage::disk('public')->delete($competition->banner_path);
            $data['banner_path'] = $request->file('banner')->store('competition-banners', 'public');
        }
        unset($data['banner'], $data['intent'], $data['is_free']);
        $competition->update($data);
        if ($competition->status === 'published' && ! $competition->published_at) $competition->update(['published_at' => now()]);

        return redirect()->route('organizer.dashboard')->with('status', 'Competition updated.');
    }

    public function destroyCompetition(Competition $competition): RedirectResponse
    {
        $this->ensureOwns($competition);
        $competition->delete();
        return redirect()->route('organizer.dashboard')->with('status', 'Competition deleted.');
    }

    public function registrations(Competition $competition): View
    {
        $this->ensureOwns($competition);
        $registrations = $competition->registrations()->whereIn('status', ['confirmed', 'registered', 'accepted', 'pending'])->with('user')->latest('registered_at')->paginate(20);
        return view('organizer.registrations', compact('competition', 'registrations'));
    }

    public function updateRegistration(Request $request, Registration $registration): RedirectResponse
    {
        $registration->load('competition');
        $this->ensureOwns($registration->competition);
        $data = $request->validate(['status' => ['required', Rule::in(['pending', 'confirmed', 'cancelled'])]]);
        $registration->update($data);
        return back()->with('status', 'Student registration updated.');
    }

    private function ensureOwns(Competition $competition): void
    {
        abort_unless(auth()->user()->organizations()->whereKey($competition->organization_id)->exists(), 403);
    }

    private function validatedCompetition(Request $request, ?Competition $competition = null): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
            'description' => ['required', 'string', 'max:140'],
            'eligibility' => ['nullable', 'string', 'max:8000'],
            'requirements' => ['nullable', 'string', 'max:12000'],
            'banner' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'participation_type' => ['required', Rule::in(['individual', 'team', 'both'])],
            'team_size_min' => ['nullable', 'integer', 'min:1', 'max:100'],
            'team_size_max' => ['nullable', 'integer', 'min:1', 'max:100', 'gte:team_size_min'],
            'registration_opens_at' => ['nullable', 'date'],
            'registration_deadline' => ['nullable', 'date', 'after:registration_opens_at'],
            'starts_at' => ['nullable', 'date', 'after:registration_deadline'],
            'ends_at' => ['nullable', 'date', 'after:starts_at'],
            'announcement_at' => ['nullable', 'date', 'after_or_equal:ends_at'],
            'mode' => ['nullable', Rule::in(['online', 'offline', 'hybrid'])],
            'location' => ['nullable', 'string', 'max:255', 'required_if:mode,offline,hybrid'],
            'is_free' => ['nullable', 'boolean'],
            'fee' => ['nullable', 'numeric', 'min:0'],
            'prize_description' => ['nullable', 'string', 'max:1000'],
            'guidebook_url' => ['nullable', 'url', 'regex:/^https?:\/\//i', 'max:2048'],
            'official_form_url' => ['nullable', 'url', 'regex:/^https?:\/\//i', 'max:2048'],
            'contact_email' => ['nullable', 'email', 'max:255'],
            'external_url' => ['nullable', 'url', 'regex:/^https?:\/\//i', 'max:2048'],
            'intent' => ['nullable', Rule::in(['draft', 'publish'])],
        ]);
        $data['mode'] = $data['mode'] ?? 'online';
        $data['requirements'] = $data['requirements'] ?? null;
        $data['registration_closes_at'] = $data['registration_deadline'] ?? null;
        $data['min_team_size'] = $data['team_size_min'] ?? null;
        $data['max_team_size'] = $data['team_size_max'] ?? null;
        $data['fee'] = isset($data['is_free']) && $data['is_free'] ? 0 : ($data['fee'] ?? 0);
        return $data;
    }

    private function uniqueSlug(string $title, ?int $ignoreId = null): string
    {
        $base = Str::slug($title) ?: 'competition';
        $slug = $base;
        $suffix = 2;
        while (Competition::withTrashed()->where('slug', $slug)->when($ignoreId, fn ($query) => $query->whereKeyNot($ignoreId))->exists()) $slug = $base.'-'.$suffix++;
        return $slug;
    }
}
