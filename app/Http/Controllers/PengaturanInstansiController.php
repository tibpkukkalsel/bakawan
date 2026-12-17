<?php

namespace App\Http\Controllers;

use App\Http\Requests\PengaturanInstansi\UpdatePengaturanInstansiRequest;
use App\Models\PengaturanInstansi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class PengaturanInstansiController extends Controller
{
    public function edit(Request $request): View
    {
        abort_unless($request->user()?->role === 'admin', 403);

        $instansi = PengaturanInstansi::query()->first() ?? new PengaturanInstansi([
            'nama_pemda' => 'Pemerintah Provinsi Kalimantan Selatan',
            'nama_dinas' => 'Dinas Koperasi dan UKM Provinsi Kalimantan Selatan',
            'nama_unit' => 'Balai Pelatihan Koperasi dan Usaha Kecil Provinsi Kalimantan Selatan',
        ]);

        return view('pengaturan-instansi.edit', [
            'instansi' => $instansi,
        ]);
    }

    public function update(UpdatePengaturanInstansiRequest $request): RedirectResponse
    {
        $instansi = PengaturanInstansi::query()->first() ?? new PengaturanInstansi;
        $data = $request->safe()->except(['logo']);

        if ($request->hasFile('logo')) {
            if ($instansi->logo_path) {
                Storage::disk('public')->delete($instansi->logo_path);
            }

            $data['logo_path'] = $request->file('logo')->store('logo', 'public');
        }

        $instansi->fill($data);
        $instansi->save();

        return redirect()->route('pengaturan-instansi.edit')
            ->with('success', 'Pengaturan instansi berhasil disimpan.');
    }
}
