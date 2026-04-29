<?php
namespace App\Http\Controllers;

use App\Models\Checkpoint;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;

class CheckpointController extends Controller
{
    public function index()
    {
        return Inertia::render('Checkpoints/Index', [
            'checkpoints' => Checkpoint::orderBy('name')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'name'         => 'required|string|max:255',
            'latitude'     => 'required|numeric',
            'longitude'    => 'required|numeric',
            'radius_meter' => 'required|integer|min:5',
        ]);

        Checkpoint::create([
            'name'          => $request->name,
            'location_code' => (string) Str::uuid(), // Generate UUID otomatis
            'latitude'      => $request->latitude,
            'longitude'     => $request->longitude,
            'radius_meter'  => $request->radius_meter,
        ]);

        return redirect()->back()->with('message', 'Titik Berhasil Ditambahkan');
    }

    public function update(Request $request, Checkpoint $checkpoint)
    {
        $request->validate([
            'name'         => 'required|string|max:255',
            'latitude'     => 'required|numeric',
            'longitude'    => 'required|numeric',
            'radius_meter' => 'required|integer|min:5',
        ]);

        $checkpoint->update($request->only('name', 'latitude', 'longitude', 'radius_meter', 'is_active'));

        return redirect()->back()->with('message', 'Titik Berhasil Diperbarui');
    }

    public function destroy(Checkpoint $checkpoint)
    {
        $checkpoint->delete();
        return redirect()->back()->with('message', 'Titik Berhasil Dihapus');
    }

    public function printQr()
    {
        $checkpoints = Checkpoint::where('is_active', true)->orderBy('name')->get();

        // Kita gunakan Blade view untuk menyusun layout PDF-nya
        $pdf = Pdf::loadView('pdf.checkpoints-qr', [
            'checkpoints' => $checkpoints,
        ]);

        // Atur ukuran kertas ke A4
        $pdf->setPaper('A4', 'portrait');

        // Kembalikan sebagai stream agar langsung terbuka di browser (tidak auto-download)
        return $pdf->stream('QR-Code-Patroli-BSKP.pdf');
    }
}
