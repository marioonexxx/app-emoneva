<?php

namespace App\Http\Middleware;

use App\Models\Periode;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Menerapkan pilihan periode di navbar. Periode selain yang aktif adalah arsip: hanya bisa dilihat.
 */
class PilihPeriode
{
    public function handle(Request $request, Closure $next): Response
    {
        $aktif = Periode::aktif();
        $dipilih = $request->session()->get('periode_id');

        if ($dipilih && $dipilih != $aktif?->id && $arsip = Periode::find($dipilih)) {
            $request->attributes->set('periode_arsip', $arsip);
        }

        // Administrator hanya mengubah data induk (wilayah, sekolah, akun, periode), yang tidak terikat periode
        if (! $request->isMethodSafe() && $request->user()->role != 1) {
            if (isset($arsip)) {
                return $this->tolak($request, "Periode {$arsip->tahun} tidak aktif, jadi datanya hanya bisa dilihat. Pilih periode aktif dulu.");
            }
            if (! $aktif) {
                return $this->tolak($request, 'Belum ada periode aktif. Hubungi administrator.');
            }
        }

        return $next($request);
    }

    private function tolak(Request $request, string $pesan): Response
    {
        return $request->expectsJson()
            ? response()->json(['message' => $pesan], 409)
            : redirect()->back()->with('periode_error', $pesan);
    }
}
