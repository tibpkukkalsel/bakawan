<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    public function viewAny(User $actor): bool
    {
        return in_array($actor->role, ['admin', 'pptk'], true);
    }

    public function view(User $actor, User $target): bool
    {
        return $this->canManage($actor, $target);
    }

    public function create(User $actor): bool
    {
        return in_array($actor->role, ['admin', 'pptk'], true);
    }

    public function update(User $actor, User $target): bool
    {
        return $this->canManage($actor, $target);
    }

    public function delete(User $actor, User $target): bool
    {
        if ($actor->id === $target->id) {
            return false;
        }

        return $this->canManage($actor, $target);
    }

    private function canManage(User $actor, User $target): bool
    {
        if ($actor->role === 'admin') {
            return true;
        }

        return $actor->role === 'pptk'
            && $target->role === 'staf'
            && $target->pptk_id === $actor->id;
    }
}
