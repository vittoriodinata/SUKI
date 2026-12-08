<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreWinnerRequest;
use App\Models\Competition;
use App\Models\User;
use App\Models\UserNotification;
use App\Models\Winner;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class WinnerController extends Controller
{
    public function create(Competition $competition): View
    {
        Gate::authorize('declareWinner', $competition);
        $participants = $competition->registrations()
            ->whereIn('status', ['confirmed','registered','accepted'])
            ->with('user')
            ->whereDoesntHave('user.winners', fn ($query) => $query->where('competition_id', $competition->id))
            ->get();

        return view('organizer.winners', compact('competition', 'participants'));
    }

    public function store(StoreWinnerRequest $request, Competition $competition): RedirectResponse
    {
        $data = $request->validated();
        $winnerUser = User::findOrFail($data['user_id']);
        $selectedRegistration=$competition->registrations()->where('user_id',$winnerUser->id)->whereIn('status',['confirmed','registered','accepted'])->with('team.members.user')->firstOrFail();
        $registrations=$selectedRegistration->team_id
            ? $competition->registrations()->where('team_id',$selectedRegistration->team_id)->whereIn('status',['confirmed','registered','accepted'])->with('user')->get()
            : collect([$selectedRegistration->load('user')]);
        if ($registrations->contains(fn($registration)=>Winner::where('competition_id',$competition->id)->where('user_id',$registration->user_id)->exists())) {
            throw ValidationException::withMessages(['user_id'=>'A winner entry already exists for this participant or team.']);
        }
        $memberNames=$selectedRegistration->team_id
            ? $selectedRegistration->team->members->where('status','accepted')->map(fn($member)=>$member->user->name)->values()->all()
            : (isset($data['members']) ? array_values(array_filter(array_map('trim',explode(',',$data['members'])))) : [$winnerUser->name]);
        DB::transaction(function() use($registrations,$competition,$data,$selectedRegistration,$memberNames,$winnerUser){
            foreach($registrations as $registration) Winner::create([
                'competition_id'=>$competition->id,'registration_id'=>$registration->id,'user_id'=>$registration->user_id,
                'name'=>$registration->user?->name ?? $winnerUser->name,'university'=>$registration->user?->university,
                'team_name'=>$selectedRegistration->team_id ? $selectedRegistration->team->name : ($data['team_name'] ?? null),
                'members'=>$memberNames,'rank'=>$data['rank'],'label'=>(int)$data['rank']===1?'Champion':'Winner',
                'award'=>$data['award'] ?? null,'announced_at'=>now(),
            ]);
        });

        $participants = User::whereHas('registrations', fn ($query) => $query
            ->where('competition_id', $competition->id)
            ->whereIn('status', ['confirmed', 'registered', 'accepted']))
            ->get();

        foreach ($participants as $participant) {
            $isWinner = $registrations->contains(fn($registration)=>$registration->user_id===$participant->id);
            UserNotification::create([
                'user_id' => $participant->id,
                'type' => $isWinner ? 'winner_declared' : 'winner_announced',
                'message' => $isWinner
                    ? 'Congratulations! You were declared a winner of '.$competition->title.'.'
                    : 'Winners have been announced for '.$competition->title.'.',
                'link' => route('winners'),
            ]);
        }

        return redirect()->route('organizer.competitions.winners.create', $competition)
            ->with('status', 'Winner declared and competition participants notified.');
    }
}
