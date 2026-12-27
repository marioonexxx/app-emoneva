<?php

namespace App\Http\Controllers;

use App\Models\Periode;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class PeriodeController extends Controller
{
    private const PESAN = [
        'unique' => 'Periode tahun ini sudah ada.',
        'digits' => 'Tahun harus 4 angka.',
    ];

    public function index()
    {
        $data = Periode::orderBy('tahun', 'desc')->get();
        return view('pages.periode.index', compact('data'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'tahun' => 'required|digits:4|integer|unique:periode,tahun',
        ], self::PESAN);

        Periode::create(['tahun' => $request->tahun]);

        return redirect()->back()->with('success', 'Periode berhasil ditambahkan.');
    }

    public function update(Request $request, $id)
    {
        $request->validate([
            'tahun' => ['required', 'digits:4', 'integer', Rule::unique('periode', 'tahun')->ignore($id)],
        ], self::PESAN);

        $periode = Periode::findOrFail($id);
        $periode->update(['tahun' => $request->tahun]);

        return redirect()->back()->with('success', 'Periode berhasil diperbarui.');
    }

    public function destroy($id)
    {
        $periode = Periode::findOrFail($id);

        if ($periode->status == 1) {
            return redirect()->back()->with('error', 'Periode aktif tidak bisa dihapus. Aktifkan periode lain dulu.');
        }
        if ($periode->punyaData()) {
            return redirect()->back()->with('error', "Periode {$periode->tahun} sudah berisi data, jadi tidak bisa dihapus.");
        }

        $periode->delete();

        return redirect()->back()->with('success', 'Periode berhasil dihapus.');
    }

    public function setAktif($id)
    {
        $periode = Periode::findOrFail($id);

        DB::transaction(function () use ($periode) {
            Periode::query()->update(['status' => 0]);
            Periode::whereKey($periode->id)->update(['status' => 1]);
        });

        return redirect()->back()->with('success', 'Periode berhasil diatur sebagai aktif.');
    }

    /** Pilihan periode di navbar. Memilih periode aktif berarti kembali mengikuti periode aktif. */
    public function lihat(Request $request)
    {
        $periode = Periode::findOrFail($request->input('periode_id'));

        $periode->status == 1
            ? $request->session()->forget('periode_id')
            : $request->session()->put('periode_id', $periode->id);

        // Halaman detail bisa milik periode lain, jadi kembali ke dashboard masing-masing peran
        return redirect()->route('dashboard');
    }
}
