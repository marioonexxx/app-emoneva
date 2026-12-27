<?php

namespace App\Models\Concerns;

use App\Models\Periode;
use Illuminate\Database\Eloquent\Builder;

/**
 * Untuk tabel yang datanya terpisah per periode: pembacaan mengikuti periode yang sedang dilihat,
 * dan baris baru masuk ke periode aktif.
 */
trait PerPeriode
{
    protected static function bootPerPeriode(): void
    {
        static::addGlobalScope('periode', function (Builder $query) {
            $query->where($query->qualifyColumn('periode_id'), Periode::dilihat()?->id);
        });

        static::creating(function ($model) {
            $model->periode_id ??= Periode::aktif()?->id;
        });
    }
}
