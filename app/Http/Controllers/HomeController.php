<?php

namespace App\Http\Controllers;

use App\Models\Guru;
use App\Models\Kota;
use App\Models\Sekolah;
use App\Models\SekolahPeriode;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function index(): View
    {
        $jumlahKota = Kota::count();
        $jumlahSekolah = Sekolah::count();
        $jumlahGuru = Guru::count();
        $jumlahSekolahVerified = SekolahPeriode::where('status_verifikasi', '2')->count();

        // Dibulatkan ke bawah supaya 100% hanya muncul jika semua sekolah sudah terverifikasi.
        $persenSekolahVerified = $jumlahSekolah > 0
            ? intdiv($jumlahSekolahVerified * 100, $jumlahSekolah)
            : 0;

        return view('welcome', compact('jumlahKota', 'jumlahSekolah', 'jumlahGuru', 'persenSekolahVerified'));
    }
}
