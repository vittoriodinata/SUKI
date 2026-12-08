<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Organization extends Model
{
    use SoftDeletes;

    protected $fillable = ['name', 'slug', 'type', 'description', 'university', 'logo_path', 'website_url', 'contact_email', 'verified_at'];

    protected function casts(): array { return ['verified_at' => 'datetime']; }

    public function members(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'organization_members')
            ->withPivot('membership_role')
            ->withTimestamps();
    }

    public function competitions(): HasMany { return $this->hasMany(Competition::class); }
}
