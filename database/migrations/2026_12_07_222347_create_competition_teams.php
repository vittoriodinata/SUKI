
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {

    public function up(): void
    {
        Schema::create('teams', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('competition_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->string('name');

            $table->foreignId('leader_id')
                ->constrained('users')
                ->cascadeOnDelete();

            $table->string('invite_code')->unique();
            $table->string('status')->default('forming')->index();
            $table->timestamps();

            $table->index(['competition_id', 'status']);
        });

        Schema::create('competition_team_members', function (Blueprint $table): void {
            $table->id();

            $table->foreignId('team_id')
                ->constrained('teams')
                ->cascadeOnDelete();

            $table->foreignId('competition_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->foreignId('user_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->string('status')->default('invited');
            $table->timestamp('joined_at')->nullable();
            $table->timestamps();

            $table->unique(['competition_id', 'user_id']);
            $table->index(['team_id', 'status']);
        });

        Schema::table('registrations', function (Blueprint $table): void {
            $table->foreignId('team_id')
                ->nullable()
                ->constrained('teams')
                ->nullOnDelete();

            $table->string('status')->default('confirmed')->change();
        });

        Schema::table('winners', function (Blueprint $table): void {
            $table->foreignId('registration_id')
                ->nullable()
                ->constrained(
                    table: 'registrations',
                    indexName: 'winners_registration_id_foreign'
                )
                ->nullOnDelete();
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->string('phone')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('winners', function (Blueprint $table): void {
            $table->dropForeign('winners_registration_id_foreign');
            $table->dropColumn('registration_id');
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn('phone');
        });

        Schema::table('registrations', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('team_id');
        });

        Schema::dropIfExists('competition_team_members');
        Schema::dropIfExists('teams');
    }
};
