<?php

namespace App\Http\Controllers;

use App\Models\AdminLog;
use App\Models\OrganizerApplication;
use App\Models\Organization;
use App\Models\User;
use App\Models\UserNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class OrganizerApplicationController extends Controller
{
    public function create(): View
    {
        $user = request()->user();
        abort_if($user->role === 'admin' || $user->isOrganizer(), 403, 'This account already has elevated platform access.');
        $pending = $user->organizerApplications()->where('status', 'pending')->exists();
        return view('organizer.apply', ['organizations' => Organization::query()->orderBy('name')->get(), 'pending' => $pending, 'latestApplication' => $user->organizerApplications()->latest()->first()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_if($user->role === 'admin' || $user->isOrganizer(), 403, 'This account already has elevated platform access.');
        if ($user->organizerApplications()->where('status', 'pending')->exists()) {
            return back()->withErrors(['application' => 'You already have an application awaiting review.']);
        }
        $data = $request->validate([
            'organization_id' => ['nullable', 'integer', 'exists:organizations,id'],
            'work_email' => ['nullable', 'email', 'max:255'],
            'proof' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
            'organization_name' => ['required_without:organization_id', 'nullable', 'string', 'max:180'],
            'organization_website' => ['nullable', 'url', 'max:2048'],
            'organization_type' => ['required_without:organization_id', 'nullable', Rule::in(['university','nonprofit','research','industry','education','innovation'])],
            'organization_document' => ['required_without:organization_id', 'nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
        ]);
        $proofPath = $request->file('proof')->store('organizer-applications', 'local');
        $organizationPath = $request->file('organization_document')?->store('organizer-applications', 'local');
        $application = OrganizerApplication::create([
            'user_id' => $user->id, 'organization_id' => $data['organization_id'] ?? null, 'status' => 'pending',
            'work_email' => $data['work_email'] ?? null, 'proof_path' => $proofPath,
            'organization_name' => $data['organization_name'] ?? null, 'organization_website' => $data['organization_website'] ?? null,
            'organization_type' => $data['organization_type'] ?? null, 'organization_document_path' => $organizationPath,
        ]);
        foreach (User::where('role', User::ROLE_ADMIN)->where('is_active', true)->get() as $admin) {
            UserNotification::create(['user_id' => $admin->id, 'type' => 'organizer_application', 'message' => $user->name.' submitted an organizer application.', 'link' => route('admin.dashboard').'#applications']);
        }
        return redirect()->route('organizer-applications.create')->with('status', 'Your application was submitted for manual review.');
    }

    public function document(OrganizerApplication $application, string $kind)
    {
        abort_unless(in_array($kind, ['proof', 'organization'], true), 404);
        $path = $kind === 'proof' ? $application->proof_path : $application->organization_document_path;
        abort_unless($path && Storage::disk('local')->exists($path), 404);
        return Storage::disk('local')->download($path);
    }

    public static function log(Request $request, string $action, string $type, ?int $id, array $details = []): void
    {
        AdminLog::create(['admin_id' => $request->user()->id, 'action' => $action, 'target_type' => $type, 'target_id' => $id, 'details' => $details, 'ip_address' => $request->ip()]);
    }
}
