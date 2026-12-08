<?php

namespace App\Http\Controllers;

use App\Models\Competition;
use App\Models\Organization;
use App\Models\Winner;
use App\Models\SiteSetting;
use App\Models\TeamMember;
use App\Models\Registration;
use Illuminate\Contracts\View\View;

class PageController extends Controller
{
    public function competitions(): View
    {
        $filters=request()->validate([
            'q'=>['nullable','string','max:160'],'categories'=>['nullable','array'],'categories.*'=>['integer','exists:categories,id'],
            'organization'=>['nullable','integer','exists:organizations,id'],'status'=>['nullable',\Illuminate\Validation\Rule::in(['open','upcoming','closed'])],
            'mode'=>['nullable',\Illuminate\Validation\Rule::in(['online','offline','hybrid'])],
            'participation'=>['nullable',\Illuminate\Validation\Rule::in(['individual','team'])],'fee'=>['nullable',\Illuminate\Validation\Rule::in(['free','paid'])],
            'deadline_from'=>['nullable','date'],'deadline_to'=>['nullable','date','after_or_equal:deadline_from'],
            'sort'=>['nullable',\Illuminate\Validation\Rule::in(['newest','deadline','participants'])],
        ]);
        $filters=['status'=>'open','sort'=>'newest',...$filters];
        $query=Competition::query()->where('status','published')->searchFilters($filters)
            ->withCount(['registrations' => fn ($query) => $query->whereIn('status', ['confirmed','registered','accepted'])])
            ->with('categoryRecord');
        $preferredIds=request()->user()?->preferredCategories()->pluck('categories.id')->all() ?? [];
        if($preferredIds) $query->orderByRaw('CASE WHEN category_id IN ('.implode(',',array_fill(0,count($preferredIds),'?')).') THEN 0 ELSE 1 END',$preferredIds);
        if($filters['sort']==='deadline') $query->orderByRaw('COALESCE(registration_deadline,registration_closes_at) IS NULL')->orderByRaw('COALESCE(registration_deadline,registration_closes_at) asc');
        elseif($filters['sort']==='participants') $query->orderByDesc('registrations_count');
        else $query->latest('competitions.created_at');
        $competitions=$query->paginate(12)->withQueryString()->through(fn(Competition $competition)=>$this->competitionCard($competition));
        $categories=\App\Models\Category::orderBy('name')->get(); $organizations=Organization::orderBy('name')->get();
        $activeFilters=[];
        foreach(['q'=>'Search','organization'=>'Organization','status'=>'Status','mode'=>'Mode','participation'=>'Participation','fee'=>'Fee','deadline_from'=>'Deadline from','deadline_to'=>'Deadline to'] as $key=>$label) if(!empty($filters[$key]) && !($key==='status' && $filters[$key]==='open')) $activeFilters[$key]=$label.': '.$filters[$key];
        foreach($filters['categories'] ?? [] as $id){$category=$categories->firstWhere('id',(int)$id);if($category)$activeFilters['category_'.$id]='Category: '.$category->name;}
        return view('pages.competitions',compact('competitions','filters','categories','organizations','activeFilters'));
    }

    public function show(Competition $competition): View
    {
        abort_unless($competition->status === 'published' || ($competition->status === 'closed' && $competition->published_at), 404);
        $competition->load(['organization', 'categoryRecord'])->loadCount('registrations');
        $user = request()->user();
        $isRegistered = $user?->registrations()->where('competition_id', $competition->id)->where('status','!=','cancelled')->exists() ?? false;
        $blockedReason = null;

        if ($competition->status !== 'published') {
            $blockedReason = 'This competition is not published and cannot be joined.';
        } elseif (! $user) {
            $blockedReason = 'Log in to join this competition.';
        } elseif ($competition->registration_opens_at?->isFuture()) {
            $blockedReason = 'Registration has not opened yet.';
        } elseif (($competition->registration_deadline ?? $competition->registration_closes_at)?->isPast()) {
            $blockedReason = 'The registration deadline has passed.';
        } elseif ($competition->competition_status !== 'open') {
            $blockedReason = 'Registration is closed for this competition.';
        } elseif (! $user->is_active) {
            $blockedReason = 'This account is inactive and cannot join competitions.';
        } elseif ($user->isAdmin()) {
            $blockedReason = 'Administrator accounts cannot join competitions.';
        } elseif ($isRegistered) {
            $blockedReason = 'You are already registered for this competition.';
        } elseif ($user->organizations()->whereKey($competition->organization_id)->exists()) {
            $blockedReason = "Members of the hosting organization can't participate in this competition.";
        }

        $canRegister = $user !== null && $blockedReason === null;
        $needsLogin = $user === null && $competition->status === 'published';
        $loginUrl = route('login', ['redirect_to' => request()->getRequestUri()]);

        $relatedCompetitions = $competition->category_id ? Competition::where('status','published')->where('category_id',$competition->category_id)->whereKeyNot($competition->id)->with('organization','categoryRecord')->withCount('registrations')->limit(3)->get() : collect();
        $eligibilityItems=$competition->eligibility_items; $requirementItems=$competition->requirement_items;
        return view('pages.competition-detail', compact('competition', 'isRegistered', 'canRegister', 'blockedReason', 'needsLogin', 'loginUrl', 'relatedCompetitions','eligibilityItems','requirementItems'));
    }

