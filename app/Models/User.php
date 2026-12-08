<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsToMany as ManyRelation;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Storage;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    public const ROLE_ADMIN = 'admin';
    public const ROLE_ORGANIZER = 'organizer';
    public const ROLE_STUDENT = 'student';

    protected $fillable = [
        'name', 'email', 'email_verified_at', 'password', 'role', 'google_id', 'avatar_url', 'avatar_path',
        'university', 'student_id', 'major', 'bio', 'phone', 'is_active',
    ];

    protected $hidden = ['password', 'remember_token', 'google_id'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    public function isAdmin(): bool { return $this->role === self::ROLE_ADMIN; }
    public function avatarUrl(): ?string
    {
        if ($this->avatar_path) {
            return Storage::disk('public')->exists($this->avatar_path)
                ? '/storage/'.ltrim($this->avatar_path, '/')
                : null;
        }

        return $this->avatar_url ?: null;
    }
    public function isOrganizer(): bool { return ! $this->isAdmin() && ($this->relationLoaded('organizations') ? $this->organizations->isNotEmpty() : $this->organizations()->exists()); }
    public function isStudent(): bool { return $this->role === self::ROLE_STUDENT; }
    public function getEffectiveRoleAttribute(): string { return $this->isAdmin() ? 'admin' : ($this->isOrganizer() ? 'organizer' : 'participant'); }

    public function organizations(): BelongsToMany
    {
        return $this->belongsToMany(Organization::class, 'organization_members')
            ->withPivot('membership_role')
            ->withTimestamps();
    }

    public function registrations(): HasMany
    {
        return $this->hasMany(Registration::class);
    }

    public function preferredCategories(): ManyRelation { return $this->belongsToMany(Category::class, 'user_categories')->withTimestamps(); }
    public function organizerApplications(): HasMany { return $this->hasMany(OrganizerApplication::class); }
    public function notifications(): HasMany { return $this->hasMany(UserNotification::class)->latest(); }
    public function winners(): HasMany { return $this->hasMany(Winner::class); }
    public function competitionTeamMemberships(): HasMany { return $this->hasMany(CompetitionTeamMember::class); }
    public function ledCompetitionTeams(): HasMany { return $this->hasMany(CompetitionTeam::class,'leader_id'); }
}
