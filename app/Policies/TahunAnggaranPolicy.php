<?php

namespace App\Policies;

use App\Models\TahunAnggaran;
use App\Models\User;

class TahunAnggaranPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->role === 'admin';
    }

    public function create(User $actor): bool
    {
        return $actor->role === 'admin';
    }

    public function update(User $actor, TahunAnggaran $tahunAnggaran): bool
    {
        return $actor->role === 'admin';
    }

    public function delete(User $actor, TahunAnggaran $tahunAnggaran): bool
    {
        return $actor->role === 'admin';
    }
}
