<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrganizerApplication extends Model
{
    protected $fillable = ['user_id','organization_id','status','work_email','proof_path','organization_name','organization_website','organization_type','organization_document_path','rejection_reason','reviewed_by','reviewed_at'];
    protected function casts(): array { return ['reviewed_at' => 'datetime']; }
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function organization(): BelongsTo { return $this->belongsTo(Organization::class); }
    public function reviewer(): BelongsTo { return $this->belongsTo(User::class, 'reviewed_by'); }
}
