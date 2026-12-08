<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Competition;
use App\Models\Organization;
use App\Models\Registration;
use App\Models\User;
use App\Models\UserNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DeadlineReminderCommandTest extends TestCase
{
    use RefreshDatabase;

    private function fixture(): array
    {
        $this->travelTo(now('Asia/Jakarta')->setTime(10,0));
        $organization=Organization::create(['name'=>'Reminder Host','slug'=>'reminder-host','type'=>'university','contact_email'=>'host@example.test','verified_at'=>now()]);
        $category=Category::create(['name'=>'Technology','slug'=>'technology']);
        $other=Category::create(['name'=>'Design','slug'=>'design']);
        $competition=Competition::create([
            'organization_id'=>$organization->id,'title'=>'Tomorrow Challenge','slug'=>'tomorrow-challenge','description'=>'Reminder test competition',
            'category_id'=>$category->id,'status'=>'published','published_at'=>now(),'registration_opens_at'=>now()->subDay(),
            'registration_closes_at'=>now()->addDay()->setTime(23,59),'registration_deadline'=>now()->addDay()->setTime(23,59),
            'starts_at'=>now()->addDays(2),'ends_at'=>now()->addDays(3),'participation_type'=>'individual','fee'=>0,
        ]);
        return [$competition,$category,$other,$organization];
    }

    public function test_matching_preferred_category_receives_a_reminder(): void
    {
        [$competition,$category]=$this->fixture();
        $user=User::factory()->create(['role'=>'student','is_active'=>true]); $user->preferredCategories()->attach($category);
        $this->artisan('reminders:send-deadline')->assertSuccessful();
        $this->assertDatabaseHas('notifications',['user_id'=>$user->id,'type'=>'deadline_reminder','link'=>route('competitions.show',$competition->slug)]);
    }

    public function test_non_matching_category_is_not_notified(): void
    {
        [$competition,,$other]=$this->fixture();
        $user=User::factory()->create(['role'=>'student','is_active'=>true]); $user->preferredCategories()->attach($other);
        $this->artisan('reminders:send-deadline')->assertSuccessful();
        $this->assertDatabaseMissing('notifications',['user_id'=>$user->id,'type'=>'deadline_reminder']);
    }

    public function test_already_registered_user_is_skipped(): void
    {
        [$competition,$category]=$this->fixture();
        $user=User::factory()->create(['role'=>'student','is_active'=>true]); $user->preferredCategories()->attach($category);
        Registration::create(['user_id'=>$user->id,'competition_id'=>$competition->id,'status'=>'confirmed','registered_at'=>now()]);
        $this->artisan('reminders:send-deadline')->assertSuccessful();
        $this->assertDatabaseMissing('notifications',['user_id'=>$user->id,'type'=>'deadline_reminder']);
    }

    public function test_running_the_command_twice_sends_only_once(): void
    {
        [, $category]=$this->fixture();
        $user=User::factory()->create(['role'=>'student','is_active'=>true]); $user->preferredCategories()->attach($category);
        $this->artisan('reminders:send-deadline')->assertSuccessful();
        $this->artisan('reminders:send-deadline')->assertSuccessful();
        $this->assertSame(1,UserNotification::where('user_id',$user->id)->where('type','deadline_reminder')->count());
    }
}
