<?php

namespace App\Http\Controllers;

use App\Models\Sekolah;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class UserController extends Controller
{
    public function index()
    {
        $users = User::where('role', 3)->with('sekolah:id,nama')->orderBy('id')
            ->get(['id', 'name', 'email', 'sekolah_id'])
            ->map(fn (User $user) => $this->baris($user));
        $sekolah = Sekolah::orderBy('id')->get(['id', 'nama']);

        return view('pages.operator-sekolah.index', compact('users', 'sekolah'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string',
            'email' => 'required|string|unique:users,email',
            'phone' => 'nullable|string',
            'sekolah_id' => 'required|exists:sekolah,id',
        ], $this->pesan());

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'phone' => $request->phone,
            'role' => 3,
            'sekolah_id' => $request->sekolah_id,
            'password' => Hash::make($request->email), // Password = email (hashed)
        ]);

        return response()->json([
            'message' => 'Operator sekolah berhasil ditambahkan.',
            'data' => $this->baris($user),
        ], 201);
    }

    public function update(Request $request, $id)
    {
        $user = User::findOrFail($id);

        $request->validate([
            'name' => 'required|string',
            'email' => 'required|string|unique:users,email,' . $id,
            'phone' => 'nullable|string',
            'sekolah_id' => 'required|exists:sekolah,id',
            'password' => 'nullable|string|min:6', // tambahkan ini
        ], $this->pesan());

        $data = [
            'name' => $request->name,
            'email' => $request->email,
            'sekolah_id' => $request->sekolah_id,
        ];

        // Form operator tidak punya isian telepon, jadi nomor lama jangan ikut terhapus
        if ($request->has('phone')) {
            $data['phone'] = $request->phone;
        }

        // Hanya update password jika diisi
        if ($request->filled('password')) {
            $data['password'] = Hash::make($request->password);
        }

        $user->update($data);

        return response()->json([
            'message' => 'Data operator diperbarui.',
            'data' => $this->baris($user->unsetRelation('sekolah')),
        ]);
    }

    public function destroy($id)
    {
        User::findOrFail($id)->delete();
        return response()->json(['message' => 'Data operator dihapus.']);
    }

    private function baris(User $user): array
    {
        return $user->only(['id', 'name', 'email', 'sekolah_id']) + ['sekolah_nama' => $user->sekolah?->nama];
    }

    private function pesan(): array
    {
        return [
            'required' => 'Wajib diisi.',
            'email.unique' => 'NPSN/email sudah dipakai akun lain.',
            'password.min' => 'Password minimal 6 karakter.',
            'exists' => 'Pilihan tidak ditemukan.',
        ];
    }
}
