<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable([
    'name',
    'email',
    'password',
    'nip',
    'jabatan',
    'foto_profil_path',
    'role',
    'pptk_id',
    'is_aktif',
])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_aktif' => 'boolean',
        ];
    }

    public function pptk(): BelongsTo
    {
        return $this->belongsTo(self::class, 'pptk_id');
    }

    public function stafs(): HasMany
    {
        return $this->hasMany(self::class, 'pptk_id');
    }

    public function pptkSubKegiatans(): HasMany
    {
        return $this->hasMany(PptkSubKegiatan::class, 'pptk_id');
    }

    public function subKegiatans(): BelongsToMany
    {
        return $this->belongsToMany(SubKegiatan::class, 'pptk_sub_kegiatans', 'pptk_id', 'sub_kegiatan_id')
            ->withPivot('tahun_anggaran_id')
            ->withTimestamps();
    }

    public function spjsAsPptk(): HasMany
    {
        return $this->hasMany(Spj::class, 'pptk_id');
    }

    public function spjsDibayar(): HasMany
    {
        return $this->hasMany(Spj::class, 'dibayar_by');
    }

    public function spjLampirans(): HasMany
    {
        return $this->hasMany(SpjLampiran::class, 'uploaded_by');
    }

    public function spjVerifikasis(): HasMany
    {
        return $this->hasMany(SpjVerifikasi::class, 'user_id');
    }

    public function activityLogs(): HasMany
    {
        return $this->hasMany(ActivityLog::class, 'user_id');
    }

    public function avatarUrl(): string
    {
        if ($this->foto_profil_path) {
            return asset('storage/' . $this->foto_profil_path);
        }

        return asset('assets/img/avatars/1.png');
    }

    public function getPptkEfektifId(): ?int
    {
        return match ($this->role) {
            'pptk' => $this->id,
            'staf' => $this->pptk_id,
            default => null,
        };
    }

    public function sudahDipakaiTransaksi(): bool
    {
        return $this->spjsAsPptk()->exists()
            || $this->spjsDibayar()->exists()
            || $this->pptkSubKegiatans()->exists()
            || $this->spjLampirans()->exists()
            || $this->spjVerifikasis()->exists()
            || Spj::query()->where('created_by', $this->id)->orWhere('updated_by', $this->id)->exists()
            || BkuTransaksi::query()->where('created_by', $this->id)->orWhere('updated_by', $this->id)->exists();
    }
}
