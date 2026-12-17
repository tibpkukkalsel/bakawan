<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PengaturanInstansi extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'nama_pemda',
        'nama_dinas',
        'nama_unit',
        'alamat',
        'telepon',
        'email',
        'kota',
        'logo_path',
    ];
}
