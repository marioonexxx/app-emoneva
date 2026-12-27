<?php

namespace App\Http\Controllers;

use App\Models\Sekolah;
use App\Models\SekolahSosekbud;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use PhpOffice\PhpSpreadsheet\IOFactory;

class SekolahController extends Controller
{
    private const KOLOM_TABEL = ['id', 'npsn', 'nama', 'tingkatan'];

    public function index()
    {
        // Hanya kolom yang ditampilkan di tabel
        $data = Sekolah::select(self::KOLOM_TABEL)->orderBy('id')->get();

        return view('pages.sekolah.index', compact('data'));
    }

    public function import(Request $request)
    {
        set_time_limit(600); // hindari timeout
        ini_set('memory_limit', '1024M'); // tambah limit memori

        $validator = Validator::make($request->all(), [
            'file' => 'required|mimes:xlsx,xls,csv|max:4096',
        ]);

        if ($validator->fails()) {
            return back()->with('error', 'File tidak valid. Pastikan format .xlsx, .xls, atau .csv');
        }

        $file = $request->file('file');
        $spreadsheet = IOFactory::load($file);
        $data = $spreadsheet->getActiveSheet()->toArray(null, true, true, true);

        $rows = collect($data)->skip(1); // lewati header baris pertama
        $inserted = 0;
        $updated = 0;
        $skipped = 0;

        foreach ($rows as $row) {
            $npsn = trim($row['B'] ?? '');
            $tingkatan = trim($row['C'] ?? '');
            $nama = trim($row['A'] ?? '');
            $alamat = trim($row['D'] ?? '');

            // Skip baris kosong
            if (empty($npsn) || empty($nama)) {
                $skipped++;
                continue;
            }

            $sekolah = Sekolah::updateOrCreate(
                ['npsn' => $npsn],
                [
                    'tingkatan' => $tingkatan,
                    'nama' => $nama,
                    'alamat' => $alamat,
                ]
            );

            if ($sekolah->wasRecentlyCreated) {
                $inserted++;

                // Buat data di tabel sosekbud
                SekolahSosekbud::firstOrCreate([
                    'sekolah_id' => $sekolah->id,
                ]);

                // Buat user operator sekolah
                User::firstOrCreate(
                    ['email' => $npsn],
                    [
                        'name' => 'Operator ' . $nama,
                        'password' => Hash::make($npsn),
                        'role' => 3,
                        'sekolah_id' => $sekolah->id,
                    ]
                );
            } else {
                $updated++;
            }
        }

        $message = "Import selesai! {$inserted} data baru ditambahkan, {$updated} diperbarui, {$skipped} dilewati.";
        return back()->with('success', $message);
    }

    public function store(Request $request)
    {
        $input = $this->validasi($request);

        $sekolah = DB::transaction(function () use ($input) {
            $sekolah = Sekolah::create($input);

            SekolahSosekbud::create(['sekolah_id' => $sekolah->id]);

            // Akun operator sekolah: login dan password awal memakai NPSN
            User::create([
                'name' => 'Operator ' . $input['nama'],
                'email' => $input['npsn'],
                'password' => Hash::make($input['npsn']),
                'role' => 3,
                'sekolah_id' => $sekolah->id,
            ]);

            return $sekolah;
        });

        return response()->json([
            'message' => 'Data sekolah dan user operator berhasil ditambahkan',
            'sekolah' => $sekolah->only(self::KOLOM_TABEL),
        ], 201);
    }

    public function update(Request $request, $id)
    {
        $sekolah = Sekolah::findOrFail($id);
        $user = User::where('sekolah_id', $sekolah->id)->first();
        $input = $this->validasi($request, $sekolah, $user);

        DB::transaction(function () use ($sekolah, $user, $input) {
            $sekolah->update($input);
            $user?->update(['email' => $input['npsn']]);
        });

        return response()->json([
            'message' => 'Data sekolah berhasil diperbarui',
            'sekolah' => $sekolah->only(self::KOLOM_TABEL),
        ]);
    }

    public function destroy($id)
    {
        $sekolah = Sekolah::findOrFail($id);

        DB::transaction(function () use ($sekolah) {
            User::where('sekolah_id', $sekolah->id)->delete();
            $sekolah->delete();
        });

        return response()->json(['message' => 'Data sekolah dan user terkait berhasil dihapus']);
    }

    private function validasi(Request $request, ?Sekolah $sekolah = null, ?User $user = null): array
    {
        return $request->validate([
            'npsn' => [
                'required',
                'string',
                'max:255',
                Rule::unique('sekolah', 'npsn')->ignore($sekolah?->id),
                // NPSN juga dipakai sebagai login operator
                Rule::unique('users', 'email')->ignore($user?->id),
            ],
            'tingkatan' => 'required|string|max:255',
            'nama' => 'required|string|max:255',
        ], [
            'required' => ':attribute wajib diisi.',
            'max' => ':attribute terlalu panjang.',
            'npsn.unique' => 'NPSN sudah dipakai sekolah atau akun lain.',
        ], [
            'npsn' => 'NPSN',
            'tingkatan' => 'Tingkatan',
            'nama' => 'Nama sekolah',
        ]);
    }
}
