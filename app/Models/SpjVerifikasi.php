<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SpjVerifikasi extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'spj_id',
        'user_id',
        'role',
        'aksi',
        'catatan',
    ];

    public function spj(): BelongsTo
    {
        return $this->belongsTo(Spj::class, 'spj_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
