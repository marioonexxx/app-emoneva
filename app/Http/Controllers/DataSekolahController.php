<?php

namespace App\Http\Controllers;

use App\Models\Kecamatan;
use App\Models\Kota;
use App\Models\Sekolah;
use App\Models\SekolahPeriode;
use App\Models\SekolahSosekbud;
use App\Support\FotoWebp;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class DataSekolahController extends Controller
{
    public function index_identitas()
    {

        $kecamatanList = Kecamatan::with('kota')->orderBy('kota_id')->get(); // relasi dengan kota

        $idsekolah = Auth::user()->sekolah_id;
        $sekolah = Sekolah::find($idsekolah);
        $profil = $sekolah?->profil ?? new SekolahPeriode;
        return view('pages.operator-sekolah.sekolah.identitas', compact('sekolah', 'profil', 'kecamatanList'));
    }

    public function ajukanVerifikasi()
    {
        $user = Auth::user();

        // Pastikan relasi sekolah ada di model User
        if (!$user || !$user->sekolah) {
            return redirect()->back()->with('error', 'Data sekolah tidak ditemukan.');
        }

        $profil = $user->sekolah->profil;
        if (!$profil) {
            return redirect()->back()->with('error', 'Lengkapi identitas sekolah untuk periode ini dulu.');
        }

        // Update status jadi "0" = menunggu verifikasi
        $profil->update([
            'status_verifikasi' => 1           
            
        ]);

        return redirect()->back()->with('success', 'Data sekolah berhasil diajukan untuk verifikasi.');
    }

    public function update_identitas(Request $request)
    {
        $request->validate([
            'foto_sekolah' => FotoWebp::aturan(),
            'npsn' => 'required|string|max:20',
            'tingkatan' => 'required|string|max:50',
            'nama' => 'required|string|max:255',
            'alamat' => 'required|string',
            'telepon' => 'nullable|string|max:20',
            'email' => 'nullable|email|max:100',
            'website' => 'nullable|string|max:100',
            'kepsek_nama' => 'required|string|max:255',
            'kepsek_hp' => 'required|string|max:50',
            'kepsek_foto' => FotoWebp::aturan(),
            'sk_ijin' => 'nullable|string|max:100',
            'status_sekolah' => 'required|in:Negeri,Swasta',
            'status_akreditasi' => 'required|in:Terakreditasi A,Terakreditasi B,Terakreditasi C,Belum Terakreditasi,Tidak Terakreditasi',
            'status_tanah' => 'required|in:Sertifikat Hak Milik (SHM),Sertifikat Hak Guna Bangunan (SHGB),Tanah Wakaf,Tanah Negara',
            'jum_siswa_pria' => 'nullable|integer|min:0',
            'jum_siswa_wanita' => 'nullable|integer|min:0',
            'jum_guru' => 'nullable|integer|min:0',
            'unbk_status' => 'nullable|in:Mandiri,Menumpang,Gabungan,Belum UNBK,Tidak Berlaku',
            'unbk_tahun' => 'nullable|digits:4',
            'kecamatan_id' => 'required|exists:kecamatan,id',
        ], [
            ...FotoWebp::pesan('foto_sekolah', 'Foto sekolah'),
            ...FotoWebp::pesan('kepsek_foto', 'Foto kepala sekolah'),
        ]);

        $idsekolah = Auth::user()->sekolah_id;
        $sekolah = Sekolah::findOrFail($idsekolah);
        $profil = SekolahPeriode::firstOrNew(['sekolah_id' => $sekolah->id]);

        // Foto baru disimpan sebagai WebP; foto lama baru dihapus setelah data tersimpan
        $fotoLama = [];
        foreach (['foto_sekolah' => 'foto_sekolah', 'kepsek_foto' => 'foto_kepsek'] as $field => $folder) {
            if ($request->hasFile($field)) {
                $pathBaru = FotoWebp::simpan($request->file($field), $folder, $field);
                $fotoLama[] = $profil->$field;
                $profil->$field = $pathBaru;
            }
        }

        // Data induk sekolah, sama untuk semua periode
        $sekolah->fill([
            'npsn' => $request->npsn,
            'tingkatan' => $request->tingkatan,
            'nama' => $request->nama,
            'alamat' => $request->alamat,
            'kecamatan_id' => $request->kecamatan_id,
            'kota_id' => Kecamatan::find($request->kecamatan_id)->kota_id ?? null,
        ]);

        // Isian untuk periode aktif
        $profil->fill([
            'telepon' => $request->telepon,
            'email' => $request->email,
            'website' => $request->website,
            'kepsek_nama' => $request->kepsek_nama,
            'kepsek_hp' => $request->kepsek_hp,
            'sk_ijin' => $request->sk_ijin,
            'status_sekolah' => $request->status_sekolah,
            'status_akreditasi' => $request->status_akreditasi,
            'status_tanah' => $request->status_tanah,
            'jum_siswa_pria' => $request->jum_siswa_pria,
            'jum_siswa_wanita' => $request->jum_siswa_wanita,
            'jum_guru' => $request->jum_guru,
            'unbk_status' => $request->unbk_status,
            'unbk_tahun' => $request->unbk_tahun,
            'status_verifikasi' => 0,
            'keterangan_verifikasi' => $request->keterangan_verifikasi,
        ]);

        DB::transaction(function () use ($sekolah, $profil) {
            $sekolah->save();
            $profil->save();
        });

        Storage::disk('public')->delete(array_filter($fotoLama));

        return redirect()->back()->with('success', 'Data sekolah berhasil diperbarui.');
    }

    public function index_sosekbud()
    {

        $idsekolah = Auth::user()->sekolah_id;
        $sekolah = Sekolah::with('sekolah_sosekbud')->find(Auth::user()->sekolah_id);

        return view('pages.operator-sekolah.sekolah.sosekbud', compact('sekolah'));
    }

    public function update_sosekbud(Request $request)
    {
        $request->validate([
            'kondisi_geografis' => 'required|string',
            'kondisi_sosekbud' => 'required|string',
            'akses_transportasi' => 'required|string',
        ]);

        $idsekolah = Auth::user()->sekolah_id;
        SekolahSosekbud::updateOrCreate(['sekolah_id' => $idsekolah], [
            'kondisi_geografis' => $request->kondisi_geografis,
            'kondisi_sosekbud' => $request->kondisi_sosekbud,
            'akses_transportasi' => $request->akses_transportasi,
        ]);

        return redirect()->back()->with('success', 'Data sekolah berhasil diperbarui');
    }
}
