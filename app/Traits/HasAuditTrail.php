<?php

namespace App\Traits;

use App\Models\ActivityLog;
use App\Models\User;
use BackedEnum;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Arr;

trait HasAuditTrail
{
    public static function bootHasAuditTrail(): void
    {
        static::creating(function (Model $model): void {
            $userId = auth()->id();

            if ($userId !== null && $model->created_by === null) {
                $model->created_by = $userId;
            }
        });

        static::updating(function (Model $model): void {
            $userId = auth()->id();

            if ($userId !== null && ! $model->isDirty('updated_by')) {
                $model->updated_by = $userId;
            }
        });

        static::created(function (Model $model): void {
            $model->recordAuditLog(
                aksi: 'create',
                dataLama: null,
                dataBaru: $model->getAttributes(),
            );
        });

        static::updated(function (Model $model): void {
            $dirty = Arr::except($model->getDirty(), ['updated_at']);

            if ($dirty === []) {
                return;
            }

            $dataLama = [];
            $dataBaru = [];

            foreach ($dirty as $column => $newValue) {
                $dataLama[$column] = $model->getOriginal($column);
                $dataBaru[$column] = $newValue;
            }

            $model->recordAuditLog(
                aksi: 'update',
                dataLama: $dataLama,
                dataBaru: $dataBaru,
            );
        });

        static::deleted(function (Model $model): void {
            $model->recordAuditLog(
                aksi: 'delete',
                dataLama: $model->getOriginal(),
                dataBaru: null,
            );
        });
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function activityLogs(): MorphMany
    {
        return $this->morphMany(ActivityLog::class, 'model', 'model_type', 'model_id');
    }

    /**
     * @param  array<string, mixed>|null  $dataLama
     * @param  array<string, mixed>|null  $dataBaru
     */
    public function recordAuditLog(
        string $aksi,
        ?array $dataLama = null,
        ?array $dataBaru = null,
        ?string $keterangan = null,
    ): ActivityLog {
        $user = auth()->user();
        $role = $user?->role;

        if ($role instanceof BackedEnum) {
            $role = $role->value;
        }

        return ActivityLog::create([
            'user_id' => $user?->getAuthIdentifier(),
            'user_name' => $user?->name,
            'user_role' => $role !== null ? (string) $role : null,
            'aksi' => $aksi,
            'model_type' => $this->getMorphClass(),
            'model_id' => $this->getKey(),
            'data_lama' => $dataLama,
            'data_baru' => $dataBaru,
            'keterangan' => $keterangan,
            'ip_address' => request()?->ip(),
            'created_at' => now(),
        ]);
    }
}
