<?php
namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Inertia\Inertia;

class UserController extends Controller
{

    public function index()
    {
        // Mengambil semua user dari database utama (Aplikasi Patroli)
        $users = User::latest()->get();

        return Inertia::render('User/Index', [
            'users' => $users,
        ]);
    }

    public function create()
    {
        // Tarik data user dari database absensi
        $attendanceUsers = DB::connection('attendance')
            ->table('users')
            ->whereIn('dept', ['Security', 'IT'])
            ->select('id', 'name', 'email', 'dept')
            ->get();

        return Inertia::render('User/Create', [
            'attendanceUsers' => $attendanceUsers,
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'name'     => 'required|string|max:255',
            'email'    => 'required|string|email|max:255|unique:users',
            'password' => 'required|string|min:8|confirmed',
            'role'     => 'required|in:admin,security',
        ]);

        User::create([
            'name'     => $request->name,
            'email'    => $request->email,
            'password' => Hash::make($request->password),
            'role'     => $request->role,
        ]);

        return redirect()->route('dashboard')->with('message', 'Akun berhasil dibuat!');
    }
}
