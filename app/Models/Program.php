<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Program extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'kode',
        'nama',
    ];

    public function kegiatans(): HasMany
    {
        return $this->hasMany(Kegiatan::class, 'program_id');
    }
}
