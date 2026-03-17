<?php

namespace App\Policies;

use App\Models\Bar;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class BarPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return $user->isSuperAdmin();
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, Bar $bar): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }
        return $user->bar_id === $bar->id;
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $user->isSuperAdmin();
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, Bar $bar): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }
        return $user->bar_id === $bar->id && $user->isBarAdmin();
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, Bar $bar): bool
    {
        return $user->isSuperAdmin();
    }
}
