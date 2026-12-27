<?php

namespace App\Http\Controllers;

use App\Models\Guru;
use App\Models\Sekolah;
use App\Models\SekolahPeriode;
use Illuminate\Http\Request;

class UserVerifikatorController extends Controller
{
    public function index()
    {
         $jumlahSekolah = Sekolah::count();
        $jumlahGuru = Guru::count();
        $jumlahSekolahNotInput = $jumlahSekolah - SekolahPeriode::whereIn('status_verifikasi', ['1', '2', '3'])->count();
        $jumlahSekolahWaitVerified = SekolahPeriode::where('status_verifikasi', '1')->count();
        $jumlahSekolahVerified = SekolahPeriode::where('status_verifikasi', '2')->count();
        $jumlahGuruWaitVerified = Guru::where('status_verifikasi', '0')->count();
        $jumlahGuruVerified = Guru::where('status_verifikasi', '1')->count();
        return view('verifikator.dashboard', compact('jumlahGuruWaitVerified','jumlahSekolahWaitVerified','jumlahSekolahNotInput','jumlahSekolah', 'jumlahGuru','jumlahGuruVerified','jumlahSekolahVerified'));
    }
}
