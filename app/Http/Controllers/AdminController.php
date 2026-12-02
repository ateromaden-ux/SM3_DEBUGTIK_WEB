<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreGuruRequest;
use App\Http\Requests\UpdateGuruPasswordRequest;
use App\Models\Guru;
use Illuminate\Support\Str;

class AdminController extends Controller
{
    public function index()
    {
        $gurus = Guru::all();

        return view('admin.dashboard', compact('gurus'));
    }

    public function storeGuru(StoreGuruRequest $request)
    {
        $data = $request->validated();

        Guru::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => $data['password'], // Model auto-hashes karena cast 'hashed'
            'role' => 'teacher',
            'sekolah' => Guru::FIXED_SCHOOL,
            'mata_pelajaran' => Guru::FIXED_SUBJECT,
            'active' => true,
        ]);

        return redirect()->route('admin.dashboard')->with('success', 'Akun guru berhasil dibuat!');
    }

    public function updatePassword(UpdateGuruPasswordRequest $request, Guru $guru)
    {
        if ($guru->role !== 'teacher') {
            return response()->json(['success' => false, 'message' => 'Tidak diizinkan mengubah password admin.'], 403);
        }

        $guru->update(['password' => $request->password]);

        $guru->apiTokens()->delete();
        $guru->setRememberToken(Str::random(60));
        $guru->save();

        return response()->json([
            'success' => true,
            'message' => 'Password berhasil diganti.',
        ]);
    }
}
