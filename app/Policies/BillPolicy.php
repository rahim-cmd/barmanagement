<?php

namespace App\Policies;

use App\Models\Bill;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class BillPolicy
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
    public function view(User $user, Bill $bill): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }
        return $user->bar_id === $bill->bar_id;
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return false; // Bills are created via order generation
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, Bill $bill): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }
        // Only bar admin can modify bills, and only if not paid
        return $user->bar_id === $bill->bar_id && $user->isBarAdmin() && $bill->canBeModified();
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, Bill $bill): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }
        return $user->bar_id === $bill->bar_id && $user->isBarAdmin();
    }
}
