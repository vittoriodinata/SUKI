<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('competitions', function (Blueprint $table): void {
            $table->timestamp('registration_deadline')->nullable()->index();
            $table->string('mode')->nullable();
            $table->string('location')->nullable();
            $table->string('level')->nullable();
            $table->decimal('fee', 10, 2)->nullable()->default(0);
            $table->unsignedSmallInteger('min_team_size')->nullable();
            $table->unsignedSmallInteger('max_team_size')->nullable();
            $table->string('guidebook_url')->nullable();
            $table->string('contact_email')->nullable();
            $table->index(['status', 'registration_deadline']);
        });
        Schema::create('competition_requirements', function (Blueprint $table): void {
            $table->id(); $table->foreignId('competition_id')->constrained()->cascadeOnDelete();
            $table->string('type'); $table->text('text'); $table->unsignedInteger('sort_order')->default(0); $table->timestamps();
            $table->index(['competition_id', 'type', 'sort_order']);
        });
        Schema::create('competition_prizes', function (Blueprint $table): void {
            $table->id(); $table->foreignId('competition_id')->constrained()->cascadeOnDelete();
            $table->string('rank_label'); $table->text('description')->nullable(); $table->unsignedInteger('sort_order')->default(0); $table->timestamps();
        });
        Schema::create('competition_stages', function (Blueprint $table): void {
            $table->id(); $table->foreignId('competition_id')->constrained()->cascadeOnDelete();
            $table->string('title'); $table->timestamp('starts_at')->nullable(); $table->timestamp('ends_at')->nullable(); $table->unsignedInteger('sort_order')->default(0); $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('competition_stages'); Schema::dropIfExists('competition_prizes'); Schema::dropIfExists('competition_requirements');
        Schema::table('competitions', function (Blueprint $table): void {
            $table->dropIndex(['status', 'registration_deadline']); $table->dropIndex(['registration_deadline']);
            $table->dropColumn(['registration_deadline','mode','location','level','fee','min_team_size','max_team_size','guidebook_url','contact_email']);
        });
    }
};
