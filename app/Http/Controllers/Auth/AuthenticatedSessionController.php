<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\ActivityLog;
use App\Models\TahunAnggaran;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    public function create(): View
    {
        return view('auth.login', [
            'tahunAnggarans' => TahunAnggaran::query()->orderByDesc('tahun')->get(),
        ]);
    }

    public function store(LoginRequest $request): RedirectResponse
    {
        $request->authenticate();

        $request->session()->regenerate();

        $tahunAnggaran = $request->filled('tahun_anggaran_id')
            ? TahunAnggaran::query()->find($request->integer('tahun_anggaran_id'))
            : TahunAnggaran::aktif()->first();

        if ($tahunAnggaran !== null) {
            session([
                'tahun_anggaran_id' => $tahunAnggaran->id,
                'tahun_anggaran' => $tahunAnggaran->tahun,
            ]);
        }

        /** @var User $user */
        $user = $request->user();

        ActivityLog::create([
            'user_id' => $user->id,
            'user_name' => $user->name,
            'user_role' => $user->role,
            'aksi' => 'login',
            'model_type' => User::class,
            'model_id' => $user->id,
            'data_baru' => $tahunAnggaran !== null ? [
                'tahun_anggaran_id' => $tahunAnggaran->id,
                'tahun_anggaran' => $tahunAnggaran->tahun,
            ] : null,
            'keterangan' => $tahunAnggaran !== null
                ? "Login berhasil (TA {$tahunAnggaran->tahun})"
                : 'Login berhasil',
            'ip_address' => $request->ip(),
            'created_at' => now(),
        ]);

        return redirect()->intended(route('dashboard'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('status', 'Anda berhasil keluar dari aplikasi.');
    }
}
