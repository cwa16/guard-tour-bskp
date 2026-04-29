<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PatrolLog extends Model
{
    use HasFactory;

    protected $guarded = [];

    // Relasi ke User (Satpam)
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    // Relasi ke Checkpoint (Lokasi Pos)
    public function checkpoint()
    {
        return $this->belongsTo(Checkpoint::class);
    }

    // --- TAMBAHKAN DUA FUNGSI INI ---

    // Relasi ke data hasil checklist (1 log punya 1 checklist)
    public function checklist()
    {
        return $this->hasOne(PatrolChecklist::class);
    }

    // Relasi ke foto-foto temuan (1 log bisa punya banyak foto insiden)
    public function incidents()
    {
        return $this->hasMany(Incident::class);
    }
}