    public function winners(): View
    {
        $winners = Winner::with(['competition', 'user'])->where('is_hidden', false)->orderBy('rank')->orderByDesc('announced_at')->get()->map(function (Winner $winner): array {
            $name = $winner->team_name ?: $winner->name;
            return ['rank'=>str_pad((string)$winner->rank,2,'0',STR_PAD_LEFT),'label'=>$winner->label ?: ($winner->rank===1?'Champion':'Winner'),'type'=>$winner->team_name?'Team':'Solo','initials'=>mb_strtoupper(mb_substr($name,0,2)),'name'=>$name,'members'=>$winner->members ?: [$winner->name],'university'=>$winner->university ?: '','competition'=>$winner->competition?->title ?: '','field'=>$winner->field ?: ($winner->competition?->category ?: ''),'award'=>$winner->award ?: '','tone'=>['blue','violet','green','orange','pink'][$winner->rank%5]];
        })->all();
        return view('pages.winners', compact('winners'));
    }

    public function organizations(): View
    {
        $organizations = Organization::query()
            ->withCount('competitions')
            ->orderBy('name')
            ->get()
            ->map(function (Organization $organization): array {
                return [
                    'name' => $organization->name,
                    'type' => ucfirst($organization->type),
                    'mark' => mb_strtoupper(mb_substr($organization->name, 0, 2)),
                    'tone' => 'blue',
                    'count' => $organization->competitions_count,
                ];
            });

        $user = request()->user();
        $showOrganizerCta = ! $user || (! $user->isAdmin() && ! $user->isOrganizer() && ! $user->organizerApplications()->where('status', 'pending')->exists());
        return view('pages.organizations', compact('organizations', 'showOrganizerCta'));
    }

    public function organization(Organization $organization): View
    {
        $competitions=$organization->competitions()->whereIn('status',['published','closed'])->with('categoryRecord')->latest('created_at')->paginate(12);
        return view('pages.organization-detail',compact('organization','competitions'));
    }

    public function about(): View
    {
        return view('pages.about', [
            'settings' => SiteSetting::query()->pluck('value', 'key')->all(),
            'teamMembers' => TeamMember::query()->orderBy('sort_order')->orderBy('name')->get(),
            'partners' => Organization::query()->whereNotNull('verified_at')->orderBy('name')->get(),
            'stats' => [
                'competitions' => Competition::query()->where('status', 'published')->count(),
                'organizations' => Organization::query()->whereNotNull('verified_at')->count(),
                'participants' => Registration::query()->distinct()->count('user_id'),
                'winners' => Winner::query()->where('is_hidden', false)->count(),
            ],
        ]);
    }

    public function faqs(): View
    {
        return view('pages.faqs', ['faqs' => [
            ['Who can join a SUKI competition?', 'Any currently enrolled university or college student can join. Some competitions may have additional eligibility requirements listed on their challenge page.'],
            ['Is it free to participate?', 'Yes. Joining SUKI and entering competitions is free for students unless a specific challenge clearly states otherwise.'],
            ['Can I compete with a team?', 'Most competitions support teams of two to five students. You can invite classmates or use our team discovery tools to meet new collaborators.'],
            ['How are winners selected?', 'Each challenge has an independent judging panel. Submissions are scored against transparent criteria published before the competition begins.'],
            ['Do I keep ownership of my work?', 'Yes. You retain ownership of your original work unless a competition explicitly provides different terms before you enter.'],
        ]]);
    }

    private function competitionCard(Competition $competition): array
    {
        $category = $competition->category ?: 'General';
        $accent = match (mb_strtolower($category)) {
            'technology', 'tech' => 'tech',
            'design' => 'design',
            'science', 'research' => 'science',
            default => 'tech',
        };

        return [
            'category' => $category,
            'title' => $competition->title,
            'description' => \Illuminate\Support\Str::limit(trim(strip_tags($competition->description)),140),
            'deadline' => ($competition->registration_deadline ?? $competition->registration_closes_at)?->format('M d, Y') ?? 'See details',
            'participants' => number_format($competition->registrations_count),
            'prize' => $competition->prize_description ?: 'See details',
            'accent' => $accent,
            'icon' => $accent === 'design' ? 'box' : ($accent === 'science' ? 'globe-americas' : 'code-slash'),
            'url' => route('competitions.show', $competition->slug),
            'status' => $competition->competition_status,
            'mode' => $competition->mode,
            'participation_type' => $competition->participation_type,
            'fee' => $competition->fee,
        ];
    }
}
