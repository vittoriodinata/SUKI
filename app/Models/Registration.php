<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Registration extends Model
{
    protected $fillable = ['user_id', 'competition_id', 'status', 'registered_at', 'team_id', 'form_data'];

    protected function casts(): array { return ['registered_at' => 'datetime', 'form_data' => 'array']; }

    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function competition(): BelongsTo { return $this->belongsTo(Competition::class); }
    public function team(): BelongsTo { return $this->belongsTo(CompetitionTeam::class,'team_id'); }
    public function winners(): \Illuminate\Database\Eloquent\Relations\HasMany { return $this->hasMany(Winner::class); }
}
