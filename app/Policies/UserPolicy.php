<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->isOwner();
    }

    /** Hanya Owner yang mengelola akun PIC. */
    public function manage(User $actor, User $target): bool
    {
        return $actor->isOwner() && ! $actor->is($target) && $target->isPic();
    }

    public function create(User $actor, string $role = User::ROLE_PIC): bool
    {
        return $actor->isOwner() && $role === User::ROLE_PIC;
    }
}
