<?php

namespace App\Policies;

use App\Models\Party;
use App\Models\User;

class PartyPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('party.view');
    }

    public function view(User $user, Party $party): bool
    {
        return $user->can('party.view');
    }

    public function create(User $user): bool
    {
        return $user->can('party.create');
    }

    public function update(User $user, Party $party): bool
    {
        return $user->can('party.update');
    }

    public function delete(User $user, Party $party): bool
    {
        return $user->can('party.delete');
    }
}
