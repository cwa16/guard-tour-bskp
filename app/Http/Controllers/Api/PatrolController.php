<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Checkpoint;
use Illuminate\Http\Request;

class PatrolController extends Controller
{
    // 1. Ambil daftar pos untuk ditampilkan di Flutter
    public function getCheckpoints()
    {
        $checkpoints = Checkpoint::where('is_active', true)->get();
        return response()->json(['data' => $checkpoints]);
    }

    public function storeLog(Request $request)
    {
        // 1. Cari checkpoint berdasarkan location_code (UUID)
        $checkpoint = \App\Models\Checkpoint::where('location_code', $request->location_code)->first();

        if (! $checkpoint) {
            return response()->json(['message' => 'Titik lokasi tidak valid'], 404);
        }

        // 2. Kalkulasi Jarak Otomatis (Haversine Formula dalam Meter)
        $lat1 = $request->scanned_lat;
        $lon1 = $request->scanned_lng;
        $lat2 = $checkpoint->latitude;
        $lon2 = $checkpoint->longitude;

        $earthRadius = 6371000; // Radius bumi dalam meter
        $latDelta    = deg2rad($lat2 - $lat1);
        $lonDelta    = deg2rad($lon2 - $lon1);

        $a = sin($latDelta / 2) * sin($latDelta / 2) +
        cos(deg2rad($lat1)) * cos(deg2rad($lat2)) *
        sin($lonDelta / 2) * sin($lonDelta / 2);

        $c        = 2 * atan2(sqrt($a), sqrt(1 - $a));
        $distance = round($earthRadius * $c); // Jarak dalam meter, dibulatkan

        // Cek apakah jarak satpam masih di dalam batas radius yang diizinkan pos
        $isWithinRadius = $distance <= $checkpoint->radius_meter;

        // 3. Simpan Patrol Log ke Database
        $log = \App\Models\PatrolLog::create([
            'user_id'              => auth()->id(),
            'checkpoint_id'        => $checkpoint->id,
            'scanned_lat'          => $request->scanned_lat,
            'scanned_lng'          => $request->scanned_lng,
            'is_within_radius'     => $isWithinRadius,
            'distance_from_target' => $distance,
            'scanned_at'           => $request->scanned_at ?? now(),
        ]);

        // 4. Simpan Checklist Teks
        $log->checklist()->create([
            'gate_locked'            => $request->gate_locked,
            'lighting_sufficient'    => $request->lighting_sufficient,
            'parking_orderly'        => $request->parking_orderly,
            'cctv_functional'        => $request->cctv_functional,
            'no_suspicious_activity' => $request->no_suspicious_activity,
            'others_note'            => $request->others_note,
        ]);

        // 5. Simpan Foto-foto Temuan (Incidents) jika ada yang dijawab "No"
        if ($request->hasFile('incidents')) {
            foreach ($request->file('incidents') as $itemName => $photo) {
                // Simpan foto ke folder storage/app/public/incidents
                $path = $photo->store('incidents', 'public');

                \App\Models\Incident::create([
                    'patrol_log_id' => $log->id,
                    'checkpoint_id' => $checkpoint->id,
                    'description'   => "Temuan otomatis pada item: " . str_replace('_', ' ', $itemName),
                    'photo_path'    => $path,
                    'status'        => 'open',
                    'priority'      => 'high',
                ]);
            }
        }

        // 6. Tembakkan Data ke Dashboard Command Center secara Real-Time
        try {
            broadcast(new \App\Events\PatrolSubmitted($log));
        } catch (\Exception $e) {
            // Kalau Reverb lagi mati, sistem tetap jalan menyimpen data tanpa error 500
            \Log::error('Gagal broadcast Reverb: ' . $e->getMessage());
        }

        return response()->json([
            'message'  => 'Laporan Berhasil Disimpan',
            'distance' => $distance,
            'is_valid' => $isWithinRadius,
        ], 201);
    }
    // Fungsi Rumus Haversine untuk menghitung jarak dalam satuan Meter
    private function calculateDistance($lat1, $lon1, $lat2, $lon2)
    {
        $earthRadius = 6371000; // Radius bumi dalam meter

        $latDelta = deg2rad($lat2 - $lat1);
        $lonDelta = deg2rad($lon2 - $lon1);

        $a = sin($latDelta / 2) * sin($latDelta / 2) +
        cos(deg2rad($lat1)) * cos(deg2rad($lat2)) *
        sin($lonDelta / 2) * sin($lonDelta / 2);

        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));

        return round($earthRadius * $c, 2);
    }
}
