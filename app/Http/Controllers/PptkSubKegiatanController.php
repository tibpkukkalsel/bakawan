<?php

namespace App\Http\Controllers;

use App\Http\Requests\MasterAnggaran\AssignPptkSubKegiatanRequest;
use App\Models\ActivityLog;
use App\Models\PptkSubKegiatan;
use App\Models\Spj;
use App\Models\SubKegiatan;
use App\Models\TahunAnggaran;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PptkSubKegiatanController extends Controller
{
    public function index(Request $request): View
    {
        $tahunAnggaranId = (int) ($request->session()->get('tahun_anggaran_id')
            ?? TahunAnggaran::aktif()->value('id'));

        $tahunAnggaran = $tahunAnggaranId > 0
            ? TahunAnggaran::query()->find($tahunAnggaranId)
            : null;

        $search = trim($request->string('search')->toString());
        $pptkFilter = $request->string('pptk_filter')->toString();
        $perPage = in_array($request->integer('per_page'), [10, 25, 50], true)
            ? $request->integer('per_page')
            : 10;

        $query = SubKegiatan::query()
            ->with([
                'kegiatan.program',
                'pptkSubKegiatans' => fn ($subQuery) => $subQuery
                    ->where('tahun_anggaran_id', $tahunAnggaranId)
                    ->with('pptk'),
            ]);

        if ($search !== '') {
            $query->where(function ($subQuery) use ($search): void {
                $subQuery->where('kode', 'like', "%{$search}%")
                    ->orWhere('nama', 'like', "%{$search}%");
            });
        }

        if ($pptkFilter === 'belum') {
            $query->whereDoesntHave(
                'pptkSubKegiatans',
                fn ($subQuery) => $subQuery->where('tahun_anggaran_id', $tahunAnggaranId),
            );
        } elseif (is_numeric($pptkFilter) && (int) $pptkFilter > 0) {
            $query->whereHas(
                'pptkSubKegiatans',
                fn ($subQuery) => $subQuery
                    ->where('tahun_anggaran_id', $tahunAnggaranId)
                    ->where('pptk_id', (int) $pptkFilter),
            );
        }

        $pptks = User::query()
            ->where('role', 'pptk')
            ->where('is_aktif', true)
            ->orderBy('name')
            ->get();

        $allPptks = User::query()
            ->where('role', 'pptk')
            ->orderBy('name')
            ->get();

        return view('pptk-sub-kegiatans.index', [
            'tahunAnggaran' => $tahunAnggaran,
            'subKegiatans' => $query->orderBy('kode')->paginate($perPage)->withQueryString(),
            'pptks' => $pptks,
            'allPptks' => $allPptks,
            'filters' => [
                'search' => $search,
                'pptk_filter' => $pptkFilter,
                'per_page' => $perPage,
            ],
        ]);
    }

    public function assign(AssignPptkSubKegiatanRequest $request): RedirectResponse
    {
        $tahunAnggaranId = (int) ($request->session()->get('tahun_anggaran_id')
            ?? TahunAnggaran::aktif()->value('id'));

        if ($tahunAnggaranId <= 0) {
            return redirect()->route('tahun-anggarans.index')
                ->with('error', 'Silakan buat atau pilih Tahun Anggaran aktif terlebih dahulu.');
        }

        $subKegiatan = SubKegiatan::query()->findOrFail($request->integer('sub_kegiatan_id'));
        $pptkBaru = User::query()->findOrFail($request->integer('pptk_id'));
        $pindahkanStaf = $request->boolean('pindahkan_staf');
        $alihkanSpj = $request->boolean('alihkan_spj');

        $summary = DB::transaction(function () use (
            $request,
            $tahunAnggaranId,
            $subKegiatan,
            $pptkBaru,
            $pindahkanStaf,
            $alihkanSpj,
        ): array {
            $existing = PptkSubKegiatan::query()
                ->where('tahun_anggaran_id', $tahunAnggaranId)
                ->where('sub_kegiatan_id', $subKegiatan->id)
                ->first();

            $pptkLamaId = $existing?->pptk_id;
            $stafMoved = 0;
            $spjMoved = 0;

            $mapping = PptkSubKegiatan::query()->updateOrCreate(
                [
                    'tahun_anggaran_id' => $tahunAnggaranId,
                    'sub_kegiatan_id' => $subKegiatan->id,
                ],
                [
                    'pptk_id' => $pptkBaru->id,
                ],
            );

            if ($pptkLamaId !== null && $pptkLamaId !== $pptkBaru->id) {
                if ($pindahkanStaf) {
                    $stafMoved = User::query()
                        ->where('role', 'staf')
                        ->where('pptk_id', $pptkLamaId)
                        ->update(['pptk_id' => $pptkBaru->id]);
                }

                if ($alihkanSpj) {
                    $spjs = Spj::query()
                        ->where('tahun_anggaran_id', $tahunAnggaranId)
                        ->where('sub_kegiatan_id', $subKegiatan->id)
                        ->where('pptk_id', $pptkLamaId)
                        ->whereIn('status', ['draft', 'ditolak_kpa', 'ditolak_bendahara'])
                        ->get();

                    foreach ($spjs as $spj) {
                        $spj->update(['pptk_id' => $pptkBaru->id]);
                        $spjMoved++;
                    }
                }
            }

            $actor = $request->user();

            ActivityLog::create([
                'user_id' => $actor?->id,
                'user_name' => $actor?->name,
                'user_role' => $actor?->role,
                'aksi' => $existing === null ? 'create' : 'update',
                'model_type' => PptkSubKegiatan::class,
                'model_id' => $mapping->id,
                'data_lama' => $pptkLamaId !== null ? ['pptk_id' => $pptkLamaId] : null,
                'data_baru' => [
                    'pptk_id' => $pptkBaru->id,
                    'staf_dipindahkan' => $stafMoved,
                    'spj_dialihkan' => $spjMoved,
                ],
                'keterangan' => "Mapping PPTK Sub Kegiatan {$subKegiatan->kode} -> {$pptkBaru->name}",
                'ip_address' => $request->ip(),
                'created_at' => now(),
            ]);

            return [
                'is_replacement' => $pptkLamaId !== null && $pptkLamaId !== $pptkBaru->id,
                'staf_moved' => $stafMoved,
                'spj_moved' => $spjMoved,
            ];
        });

        $message = "PPTK untuk Sub Kegiatan {$subKegiatan->kode} ditetapkan ke {$pptkBaru->name}.";

        if ($summary['is_replacement']) {
            $details = [];
            if ($summary['staf_moved'] > 0) {
                $details[] = "{$summary['staf_moved']} staf dipindahkan";
            }
            if ($summary['spj_moved'] > 0) {
                $details[] = "{$summary['spj_moved']} SPJ draft/ditolak dialihkan";
            }
            if ($details !== []) {
                $message .= ' ('.implode(', ', $details).')';
            }
        }

        return redirect()->route('pptk-sub-kegiatans.index')->with('success', $message);
    }

    public function destroy(PptkSubKegiatan $pptkSubKegiatan): RedirectResponse
    {
        $pptkSubKegiatan->delete();

        return redirect()->route('pptk-sub-kegiatans.index')
            ->with('success', 'Mapping PPTK untuk Sub Kegiatan berhasil dilepas.');
    }
}
