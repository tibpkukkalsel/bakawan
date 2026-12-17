<?php

namespace App\Http\Controllers;

use App\Http\Requests\MasterAnggaran\KodeRekeningRequest;
use App\Models\KodeRekening;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class KodeRekeningController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim($request->string('search')->toString());
        $jenisBelanja = $request->string('jenis_belanja')->toString();
        $perPage = in_array($request->integer('per_page'), [10, 25, 50], true)
            ? $request->integer('per_page')
            : 10;

        $query = KodeRekening::query();

        if (in_array($jenisBelanja, KodeRekening::JENIS_BELANJA, true)) {
            $query->where('jenis_belanja', $jenisBelanja);
        }

        if ($search !== '') {
            $query->where(function ($subQuery) use ($search): void {
                $subQuery->where('kode', 'like', "%{$search}%")
                    ->orWhere('nama', 'like', "%{$search}%");
            });
        }

        return view('kode-rekenings.index', [
            'kodeRekenings' => $query->orderBy('kode')->paginate($perPage)->withQueryString(),
            'jenisBelanjaOptions' => KodeRekening::JENIS_BELANJA,
            'filters' => [
                'search' => $search,
                'jenis_belanja' => in_array($jenisBelanja, KodeRekening::JENIS_BELANJA, true) ? $jenisBelanja : '',
                'per_page' => $perPage,
            ],
        ]);
    }

    public function create(): View
    {
        return view('kode-rekenings.create', [
            'jenisBelanjaOptions' => KodeRekening::JENIS_BELANJA,
        ]);
    }

    public function store(KodeRekeningRequest $request): RedirectResponse
    {
        KodeRekening::create($request->validated());

        return redirect()->route('kode-rekenings.index')->with('success', 'Kode Rekening berhasil ditambahkan.');
    }

    public function edit(KodeRekening $kodeRekening): View
    {
        return view('kode-rekenings.edit', [
            'kodeRekening' => $kodeRekening,
            'jenisBelanjaOptions' => KodeRekening::JENIS_BELANJA,
        ]);
    }

    public function update(KodeRekeningRequest $request, KodeRekening $kodeRekening): RedirectResponse
    {
        $kodeRekening->update($request->validated());

        return redirect()->route('kode-rekenings.index')->with('success', 'Kode Rekening berhasil diperbarui.');
    }

    public function destroy(KodeRekening $kodeRekening): RedirectResponse
    {
        try {
            $kodeRekening->delete();
        } catch (QueryException) {
            return redirect()->route('kode-rekenings.index')->with(
                'error',
                'Kode Rekening tidak dapat dihapus karena sudah digunakan pada Kelompok Belanja.',
            );
        }

        return redirect()->route('kode-rekenings.index')->with('success', 'Kode Rekening berhasil dihapus.');
    }
}
