<?php

namespace App\Http\Controllers;

use App\Models\Guru;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class SuperAdminController extends Controller
{
    public function index()
    {
        return redirect()->route('admin.dashboard');
    }

    public function store(Request $request)
    {
        $v
        
        alidated = $request->validate([
            'name' => 'required',
            'email' => 'required|email|unique:gurus,email',
            'password' => 'required|min:6',
            'role' => 'required|in:teacher,lab_admin',
        ]);

        Guru::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'role' => $validated['role'],
            'sekolah' => Guru::FIXED_SCHOOL,
            'mata_pelajaran' => Guru::FIXED_SUBJECT,
            'active' => true,
        ]);

        return redirect()->back()->with('success', 'Guru berhasil ditambahkan ke database.');
    }

    public function destroy(Guru $guru)
    {
        $guru->delete();
        return redirect()->route('admin.guru.index')->with('success', 'Guru berhasil dihapus');
    }
}
