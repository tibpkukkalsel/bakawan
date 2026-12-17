<?php

namespace App\Http\Controllers;

use App\Http\Requests\Rekanan\StoreRekananRequest;
use App\Http\Requests\Rekanan\UpdateRekananRequest;
use App\Models\Rekanan;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RekananController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim($request->string('search')->toString());
        $jenis = $request->string('jenis')->toString();
        $perPage = in_array($request->integer('per_page'), [10, 25, 50], true)
            ? $request->integer('per_page')
            : 10;

        $query = Rekanan::query();

        if ($search !== '') {
            $query->where(function ($subQuery) use ($search): void {
                $subQuery->where('nama_rekanan', 'like', "%{$search}%")
                    ->orWhere('nama_pimpinan', 'like', "%{$search}%")
                    ->orWhere('npwp', 'like', "%{$search}%");
            });
        }

        if (in_array($jenis, ['toko_cv', 'perorangan'], true)) {
            $query->where('jenis', $jenis);
        }

        return view('rekanans.index', [
            'rekanans' => $query->orderBy('nama_rekanan')->paginate($perPage)->withQueryString(),
            'filters' => [
                'search' => $search,
                'jenis' => $jenis,
                'per_page' => $perPage,
            ],
        ]);
    }

    public function create(): View
    {
        return view('rekanans.create');
    }

    public function store(StoreRekananRequest $request): RedirectResponse
    {
        Rekanan::create($request->validated());

        return redirect()->route('rekanans.index')->with('success', 'Data rekanan berhasil ditambahkan.');
    }

    public function edit(Rekanan $rekanan): View
    {
        return view('rekanans.edit', [
            'rekanan' => $rekanan,
        ]);
    }

    public function update(UpdateRekananRequest $request, Rekanan $rekanan): RedirectResponse
    {
        $rekanan->update($request->validated());

        return redirect()->route('rekanans.index')->with('success', 'Data rekanan berhasil diperbarui.');
    }

    public function destroy(Rekanan $rekanan): RedirectResponse
    {
        try {
            $rekanan->delete();
        } catch (QueryException) {
            return redirect()->route('rekanans.index')->with(
                'error',
                'Rekanan tidak dapat dihapus karena sudah digunakan pada data SPJ.',
            );
        }

        return redirect()->route('rekanans.index')->with('success', 'Data rekanan berhasil dihapus.');
    }
}
