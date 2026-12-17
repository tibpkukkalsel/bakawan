<?php

namespace App\Models;

use App\Traits\HasAuditTrail;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BkuTransaksi extends Model
{
    use HasAuditTrail;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'tahun_anggaran_id',
        'nomor_bku',
        'tanggal',
        'jenis_transaksi',
        'sumber_dana_kas',
        'kanal_kas',
        'penerimaan',
        'pengeluaran',
        'spj_id',
        'spj_pajak_id',
        'nomor_bukti',
        'uraian',
        'created_by',
        'updated_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'penerimaan' => 'decimal:2',
            'pengeluaran' => 'decimal:2',
        ];
    }

    public function tahunAnggaran(): BelongsTo
    {
        return $this->belongsTo(TahunAnggaran::class, 'tahun_anggaran_id');
    }

    public function spj(): BelongsTo
    {
        return $this->belongsTo(Spj::class, 'spj_id');
    }

    public function spjPajak(): BelongsTo
    {
        return $this->belongsTo(SpjPajak::class, 'spj_pajak_id');
    }
}
