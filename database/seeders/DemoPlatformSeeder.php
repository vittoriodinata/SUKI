<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Competition;
use App\Models\OrganizerApplication;
use App\Models\Organization;
use App\Models\Registration;
use App\Models\User;
use App\Models\Winner;
use App\Models\UserNotification;
use App\Models\SiteSetting;
use App\Models\TeamMember;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

class DemoPlatformSeeder extends Seeder
{
    public function run(): void
    {
        $binus = Organization::firstOrCreate(['slug'=>'binus-university'], ['name'=>'BINUS University','type'=>'university','description'=>'A sample partner university.','contact_email'=>'contact@binus.example','verified_at'=>now()]);
        $futureLab = Organization::firstOrCreate(['slug'=>'global-futures-lab'], ['name'=>'Global Futures Lab','type'=>'research','description'=>'A sample research organization.','contact_email'=>'hello@futures.example','website_url'=>'https://example.org','verified_at'=>now()]);
        $student = User::firstOrCreate(['email'=>'student@suki.test'], ['name'=>'Suki Student','password'=>'Password12345!','role'=>User::ROLE_STUDENT,'university'=>'BINUS University','student_id'=>'SUKI-1001','is_active'=>true,'email_verified_at'=>now()]);
        $organizer = User::firstOrCreate(['email'=>'organizer@suki.test'], ['name'=>'Suki Organizer','password'=>'Password12345!','role'=>User::ROLE_STUDENT,'university'=>'BINUS University','is_active'=>true,'email_verified_at'=>now()]);
        $applicant = User::firstOrCreate(['email'=>'applicant@suki.test'], ['name'=>'Suki Applicant','password'=>'Password12345!','role'=>User::ROLE_STUDENT,'university'=>'BINUS University','is_active'=>true,'email_verified_at'=>now()]);
        $rejectedApplicant = User::firstOrCreate(['email'=>'reapply@suki.test'], ['name'=>'Suki Reapplicant','password'=>'Password12345!','role'=>User::ROLE_STUDENT,'university'=>'BINUS University','is_active'=>true,'email_verified_at'=>now()]);
        $organizer->organizations()->sync([$futureLab->id=>['membership_role'=>'manager']]);
        $category = Category::where('slug','artificial-intelligence')->firstOrFail();
        $design = Category::where('slug','ui-ux-design')->firstOrFail();
        $student->preferredCategories()->syncWithoutDetaching([$category->id]);

        $competition = Competition::updateOrCreate(['slug'=>'ai-for-social-good-demo'], [
            'organization_id'=>$futureLab->id,'created_by'=>$organizer->id,'title'=>'AI for Social Good Challenge','description'=>'A seeded competition record for trying the public browse, registration, and organizer workflows.','requirements'=>'Submit an original project and a short impact statement.','eligibility'=>'Currently enrolled university students','category_id'=>$category->id,'prize_description'=>'Rp 75.000.000 + certificates','participation_type'=>'team','team_size_min'=>2,'team_size_max'=>5,'min_team_size'=>2,'max_team_size'=>5,'registration_opens_at'=>now()->subDay(),'registration_closes_at'=>now()->addMonths(3),'registration_deadline'=>now()->addMonths(3),'starts_at'=>now()->addMonths(4),'ends_at'=>now()->addMonths(5),'announcement_at'=>now()->addMonths(5)->addWeek(),'status'=>'published','published_at'=>now(),'mode'=>'hybrid','location'=>'Jakarta and online','fee'=>0,'guidebook_url'=>'https://example.org/ai-guide','external_url'=>'https://example.org/ai','official_form_url'=>'https://forms.example.org/ai-registration','contact_email'=>'hello@futures.example',
        ]);
        $designCompetition = Competition::updateOrCreate(['slug'=>'future-campus-designathon-demo'], [
            'organization_id'=>$binus->id,'created_by'=>null,'title'=>'Future Campus Designathon','description'=>'A seeded design competition for testing category discovery.','requirements'=>'Teams submit a prototype and rationale.','eligibility'=>'University students in Indonesia','category_id'=>$design->id,'prize_description'=>'Rp 30.000.000 + certificates','participation_type'=>'both','registration_opens_at'=>now()->subMonths(3),'registration_closes_at'=>now()->subMonths(2),'registration_deadline'=>now()->subMonths(2),'starts_at'=>now()->subMonths(2),'ends_at'=>now()->subDay(),'announcement_at'=>now()->subDay(),'status'=>'published','published_at'=>now()->subMonths(3),'mode'=>'offline','location'=>'BINUS University, Jakarta','fee'=>0,'min_team_size'=>2,'max_team_size'=>4,'guidebook_url'=>'https://example.org/design-guide','external_url'=>'https://example.org/design','contact_email'=>'contact@binus.example',
        ]);
        $reminderCompetition = Competition::updateOrCreate(['slug'=>'deadline-reminder-demo'], [
            'organization_id'=>$futureLab->id,'created_by'=>$organizer->id,'title'=>'Sustainable Cities Sprint','description'=>'A seeded open competition with a deadline tomorrow for reminder testing.','requirements'=>'Submit original work with a short implementation plan.','eligibility'=>'Currently enrolled university students','category_id'=>Category::where('slug','data-analytics')->value('id'),'prize_description'=>'Mentorship and grant awards','participation_type'=>'individual','registration_opens_at'=>now()->subDays(2),'registration_closes_at'=>now()->addDay()->setTime(23,59),'registration_deadline'=>now()->addDay()->setTime(23,59),'starts_at'=>now()->addDays(3),'ends_at'=>now()->addDays(10),'announcement_at'=>now()->addDays(11),'status'=>'published','published_at'=>now()->subDays(2),'mode'=>'online','location'=>null,'fee'=>0,'guidebook_url'=>'https://example.org/cities-guide','official_form_url'=>'https://forms.example.org/cities','contact_email'=>'hello@futures.example',
        ]);
        $reminderCompetition->update(['eligibility'=>'Currently enrolled university students','requirements'=>'Submit original work with a short implementation plan.']);
        Registration::updateOrCreate(['user_id'=>$student->id,'competition_id'=>$designCompetition->id], ['status'=>'confirmed','registered_at'=>now()]);
        Registration::where('user_id',$student->id)->where('competition_id',$competition->id)->delete();
        Winner::updateOrCreate(['competition_id'=>$designCompetition->id,'rank'=>1], ['registration_id'=>Registration::where('user_id',$student->id)->where('competition_id',$designCompetition->id)->value('id'),'user_id'=>$student->id,'name'=>$student->name,'university'=>$student->university,'team_name'=>null,'members'=>[$student->name],'label'=>'Champion','field'=>'Design','award'=>'$2,000','announced_at'=>now()]);
        Winner::where('competition_id',$competition->id)->where('name','Aisha Malik')->delete();

        $proofPath = 'organizer-applications/demo-affiliation-proof.pdf';
        if (! Storage::disk('local')->exists($proofPath)) Storage::disk('local')->put($proofPath, $this->samplePdf());
        $application = OrganizerApplication::firstOrCreate(['user_id'=>$applicant->id,'status'=>'pending'], ['organization_id'=>$binus->id,'work_email'=>'suki.applicant@binus.example','proof_path'=>$proofPath]);
        OrganizerApplication::firstOrCreate(['user_id'=>$rejectedApplicant->id,'status'=>'rejected'], ['organization_id'=>$binus->id,'work_email'=>'reapply@binus.example','proof_path'=>$proofPath,'rejection_reason'=>'Please provide current proof of affiliation.','reviewed_at'=>now()]);
        UserNotification::firstOrCreate(['user_id'=>$applicant->id,'type'=>'organizer_application_pending','message'=>'Your organizer application is waiting for manual review.'], ['link'=>route('organizer-applications.create')]);
        UserNotification::firstOrCreate(['user_id'=>$student->id,'type'=>'registration_confirmed','message'=>'Your seeded registration for '.$designCompetition->title.' is confirmed.'], ['link'=>route('competitions.show',$designCompetition->slug)]);
        foreach (User::where('role',User::ROLE_ADMIN)->where('is_active',true)->get() as $admin) UserNotification::firstOrCreate(['user_id'=>$admin->id,'type'=>'organizer_application','message'=>$applicant->name.' submitted an organizer application.'], ['link'=>route('admin.dashboard').'#applications']);

        $aboutDefaults = [
            'about_eyebrow'=>'About SUKI',
            'about_title'=>'Competition is better when everyone can belong.',
            'about_description'=>'SUKI is a platform where university students find meaningful challenges, build ideas, and connect with organizations.',
            'about_process_title'=>'A simple path from curiosity to impact.',
            'about_process_description'=>'Discover opportunities, join a challenge, and share the work you are proud of.',
            'about_step1_title'=>'Discover','about_step1_description'=>'Explore published competitions from verified organizations.',
            'about_step2_title'=>'Build','about_step2_description'=>'Join an opportunity that fits your interests and skills.',
            'about_step3_title'=>'Stand out','about_step3_description'=>'Share your work and celebrate the results.',
            'about_team_eyebrow'=>'Our team','about_team_title'=>'The people behind SUKI.',
            'about_partners_eyebrow'=>'Our partners','about_partners_title'=>'Organizations building with us.',
            'about_cta_title'=>'Start with a challenge.',
        ];
        foreach ($aboutDefaults as $key=>$value) SiteSetting::firstOrCreate(['key'=>$key], ['value'=>$value]);
        TeamMember::firstOrCreate(['name'=>'SUKI Platform Team'], ['title'=>'Platform and community','bio'=>'We connect students, universities, and organizations through competition.','sort_order'=>1]);
    }

    private function samplePdf(): string
    {
        $stream = "BT /F1 14 Tf 72 720 Td (SUKI demo affiliation proof) Tj ET";
        $objects = [
            "1 0 obj\n<< /Type /Catalog /Pages 2 0 R >>\nendobj\n",
            "2 0 obj\n<< /Type /Pages /Kids [3 0 R] /Count 1 >>\nendobj\n",
            "3 0 obj\n<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Resources << /Font << /F1 5 0 R >> >> /Contents 4 0 R >>\nendobj\n",
            "4 0 obj\n<< /Length ".strlen($stream)." >>\nstream\n".$stream."\nendstream\nendobj\n",
            "5 0 obj\n<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>\nendobj\n",
        ];
        $pdf = "%PDF-1.4\n"; $offsets = [0];
        foreach ($objects as $object) { $offsets[] = strlen($pdf); $pdf .= $object; }
        $xref = strlen($pdf); $pdf .= "xref\n0 6\n0000000000 65535 f \n";
        foreach (array_slice($offsets,1) as $offset) $pdf .= sprintf("%010d 00000 n \n", $offset);
        return $pdf."trailer\n<< /Size 6 /Root 1 0 R >>\nstartxref\n".$xref."\n%%EOF\n";
    }
}
