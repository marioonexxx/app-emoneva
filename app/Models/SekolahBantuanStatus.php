<?php

namespace App\Models;

use App\Models\Concerns\PerPeriode;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SekolahBantuanStatus extends Model
{
    use HasFactory, PerPeriode;

    protected $table = 'sekolah_bantuan_status';

    protected $fillable = [
        'sekolah_id',
        'status',
    ];

    public function sekolah()
    {
        return $this->belongsTo(Sekolah::class, 'sekolah_id');
    }

    // detail bantuan
    public function details()
    {
        return $this->hasMany(SekolahBantuanDetail::class, 'sekolah_bantuan_status_id');
    }
}
