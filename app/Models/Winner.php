<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Winner extends Model
{
    use SoftDeletes;

    protected $fillable = ['competition_id','registration_id','user_id','name','university','team_name','members','rank','label','field','award','announced_at','is_hidden'];
    protected function casts(): array { return ['members' => 'array', 'rank' => 'integer', 'announced_at' => 'datetime', 'is_hidden' => 'boolean']; }
    public function competition(): BelongsTo { return $this->belongsTo(Competition::class); }
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function registration(): BelongsTo { return $this->belongsTo(Registration::class); }
}
