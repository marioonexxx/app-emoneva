<?php

namespace App\Models;

use App\Models\Concerns\PerPeriode;
use Illuminate\Database\Eloquent\Model;

/** Isian identitas dan status verifikasi sekolah pada satu periode. */
class SekolahPeriode extends Model
{
    use PerPeriode;

    protected $table = 'sekolah_periode';

    protected $fillable = [
        'sekolah_id',
        'telepon',
        'email',
        'website',
        'foto_sekolah',
        'kepsek_nama',
        'kepsek_hp',
        'kepsek_foto',
        'sk_ijin',
        'status_sekolah',
        'status_akreditasi',
        'status_tanah',
        'jum_siswa_pria',
        'jum_siswa_wanita',
        'jum_guru',
        'unbk_status',
        'unbk_tahun',
        'status_verifikasi',
        'keterangan_verifikasi',
    ];

    public function sekolah()
    {
        return $this->belongsTo(Sekolah::class);
    }
}
