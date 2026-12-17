<?php

namespace App\Http\Controllers;

use App\Models\TahunAnggaran;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class TahunAnggaranSwitchController extends Controller
{
    public function __invoke(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'tahun_anggaran_id' => ['required', 'integer', 'exists:tahun_anggarans,id'],
        ]);

        $tahunAnggaran = TahunAnggaran::query()->findOrFail($validated['tahun_anggaran_id']);

        $request->session()->put([
            'tahun_anggaran_id' => $tahunAnggaran->id,
            'tahun_anggaran' => $tahunAnggaran->tahun,
        ]);

        return back()->with('success', "Tahun Anggaran sesi diganti ke {$tahunAnggaran->tahun}.");
    }
}
