<?php

namespace App\Http\Controllers;

use App\Http\Requests\MasterAnggaran\SubKegiatanRequest;
use App\Models\Kegiatan;
use App\Models\SubKegiatan;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SubKegiatanController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim($request->string('search')->toString());
        $kegiatanId = $request->integer('kegiatan_id');
        $perPage = in_array($request->integer('per_page'), [10, 25, 50], true)
            ? $request->integer('per_page')
            : 10;

        $query = SubKegiatan::query()->with('kegiatan.program');

        if ($kegiatanId > 0) {
            $query->where('kegiatan_id', $kegiatanId);
        }

        if ($search !== '') {
            $query->where(function ($subQuery) use ($search): void {
                $subQuery->where('kode', 'like', "%{$search}%")
                    ->orWhere('nama', 'like', "%{$search}%");
            });
        }

        return view('sub-kegiatans.index', [
            'subKegiatans' => $query->orderBy('kode')->paginate($perPage)->withQueryString(),
            'kegiatans' => Kegiatan::query()->with('program')->orderBy('kode')->get(),
            'filters' => [
                'search' => $search,
                'kegiatan_id' => $kegiatanId > 0 ? $kegiatanId : '',
                'per_page' => $perPage,
            ],
        ]);
    }

    public function create(): View
    {
        return view('sub-kegiatans.create', [
            'kegiatans' => Kegiatan::query()->with('program')->orderBy('kode')->get(),
        ]);
    }

    public function store(SubKegiatanRequest $request): RedirectResponse
    {
        SubKegiatan::create($request->validated());

        return redirect()->route('sub-kegiatans.index')->with('success', 'Sub Kegiatan berhasil ditambahkan.');
    }

    public function edit(SubKegiatan $subKegiatan): View
    {
        return view('sub-kegiatans.edit', [
            'subKegiatan' => $subKegiatan,
            'kegiatans' => Kegiatan::query()->with('program')->orderBy('kode')->get(),
        ]);
    }

    public function update(SubKegiatanRequest $request, SubKegiatan $subKegiatan): RedirectResponse
    {
        $subKegiatan->update($request->validated());

        return redirect()->route('sub-kegiatans.index')->with('success', 'Sub Kegiatan berhasil diperbarui.');
    }

    public function destroy(SubKegiatan $subKegiatan): RedirectResponse
    {
        try {
            $subKegiatan->delete();
        } catch (QueryException) {
            return redirect()->route('sub-kegiatans.index')->with(
                'error',
                'Sub Kegiatan tidak dapat dihapus karena sudah digunakan pada RKA/DPA atau SPJ.',
            );
        }

        return redirect()->route('sub-kegiatans.index')->with('success', 'Sub Kegiatan berhasil dihapus.');
    }
}
