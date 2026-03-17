<?php

namespace App\Policies;

use App\Models\MenuItem;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class MenuItemPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return in_array($user->role, ['bar_admin', 'waiter', 'super_admin']);
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, MenuItem $menuItem): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }
        return $user->bar_id === $menuItem->bar_id;
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $user->isBarAdmin() || $user->isSuperAdmin();
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, MenuItem $menuItem): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }
        return $user->bar_id === $menuItem->bar_id && $user->isBarAdmin();
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, MenuItem $menuItem): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }
        return $user->bar_id === $menuItem->bar_id && $user->isBarAdmin();
    }
}
