<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('deadline_reminders')) Schema::create('deadline_reminders', function (Blueprint $table): void {
            $table->id(); $table->foreignId('user_id')->constrained()->cascadeOnDelete(); $table->foreignId('competition_id')->constrained()->cascadeOnDelete();
            $table->timestamp('sent_at'); $table->timestamps(); $table->unique(['user_id','competition_id']);
        });
        Schema::table('registrations', function (Blueprint $table): void {
            if (!Schema::hasColumn('registrations','form_data')) $table->json('form_data')->nullable();
            if (!Schema::hasColumn('registrations','document_path')) $table->string('document_path')->nullable();
        });
        DB::table('registrations')->whereIn('status',['registered','accepted'])->update(['status'=>'confirmed']);
    }

    public function down(): void
    {
        Schema::table('registrations', function (Blueprint $table): void {
            if (Schema::hasColumn('registrations','form_data')) $table->dropColumn('form_data');
            if (Schema::hasColumn('registrations','document_path')) $table->dropColumn('document_path');
        });
        Schema::dropIfExists('deadline_reminders');
    }
};
