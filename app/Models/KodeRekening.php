<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class KodeRekening extends Model
{
    /**
     * @var list<string>
     */
    public const JENIS_BELANJA = [
        'Belanja Pegawai',
        'Belanja Barang dan Jasa',
        'Belanja Modal',
        'Belanja Lainnya',
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'kode',
        'nama',
        'jenis_belanja',
    ];

    public function kelompokBelanjas(): HasMany
    {
        return $this->hasMany(KelompokBelanja::class, 'kode_rekening_id');
    }
}
