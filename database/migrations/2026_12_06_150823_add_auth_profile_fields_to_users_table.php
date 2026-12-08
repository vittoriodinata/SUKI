<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('users', 'role')) {
            Schema::table('users', function (Blueprint $table): void {
                $table->string('role')->default('student')->index();
            });
        }

        if (! Schema::hasColumn('users', 'google_id')) {
            Schema::table('users', function (Blueprint $table): void {
                $table->string('google_id')->nullable()->unique();
            });
        }

        foreach (['avatar_url' => 'string', 'university' => 'string', 'student_id' => 'string', 'major' => 'string', 'bio' => 'text', 'is_active' => 'boolean'] as $column => $type) {
            if (Schema::hasColumn('users', $column)) {
                continue;
            }

            Schema::table('users', function (Blueprint $table) use ($column, $type): void {
                if ($type === 'text') {
                    $table->text($column)->nullable();
                } elseif ($type === 'boolean') {
                    $table->boolean($column)->default(true);
                } else {
                    $table->string($column)->nullable();
                }
            });
        }
    }

    public function down(): void
    {
        foreach (['role', 'google_id', 'avatar_url', 'university', 'student_id', 'major', 'bio', 'is_active'] as $column) {
            if (Schema::hasColumn('users', $column)) {
                Schema::table('users', function (Blueprint $table) use ($column): void {
                    $table->dropColumn($column);
                });
            }
        }
    }
};
