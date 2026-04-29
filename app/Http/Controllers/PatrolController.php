<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\PatrolLog;
use Inertia\Inertia;

class PatrolController extends Controller
{
    /**
     * Menampilkan detail laporan patroli spesifik
     */
    public function show($id)
    {
        // Mengambil data patroli beserta semua relasinya
        $patrol = PatrolLog::with([
            'user',              // Nama satpam
            'checkpoint',        // Detail lokasi pos & radius
            'checklist',         // Hasil jawaban YA/TIDAK
            'incidents'          // Foto-foto temuan jika ada
        ])->findOrFail($id);

        // Mengirim data ke halaman Vue yang kita buat tadi
        return Inertia::render('Patrol/Show', [
            'patrol' => $patrol
        ]);
    }
}
