<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PatrolChecklist extends Model
{
    protected $fillable = [
        'patrol_log_id', 'gate_locked', 'lighting_sufficient',
        'parking_orderly', 'cctv_functional', 'no_suspicious_activity', 'others_note',
    ];

    public function patrolLog()
    {
        return $this->belongsTo(PatrolLog::class);
    }
}
