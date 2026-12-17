<?php

namespace App\Models;

use App\Traits\HasAuditTrail;
use App\Traits\HasHashedRouteKey;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use RuntimeException;

class Spj extends Model
{
    use HasAuditTrail;
    use HasHashedRouteKey;

    /**
     * @var list<string>
     */
    public const JENIS_PEMBAYARAN = ['UP', 'GU', 'TU', 'LS'];

    /**
     * @var array<string, string>
     */
    public const STATUS_LABELS = [
        'draft' => 'Draft',
        'diajukan_kpa' => 'Menunggu KPA',
        'ditolak_kpa' => 'Ditolak KPA',
        'disetujui_kpa' => 'Disetujui KPA (Antrean Bayar)',
        'ditolak_bendahara' => 'Ditolak Bendahara',
        'dibayar' => 'Sudah Dibayar',
    ];

    /**
     * @var array<string, string>
     */
    public const STATUS_BADGES = [
        'draft' => 'bg-label-secondary',
        'diajukan_kpa' => 'bg-label-warning',
        'ditolak_kpa' => 'bg-label-danger',
        'disetujui_kpa' => 'bg-label-info',
        'ditolak_bendahara' => 'bg-label-danger',
        'dibayar' => 'bg-label-success',
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'tahun_anggaran_id',
        'sub_kegiatan_id',
        'pptk_id',
        'created_by',
        'updated_by',
        'rekanan_id',
        'nomor_spj',
        'nomor_bku',
        'tanggal_spj',
        'uraian',
        'jenis_pembayaran',
        'metode_pembayaran',
        'total_bruto',
        'total_pajak',
        'total_netto',
        'status',
        'disetujui_kpa_at',
        'dibayar_at',
        'dibayar_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tanggal_spj' => 'date',
            'total_bruto' => 'decimal:2',
            'total_pajak' => 'decimal:2',
            'total_netto' => 'decimal:2',
            'disetujui_kpa_at' => 'datetime',
            'dibayar_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(function (self $spj): void {
            if ($spj->getOriginal('status') === 'dibayar') {
                throw new RuntimeException('SPJ yang sudah berstatus dibayar terkunci permanen dan tidak dapat diubah.');
            }
        });

        static::deleting(function (self $spj): void {
            if ($spj->getOriginal('status') === 'dibayar') {
                throw new RuntimeException('SPJ yang sudah berstatus dibayar terkunci permanen dan tidak dapat dihapus.');
            }
        });
    }

    public function tahunAnggaran(): BelongsTo
    {
        return $this->belongsTo(TahunAnggaran::class, 'tahun_anggaran_id');
    }

    public function subKegiatan(): BelongsTo
    {
        return $this->belongsTo(SubKegiatan::class, 'sub_kegiatan_id');
    }

    public function pptk(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pptk_id');
    }

    public function rekanan(): BelongsTo
    {
        return $this->belongsTo(Rekanan::class, 'rekanan_id');
    }

    public function pembayar(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dibayar_by');
    }

    public function details(): HasMany
    {
        return $this->hasMany(SpjDetail::class, 'spj_id');
    }

    public function pajaks(): HasMany
    {
        return $this->hasMany(SpjPajak::class, 'spj_id');
    }

    public function lampirans(): HasMany
    {
        return $this->hasMany(SpjLampiran::class, 'spj_id');
    }

    public function verifikasis(): HasMany
    {
        return $this->hasMany(SpjVerifikasi::class, 'spj_id');
    }

    public function bkuTransaksis(): HasMany
    {
        return $this->hasMany(BkuTransaksi::class, 'spj_id');
    }

    public function canBeEdited(): bool
    {
        return in_array($this->status, ['draft', 'ditolak_kpa', 'ditolak_bendahara'], true);
    }

    public function isPaidLocked(): bool
    {
        return $this->status === 'dibayar';
    }

    public function statusLabel(): string
    {
        return self::STATUS_LABELS[$this->status] ?? ucfirst((string) $this->status);
    }

    public function statusBadge(): string
    {
        return self::STATUS_BADGES[$this->status] ?? 'bg-label-secondary';
    }
}
