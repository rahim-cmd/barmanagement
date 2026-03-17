<?php

namespace App\Services;

use App\Models\Bar;
use App\Models\User;
use App\Models\Subscription;
use App\Models\Notification;
use Illuminate\Support\Str;

class BarService
{
    public function createBar(array $data): Bar
    {
        $slug = Str::slug($data['name']);

        $bar = Bar::create([
            'name' => $data['name'],
            'slug' => $slug,
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
            'address' => $data['address'] ?? null,
            'city' => $data['city'] ?? null,
            'state' => $data['state'] ?? null,
            'country' => $data['country'] ?? null,
            'postal_code' => $data['postal_code'] ?? null,
            'description' => $data['description'] ?? null,
            'status' => 'active',
            'subscription_status' => 'trial',
            'trial_ends_at' => now()->addDays(7),
            'created_by' => auth()->id(),
        ]);

        // Create subscription record for trial
        Subscription::create([
            'bar_id' => $bar->id,
            'amount' => 2000,
            'status' => 'active',
            'started_at' => now(),
            'expires_at' => now()->addDays(7),
            'created_by' => auth()->id(),
        ]);

        return $bar;
    }

    public function extendTrial(Bar $bar, int $days = 7): void
    {
        if ($bar->subscription_status === 'trial') {
            $bar->update([
                'trial_ends_at' => $bar->trial_ends_at->addDays($days),
            ]);
        }
    }

    public function activateBar(Bar $bar, string $paymentId = null): void
    {
        $isPendingApproval = $bar->lock_reason === 'Awaiting superadmin approval';

        $barUpdates = [
            'status' => 'active',
            'is_locked' => false,
            'lock_reason' => null,
        ];

        if ($isPendingApproval && !$paymentId) {
            $barUpdates['subscription_status'] = 'trial';
            $barUpdates['trial_ends_at'] = now()->addDays(7);
            $barUpdates['subscription_expires_at'] = null;
        }

        if ($paymentId) {
            $barUpdates['subscription_status'] = 'active';
            $barUpdates['subscription_expires_at'] = now()->addMonth();
        }

        $bar->update($barUpdates);

        User::where('bar_id', $bar->id)
            ->where('role', 'bar_admin')
            ->update([
                'is_active' => true,
                'updated_by' => auth()->id(),
            ]);

        $barAdmins = User::where('bar_id', $bar->id)
            ->where('role', 'bar_admin')
            ->get();

        foreach ($barAdmins as $admin) {
            Notification::create([
                'bar_id' => $bar->id,
                'user_id' => $admin->id,
                'type' => 'bar_account_approved',
                'title' => 'Bar Account Approved',
                'message' => 'Your bar account has been approved by superadmin. You can now login and use the software.',
                'action_url' => route('login'),
                'related_id' => $bar->id,
            ]);
        }

        if ($paymentId) {
            Subscription::where('bar_id', $bar->id)
                ->where('status', 'active')
                ->update([
                    'status' => 'active',
                    'started_at' => now(),
                    'expires_at' => now()->addMonth(),
                    'payment_id' => $paymentId,
                ]);
        } elseif ($isPendingApproval) {
            Subscription::where('bar_id', $bar->id)
                ->where('status', 'active')
                ->update([
                    'started_at' => now(),
                    'expires_at' => now()->addDays(7),
                ]);
        }
    }

    public function suspendBar(Bar $bar, string $reason = null): void
    {
        $bar->update([
            'is_locked' => true,
            'lock_reason' => $reason ?? 'Suspended by administrator',
            'status' => 'inactive',
        ]);
    }

    public function unlockBar(Bar $bar): void
    {
        $bar->update([
            'is_locked' => false,
            'lock_reason' => null,
            'status' => 'active',
        ]);
    }

    public function lockExpiredBars(): void
    {
        // Lock bars with expired trials
        $expiredTrials = Bar::where('subscription_status', 'trial')
            ->where('trial_ends_at', '<', now())
            ->where('is_locked', false)
            ->get();

        foreach ($expiredTrials as $bar) {
            $this->suspendBar($bar, 'Trial period expired');
        }

        // Lock bars with expired subscriptions
        $expiredSubscriptions = Bar::where('subscription_status', 'active')
            ->where('subscription_expires_at', '<', now())
            ->where('is_locked', false)
            ->get();

        foreach ($expiredSubscriptions as $bar) {
            $this->suspendBar($bar, 'Subscription expired');
        }
    }
}
