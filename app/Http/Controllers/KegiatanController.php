<?php

namespace App\Http\Controllers;

use App\Http\Requests\MasterAnggaran\KegiatanRequest;
use App\Models\Kegiatan;
use App\Models\Program;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class KegiatanController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim($request->string('search')->toString());
        $programId = $request->integer('program_id');
        $perPage = in_array($request->integer('per_page'), [10, 25, 50], true)
            ? $request->integer('per_page')
            : 10;

        $query = Kegiatan::query()->with('program')->withCount('subKegiatans');

        if ($programId > 0) {
            $query->where('program_id', $programId);
        }

        if ($search !== '') {
            $query->where(function ($subQuery) use ($search): void {
                $subQuery->where('kode', 'like', "%{$search}%")
                    ->orWhere('nama', 'like', "%{$search}%");
            });
        }

        return view('kegiatans.index', [
            'kegiatans' => $query->orderBy('kode')->paginate($perPage)->withQueryString(),
            'programs' => Program::query()->orderBy('kode')->get(),
            'filters' => [
                'search' => $search,
                'program_id' => $programId > 0 ? $programId : '',
                'per_page' => $perPage,
            ],
        ]);
    }

    public function create(): View
    {
        return view('kegiatans.create', [
            'programs' => Program::query()->orderBy('kode')->get(),
        ]);
    }

    public function store(KegiatanRequest $request): RedirectResponse
    {
        Kegiatan::create($request->validated());

        return redirect()->route('kegiatans.index')->with('success', 'Kegiatan berhasil ditambahkan.');
    }

    public function edit(Kegiatan $kegiatan): View
    {
        return view('kegiatans.edit', [
            'kegiatan' => $kegiatan,
            'programs' => Program::query()->orderBy('kode')->get(),
        ]);
    }

    public function update(KegiatanRequest $request, Kegiatan $kegiatan): RedirectResponse
    {
        $kegiatan->update($request->validated());

        return redirect()->route('kegiatans.index')->with('success', 'Kegiatan berhasil diperbarui.');
    }

    public function destroy(Kegiatan $kegiatan): RedirectResponse
    {
        try {
            $kegiatan->delete();
        } catch (QueryException) {
            return redirect()->route('kegiatans.index')->with(
                'error',
                'Kegiatan tidak dapat dihapus karena turunannya sudah digunakan pada pagu atau SPJ.',
            );
        }

        return redirect()->route('kegiatans.index')->with('success', 'Kegiatan berhasil dihapus.');
    }
}
