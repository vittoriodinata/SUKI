<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
class CompetitionTeamMember extends Model
{
    protected $table='competition_team_members';
    protected $fillable=['team_id','competition_id','user_id','status','joined_at','form_data'];
    protected function casts(): array { return ['joined_at'=>'datetime','form_data'=>'array']; }
    public function team(): BelongsTo { return $this->belongsTo(CompetitionTeam::class,'team_id'); }
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
}
