<?php

namespace App\Http\Controllers;

use App\Models\Competition;
use App\Models\Organization;
use App\Models\Registration;
use App\Models\OrganizerApplication;
use App\Models\AdminLog;
use App\Models\UserNotification;
use App\Models\Winner;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;
use Illuminate\Support\Facades\Gate;

class AdminController extends Controller
{
    public function dashboard(): View
    {
        return view('dashboards.admin', [
            'userCount' => User::count(),
            'organizerCount' => User::where('role', '!=', User::ROLE_ADMIN)->whereHas('organizations')->count(),
            'competitionCount' => Competition::count(),
            'registrationCount' => Registration::count(),
            'applications' => OrganizerApplication::where('status','pending')->count(),
            'organizations' => Organization::count(),
            'winners' => Winner::with(['competition','user'])->latest('announced_at')->take(20)->get(),
        ]);
    }

    public function applications(): View
    {
        $applications = OrganizerApplication::with(['user','organization'])->latest()->paginate(20)->withQueryString();
        return view('admin.applications', compact('applications'));
    }

    public function organizations(Request $request): View
    {
        $query = Organization::withCount(['members','competitions'])->when($request->query('q'), fn ($q, $term) => $q->where('name','like','%'.trim($term).'%'))
            ->when($request->query('type'), fn ($q, $type) => $q->where('type',$type))->orderBy('name');
        $organizations = $query->paginate(20)->withQueryString();
        return view('admin.organizations', compact('organizations'));
    }

    public function editOrganization(Organization $organization): View
    {
        return view('admin.organization-edit', compact('organization'));
    }

    public function users(Request $request): View
    {
        $users = User::with('organizations')->orderBy('name')->get();
        $counts = [
            'all' => $users->count(),
            'admin' => $users->filter(fn ($user) => $user->isAdmin())->count(),
            'organizer' => $users->filter(fn ($user) => $user->isOrganizer())->count(),
            'participant' => $users->filter(fn ($user) => ! $user->isAdmin() && ! $user->isOrganizer())->count(),
        ];
        $query = User::with('organizations')->when($request->query('q'), fn ($q,$term) => $q->where(fn ($sub) => $sub->where('name','like','%'.trim($term).'%')->orWhere('email','like','%'.trim($term).'%')));
        if ($request->query('role') === 'admin') $query->where('role', User::ROLE_ADMIN);
        elseif ($request->query('role') === 'organizer') $query->where('role','!=',User::ROLE_ADMIN)->whereHas('organizations');
        elseif ($request->query('role') === 'participant') $query->where('role','!=',User::ROLE_ADMIN)->whereDoesntHave('organizations');
        $users = $query->orderBy('name')->paginate(20)->withQueryString();
        $organizations = Organization::orderBy('name')->get();
        return view('admin.users', compact('users','counts','organizations'));
    }

    public function logs(Request $request): View
    {
        $request->validate(['action'=>['nullable','string','max:100'],'admin'=>['nullable','integer','exists:users,id'],'from'=>['nullable','date'],'to'=>['nullable','date','after_or_equal:from']]);
        $logs = AdminLog::with('admin')->where('action','!=','organization_merged')
            ->when($request->query('action'),fn($q,$action)=>$q->where('action',$action))
            ->when($request->query('admin'),fn($q,$admin)=>$q->where('admin_id',$admin))
            ->when($request->query('from'),fn($q,$date)=>$q->whereDate('created_at','>=',$date))
            ->when($request->query('to'),fn($q,$date)=>$q->whereDate('created_at','<=',$date))
            ->latest()->paginate(20)->withQueryString();
        $actions = AdminLog::where('action','!=','organization_merged')->select('action')->distinct()->orderBy('action')->pluck('action');
        $admins = User::where('role',User::ROLE_ADMIN)->orderBy('name')->get(['id','name']);
        return view('admin.logs', compact('logs','actions','admins'));
    }

    public function updateActive(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate(['is_active'=>['required','boolean']]);
        abort_if($user->is(auth()->user()) && ! $data['is_active'],403,'You cannot disable your own account.');
        abort_if($user->isAdmin() && ! $data['is_active'] && User::where('role',User::ROLE_ADMIN)->where('is_active',true)->count() <= 1,422,'The last active administrator cannot be disabled.');
        $user->update(['is_active'=>$data['is_active']]);
        OrganizerApplicationController::log($request,'user_status_changed','user',$user->id,['is_active'=>(bool)$data['is_active']]);
        return back()->with('status','User status updated.');
    }

