<?php
namespace App\Http\Controllers;

use App\Models\Competition;
use App\Models\CompetitionTeam;
use App\Models\CompetitionTeamMember;
use App\Models\Registration;
use App\Models\User;
use App\Models\UserNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CompetitionTeamController extends Controller
{
    public function create(Request $request, Competition $competition): RedirectResponse
    {
        $data=$request->validate(['team_name'=>['required','string','max:120']]);
        $participantData=$this->validatedParticipantData($request,$competition);
        $this->assertJoinable($request->user(),$competition);
        abort_unless(in_array($competition->participation_type,['team','both'],true),422,'This competition does not accept teams.');
        abort_if($request->user()->registrations()->where('competition_id',$competition->id)->where('status','!=','cancelled')->exists(),422,'You are already registered.');
        $team=DB::transaction(function() use($request,$competition,$data,$participantData){
            $team=CompetitionTeam::create(['competition_id'=>$competition->id,'name'=>$data['team_name'],'leader_id'=>$request->user()->id,'invite_code'=>Str::random(16),'status'=>'forming']);
            CompetitionTeamMember::create(['team_id'=>$team->id,'competition_id'=>$competition->id,'user_id'=>$request->user()->id,'status'=>'accepted','joined_at'=>now(),'form_data'=>$participantData]);
            return $team;
        });
        return redirect()->route('teams.show',$team)->with('status','Team created. Invite your teammates to continue.');
    }

    public function show(Request $request, CompetitionTeam $team): View
    {
        $this->assertMember($request->user(),$team);
        $team->load(['competition','members.user','leader']);
        return view('pages.team',compact('team'));
    }

    public function invite(Request $request, CompetitionTeam $team): RedirectResponse
    {
        $this->assertLeader($request->user(),$team); $this->assertUnlocked($team);
        $data=$request->validate(['email'=>['required','email','exists:users,email']]);
        $user=User::where('email',mb_strtolower($data['email']))->firstOrFail();
        abort_if($user->is($request->user()),422,'You are already the team leader.');
        abort_if($user->organizations()->whereKey($team->competition->organization_id)->exists(),422,'A member of the hosting organization cannot join.');
        abort_if($user->registrations()->where('competition_id',$team->competition_id)->where('status','!=','cancelled')->exists(),422,'This user is already registered.');
        abort_if(CompetitionTeamMember::where('competition_id',$team->competition_id)->where('user_id',$user->id)->exists(),422,'This user already has a team invitation or membership for this competition.');
        $member=CompetitionTeamMember::create(['team_id'=>$team->id,'competition_id'=>$team->competition_id,'user_id'=>$user->id,'status'=>'invited']);
        UserNotification::create(['user_id'=>$user->id,'type'=>'team_invite','message'=>$request->user()->name.' invited you to '.$team->name.'.','link'=>route('team-invites.show',$team->invite_code)]);
        return back()->with('status','Invitation sent to '.$user->email.'.');
    }

    public function inviteShow(Request $request, string $code): View
    {
        $team=CompetitionTeam::where('invite_code',$code)->with('competition')->firstOrFail();
        $member=$team->members()->where('user_id',$request->user()->id)->first();
        if (!$member) {
            $this->assertJoinable($request->user(),$team->competition);
            abort_if($request->user()->registrations()->where('competition_id',$team->competition_id)->where('status','!=','cancelled')->exists(),403);
            abort_if(CompetitionTeamMember::where('competition_id',$team->competition_id)->where('user_id',$request->user()->id)->exists(),403);
            $member=CompetitionTeamMember::create(['team_id'=>$team->id,'competition_id'=>$team->competition_id,'user_id'=>$request->user()->id,'status'=>'invited']);
            UserNotification::create(['user_id'=>$team->leader_id,'type'=>'team_invite','message'=>$request->user()->name.' requested to join '.$team->name.' using the invite link.','link'=>route('teams.show',$team)]);
        }
        abort_unless($member->status==='invited',403);
        return view('pages.team-invite',compact('team','member'));
    }

    public function respond(Request $request, CompetitionTeamMember $member): RedirectResponse
    {
        abort_unless($member->user_id===$request->user()->id && $member->status==='invited',403);
        $data=$request->validate(['response'=>['required',Rule::in(['accepted','declined'])]]);
        $team=$member->team()->with('competition','leader')->firstOrFail(); $this->assertUnlocked($team);
        $participantData=$member->form_data;
        if ($data['response']==='accepted') {
            $participantData=$this->validatedParticipantData($request,$team->competition);
            abort_if($request->user()->organizations()->whereKey($team->competition->organization_id)->exists(),422,'A member of the hosting organization cannot join.');
            abort_if($request->user()->registrations()->where('competition_id',$team->competition_id)->where('status','!=','cancelled')->exists(),422,'You are already registered.');
        }
        $member->update(['status'=>$data['response'],'joined_at'=>$data['response']==='accepted'?now():null,'form_data'=>$participantData]);
        UserNotification::create(['user_id'=>$team->leader_id,'type'=>'team_response','message'=>$request->user()->name.' '.$data['response'].' your team invitation.','link'=>route('teams.show',$team)]);
        return redirect()->route('teams.show',$team)->with('status','Your response was recorded.');
    }

    public function submit(Request $request, CompetitionTeam $team): RedirectResponse
    {
        $this->assertLeader($request->user(),$team); $this->assertUnlocked($team);
        $competition=$team->competition; $this->assertJoinable($request->user(),$competition);
        $members=$team->members()->where('status','accepted')->with('user')->get();
        $min=$competition->min_team_size ?? $competition->team_size_min ?? 1; $max=$competition->max_team_size ?? $competition->team_size_max ?? 100;
        abort_unless($members->count()>=$min && $members->count()<=$max,422,"Team size must be between {$min} and {$max} accepted members.");
        abort_if(Registration::where('competition_id',$competition->id)->whereIn('user_id',$members->pluck('user_id'))->where('status','!=','cancelled')->exists(),422,'One or more members have already registered individually.');
        DB::transaction(function() use($members,$team,$competition){
            foreach($members as $member){
                abort_if($member->user->organizations()->whereKey($competition->organization_id)->exists(),422,'A member of the hosting organization cannot participate.');
                Registration::create(['user_id'=>$member->user_id,'competition_id'=>$competition->id,'team_id'=>$team->id,'status'=>'confirmed','registered_at'=>now(),'form_data'=>$member->form_data]);
            }
            $team->update(['status'=>'registered']);
        });
        foreach($members as $member) UserNotification::create(['user_id'=>$member->user_id,'type'=>'team_submitted','message'=>'Team '.$team->name.' is registered for '.$competition->title.'.'.($competition->official_form_url ? ' Official registration form: '.$competition->official_form_url : ''),'link'=>$competition->official_form_url ?: route('competitions.show',$competition->slug)]);
        return back()->with('status','Team registered. All accepted members have been enrolled.');
    }

    public function remove(Request $request, CompetitionTeam $team, CompetitionTeamMember $member): RedirectResponse
    {
        $this->assertLeader($request->user(),$team); $this->assertUnlocked($team);
        abort_unless($member->team_id===$team->id && $member->user_id!==$team->leader_id && $member->status!=='removed',404);
        $member->update(['status'=>'removed']);
        UserNotification::create(['user_id'=>$member->user_id,'type'=>'team_removed','message'=>'You were removed from '.$team->name.'.','link'=>route('competitions.show',$team->competition->slug)]);
        return back()->with('status','Team member removed.');
    }

    public function leave(Request $request, CompetitionTeam $team): RedirectResponse
    {
        $this->assertMember($request->user(),$team); $this->assertUnlocked($team);
        abort_if($team->leader_id===$request->user()->id,422,'The leader must disband the team instead.');
        $member=$team->members()->where('user_id',$request->user()->id)->firstOrFail(); $member->update(['status'=>'removed']);
        UserNotification::create(['user_id'=>$team->leader_id,'type'=>'team_removed','message'=>$request->user()->name.' left '.$team->name.'.','link'=>route('teams.show',$team)]);
        return redirect()->route('competitions')->with('status','You left the team.');
    }

    public function disband(Request $request, CompetitionTeam $team): RedirectResponse
    {
        $this->assertLeader($request->user(),$team); $this->assertUnlocked($team);
        foreach($team->members()->where('user_id','!=',$team->leader_id)->get() as $member) UserNotification::create(['user_id'=>$member->user_id,'type'=>'team_removed','message'=>'Team '.$team->name.' was disbanded.','link'=>route('competitions.show',$team->competition->slug)]);
        $team->update(['status'=>'disbanded']); $team->members()->update(['status'=>'removed']);
        return redirect()->route('competitions')->with('status','Team disbanded.');
    }

    private function assertJoinable(User $user, Competition $competition): void
    {
        abort_unless($competition->status==='published' && $competition->competition_status==='open',422,'Registration is not open for this competition.');
        abort_if(!$user->is_active || $user->isAdmin(),403);
        abort_if($user->organizations()->whereKey($competition->organization_id)->exists(),422,"Members of the hosting organization can't participate.");
    }
    private function assertUnlocked(CompetitionTeam $team): void
    {
        $competition=$team->competition;
        abort_if(($competition->registration_deadline ?? $competition->registration_closes_at)?->isPast(),422,'Team changes are locked after the registration deadline.');
        abort_unless($team->status==='forming',422,'This team is already submitted or disbanded.');
    }
    private function assertLeader(User $user, CompetitionTeam $team): void { abort_unless($team->leader_id===$user->id,403); }
    private function assertMember(User $user, CompetitionTeam $team): void { abort_unless($team->leader_id===$user->id || $team->members()->where('user_id',$user->id)->whereIn('status',['accepted','invited'])->exists(),403); }

    private function validatedParticipantData(Request $request, Competition $competition): array
    {
        $data=$request->validate([
            'name'=>['required','string','max:120'],'email'=>['required','email','max:255',Rule::in([$request->user()->email])],'university'=>['required','string','max:255'],
            'student_id'=>['required','string','max:100'],'phone'=>['required','string','max:40'],
            'confirmed_requirements'=>['nullable','array'],'confirmed_requirements.*'=>['integer','min:0'],
        ]);
        $required=array_keys([...$competition->eligibility_items,...$competition->requirement_items]);
        $accepted=collect($request->input('confirmed_requirements',[]))->map(fn($id)=>(int)$id)->sort()->values()->all();
        abort_unless($required===$accepted,422,'Confirm every listed requirement before continuing.');
        return [
            'name'=>$data['name'],'email'=>$data['email'],'university'=>$data['university'],
            'student_id'=>$data['student_id'],'phone'=>$data['phone'],
        ];
    }
}
