<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void { Schema::table('competitions',fn(Blueprint $table)=>$table->timestamp('announcement_at')->nullable()); }
    public function down(): void { Schema::table('competitions',fn(Blueprint $table)=>$table->dropColumn('announcement_at')); }
};
