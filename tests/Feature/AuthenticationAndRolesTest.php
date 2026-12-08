<?php

namespace Tests\Feature;

use App\Models\Competition;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as GoogleUser;
use Mockery;
use Tests\TestCase;

class AuthenticationAndRolesTest extends TestCase
{
    use RefreshDatabase;

    public function test_auth_and_profile_forms_render(): void
    {
        $this->get(route('login'))->assertOk()->assertSee('Continue with Google')->assertSee('Show password');
        $this->get(route('register'))->assertOk()->assertSee('Create your student account');

        $student = User::factory()->create(['role' => User::ROLE_STUDENT, 'is_active' => true]);
        $this->actingAs($student)->get(route('profile.edit'))->assertOk()->assertSee($student->email);
    }

    public function test_student_can_register_login_and_logout(): void
    {
        $response = $this->post('/register', [
            'name' => 'Taylor Student',
            'email' => 'Taylor@Example.com',
            'university' => 'Example University',
            'password' => 'StrongPassword123',
            'password_confirmation' => 'StrongPassword123',
        ]);

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', ['email' => 'taylor@example.com', 'role' => 'student']);
        $this->assertTrue(password_verify('StrongPassword123', User::where('email', 'taylor@example.com')->firstOrFail()->password));

        $this->post('/logout')->assertRedirect(route('home'));
        $this->assertGuest();

        $this->post('/login', ['email' => 'TAYLOR@EXAMPLE.COM', 'password' => 'StrongPassword123'])
            ->assertRedirect(route('dashboard'));
        $this->assertAuthenticated();
    }

    public function test_registration_requires_confirmed_strong_password_and_never_accepts_a_role(): void
    {
        $this->post('/register', [
            'name' => 'New User',
            'email' => 'new@example.com',
            'role' => 'admin',
            'password' => 'short',
            'password_confirmation' => 'different',
        ])->assertSessionHasErrors(['password']);

        $this->assertDatabaseMissing('users', ['email' => 'new@example.com']);
    }

    public function test_admin_and_organizer_routes_reject_other_roles(): void
    {
        $student = User::factory()->create(['role' => User::ROLE_STUDENT, 'is_active' => true]);
        $this->actingAs($student)->get(route('admin.dashboard'))->assertForbidden();
        $this->actingAs($student)->get(route('organizer.dashboard'))->assertForbidden();

        $admin = User::factory()->create(['role' => User::ROLE_ADMIN, 'is_active' => true]);
        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk();

        $this->actingAs($admin)->post(route('admin.users.store'), [
            'name' => 'Organizer User',
            'email' => 'organizer@example.com',
            'password' => 'OrganizerPassword123',
            'password_confirmation' => 'OrganizerPassword123',
            'role' => User::ROLE_ORGANIZER,
        ])->assertSessionHasErrors(['role']);

        $organization = Organization::create([
            'name' => 'Test University', 'slug' => 'test-university', 'type' => 'university',
            'contact_email' => 'contact@example.com',
        ]);

        $organizer = User::factory()->create(['name'=>'Organizer User','email'=>'organizer@example.com','role'=>User::ROLE_STUDENT,'is_active'=>true]);
        $organizer->organizations()->attach($organization->id,['membership_role'=>'manager']);
        $this->actingAs($organizer)->get(route('organizer.dashboard'))->assertOk();
        $this->actingAs($organizer)->get(route('admin.dashboard'))->assertForbidden();
    }

    public function test_organizer_can_only_edit_competitions_in_an_assigned_organization(): void
    {
        $assigned = Organization::create(['name' => 'Assigned Org', 'slug' => 'assigned-org', 'type' => 'university', 'contact_email' => 'a@example.com']);
        $other = Organization::create(['name' => 'Other Org', 'slug' => 'other-org', 'type' => 'university', 'contact_email' => 'b@example.com']);
        $organizer = User::factory()->create(['role' => User::ROLE_ORGANIZER, 'is_active' => true]);
        $organizer->organizations()->attach($assigned->id, ['membership_role' => 'manager']);
        $competition = Competition::create([
            'organization_id' => $other->id, 'created_by' => $organizer->id, 'title' => 'Restricted Event',
            'slug' => 'restricted-event', 'description' => 'Description', 'participation_type' => 'individual', 'status' => 'draft',
        ]);

        $this->actingAs($organizer)->get(route('organizer.competitions.edit', $competition))->assertForbidden();
    }

    public function test_google_oauth_fails_closed_without_credentials(): void
    {
        config(['services.google.client_id' => null, 'services.google.client_secret' => null]);

        $this->get(route('google.redirect'))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('google');
    }

    public function test_verified_google_callback_creates_a_student_account(): void
    {
        $googleUser = GoogleUser::fake([
            'id' => 'google-subject-42',
            'name' => 'Google Student',
            'email' => 'google.student@example.com',
            'email_verified' => true,
            'avatar' => 'https://example.test/avatar.png',
        ]);
        $provider = Mockery::mock();
        $provider->shouldReceive('user')->once()->andReturn($googleUser);
        Socialite::shouldReceive('driver')->once()->with('google')->andReturn($provider);

        $this->get(route('google.callback'))->assertRedirect(route('dashboard'));

        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', [
            'email' => 'google.student@example.com',
            'google_id' => 'google-subject-42',
            'role' => User::ROLE_STUDENT,
        ]);
    }

    public function test_student_can_register_for_an_open_published_competition(): void
    {
        $organization = Organization::create([
            'name' => 'Open University', 'slug' => 'open-university', 'type' => 'university',
            'contact_email' => 'contact@open.example',
        ]);
        $competition = Competition::create([
            'organization_id' => $organization->id, 'title' => 'Open Challenge', 'slug' => 'open-challenge',
            'description' => 'Build a useful project.', 'participation_type' => 'individual', 'status' => 'published',
        ]);
        $student = User::factory()->create(['role' => User::ROLE_STUDENT, 'is_active' => true]);

        $this->actingAs($student)
            ->post(route('competitions.register', $competition->slug), [
                'name'=>$student->name,'email'=>$student->email,'university'=>'Open University','student_id'=>'OPEN-1','phone'=>'0812345678',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('registrations', [
            'user_id' => $student->id,
            'competition_id' => $competition->id,
            'status' => 'confirmed',
        ]);

        $this->get(route('student.dashboard'))->assertOk()->assertSee('Open Challenge');
        $this->get(route('organizer.competitions.registrations', $competition))->assertForbidden();
    }

    public function test_admin_can_publish_an_organizer_draft(): void
    {
        $organization = Organization::create([
            'name' => 'Publishing University', 'slug' => 'publishing-university', 'type' => 'university',
            'contact_email' => 'contact@publishing.example',
        ]);
        $organizer = User::factory()->create(['role' => User::ROLE_ORGANIZER, 'is_active' => true]);
        $organizer->organizations()->attach($organization->id, ['membership_role' => 'manager']);
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN, 'is_active' => true]);

        $this->actingAs($organizer)->post(route('organizer.competitions.store'), [
            'organization_id' => $organization->id,
            'title' => 'Organizer Draft',
            'description' => 'A meaningful challenge for students.',
            'participation_type' => 'individual',
        ])->assertRedirect(route('organizer.dashboard'));

        $competition = Competition::where('slug', 'organizer-draft')->firstOrFail();
        $this->assertSame('draft', $competition->status);
        $this->actingAs($admin)->patch(route('admin.competitions.status', $competition), ['status' => 'published'])
            ->assertRedirect();
        $this->assertDatabaseHas('competitions', ['id' => $competition->id, 'status' => 'published']);
    }
}
