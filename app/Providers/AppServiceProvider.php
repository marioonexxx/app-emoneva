<?php

namespace App\Providers;

use App\Models\Periode;
use Carbon\Carbon;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
         Carbon::setLocale('id');

        View::composer('layouts.navbar', function ($view) {
            $dilihat = Periode::dilihat();
            $view->with([
                'daftarPeriode' => Periode::orderByDesc('tahun')->get(),
                'periodeDilihat' => $dilihat,
                'arsip' => $dilihat && $dilihat->id !== Periode::aktif()?->id,
            ]);
        });
    }
}
