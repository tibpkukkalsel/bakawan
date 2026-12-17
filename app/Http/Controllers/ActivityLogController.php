<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ActivityLogController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim($request->string('search')->toString());
        $aksi = $request->string('aksi')->toString();
        $userId = $request->integer('user_id');
        $tanggalDari = trim($request->string('tanggal_dari')->toString());
        $tanggalSampai = trim($request->string('tanggal_sampai')->toString());
        $perPage = in_array($request->integer('per_page'), [10, 25, 50], true)
            ? $request->integer('per_page')
            : 10;

        $query = ActivityLog::query();

        if ($search !== '') {
            $query->where(function ($subQuery) use ($search): void {
                $subQuery->where('user_name', 'like', "%{$search}%")
                    ->orWhere('model_type', 'like', "%{$search}%")
                    ->orWhere('keterangan', 'like', "%{$search}%");
            });
        }

        if (in_array($aksi, ['create', 'update', 'delete', 'lock', 'unlock', 'login'], true)) {
            $query->where('aksi', $aksi);
        }

        if ($userId > 0) {
            $query->where('user_id', $userId);
        }

        if ($tanggalDari !== '') {
            $query->whereDate('created_at', '>=', $tanggalDari);
        }

        if ($tanggalSampai !== '') {
            $query->whereDate('created_at', '<=', $tanggalSampai);
        }

        return view('activity-logs.index', [
            'logs' => $query->latest('id')->paginate($perPage)->withQueryString(),
            'users' => User::query()->orderBy('name')->get(['id', 'name', 'role']),
            'filters' => [
                'search' => $search,
                'aksi' => $aksi,
                'user_id' => $userId,
                'tanggal_dari' => $tanggalDari,
                'tanggal_sampai' => $tanggalSampai,
                'per_page' => $perPage,
            ],
        ]);
    }
}
