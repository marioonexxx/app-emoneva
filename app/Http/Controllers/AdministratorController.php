<?php

namespace App\Http\Controllers;

use App\Models\Guru;
use App\Models\Sekolah;
use App\Models\SekolahPeriode;
use Illuminate\Http\Request;

class AdministratorController extends Controller
{
    public function index()
    {

        $jumlahSekolah = Sekolah::count();
        $jumlahGuru = Guru::count();
        $jumlahSekolahVerified = SekolahPeriode::where('status_verifikasi', '2')->count();
        $jumlahGuruVerified = Guru::where('status_verifikasi', '1')->count();

        return view('administrator.dashboard',compact('jumlahSekolah','jumlahGuru','jumlahSekolahVerified','jumlahGuruVerified') );
    }
}
