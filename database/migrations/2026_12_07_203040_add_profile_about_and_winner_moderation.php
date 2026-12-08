<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->string('avatar_path')->nullable();
        });

        Schema::table('winners', function (Blueprint $table): void {
            $table->boolean('is_hidden')->default(false)->index();
            $table->softDeletes();
            $table->unique(['competition_id', 'user_id'], 'winners_competition_user_unique');
        });

        Schema::create('site_settings', function (Blueprint $table): void {
            $table->string('key')->primary();
            $table->text('value');
            $table->timestamps();
        });

        Schema::create('team_members', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('title')->nullable();
            $table->text('bio')->nullable();
            $table->string('avatar_path')->nullable();
            $table->unsignedInteger('sort_order')->default(0)->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('team_members');
        Schema::dropIfExists('site_settings');
        Schema::table('winners', function (Blueprint $table): void {
            $table->dropUnique('winners_competition_user_unique');
            $table->dropSoftDeletes();
            $table->dropIndex(['is_hidden']);
            $table->dropColumn('is_hidden');
        });
        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn('avatar_path');
        });
    }
};
