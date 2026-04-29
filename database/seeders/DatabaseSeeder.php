<?php
namespace Database\Seeders;

use App\Models\Checkpoint;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Buat Akun Admin
        User::factory()->create([
            'name'     => 'Admin Security',
            'email'    => 'admin@admin.com',
            'password' => bcrypt('password'), // Password login: password
        ]);

        // 2. Buat Akun Satpam
        User::factory()->create([
            'name'     => 'Danru Satpam',
            'email'    => 'satpam@admin.com',
            'password' => bcrypt('password'),
        ]);

        // 3. Buat Titik Checkpoint Patroli
        $lokasi = [
            ['name' => 'Pos HO', 'lat' => -3.3194, 'lng' => 114.5908],
            ['name' => 'Area Factory', 'lat' => -3.3195, 'lng' => 114.5910],
            ['name' => 'Area WWTP', 'lat' => -3.3198, 'lng' => 114.5915],
            ['name' => 'Gudang Solar & Genset', 'lat' => -3.3200, 'lng' => 114.5920],
            ['name' => 'Tempat Istirahat WS', 'lat' => -3.3205, 'lng' => 114.5925],
        ];

        foreach ($lokasi as $titik) {
            Checkpoint::create([
                'name'          => $titik['name'],
                'location_code' => Str::uuid(), // Generate UUID otomatis untuk QR Code
                'latitude'      => $titik['lat'],
                'longitude'     => $titik['lng'],
                'radius_meter'  => 20, // Toleransi jarak 20 meter
                'is_active'     => true,
            ]);
        }
    }
}
