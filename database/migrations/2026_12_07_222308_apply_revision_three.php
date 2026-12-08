<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration {
    private array $categories = [
        'Data Analytics','Data Science','Capture the Flag (CTF)','Competitive Programming','Machine Learning',
        'Artificial Intelligence','Computer Vision','Natural Language Processing','Web Development','Mobile App Development',
        'Game Development','UI/UX Design','Cybersecurity','Cloud Computing','Internet of Things','Robotics','Hackathon',
        'Software Engineering','Blockchain','IT Business Case',
    ];

    public function up(): void
    {
        $this->collapseCompetitionContent();
        $this->replaceCategories();
        $this->keepOldestOrganizationMembership();

        DB::table('users')->where('role','!=','admin')->update(['role'=>'student']);
        Schema::table('organization_members', function (Blueprint $table): void {
            $table->unique('user_id','organization_members_user_unique');
        });

        Schema::table('competitions', function (Blueprint $table): void {
            $table->renameColumn('rules','requirements');
            $table->string('official_form_url')->nullable();
            $table->dropColumn(['summary','level']);
        });
        if (Schema::hasTable('registrations') && Schema::hasColumn('registrations','document_path')) {
            Schema::table('registrations', fn (Blueprint $table) => $table->dropColumn('document_path'));
        }
        if (Schema::hasTable('competition_team_members') && Schema::hasColumn('competition_team_members','document_path')) {
            Schema::table('competition_team_members', fn (Blueprint $table) => $table->dropColumn('document_path'));
        }
        Schema::dropIfExists('competition_stages');
        Schema::dropIfExists('competition_prizes');
        Schema::dropIfExists('competition_requirements');
    }

    private function collapseCompetitionContent(): void
    {
        $requirements = Schema::hasTable('competition_requirements')
            ? DB::table('competition_requirements')->orderBy('competition_id')->orderBy('sort_order')->get()->groupBy('competition_id')
            : collect();
        $prizes = Schema::hasTable('competition_prizes')
            ? DB::table('competition_prizes')->orderBy('competition_id')->orderBy('sort_order')->get()->groupBy('competition_id')
            : collect();

        foreach (DB::table('competitions')->get() as $competition) {
            $rows = $requirements->get($competition->id, collect());
            $eligibility = collect([$competition->eligibility])
                ->merge($rows->where('type','eligibility')->pluck('text'))
                ->map(fn ($text) => trim((string) $text))->filter()->unique()->values()->all();
            $rules = collect([$competition->rules])
                ->merge($rows->where('type','rule')->pluck('text'))
                ->merge($rows->where('type','document')->pluck('text'))
                ->map(fn ($text) => trim((string) $text))->filter()->unique()->values()->all();
            $prize = trim((string) $competition->prize_description);
            if ($prize === '') {
                $prize = $prizes->get($competition->id, collect())->map(function ($row): string {
                    return trim($row->rank_label.($row->description ? ': '.$row->description : ''));
                })->filter()->implode('; ');
            }
            DB::table('competitions')->where('id',$competition->id)->update([
                'eligibility'=>implode("\n",$eligibility), 'rules'=>implode("\n",$rules), 'prize_description'=>$prize,
            ]);
        }
    }

    private function replaceCategories(): void
    {
        $oldCategoryNames = DB::table('categories')->pluck('name','id');
        $oldPreferences = DB::table('user_categories')->get()->map(function ($row) use ($oldCategoryNames): array {
            return ['user_id'=>$row->user_id,'old_name'=>$oldCategoryNames[$row->category_id] ?? ''];
        });
        DB::table('user_categories')->delete();
        DB::table('competitions')->update(['category_id'=>null]);
        DB::table('categories')->delete();

        $ids=[];
        foreach ($this->categories as $name) {
            $slug=$name === 'UI/UX Design' ? 'ui-ux-design' : Str::slug($name);
            $ids[$slug]=DB::table('categories')->insertGetId(['name'=>$name,'slug'=>$slug,'created_at'=>now(),'updated_at'=>now()]);
        }
        foreach (DB::table('competitions')->get(['id','title']) as $competition) {
            $title=mb_strtolower($competition->title);
            $slug=match(true) {
                str_contains($title,'design') => 'ui-ux-design',
                str_contains($title,'ai') => 'artificial-intelligence',
                str_contains($title,'sustainable') || str_contains($title,'city') => 'data-analytics',
                default => 'software-engineering',
            };
            DB::table('competitions')->where('id',$competition->id)->update(['category_id'=>$ids[$slug]]);
        }
        $preferenceMap=[
            'technology'=>'artificial-intelligence','design'=>'ui-ux-design','science'=>'data-science',
            'climate'=>'data-analytics','social-impact'=>'it-business-case',
        ];
        foreach ($oldPreferences as $preference) {
            $oldSlug=Str::slug($preference['old_name']);
            $newSlug=$preferenceMap[$oldSlug] ?? 'software-engineering';
            if (isset($ids[$newSlug])) DB::table('user_categories')->insertOrIgnore([
                'user_id'=>$preference['user_id'],'category_id'=>$ids[$newSlug],'created_at'=>now(),'updated_at'=>now(),
            ]);
        }
    }

    private function keepOldestOrganizationMembership(): void
    {
        $memberships=DB::table('organization_members')->orderBy('created_at')->orderBy('id')->get()->groupBy('user_id');
        foreach ($memberships as $userId=>$rows) {
            foreach ($rows->slice(1) as $row) {
                DB::table('admin_logs')->insert([
                    'admin_id'=>null,'action'=>'organizer_membership_revoked','target_type'=>'user','target_id'=>$userId,
                    'details'=>json_encode(['organization_id'=>$row->organization_id,'reason'=>'Revision 3: retained the oldest organization membership.'],JSON_UNESCAPED_UNICODE),
                    'created_at'=>now(),'updated_at'=>now(),
                ]);
                DB::table('organization_members')->where('id',$row->id)->delete();
            }
        }
    }

    public function down(): void
    {
        Schema::table('organization_members', fn (Blueprint $table) => $table->dropUnique('organization_members_user_unique'));
        Schema::table('competitions', function (Blueprint $table): void {
            $table->renameColumn('requirements','rules');
            $table->string('summary',280)->nullable(); $table->string('level')->nullable(); $table->dropColumn('official_form_url');
        });
        Schema::create('competition_requirements', function (Blueprint $table): void {
            $table->id(); $table->foreignId('competition_id')->constrained()->cascadeOnDelete(); $table->string('type'); $table->text('text'); $table->unsignedInteger('sort_order')->default(0); $table->timestamps();
        });
        Schema::create('competition_prizes', function (Blueprint $table): void {
            $table->id(); $table->foreignId('competition_id')->constrained()->cascadeOnDelete(); $table->string('rank_label'); $table->text('description')->nullable(); $table->unsignedInteger('sort_order')->default(0); $table->timestamps();
        });
        Schema::create('competition_stages', function (Blueprint $table): void {
            $table->id(); $table->foreignId('competition_id')->constrained()->cascadeOnDelete(); $table->string('title'); $table->timestamp('starts_at')->nullable(); $table->timestamp('ends_at')->nullable(); $table->unsignedInteger('sort_order')->default(0); $table->timestamps();
        });
        Schema::table('registrations', fn (Blueprint $table) => $table->string('document_path')->nullable());
        Schema::table('competition_team_members', fn (Blueprint $table) => $table->string('document_path')->nullable());
    }
};
