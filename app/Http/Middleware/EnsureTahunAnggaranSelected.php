<?php

namespace App\Http\Middleware;

use App\Models\TahunAnggaran;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureTahunAnggaranSelected
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->session()->has('tahun_anggaran_id')) {
            $tahunAktif = TahunAnggaran::aktif()->first();

            if ($tahunAktif !== null) {
                $request->session()->put([
                    'tahun_anggaran_id' => $tahunAktif->id,
                    'tahun_anggaran' => $tahunAktif->tahun,
                ]);
            }
        }

        return $next($request);
    }
}
