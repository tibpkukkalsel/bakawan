<?php

namespace App\Models;

use App\Traits\HasAuditTrail;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TahunAnggaran extends Model
{
    use HasAuditTrail;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'tahun',
        'nomor_dpa',
        'tanggal_dpa',
        'status',
        'locked_at',
        'catatan_lock',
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
            'tahun' => 'integer',
            'tanggal_dpa' => 'date',
            'locked_at' => 'datetime',
            'is_aktif' => 'boolean',
        ];
    }

    public function pptkSubKegiatans(): HasMany
    {
        return $this->hasMany(PptkSubKegiatan::class, 'tahun_anggaran_id');
    }

    public function kelompokBelanjas(): HasMany
    {
        return $this->hasMany(KelompokBelanja::class, 'tahun_anggaran_id');
    }

    public function spjs(): HasMany
    {
        return $this->hasMany(Spj::class, 'tahun_anggaran_id');
    }

    public function bkuTransaksis(): HasMany
    {
        return $this->hasMany(BkuTransaksi::class, 'tahun_anggaran_id');
    }

    public function scopeAktif(Builder $query): Builder
    {
        return $query->where('is_aktif', true);
    }

    public function bisaDiedit(): bool
    {
        return in_array($this->status, ['draft', 'edit'], true);
    }

    public function isTerkunci(): bool
    {
        return $this->status === 'terkunci';
    }
}
