<?php

namespace App\Http\Controllers;

use App\Models\Winner;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class StudentController extends Controller
{
    public function myCompetitions(): View
    {
        $tab = request()->query('tab', 'active');
        abort_unless(in_array($tab, ['active','completed','cancelled'], true), 404);
        $registrations = request()->user()->registrations()->with(['competition.organization','team.members.user'])->latest('registered_at')->get()
            ->filter(function ($registration) use ($tab): bool {
                if ($tab === 'cancelled') return $registration->status === 'cancelled';
                if ($registration->status === 'cancelled') return false;
                return $tab === 'completed' ? $registration->competition->competition_status === 'completed' : $registration->competition->competition_status !== 'completed';
            });
        return view('pages.my-competitions', compact('registrations','tab'));
    }

    public function achievements(): View
    {
        $user=request()->user();
        $filters=request()->validate(['year'=>['nullable','integer','min:2000','max:2100'],'result'=>['nullable',Rule::in(['registered','participated','winner'])]]);
        $history=$user->registrations()->where('status','!=','cancelled')->with(['competition.organization','team.members.user','winners'])->when($filters['year']??null,fn($q,$year)=>$q->whereYear('registered_at',$year));
        if(($filters['result']??null)==='winner') $history->whereHas('winners');
        elseif(($filters['result']??null)==='participated') $history->whereDoesntHave('winners')->whereHas('competition',fn($q)=>$q->whereNotNull('ends_at')->where('ends_at','<',now()));
        elseif(($filters['result']??null)==='registered') $history->whereDoesntHave('winners')->whereHas('competition',fn($q)=>$q->whereNull('ends_at')->orWhere('ends_at','>=',now()));
        $history=$history->latest('registered_at')->paginate(15)->withQueryString();
        $winners=Winner::with('competition')->where('user_id',$user->id)->orderByDesc('announced_at')->get();
        $years=$user->registrations()->selectRaw('strftime("%Y", registered_at) as year')->distinct()->orderByDesc('year')->pluck('year')->filter()->values();
        $summary=[
            'joined'=>$user->registrations()->where('status','!=','cancelled')->count(),
            'completed'=>$user->registrations()->where('status','!=','cancelled')->whereHas('competition',fn($q)=>$q->whereNotNull('ends_at')->where('ends_at','<',now()))->count(),
            'wins'=>$user->winners()->count(),
        ];
        return view('pages.achievements',compact('history','winners','years','summary','filters'));
    }

    public function dashboard(): View
    {
        $registrations = request()->user()->registrations()
            ->with('competition.organization')
            ->latest('registered_at')
            ->get();

        return view('dashboards.student', compact('registrations'));
    }
}
