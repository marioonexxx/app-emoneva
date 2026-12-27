<?php

namespace App\Http\Controllers;

use App\Models\Kecamatan;
use App\Models\Kota;
use Illuminate\Http\Request;

class KecamatanController extends Controller
{
    public function index()
    {
        $data = Kecamatan::with('kota:id,nama')->orderBy('kota_id')->orderBy('id')
            ->get(['id', 'nama', 'kota_id'])
            ->map(fn (Kecamatan $kecamatan) => $this->baris($kecamatan));
        $kotaList = Kota::all(); // untuk select option
        return view('pages.kecamatan.index', compact('data', 'kotaList'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'nama' => 'required|string|max:255',
            'kota_id' => 'required|exists:kota,id',
        ], ['required' => 'Wajib diisi.', 'exists' => 'Kabupaten/kota tidak ditemukan.']);

        $kecamatan = Kecamatan::create([
            'nama' => $request->nama,
            'kota_id' => $request->kota_id,
        ]);

        return response()->json([
            'message' => 'Data kecamatan berhasil ditambahkan.',
            'data' => $this->baris($kecamatan),
        ], 201);
    }

    public function update(Request $request, $id)
    {
        $request->validate([
            'nama' => 'required|string|max:255',
            'kota_id' => 'required|exists:kota,id',
        ], ['required' => 'Wajib diisi.', 'exists' => 'Kabupaten/kota tidak ditemukan.']);

        $kecamatan = Kecamatan::findOrFail($id);
        $kecamatan->update([
            'nama' => $request->nama,
            'kota_id' => $request->kota_id,
        ]);

        return response()->json([
            'message' => 'Data kecamatan berhasil diperbarui.',
            'data' => $this->baris($kecamatan),
        ]);
    }

    public function destroy($id)
    {
        $kecamatan = Kecamatan::findOrFail($id);
        $kecamatan->delete();

        return response()->json(['message' => 'Data kecamatan berhasil dihapus.']);
    }

    private function baris(Kecamatan $kecamatan): array
    {
        return $kecamatan->only(['id', 'nama', 'kota_id']) + ['kota_nama' => $kecamatan->kota?->nama];
    }
}
