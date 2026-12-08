<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration {
    public function up(): void
    {
        if (Schema::hasColumn('competitions', 'category')) {
            $categoryNames = DB::table('competitions')->whereNotNull('category')->distinct()->pluck('category');
            foreach ($categoryNames as $rawName) {
                $name = trim((string) $rawName);
                if ($name === '') continue;
                $category = DB::table('categories')->whereRaw('LOWER(name) = ?', [mb_strtolower($name)])->first(['id']);
                if (! $category) {
                    $base = Str::slug($name) ?: 'category'; $slug = $base; $suffix = 2;
                    while (DB::table('categories')->where('slug', $slug)->exists()) $slug = $base.'-'.$suffix++;
                    $id = DB::table('categories')->insertGetId(['name'=>$name,'slug'=>$slug,'created_at'=>now(),'updated_at'=>now()]);
                } else { $id = $category->id; }
                DB::table('competitions')->whereRaw('LOWER(TRIM(category)) = ?', [mb_strtolower($name)])->update(['category_id'=>$id]);
            }
            Schema::table('competitions', function (Blueprint $table): void { $table->dropColumn('category'); });
        }
        DB::table('users')->where('role','organizer')->update(['role'=>'student']);
    }

    public function down(): void
    {
        Schema::table('competitions', function (Blueprint $table): void { $table->string('category')->nullable(); });
        foreach (DB::table('competitions')->whereNotNull('category_id')->get(['id','category_id']) as $competition) {
            $name = DB::table('categories')->where('id',$competition->category_id)->value('name');
            DB::table('competitions')->where('id',$competition->id)->update(['category'=>$name]);
        }
        DB::table('users')->whereIn('id', DB::table('organization_members')->select('user_id'))->where('role','student')->update(['role'=>'organizer']);
    }
};
