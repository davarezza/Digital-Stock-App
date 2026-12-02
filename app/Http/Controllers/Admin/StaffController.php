<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class StaffController extends Controller
{
    public function index()
    {
        $staffs = User::where('role', 'staff')
            ->latest()
            ->get();

        return view('dashboard.staff', compact('staffs'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name'         => 'required|string|max:255',
            'email'        => 'required|email|unique:users,email',
            'phone_number' => 'nullable|string|max:20',
            'password'     => 'required|string|min:6',
        ], [
            'email.unique' => 'Email tersebut sudah terdaftar pada sistem.',
            'password.min' => 'Password minimal 6 karakter.',
        ]);

        User::create([
            'name'         => $validated['name'],
            'email'        => $validated['email'],
            'phone_number' => $validated['phone_number'] ?? null,
            'password'     => Hash::make($validated['password']),
            'role'         => 'staff',
        ]);

        return back()->with('success', "Akun Staf Gudang '{$validated['name']}' berhasil ditambahkan.");
    }

    public function resetPassword(Request $request, User $staff)
    {
        if ($staff->role !== 'staff') {
            return back()->with('error', 'Aksi ditolak: Akun yang dipilih bukan akun staf.');
        }

        $validated = $request->validate([
            'new_password' => 'required|string|min:6',
        ]);

        $staff->update([
            'password' => Hash::make($validated['new_password']),
        ]);

        return back()->with('success', "Password untuk '{$staff->name}' berhasil diperbarui.");
    }

    public function destroy(User $staff)
    {
        if ($staff->role !== 'staff') {
            return back()->with('error', 'Aksi ditolak: Hanya akun dengan peran Staf Gudang yang dapat dihapus.');
        }

        $name = $staff->name;
        $staff->delete();

        return back()->with('success', "Akun Staf Gudang '{$name}' berhasil dihapus.");
    }
}
