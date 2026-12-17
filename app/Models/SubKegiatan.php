<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SubKegiatan extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'kegiatan_id',
        'kode',
        'nama',
    ];

    public function kegiatan(): BelongsTo
    {
        return $this->belongsTo(Kegiatan::class, 'kegiatan_id');
    }

    public function pptkSubKegiatans(): HasMany
    {
        return $this->hasMany(PptkSubKegiatan::class, 'sub_kegiatan_id');
    }

    public function kelompokBelanjas(): HasMany
    {
        return $this->hasMany(KelompokBelanja::class, 'sub_kegiatan_id');
    }

    public function spjs(): HasMany
    {
        return $this->hasMany(Spj::class, 'sub_kegiatan_id');
    }
}
