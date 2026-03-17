<?php

namespace App\Policies;

use App\Models\Order;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class OrderPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return in_array($user->role, ['bar_admin', 'waiter', 'cook', 'super_admin']);
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, Order $order): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }
        return $user->bar_id === $order->bar_id;
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return in_array($user->role, ['waiter', 'bar_admin', 'super_admin']);
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, Order $order): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        if ($user->bar_id !== $order->bar_id) {
            return false;
        }

        if ($user->isBarAdmin()) {
            return true;
        }

        if ($user->isWaiter()) {
            return !$order->hasGeneratedBill();
        }

        return false;
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, Order $order): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        if ($user->bar_id !== $order->bar_id) {
            return false;
        }

        if ($user->isBarAdmin()) {
            return true;
        }

        return $user->isWaiter() && !$order->hasGeneratedBill();
    }

    /**
     * Generate bill from order
     */
    public function generateBill(User $user, Order $order): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }
        return $user->bar_id === $order->bar_id && in_array($user->role, ['bar_admin', 'waiter']);
    }

    public function addItems(User $user, Order $order): bool
    {
        return $this->update($user, $order);
    }

    public function markPreparing(User $user, Order $order): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        return $user->bar_id === $order->bar_id
            && $user->isBarAdmin()
            && !$order->hasGeneratedBill();
    }

    public function markPrepared(User $user, Order $order): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        if ($user->bar_id !== $order->bar_id) {
            return false;
        }

        if ($order->hasFoodItems()) {
            return $user->isCook();
        }

        return $user->isBarAdmin();
    }

    public function markServed(User $user, Order $order): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        if ($user->bar_id !== $order->bar_id) {
            return false;
        }

        if ($user->isWaiter()) {
            return true;
        }

        return $user->isBarAdmin() && (int) $order->waiter_id === (int) $user->id;
    }
}
