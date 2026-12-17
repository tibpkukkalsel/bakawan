<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Rekanan extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'nama_rekanan',
        'jenis',
        'nama_pimpinan',
        'alamat',
        'npwp',
        'nama_bank',
        'no_rekening',
        'atas_nama_rekening',
    ];

    public function spjs(): HasMany
    {
        return $this->hasMany(Spj::class, 'rekanan_id');
    }
}
