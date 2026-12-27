<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Sekolah extends Model
{
    use HasFactory;

    protected $table = 'sekolah';

    protected $fillable = [
        'npsn',
        'tingkatan',
        'nama',
        'alamat',
        'kecamatan_id',
        'kota_id',
    ];

    /** Isian identitas dan status verifikasi pada periode yang sedang dilihat. */
    public function profil()
    {
        return $this->hasOne(SekolahPeriode::class, 'sekolah_id');
    }

    /** Menggabungkan kolom sekolah_periode. Sekolah yang belum mengisi tetap ikut dengan isian kosong. */
    public function scopeDenganProfil(Builder $query): void
    {
        $query->leftJoin('sekolah_periode', function ($join) {
            $join->on('sekolah_periode.sekolah_id', '=', 'sekolah.id')
                ->where('sekolah_periode.periode_id', Periode::dilihat()?->id);
        });
    }

    public function labKomputers()
    {
        return $this->fasilitas()->with('labs');
    }

    public function users()
    {
        return $this->hasMany(User::class);
    }

    public function fasilitas()
    {
        // Pastikan nama model 'SekolahFasilitas' sesuai dengan nama file/class yang akan Anda buat
        return $this->hasOne(SekolahFasilitas::class, 'sekolah_id');
    }


    // STATUS
    public function bantuanStatus()
    {
        return $this->hasOne(SekolahBantuanStatus::class, 'sekolah_id');
    }

    // DETAIL (via status)
    public function bantuanDetails()
    {
        return $this->hasMany(SekolahBantuanDetail::class, 'sekolah_bantuan_status_id', 'id');
    }

    public function guru()
    {
        return $this->hasMany(Guru::class, 'sekolah_id', 'id');
    }

    public function sekolah_sosekbud()
    {
        return $this->hasOne(SekolahSosekbud::class, 'sekolah_id');
    }

    public function kecamatan()
    {
        return $this->belongsTo(Kecamatan::class);
    }

    public function kota()
    {
        return $this->belongsTo(Kota::class);
    }
}
