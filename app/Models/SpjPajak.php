<?php

namespace App\Models;

use App\Traits\HasAuditTrail;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SpjPajak extends Model
{
    use HasAuditTrail;

    /**
     * @var list<string>
     */
    public const JENIS_PAJAK = [
        'PPN',
        'PPh 21',
        'PPh 22',
        'PPh 23',
        'Pajak Daerah',
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'spj_id',
        'jenis_pajak',
        'kode_akun_pajak',
        'persen',
        'nominal',
        'id_billing',
        'ntpn',
        'tanggal_setor',
        'status_setor',
        'bukti_setor_path',
        'created_by',
        'updated_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'persen' => 'decimal:2',
            'nominal' => 'decimal:2',
            'tanggal_setor' => 'date',
        ];
    }

    public function spj(): BelongsTo
    {
        return $this->belongsTo(Spj::class, 'spj_id');
    }

    public function bkuTransaksis(): HasMany
    {
        return $this->hasMany(BkuTransaksi::class, 'spj_pajak_id');
    }
}
