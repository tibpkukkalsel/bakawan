<?php

namespace App\Http\Controllers;

use App\Http\Requests\MasterAnggaran\ProgramRequest;
use App\Models\Program;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProgramController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim($request->string('search')->toString());
        $perPage = in_array($request->integer('per_page'), [10, 25, 50], true)
            ? $request->integer('per_page')
            : 10;

        $query = Program::query()->withCount('kegiatans');

        if ($search !== '') {
            $query->where(function ($subQuery) use ($search): void {
                $subQuery->where('kode', 'like', "%{$search}%")
                    ->orWhere('nama', 'like', "%{$search}%");
            });
        }

        return view('programs.index', [
            'programs' => $query->orderBy('kode')->paginate($perPage)->withQueryString(),
            'filters' => [
                'search' => $search,
                'per_page' => $perPage,
            ],
        ]);
    }

    public function create(): View
    {
        return view('programs.create');
    }

    public function store(ProgramRequest $request): RedirectResponse
    {
        Program::create($request->validated());

        return redirect()->route('programs.index')->with('success', 'Program berhasil ditambahkan.');
    }

    public function edit(Program $program): View
    {
        return view('programs.edit', [
            'program' => $program,
        ]);
    }

    public function update(ProgramRequest $request, Program $program): RedirectResponse
    {
        $program->update($request->validated());

        return redirect()->route('programs.index')->with('success', 'Program berhasil diperbarui.');
    }

    public function destroy(Program $program): RedirectResponse
    {
        try {
            $program->delete();
        } catch (QueryException) {
            return redirect()->route('programs.index')->with(
                'error',
                'Program tidak dapat dihapus karena turunannya sudah digunakan pada pagu atau SPJ.',
            );
        }

        return redirect()->route('programs.index')->with('success', 'Program berhasil dihapus.');
    }
}
