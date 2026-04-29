<?php
namespace App\Http\Controllers;

use App\Models\Checkpoint;
use App\Models\Incident;
use App\Models\PatrolLog;
use Carbon\Carbon;
use Inertia\Inertia;

class DashboardController extends Controller
{
    public function index()
    {
        $today = Carbon::today();

        return Inertia::render('Dashboard', [
            // Kirim data statistik untuk Card
            'stats'          => [
                'total_checkpoints' => Checkpoint::where('is_active', true)->count(),
                'patrols_today'     => PatrolLog::whereDate('scanned_at', $today)->count(),
                'open_incidents'    => Incident::where('status', 'open')->count(),
            ],

            'checkpoints' => Checkpoint::where('is_active', true)->get(),
            // Kirim 5 data patroli terbaru beserta nama satpam dan lokasinya
            'recent_patrols' => PatrolLog::with(['user', 'checkpoint', 'incidents'])
                ->orderBy('scanned_at', 'desc')
                ->take(13)
                ->get(),
        ]);
    }
}
