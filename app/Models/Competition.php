<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletes;

class Competition extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'organization_id', 'created_by', 'title', 'slug', 'description', 'requirements', 'banner_path', 'category_id', 'prize_description', 'external_url', 'official_form_url', 'participation_type',
        'team_size_min', 'team_size_max', 'max_participants', 'eligibility', 'registration_opens_at',
        'registration_closes_at', 'registration_deadline', 'starts_at', 'ends_at', 'mode', 'location',
        'fee', 'min_team_size', 'max_team_size', 'guidebook_url', 'contact_email', 'announcement_at', 'status', 'rejection_reason', 'reviewed_by',
        'reviewed_at', 'published_at',
    ];

    protected function casts(): array
    {
        return ['registration_opens_at' => 'datetime', 'registration_closes_at' => 'datetime', 'registration_deadline' => 'datetime', 'starts_at' => 'datetime', 'ends_at' => 'datetime', 'announcement_at'=>'datetime', 'reviewed_at' => 'datetime', 'published_at' => 'datetime', 'fee' => 'decimal:2'];
    }

    public function organization(): BelongsTo { return $this->belongsTo(Organization::class); }
    public function creator(): BelongsTo { return $this->belongsTo(User::class, 'created_by'); }
    public function registrations(): HasMany { return $this->hasMany(Registration::class); }
    public function winners(): HasMany { return $this->hasMany(Winner::class); }
    public function categoryRecord() { return $this->belongsTo(Category::class, 'category_id'); }
    public function getCategoryAttribute(): ?string { return $this->categoryRecord?->name; }

    public function getCompetitionStatusAttribute(): string
    {
        $now = now();
        $deadline = $this->registration_deadline ?? $this->registration_closes_at;
        if ($this->ends_at && $now->greaterThan($this->ends_at)) return 'completed';
        if ($this->starts_at && $now->greaterThan($this->starts_at)) return 'ongoing';
        if ($deadline && $now->greaterThan($deadline)) return 'closed';
        if ($this->registration_opens_at && $now->lessThan($this->registration_opens_at)) return 'upcoming';
        return 'open';
    }

    public function getEligibilityItemsAttribute(): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/\R/', (string) $this->eligibility)), fn ($item) => $item !== ''));
    }

    public function getRequirementItemsAttribute(): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/\R/', (string) $this->requirements)), fn ($item) => $item !== ''));
    }

    public function scopeSearchFilters(Builder $query, array $filters): Builder
    {
        $now=now();
        if (!empty($filters['q'])) { $term=trim($filters['q']); $query->where(fn($q)=>$q->where('title','like','%'.$term.'%')->orWhere('description','like','%'.$term.'%')->orWhereHas('organization',fn($org)=>$org->where('name','like','%'.$term.'%'))); }
        if (!empty($filters['categories'])) $query->whereIn('category_id',$filters['categories']);
        if (!empty($filters['organization'])) $query->where('organization_id',$filters['organization']);
        if (!empty($filters['mode'])) $query->where('mode',$filters['mode']);
        if (!empty($filters['participation'])) $query->whereIn('participation_type',['both',$filters['participation']]);
        if (($filters['fee'] ?? '')==='free') $query->where(fn($q)=>$q->whereNull('fee')->orWhere('fee',0));
        if (($filters['fee'] ?? '')==='paid') $query->where('fee','>',0);
        if (!empty($filters['deadline_from'])) $query->whereRaw('DATE(COALESCE(registration_deadline, registration_closes_at)) >= ?',[$filters['deadline_from']]);
        if (!empty($filters['deadline_to'])) $query->whereRaw('DATE(COALESCE(registration_deadline, registration_closes_at)) <= ?',[$filters['deadline_to']]);
        match($filters['status'] ?? 'open') {
            'upcoming' => $query->whereNotNull('registration_opens_at')->where('registration_opens_at','>',$now)->where(fn($q)=>$q->whereNull('starts_at')->orWhere('starts_at','>',$now)),
            'closed' => $query->where(fn($q)=>$q->where('registration_deadline','<',$now)->orWhere(fn($sub)=>$sub->whereNull('registration_deadline')->where('registration_closes_at','<',$now))->orWhere(fn($sub)=>$sub->whereNotNull('starts_at')->where('starts_at','<=',$now))),
            'open' => $query->where(fn($q)=>$q->whereNull('registration_opens_at')->orWhere('registration_opens_at','<=',$now))->where(fn($q)=>$q->whereNull('registration_deadline')->whereNull('registration_closes_at')->orWhere('registration_deadline','>=',$now)->orWhere(fn($sub)=>$sub->whereNull('registration_deadline')->where('registration_closes_at','>=',$now)))->where(fn($q)=>$q->whereNull('starts_at')->orWhere('starts_at','>',$now))->where(fn($q)=>$q->whereNull('ends_at')->orWhere('ends_at','>=',$now)),
            default => null,
        };
        return $query;
    }
}
