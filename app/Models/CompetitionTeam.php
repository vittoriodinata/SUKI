<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
class CompetitionTeam extends Model
{
    protected $table='teams';
    protected $fillable=['competition_id','name','leader_id','invite_code','status'];
    public function competition(): BelongsTo { return $this->belongsTo(Competition::class); }
    public function leader(): BelongsTo { return $this->belongsTo(User::class,'leader_id'); }
    public function members(): HasMany { return $this->hasMany(CompetitionTeamMember::class,'team_id')->with('user'); }
}
