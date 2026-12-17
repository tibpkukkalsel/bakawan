<?php

namespace App\Models;

use App\Traits\HasAuditTrail;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SpjDetail extends Model
{
    use HasAuditTrail;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'spj_id',
        'rincian_belanja_id',
        'volume',
        'harga_satuan',
        'ppn_persen',
        'jumlah',
        'created_by',
        'updated_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'volume' => 'decimal:2',
            'harga_satuan' => 'decimal:2',
            'ppn_persen' => 'decimal:2',
            'jumlah' => 'decimal:2',
        ];
    }

    public function spj(): BelongsTo
    {
        return $this->belongsTo(Spj::class, 'spj_id');
    }

    public function rincianBelanja(): BelongsTo
    {
        return $this->belongsTo(RincianBelanja::class, 'rincian_belanja_id');
    }
}
