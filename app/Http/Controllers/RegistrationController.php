<?php

namespace App\Http\Controllers;

use App\Models\Competition;
use App\Models\Registration;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Http\Request;
use App\Models\UserNotification;

class RegistrationController extends Controller
{
    public function create(Competition $competition): \Illuminate\Contracts\View\View
    {
        $competition->load(['organization','categoryRecord']);
        abort_unless($competition->status === 'published',404);
        $confirmationItems=[...$competition->eligibility_items,...$competition->requirement_items];
        return view('pages.registration-form',['competition'=>$competition,'user'=>request()->user(),'confirmationItems'=>$confirmationItems]);
    }

    public function store(Request $request, Competition $competition): RedirectResponse
    {
        $request->validate([
            'name'=>['required','string','max:120'],'email'=>['required','email','max:255',Rule::in([$request->user()->email])],
            'university'=>['required','string','max:255'],'student_id'=>['required','string','max:100'],
            'phone'=>['required','string','max:40'],'confirmed_requirements'=>['nullable','array'],
            'confirmed_requirements.*'=>['integer','min:0'],
        ]);
        $requiredIds=array_keys([...$competition->eligibility_items,...$competition->requirement_items]);
        $acceptedIds=collect($request->input('confirmed_requirements',[]))->map(fn($id)=>(int)$id)->sort()->values()->all();
        if ($requiredIds !== $acceptedIds) return back()->withErrors(['confirmed_requirements'=>'Confirm every listed requirement before registering.'])->withInput();
        $result = DB::transaction(function () use ($competition, $request): array {
            $lockedCompetition = Competition::query()->lockForUpdate()->findOrFail($competition->id);
            $user = $request->user();

            if ($lockedCompetition->status !== 'published') {
                return ['error' => 'This competition is not published and cannot be joined.'];
            }
            if ($lockedCompetition->registration_opens_at?->isFuture()) {
                return ['error' => 'Registration has not opened yet.'];
            }
            if (($lockedCompetition->registration_deadline ?? $lockedCompetition->registration_closes_at)?->isPast()) {
                return ['error' => 'The registration deadline has passed.'];
            }
            if ($lockedCompetition->competition_status !== 'open') return ['error'=>'Registration is not open for this competition.'];
            if (! $user->is_active || $user->isAdmin()) {
                return ['error' => 'This account cannot join competitions.'];
            }
            if ($user->organizations()->whereKey($lockedCompetition->organization_id)->exists()) {
                return ['error' => "Members of the hosting organization can't participate in this competition."];
            }
            if ($user->registrations()->where('competition_id', $lockedCompetition->id)->where('status','!=','cancelled')->exists()) {
                return ['already_registered' => true];
            }

            if ($lockedCompetition->max_participants !== null && $lockedCompetition->registrations()->whereIn('status', ['registered','confirmed','accepted'])->count() >= $lockedCompetition->max_participants) {
                return ['error' => 'This competition has reached its participant limit.'];
            }

            $registration = Registration::where('user_id',$user->id)->where('competition_id',$lockedCompetition->id)->first();
            $created = !$registration || $registration->status==='cancelled';
            $registrationData = ['status' => 'confirmed', 'registered_at' => now(), 'form_data'=>[
                    'name'=>$request->input('name'),'email'=>$request->input('email'),'university'=>$request->input('university'),
                    'student_id'=>$request->input('student_id'),'phone'=>$request->input('phone'),
                ]];
            if (!$registration) Registration::create(['user_id'=>$user->id,'competition_id'=>$lockedCompetition->id,...$registrationData]);
            elseif ($created) $registration->update($registrationData);
            if ($created) {
                $officialLink=$lockedCompetition->official_form_url;
                UserNotification::create(['user_id' => $request->user()->id, 'type' => 'registration_confirmed', 'message' => 'Your registration for '.$lockedCompetition->title.' is confirmed.'.($officialLink ? ' Open the official registration form: '.$officialLink : ''), 'link' => $officialLink ?: route('competitions.show', $lockedCompetition->slug)]);
                $lockedCompetition->load('organization.members');
                foreach ($lockedCompetition->organization->members as $organizer) UserNotification::create(['user_id' => $organizer->id, 'type' => 'new_registration', 'message' => 'A student registered for '.$lockedCompetition->title.'.', 'link' => route('organizer.competitions.registrations', $lockedCompetition)]);
            }
        return ['already_registered' => ! $created];
        });

        if (isset($result['error'])) {
            return back()->withErrors(['registration' => $result['error']]);
        }
        if ($result['already_registered'] ?? false) {
            return back()->withErrors(['registration' => 'You are already registered for this competition.']);
        }

        return back()->with('status', 'You are registered for this competition.');
    }

    public function destroy(Registration $registration): RedirectResponse
    {
        abort_unless($registration->user_id === auth()->id(), 403);
        abort_unless($registration->competition->competition_status==='open',403,'This registration can no longer be cancelled.');
        $registration->update(['status'=>'cancelled']);

        return back()->with('status', 'Your registration was cancelled.');
    }
}
