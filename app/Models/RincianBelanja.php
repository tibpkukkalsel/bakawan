<?php

namespace App\Models;

use App\Traits\HasAuditTrail;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RincianBelanja extends Model
{
    use HasAuditTrail;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'keterangan_belanja_id',
        'uraian',
        'spesifikasi',
        'koefisien_teks',
        'volume',
        'satuan',
        'harga_satuan',
        'ppn_persen',
        'jumlah',
        'is_locked',
        'is_aktif',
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
            'is_locked' => 'boolean',
            'is_aktif' => 'boolean',
        ];
    }

    public function keteranganBelanja(): BelongsTo
    {
        return $this->belongsTo(KeteranganBelanja::class, 'keterangan_belanja_id');
    }

    public function spjDetails(): HasMany
    {
        return $this->hasMany(SpjDetail::class, 'rincian_belanja_id');
    }

    public function bisaDihapus(): bool
    {
        if ($this->is_locked) {
            return false;
        }

        $tahunAnggaran = $this->keteranganBelanja?->kelompokBelanja?->tahunAnggaran;

        return $tahunAnggaran !== null && $tahunAnggaran->bisaDiedit();
    }
}
