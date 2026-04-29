<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Checkpoint extends Model
{
    protected $fillable = ['name', 'location_code', 'latitude', 'longitude', 'radius_meter', 'is_active'];

    public function patrolLogs()
    {
        return $this->hasMany(PatrolLog::class);
    }
}
