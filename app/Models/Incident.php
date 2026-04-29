<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Incident extends Model
{
    use HasFactory;

    // Kita izinkan semua field diisi (atau sesuaikan dengan kebutuhan fillable)
    protected $guarded = ['id'];

    /**
     * Relasi Balik ke PatrolLog
     * Menghubungkan foto temuan ini ke induk laporan patrolinya.
     */
    public function patrolLog()
    {
        return $this->belongsTo(PatrolLog::class);
    }

    /**
     * Relasi ke Checkpoint
     * Mengetahui di pos mana insiden ini ditemukan.
     */
    public function checkpoint()
    {
        return $this->belongsTo(Checkpoint::class);
    }

    /**
     * Helper untuk mendapatkan URL Full Foto
     * Berguna jika bro ingin menampilkan foto dengan path lengkap di View.
     */
    public function getPhotoUrlAttribute()
    {
        if ($this->photo_path) {
            return asset('storage/' . $this->photo_path);
        }
        return null;
    }
}
