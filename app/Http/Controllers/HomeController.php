<?php

namespace App\Http\Controllers;

use App\Models\Competition;
use App\Models\Organization;
use App\Models\User;
use App\Models\Winner;
use Illuminate\Contracts\View\View;

class HomeController extends Controller
{
    public function index(): View
    {
        $user = request()->user();
        $preferred = $user?->preferredCategories()->pluck('categories.id') ?? collect();
        $query = Competition::query()->where('status','published')
            ->where(fn ($q) => $q->whereNull('registration_deadline')->orWhere('registration_deadline','>=',now()))
            ->with(['organization','categoryRecord'])->withCount(['registrations' => fn ($q) => $q->whereIn('status',['registered','accepted'])]);
        if ($preferred->isNotEmpty()) {
            $query->whereIn('category_id',$preferred);
        }
        $competitions = $query->latest('created_at')->take(12)->get()->map(fn (Competition $competition) => $this->card($competition))->values()->all();
        $first = $competitions[0] ?? null;
        $winners = Winner::with('competition')->where('is_hidden', false)->orderBy('rank')->latest('announced_at')->take(3)->get()->map(fn (Winner $winner) => $this->winnerCard($winner))->all();
        $organizations = Organization::query()->orderBy('name')->take(5)->get()->map(fn (Organization $org) => ['name'=>$org->name,'color'=>'#188cca'])->all();
        $showOrganizerCta = ! $user || (! $user->isAdmin() && ! $user->isOrganizer() && ! $user->organizerApplications()->where('status', 'pending')->exists());

        return view('home', [
            'stats' => [
                ['value'=>number_format(User::count()),'label'=>'Students and members'],
                ['value'=>number_format(Organization::count()),'label'=>'Organizations'],
                ['value'=>number_format(Competition::where('status','published')->count()),'label'=>'Published competitions'],
            ],
            'featured' => $first ? ['host'=>$first['organizer'],'title'=>$first['title'],'deadline'=>$first['deadline'],'participants'=>$first['participants'],'prize'=>$first['prize'],'url'=>$first['url']] : null,
            'competitions' => $competitions,
            'winners' => $winners,
            'organizations' => $organizations,
            'personalized' => $preferred->isNotEmpty(),
            'showOrganizerCta' => $showOrganizerCta,
        ]);
    }

    private function card(Competition $competition): array
    {
        $category = $competition->categoryRecord?->name ?: 'General';
        $accent = match (mb_strtolower($category)) {'technology','tech'=>'tech','design'=>'design','science','research'=>'science',default=>'tech'};
        return ['category'=>$category,'title'=>$competition->title,'description'=>\Illuminate\Support\Str::limit(trim(strip_tags($competition->description)),140),'deadline'=>($competition->registration_deadline ?? $competition->registration_closes_at)?->format('M d, Y') ?? 'See details','participants'=>number_format($competition->registrations_count),'prize'=>$competition->prize_description ?: 'See details','accent'=>$accent,'icon'=>$accent==='design'?'box':($accent==='science'?'globe-americas':'code-slash'),'url'=>route('competitions.show',$competition->slug),'organizer'=>$competition->organization?->name ?? 'SUKI','status'=>$competition->competition_status,'tags'=>array_slice(array_filter([$category,$competition->participation_type,$competition->eligibility]),0,3)];
    }

    private function winnerCard(Winner $winner): array
    {
        $name = $winner->team_name ?: $winner->name;
        return ['rank'=>str_pad((string)$winner->rank,2,'0',STR_PAD_LEFT),'label'=>$winner->label ?: ($winner->rank===1?'Champion':'Winner'),'type'=>$winner->team_name?'Team':'Solo','initials'=>mb_strtoupper(mb_substr($name,0,2)),'name'=>$name,'members'=>$winner->members ?: [$winner->name],'university'=>$winner->university ?: '','competition'=>$winner->competition?->title ?: '','field'=>$winner->field ?: ($winner->competition?->category ?: 'Competition'),'award'=>$winner->award ?: '','tone'=>['blue','violet','green','orange','pink'][$winner->rank%5]];
    }
}
