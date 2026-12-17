<?php

namespace App\Models;

use App\Traits\HasAuditTrail;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class KeteranganBelanja extends Model
{
    use HasAuditTrail;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'kelompok_belanja_id',
        'nama',
        'subtotal',
        'created_by',
        'updated_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'subtotal' => 'decimal:2',
        ];
    }

    public function kelompokBelanja(): BelongsTo
    {
        return $this->belongsTo(KelompokBelanja::class, 'kelompok_belanja_id');
    }

    public function rincianBelanjas(): HasMany
    {
        return $this->hasMany(RincianBelanja::class, 'keterangan_belanja_id');
    }
}