    public function storeUser(Request $request): RedirectResponse
    {
        $request->merge(['email' => mb_strtolower(trim((string) $request->input('email')))]);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::min(12)],
            'role' => ['required', Rule::in([User::ROLE_STUDENT, User::ROLE_ADMIN])],
        ]);

        $user = DB::transaction(function () use ($data): User {
            return User::create([
                'name' => $data['name'],
                'email' => mb_strtolower($data['email']),
                'password' => $data['password'],
                'role' => $data['role'],
                'is_active' => true,
                'email_verified_at' => now(),
            ]);
        });
        OrganizerApplicationController::log($request, 'user_role_changed', 'user', $user->id, ['from'=>null,'to'=>$data['role'],'is_active'=>true]);

        return back()->with('status', 'Account created.');
    }

    public function updateRole(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate([
            'role' => ['required', Rule::in([User::ROLE_STUDENT, User::ROLE_ADMIN])],
            'is_active' => ['required', 'boolean'],
        ]);

        $removingAdminAccess = $user->isAdmin()
            && ($data['role'] !== User::ROLE_ADMIN || ! filter_var($data['is_active'], FILTER_VALIDATE_BOOLEAN));
        abort_if($removingAdminAccess && User::where('role', User::ROLE_ADMIN)->where('is_active', true)->count() <= 1, 422, 'The last active administrator cannot be disabled or demoted.');

        $oldRole = $user->role;
        DB::transaction(function () use ($user, $data): void {
            $user->update(['role' => $data['role'], 'is_active' => $data['is_active']]);
            if ($user->role === User::ROLE_ADMIN) $user->organizations()->detach();
        });
        OrganizerApplicationController::log($request, 'user_role_changed', 'user', $user->id, ['from' => $oldRole, 'to' => $data['role'], 'is_active' => (bool) $data['is_active']]);

        return back()->with('status', 'Account permissions updated.');
    }

    public function destroyUser(User $user): RedirectResponse
    {
        abort_if($user->is(auth()->user()), 403, 'You cannot delete your own administrator account.');
        abort_if($user->isAdmin() && $user->is_active && User::where('role', User::ROLE_ADMIN)->where('is_active', true)->count() <= 1, 422, 'The last active administrator cannot be deleted.');
        OrganizerApplicationController::log(request(), 'user_deleted', 'user', $user->id, ['name'=>$user->name,'email'=>$user->email]);
        $user->delete();

        return back()->with('status', 'Account deleted.');
    }

    public function revokeOrganizerMembership(Request $request, User $user, Organization $organization): RedirectResponse
    {
        abort_unless($user->organizations()->whereKey($organization->id)->exists(), 404);
        $user->organizations()->detach($organization->id);
        OrganizerApplicationController::log($request, 'organizer_membership_revoked', 'user', $user->id, ['organization_id'=>$organization->id,'organization_name'=>$organization->name]);
        return back()->with('status','Organizer membership revoked.');
    }

    public function storeOrganization(Request $request): RedirectResponse
    {
        $request->merge(['name'=>trim((string)$request->input('name'))]);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:180'],
            'type' => ['required', Rule::in(['university', 'nonprofit', 'research', 'industry', 'education', 'innovation'])],
            'description' => ['nullable', 'string', 'max:2000'],
            'contact_email' => ['required', 'email', 'max:255'],
            'website_url' => ['nullable', 'url', 'max:2048'],
        ]);
        validator($data, [])->after(function ($validator) use ($data): void {
            if (Organization::withTrashed()->whereRaw('LOWER(name) = ?', [mb_strtolower($data['name'])])->exists()) $validator->errors()->add('name','An organization with this name already exists.');
        })->validate();

        $base = Str::slug($data['name']) ?: 'organization';
        $slug = $base;
        $suffix = 2;
        while (Organization::withTrashed()->where('slug', $slug)->exists()) {
            $slug = $base.'-'.$suffix++;
        }

        $organization = Organization::create($data + ['slug' => $slug]);
        OrganizerApplicationController::log($request, 'organization_created', 'organization', $organization->id, ['name' => $organization->name]);

        return back()->with('status', 'Organization added. Users can now apply to represent it.');
    }

    public function updateOrganization(Request $request, Organization $organization): RedirectResponse
    {
        $request->merge(['name'=>trim((string)$request->input('name'))]);
        $data = $request->validate([
            'name'=>['required','string','max:180'],
            'type'=>['required',Rule::in(['university','nonprofit','research','industry','education','innovation'])],
            'description'=>['nullable','string','max:2000'],
            'contact_email'=>['required','email','max:255'],
            'website_url'=>['nullable','url','max:2048'],
            'verified'=>['nullable','boolean'],
        ]);
        validator($data, [])->after(function ($validator) use ($data,$organization): void {
            if (Organization::withTrashed()->whereRaw('LOWER(name) = ?', [mb_strtolower($data['name'])])->whereKeyNot($organization->id)->exists()) $validator->errors()->add('name','An organization with this name already exists.');
        })->validate();
        $verified = (bool)($data['verified'] ?? false);
        unset($data['verified']);
        $organization->update($data + ['verified_at'=>$verified ? ($organization->verified_at ?? now()) : null]);
        OrganizerApplicationController::log($request,'organization_updated','organization',$organization->id,['name'=>$organization->name,'verified'=>$verified]);
        return back()->with('status','Organization details updated.');
    }

    public function updateCompetitionStatus(Request $request, Competition $competition): RedirectResponse
    {
        $data = $request->validate(['status' => ['required', Rule::in(['draft', 'published', 'closed'])]]);
        $oldStatus = $competition->status;
        $competition->update([
            'status' => $data['status'],
            'reviewed_by' => auth()->id(),
            'reviewed_at' => now(),
            'published_at' => $data['status'] === 'published' ? ($competition->published_at ?? now()) : $competition->published_at,
        ]);
        if ($oldStatus !== $data['status']) {
            OrganizerApplicationController::log($request, 'competition_status_changed', 'competition', $competition->id, ['from'=>$oldStatus,'to'=>$data['status']]);
            $recipients = User::whereHas('registrations', fn ($q) => $q->where('competition_id', $competition->id))->get();
            $link = $competition->status === 'published' ? route('competitions.show',$competition->slug) : route('competitions');
            foreach ($recipients as $recipient) UserNotification::create(['user_id'=>$recipient->id,'type'=>'competition_updated','message'=>$competition->title.' status changed to '.$data['status'].'.','link'=>$link]);
        }

        return back()->with('status', 'Competition status updated.');
    }

    public function approveApplication(Request $request, OrganizerApplication $application): RedirectResponse
    {
        abort_unless($application->status === 'pending', 409, 'This application has already been reviewed.');
        DB::transaction(function () use ($request, $application): void {
            $application->load('user');
            abort_if($application->user->organizations()->exists(), 409, 'This applicant already belongs to an organization. Revoke the existing membership before approving another.');
            if ($application->organization_id) {
                $organization = Organization::findOrFail($application->organization_id);
                if (! $organization->verified_at) {
                    $organization->update(['verified_at' => now()]);
                    OrganizerApplicationController::log($request, 'organization_verified', 'organization', $organization->id, ['application_id' => $application->id]);
                }
            } else {
                abort_if(Organization::withTrashed()->whereRaw('LOWER(name) = ?', [mb_strtolower(trim($application->organization_name))])->exists(), 409, 'An organization with this name already exists. Reopen the application and attach it to the existing organization.');
                $base = Str::slug($application->organization_name) ?: 'organization'; $slug = $base; $suffix = 2;
                while (Organization::withTrashed()->where('slug',$slug)->exists()) $slug = $base.'-'.$suffix++;
                $organization = Organization::create(['name'=>$application->organization_name,'slug'=>$slug,'type'=>$application->organization_type,'website_url'=>$application->organization_website,'contact_email'=>$application->work_email ?: $application->user->email,'verified_at'=>now()]);
                OrganizerApplicationController::log($request, 'organization_created', 'organization', $organization->id, ['application_id' => $application->id]);
            }
            $application->user->organizations()->syncWithoutDetaching([$organization->id => ['membership_role' => 'manager']]);
            $application->update(['organization_id'=>$organization->id,'status'=>'approved','reviewed_by'=>$request->user()->id,'reviewed_at'=>now(),'rejection_reason'=>null]);
            UserNotification::create(['user_id'=>$application->user_id,'type'=>'organizer_application_approved','message'=>'Your organizer application for '.$organization->name.' was approved.','link'=>route('organizer.dashboard')]);
            OrganizerApplicationController::log($request, 'application_approved', 'organizer_application', $application->id, ['organization_id'=>$organization->id,'user_id'=>$application->user_id]);
        });
        return back()->with('status','Organizer application approved.');
    }

    public function rejectApplication(Request $request, OrganizerApplication $application): RedirectResponse
    {
        abort_unless($application->status === 'pending', 409, 'This application has already been reviewed.');
        $data = $request->validate(['rejection_reason'=>['required','string','max:2000']]);
        $application->update(['status'=>'rejected','rejection_reason'=>$data['rejection_reason'],'reviewed_by'=>$request->user()->id,'reviewed_at'=>now()]);
        UserNotification::create(['user_id'=>$application->user_id,'type'=>'organizer_application_rejected','message'=>'Your organizer application was rejected: '.$data['rejection_reason'],'link'=>route('organizer-applications.create')]);
        OrganizerApplicationController::log($request, 'application_rejected', 'organizer_application', $application->id, ['reason'=>$data['rejection_reason'],'user_id'=>$application->user_id]);
        return back()->with('status','Organizer application rejected.');
    }

    public function updateWinnerVisibility(Request $request, Winner $winner): RedirectResponse
    {
        Gate::authorize('moderate', $winner);
        $data = $request->validate(['is_hidden' => ['required', 'boolean']]);
        $hidden = (bool) $data['is_hidden'];
        if ($winner->is_hidden !== $hidden) {
            $winner->update(['is_hidden' => $hidden]);
            OrganizerApplicationController::log($request, $hidden ? 'winner_hidden' : 'winner_restored', 'winner', $winner->id, ['competition_id'=>$winner->competition_id,'user_id'=>$winner->user_id]);
        }
        return back()->with('status', $hidden ? 'Winner hidden from public pages.' : 'Winner restored to public pages.');
    }

    public function destroyWinner(Request $request, Winner $winner): RedirectResponse
    {
        Gate::authorize('moderate', $winner);
        OrganizerApplicationController::log($request, 'winner_removed', 'winner', $winner->id, ['competition_id'=>$winner->competition_id,'user_id'=>$winner->user_id,'name'=>$winner->name]);
        $winner->delete();
        return back()->with('status', 'Winner entry removed.');
    }
}
