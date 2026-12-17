<?php

namespace App\Models;

use App\Traits\HasAuditTrail;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class KelompokBelanja extends Model
{
    use HasAuditTrail;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'tahun_anggaran_id',
        'sub_kegiatan_id',
        'kode_rekening_id',
        'nama',
        'sumber_dana',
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

    public function tahunAnggaran(): BelongsTo
    {
        return $this->belongsTo(TahunAnggaran::class, 'tahun_anggaran_id');
    }

    public function subKegiatan(): BelongsTo
    {
        return $this->belongsTo(SubKegiatan::class, 'sub_kegiatan_id');
    }

    public function kodeRekening(): BelongsTo
    {
        return $this->belongsTo(KodeRekening::class, 'kode_rekening_id');
    }

    public function keteranganBelanjas(): HasMany
    {
        return $this->hasMany(KeteranganBelanja::class, 'kelompok_belanja_id');
    }
}
