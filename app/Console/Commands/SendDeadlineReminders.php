<?php

namespace App\Console\Commands;

use App\Models\Competition;
use App\Models\User;
use App\Models\UserNotification;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class SendDeadlineReminders extends Command
{
    protected $signature = 'reminders:send-deadline';
    protected $description = 'Notify users with matching interests one day before registration closes';

    public function handle(): int
    {
        $tomorrow = now('Asia/Jakarta')->addDay()->toDateString();
        $competitions = Competition::query()->where('status','published')
            ->whereDate(DB::raw('COALESCE(registration_deadline, registration_closes_at)'),$tomorrow)
            ->get()->filter(fn (Competition $competition) => $competition->competition_status === 'open');
        $sent = 0;

        foreach ($competitions as $competition) {
            $categoryIds = $competition->category_id ? [$competition->category_id] : [];
            if ($categoryIds === []) continue;
            $users = User::query()->where('is_active',true)
                ->whereHas('preferredCategories', fn ($query) => $query->whereIn('categories.id',$categoryIds))
                ->whereDoesntHave('registrations', fn ($query) => $query->where('competition_id',$competition->id)->where('status','!=','cancelled'))
                ->whereDoesntHave('organizations', fn ($query) => $query->whereKey($competition->organization_id))
                ->get();
            foreach ($users as $user) {
                $created=DB::transaction(function() use($user,$competition){
                    $now=now('Asia/Jakarta');
                    $inserted=DB::table('deadline_reminders')->insertOrIgnore(['user_id'=>$user->id,'competition_id'=>$competition->id,'sent_at'=>$now,'created_at'=>$now,'updated_at'=>$now]);
                    if(!$inserted) return false;
                    UserNotification::create(['user_id'=>$user->id,'type'=>'deadline_reminder','message'=>'Registration for '.$competition->title.' closes tomorrow.','link'=>route('competitions.show',$competition->slug)]);
                    return true;
                });
                if($created) $sent++;
            }
        }
        $this->info("Sent {$sent} deadline reminder(s).");
        return self::SUCCESS;
    }
}
