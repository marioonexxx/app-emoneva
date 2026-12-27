<?php

namespace App\Http\Controllers;

use App\Models\Guru;
use Illuminate\Http\Request;

class VerifikasiGuruController extends Controller
{
    private const LABEL_STATUS = "CASE COALESCE(guru.status_verifikasi, '0')
        WHEN '0' THEN 'Menunggu Verifikasi' WHEN '1' THEN 'Terverifikasi'
        WHEN '2' THEN 'Ditolak' WHEN '3' THEN 'Revisi' ELSE '-' END";

    // Urutannya sama dengan kolom tabel di halaman, mulai dari kolom kedua
    private const KOLOM = [
        1 => 'guru.nama',
        2 => 'sekolah.nama',
        3 => 'kecamatan.nama',
        4 => 'kota.nama',
        5 => 'guru.status',
        6 => 'guru.nip',
        7 => 'guru.nuptk',
        9 => self::LABEL_STATUS,
        10 => 'guru.catatan_verifikasi',
    ];

    public function index()
    {
        return view('verifikator.verifikasi-guru');
    }

    /**
     * Data tabel per halaman (DataTables server-side), karena jumlah guru bisa ribuan.
     */
    public function data(Request $request)
    {
        $request->validate([
            'search.value' => 'nullable|string|max:255',
            'order.0.column' => 'nullable|integer',
        ]);

        $query = Guru::query()
            ->leftJoin('sekolah', 'sekolah.id', '=', 'guru.sekolah_id')
            ->leftJoin('kecamatan', 'kecamatan.id', '=', 'sekolah.kecamatan_id')
            ->leftJoin('kota', 'kota.id', '=', 'kecamatan.kota_id');

        // Setiap kata harus ditemukan di salah satu kolom
        $kata = preg_split('/\s+/', trim((string) $request->input('search.value')), -1, PREG_SPLIT_NO_EMPTY);
        foreach ($kata as $k) {
            $query->where(function ($q) use ($k) {
                foreach (self::KOLOM as $kolom) {
                    $q->orWhereRaw("$kolom LIKE ?", ['%' . addcslashes($k, '%_\\') . '%']);
                }
            });
        }

        $total = Guru::count();
        $tersaring = $kata ? (clone $query)->count() : $total;

        $kolomUrut = self::KOLOM[(int) $request->input('order.0.column')] ?? null;
        if ($kolomUrut) {
            $query->orderByRaw($kolomUrut . ($request->input('order.0.dir') === 'desc' ? ' DESC' : ' ASC'));
        } else {
            // Bawaan: yang menunggu verifikasi tampil lebih dulu
            $query->orderByRaw("COALESCE(guru.status_verifikasi, '0')");
        }

        $data = $query->orderBy('guru.id')
            ->offset(max(0, (int) $request->input('start')))
            ->limit(min(100, max(1, (int) $request->input('length', 10))))
            ->get([
                'guru.id',
                'guru.nama',
                'guru.status',
                'guru.nip',
                'guru.nuptk',
                'guru.status_verifikasi',
                'guru.catatan_verifikasi',
                'sekolah.nama as sekolah',
                'kecamatan.nama as kecamatan',
                'kota.nama as kota',
            ]);

        return response()->json([
            'draw' => (int) $request->input('draw'),
            'recordsTotal' => $total,
            'recordsFiltered' => $tersaring,
            'data' => $data,
        ]);
    }

    public function update(Request $request, $id)
    {
        // Validasi input
        $request->validate([
            'status_verifikasi' => 'required|in:disetujui,ditolak',
            'catatan_verifikasi' => 'nullable|string'
        ]);

        // Cari data guru
        $guru = Guru::findOrFail($id);

        // Jika disetujui
        if ($request->status_verifikasi === 'disetujui') {
            $guru->status_verifikasi = 1;
            $guru->catatan_verifikasi = null; // kosongkan catatan
        }
        // Jika ditolak
        else {
            $guru->status_verifikasi = 2;
            $guru->catatan_verifikasi = $request->catatan_verifikasi;
        }

        $guru->save();

        return redirect()->route('verifikasi-guru.index')->with('success', 'Status verifikasi berhasil diperbarui.');
    }

    public function show($id)
    {

        // Ambil data guru lengkap dengan relasinya
        $guru = Guru::with([
            'sekolah.kecamatan.kota',
            'pelatihan',
            'kebutuhanPelatihan'
        ])->findOrFail($id);

        // Kirim ke view

        return view('verifikator.verifikasi-guru-detail', compact('guru'));
    }
}
