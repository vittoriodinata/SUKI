<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $table): void {
            $table->id(); $table->string('name')->unique(); $table->string('slug')->unique(); $table->timestamps();
        });
        Schema::create('user_categories', function (Blueprint $table): void {
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('category_id')->constrained()->cascadeOnDelete();
            $table->timestamps(); $table->primary(['user_id', 'category_id']);
        });
        Schema::table('competitions', function (Blueprint $table): void {
            $table->foreignId('category_id')->nullable()->after('category')->constrained('categories')->nullOnDelete();
            $table->index(['organization_id', 'status', 'created_at'], 'competitions_org_status_created_idx');
        });
        Schema::create('organizer_applications', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('organization_id')->nullable()->constrained()->nullOnDelete();
            $table->string('status')->default('pending')->index();
            $table->string('work_email')->nullable(); $table->string('proof_path');
            $table->string('organization_name')->nullable(); $table->string('organization_website')->nullable();
            $table->string('organization_type')->nullable(); $table->string('organization_document_path')->nullable();
            $table->text('rejection_reason')->nullable(); $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable(); $table->timestamps();
            $table->index(['user_id', 'status']);
        });
        Schema::create('winners', function (Blueprint $table): void {
            $table->id(); $table->foreignId('competition_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name'); $table->string('university')->nullable(); $table->string('team_name')->nullable();
            $table->json('members')->nullable(); $table->unsignedSmallInteger('rank'); $table->string('label')->nullable();
            $table->string('field')->nullable(); $table->string('award')->nullable(); $table->timestamp('announced_at')->nullable(); $table->timestamps();
            $table->index(['competition_id', 'rank']);
        });
        Schema::create('notifications', function (Blueprint $table): void {
            $table->id(); $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('type')->index(); $table->text('message'); $table->string('link')->nullable();
            $table->timestamp('read_at')->nullable()->index(); $table->timestamps(); $table->index(['user_id', 'read_at']);
        });
        Schema::create('admin_logs', function (Blueprint $table): void {
            $table->id(); $table->foreignId('admin_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action')->index(); $table->string('target_type'); $table->unsignedBigInteger('target_id')->nullable();
            $table->json('details')->nullable(); $table->string('ip_address', 45)->nullable(); $table->timestamps();
            $table->index(['created_at', 'action']); $table->index(['target_type', 'target_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('admin_logs'); Schema::dropIfExists('notifications'); Schema::dropIfExists('winners');
        Schema::dropIfExists('organizer_applications');
        Schema::table('competitions', function (Blueprint $table): void { $table->dropIndex('competitions_org_status_created_idx'); $table->dropConstrainedForeignId('category_id'); });
        Schema::dropIfExists('user_categories'); Schema::dropIfExists('categories');
    }
};
