<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Periode extends Model
{
    use HasFactory;

    protected $table = 'periode';

    protected $fillable = ['tahun'];

    /** Model yang datanya terpisah per periode. */
    private const MODEL_ISIAN = [
        SekolahPeriode::class,
        Guru::class,
        SekolahSosekbud::class,
        SekolahBantuanStatus::class,
        SekolahFasilitas::class,
    ];

    protected static function booted(): void
    {
        $lupakan = fn () => request()->attributes->remove('periode_aktif');
        static::saved($lupakan);
        static::deleted($lupakan);
    }

    /** Periode pengisian yang sedang berjalan. Data baru selalu masuk ke sini. */
    public static function aktif(): ?self
    {
        $ingatan = request()->attributes;
        if (! $ingatan->has('periode_aktif')) {
            $ingatan->set('periode_aktif', self::where('status', 1)->orderByDesc('tahun')->first());
        }

        return $ingatan->get('periode_aktif');
    }

    /** Periode yang sedang dilihat: arsip yang dipilih pengguna (lihat middleware PilihPeriode) atau periode aktif. */
    public static function dilihat(): ?self
    {
        return request()->attributes->get('periode_arsip') ?? self::aktif();
    }

    public function punyaData(): bool
    {
        foreach (self::MODEL_ISIAN as $model) {
            if ($model::withoutGlobalScope('periode')->where('periode_id', $this->id)->exists()) {
                return true;
            }
        }

        return false;
    }
}
