<?php

namespace App\Http\Controllers;

use App\Http\Requests\TahunAnggaran\StoreTahunAnggaranRequest;
use App\Http\Requests\TahunAnggaran\UpdateTahunAnggaranRequest;
use App\Models\TahunAnggaran;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class TahunAnggaranController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', TahunAnggaran::class);

        $search = trim($request->string('search')->toString());
        $status = $request->string('status')->toString();
        $perPage = in_array($request->integer('per_page'), [10, 25, 50], true)
            ? $request->integer('per_page')
            : 10;

        $query = TahunAnggaran::query()->with(['creator', 'updater']);

        if ($search !== '') {
            $query->where(function ($subQuery) use ($search): void {
                $subQuery->where('tahun', 'like', "%{$search}%")
                    ->orWhere('nomor_dpa', 'like', "%{$search}%")
                    ->orWhere('catatan_lock', 'like', "%{$search}%");
            });
        }

        if (in_array($status, ['draft', 'menunggu_kpa', 'terkunci', 'edit'], true)) {
            $query->where('status', $status);
        }

        return view('tahun-anggarans.index', [
            'tahunAnggarans' => $query->orderByDesc('tahun')->paginate($perPage)->withQueryString(),
            'filters' => [
                'search' => $search,
                'status' => $status,
                'per_page' => $perPage,
            ],
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', TahunAnggaran::class);

        return view('tahun-anggarans.create');
    }

    public function store(StoreTahunAnggaranRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $isAktif = $request->boolean('is_aktif');

        DB::transaction(function () use ($data, $isAktif): void {
            if ($isAktif) {
                TahunAnggaran::query()->update(['is_aktif' => false]);
            }

            TahunAnggaran::create([
                'tahun' => $data['tahun'],
                'nomor_dpa' => $data['nomor_dpa'] ?? null,
                'tanggal_dpa' => $data['tanggal_dpa'] ?? null,
                'status' => $data['status'],
                'locked_at' => $data['status'] === 'terkunci' ? now() : null,
                'catatan_lock' => $data['catatan_lock'] ?? null,
                'is_aktif' => $isAktif,
            ]);
        });

        return redirect()->route('tahun-anggarans.index')->with('success', 'Tahun Anggaran berhasil ditambahkan.');
    }

    public function edit(TahunAnggaran $tahunAnggaran): View
    {
        Gate::authorize('update', $tahunAnggaran);

        return view('tahun-anggarans.edit', [
            'tahunAnggaran' => $tahunAnggaran,
        ]);
    }

    public function update(UpdateTahunAnggaranRequest $request, TahunAnggaran $tahunAnggaran): RedirectResponse
    {
        $data = $request->validated();
        $isAktif = $request->boolean('is_aktif');

        DB::transaction(function () use ($tahunAnggaran, $data, $isAktif): void {
            if ($isAktif) {
                TahunAnggaran::query()->whereKeyNot($tahunAnggaran->id)->update(['is_aktif' => false]);
            }

            $tahunAnggaran->update([
                'tahun' => $data['tahun'],
                'nomor_dpa' => $data['nomor_dpa'] ?? null,
                'tanggal_dpa' => $data['tanggal_dpa'] ?? null,
                'status' => $data['status'],
                'locked_at' => $data['status'] === 'terkunci' ? ($tahunAnggaran->locked_at ?? now()) : null,
                'catatan_lock' => $data['catatan_lock'] ?? null,
                'is_aktif' => $isAktif,
            ]);
        });

        return redirect()->route('tahun-anggarans.index')->with('success', 'Tahun Anggaran berhasil diperbarui.');
    }

    public function destroy(TahunAnggaran $tahunAnggaran): RedirectResponse
    {
        Gate::authorize('delete', $tahunAnggaran);

        try {
            $tahunAnggaran->delete();
        } catch (QueryException) {
            return redirect()->route('tahun-anggarans.index')->with(
                'error',
                'Tahun Anggaran tidak dapat dihapus karena sudah digunakan pada data SPJ atau BKU.',
            );
        }

        return redirect()->route('tahun-anggarans.index')->with('success', 'Tahun Anggaran berhasil dihapus.');
    }

    public function activate(TahunAnggaran $tahunAnggaran): RedirectResponse
    {
        Gate::authorize('update', $tahunAnggaran);

        DB::transaction(function () use ($tahunAnggaran): void {
            TahunAnggaran::query()->whereKeyNot($tahunAnggaran->id)->update(['is_aktif' => false]);
            $tahunAnggaran->update(['is_aktif' => true]);
        });

        return redirect()->route('tahun-anggarans.index')
            ->with('success', "Tahun Anggaran {$tahunAnggaran->tahun} ditetapkan sebagai tahun aktif.");
    }

    public function toggleLock(Request $request, TahunAnggaran $tahunAnggaran): RedirectResponse
    {
        Gate::authorize('update', $tahunAnggaran);

        $catatan = trim($request->string('catatan_lock')->toString());
        $isCurrentlyLocked = $tahunAnggaran->isTerkunci();
        $oldStatus = $tahunAnggaran->status;

        $newStatus = $isCurrentlyLocked ? 'edit' : 'terkunci';

        $tahunAnggaran->update([
            'status' => $newStatus,
            'locked_at' => $newStatus === 'terkunci' ? now() : null,
            'catatan_lock' => $catatan !== '' ? $catatan : $tahunAnggaran->catatan_lock,
        ]);

        $tahunAnggaran->recordAuditLog(
            aksi: $newStatus === 'terkunci' ? 'lock' : 'unlock',
            dataLama: ['status' => $oldStatus],
            dataBaru: ['status' => $newStatus],
            keterangan: $catatan !== '' ? $catatan : null,
        );

        $label = $newStatus === 'terkunci' ? 'dikunci' : 'dibuka (mode edit)';

        return redirect()->route('tahun-anggarans.index')
            ->with('success', "Tahun Anggaran {$tahunAnggaran->tahun} berhasil {$label}.");
    }
}
