<?php

namespace App\Http\Controllers;

use App\Http\Requests\Users\StoreUserRequest;
use App\Http\Requests\Users\UpdateUserRequest;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', User::class);

        $actor = $request->user();
        $search = trim($request->string('search')->toString());
        $role = $request->string('role')->toString();
        $status = $request->string('status')->toString();
        $perPage = in_array($request->integer('per_page'), [10, 25, 50], true)
            ? $request->integer('per_page')
            : 10;

        $query = User::query()->with('pptk');

        if ($actor->role === 'pptk') {
            $query->where('role', 'staf')->where('pptk_id', $actor->id);
        } elseif ($role !== '') {
            $query->where('role', $role);
        }

        if ($search !== '') {
            $query->where(function ($subQuery) use ($search): void {
                $subQuery->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('nip', 'like', "%{$search}%");
            });
        }

        if ($status === 'aktif') {
            $query->where('is_aktif', true);
        } elseif ($status === 'nonaktif') {
            $query->where('is_aktif', false);
        }

        return view('users.index', [
            'users' => $query->orderBy('name')->paginate($perPage)->withQueryString(),
            'filters' => [
                'search' => $search,
                'role' => $role,
                'status' => $status,
                'per_page' => $perPage,
            ],
        ]);
    }

    public function create(Request $request): View
    {
        Gate::authorize('create', User::class);

        return view('users.create', [
            'pptks' => $this->getAvailablePptks($request->user()),
        ]);
    }

    public function store(StoreUserRequest $request): RedirectResponse
    {
        $actor = $request->user();
        $data = $request->validated();

        $role = $actor->role === 'pptk' ? 'staf' : $data['role'];
        $pptkId = match (true) {
            $actor->role === 'pptk' => $actor->id,
            $role === 'staf' => $data['pptk_id'] ?? null,
            default => null,
        };

        User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'nip' => $data['nip'] ?? null,
            'jabatan' => $data['jabatan'] ?? null,
            'role' => $role,
            'pptk_id' => $pptkId,
            'password' => $data['password'],
            'is_aktif' => $request->boolean('is_aktif', true),
        ]);

        return redirect()->route('users.index')->with('success', 'Pengguna berhasil ditambahkan.');
    }

    public function edit(Request $request, User $user): View
    {
        Gate::authorize('update', $user);

        return view('users.edit', [
            'user' => $user,
            'pptks' => $this->getAvailablePptks($request->user()),
        ]);
    }

    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        $actor = $request->user();
        $data = $request->validated();

        $role = $actor->role === 'pptk' ? 'staf' : $data['role'];
        $pptkId = match (true) {
            $actor->role === 'pptk' => $actor->id,
            $role === 'staf' => $data['pptk_id'] ?? null,
            default => null,
        };

        $payload = [
            'name' => $data['name'],
            'email' => $data['email'],
            'nip' => $data['nip'] ?? null,
            'jabatan' => $data['jabatan'] ?? null,
            'role' => $role,
            'pptk_id' => $pptkId,
            'is_aktif' => $actor->id === $user->id ? true : $request->boolean('is_aktif'),
        ];

        if (! empty($data['password'])) {
            $payload['password'] = $data['password'];
        }

        $user->update($payload);

        return redirect()->route('users.index')->with('success', 'Data pengguna berhasil diperbarui.');
    }

    public function toggleActive(Request $request, User $user): RedirectResponse
    {
        Gate::authorize('update', $user);

        if ($request->user()->id === $user->id) {
            return redirect()->route('users.index')->with(
                'error',
                'Anda tidak dapat menonaktifkan akun Anda sendiri.',
            );
        }

        $user->update([
            'is_aktif' => ! $user->is_aktif,
        ]);

        $statusLabel = $user->is_aktif ? 'diaktifkan' : 'dinonaktifkan';

        return redirect()->route('users.index')
            ->with('success', "Akun {$user->name} berhasil {$statusLabel}.");
    }

    public function destroy(User $user): RedirectResponse
    {
        Gate::authorize('delete', $user);

        if ($user->sudahDipakaiTransaksi()) {
            return redirect()->route('users.index')->with(
                'error',
                'Akun yang sudah terpakai pada transaksi atau arsip SPJ tidak dapat dihapus permanen. Gunakan tombol Nonaktifkan Akun.',
            );
        }

        try {
            $user->delete();
        } catch (QueryException) {
            return redirect()->route('users.index')->with(
                'error',
                'Pengguna tidak dapat dihapus karena masih terikat pada arsip SPJ atau Sub Kegiatan. Silakan nonaktifkan akunnya.',
            );
        }

        return redirect()->route('users.index')->with('success', 'Pengguna berhasil dihapus.');
    }

    /**
     * @return Collection<int, User>
     */
    private function getAvailablePptks(User $actor)
    {
        if ($actor->role === 'pptk') {
            return User::query()->whereKey($actor->id)->get();
        }

        return User::query()->where('role', 'pptk')->orderBy('name')->get();
    }
}
