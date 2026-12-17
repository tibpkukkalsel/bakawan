<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SpjLampiran extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'spj_id',
        'nama_dokumen',
        'file_path',
        'uploaded_by',
    ];

    public function spj(): BelongsTo
    {
        return $this->belongsTo(Spj::class, 'spj_id');
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}
