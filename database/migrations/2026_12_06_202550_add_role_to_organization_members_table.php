<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('organization_members', 'membership_role')) {
            Schema::table('organization_members', function (Blueprint $table): void {
                $table->string('membership_role')->default('manager');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('organization_members', 'membership_role')) {
            Schema::table('organization_members', function (Blueprint $table): void {
                $table->dropColumn('membership_role');
            });
        }
    }
};
