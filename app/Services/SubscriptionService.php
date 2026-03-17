<?php

namespace App\Services;

use App\Models\Subscription;
use App\Models\PaymentTransaction;
use App\Models\Bar;
use App\Models\Notification;
use Illuminate\Support\Facades\DB;

class SubscriptionService
{
    const MONTHLY_AMOUNT = 2000; // ₹2000 per month

    public function createSubscription(Bar $bar, string $paymentId = null): Subscription
    {
        return Subscription::create([
            'bar_id' => $bar->id,
            'amount' => self::MONTHLY_AMOUNT,
            'status' => 'active',
            'started_at' => now(),
            'expires_at' => now()->addMonth(),
            'payment_method' => 'razorpay',
            'payment_id' => $paymentId,
            'created_by' => auth()->id(),
        ]);
    }

    public function renewSubscription(Subscription $subscription, string $paymentId = null): Subscription
    {
        $subscription->update([
            'expires_at' => $subscription->expires_at->addMonth(),
            'status' => 'active',
            'payment_id' => $paymentId ?? $subscription->payment_id,
        ]);

        // Update bar status
        $subscription->bar->update([
            'subscription_status' => 'active',
            'subscription_expires_at' => $subscription->expires_at,
            'is_locked' => false,
            'lock_reason' => null,
        ]);

        // Notify bar admin
        $this->notifySubscriptionRenewed($subscription->bar);

        return $subscription;
    }

    public function cancelSubscription(Subscription $subscription, string $reason = null): void
    {
        $subscription->update([
            'status' => 'cancelled',
            'cancelled_at' => now(),
        ]);

        $subscription->bar->update([
            'subscription_status' => 'cancelled',
            'is_locked' => true,
            'lock_reason' => $reason ?? 'Subscription cancelled',
        ]);

        $this->notifySubscriptionCancelled($subscription->bar);
    }

    public function processPayment(Bar $bar, string $paymentGateway = 'razorpay'): PaymentTransaction
    {
        return PaymentTransaction::create([
            'bar_id' => $bar->id,
            'amount' => self::MONTHLY_AMOUNT,
            'type' => 'subscription',
            'status' => 'pending',
            'payment_gateway' => $paymentGateway,
            'transaction_id' => strtoupper($paymentGateway) . '-TXN-' . now()->format('YmdHis') . '-' . random_int(1000, 9999),
            'created_by' => auth()->id(),
        ]);
    }

    public function renewSubscriptionViaGateway(Bar $bar, string $gateway): PaymentTransaction
    {
        $transaction = $this->processPayment($bar, $gateway);

        $gatewayPayload = app(PaymentGatewayService::class)->charge(
            gateway: $gateway,
            amount: (float) self::MONTHLY_AMOUNT,
            reference: $transaction->transaction_id,
            meta: [
                'bar_id' => $bar->id,
                'bar_name' => $bar->name,
            ]
        );

        if (($gatewayPayload['status'] ?? 'failed') !== 'success') {
            $this->markPaymentAsFailed($transaction, $gatewayPayload['message'] ?? 'Gateway payment failed.');
            return $transaction->fresh();
        }

        $transaction->update([
            'reference_number' => $gatewayPayload['reference_number'] ?? null,
            'payment_method' => $gatewayPayload['payment_method'] ?? null,
            'gateway_response' => isset($gatewayPayload['raw']) ? json_encode($gatewayPayload['raw']) : null,
        ]);

        $this->markPaymentAsSuccess($transaction->fresh());

        return $transaction->fresh();
    }

    public function markPaymentAsSuccess(PaymentTransaction $transaction): void
    {
        DB::transaction(function () use ($transaction) {
            $transaction->update([
                'status' => 'success',
                'processed_at' => now(),
            ]);

            $subscription = Subscription::where('bar_id', $transaction->bar_id)
                ->where('status', 'active')
                ->latest('expires_at')
                ->first();

            if (!$subscription) {
                $subscription = $this->createSubscription($transaction->bar, $transaction->transaction_id);
            } else {
                $this->renewSubscription($subscription, $transaction->transaction_id);
            }

            if (!$transaction->subscription_id) {
                $transaction->update(['subscription_id' => $subscription->id]);
            }
        });
    }

    public function markPaymentAsFailed(PaymentTransaction $transaction, string $errorMessage = null): void
    {
        $transaction->update([
            'status' => 'failed',
            'error_message' => $errorMessage,
            'processed_at' => now(),
        ]);

        $this->notifyPaymentFailed($transaction->bar);
    }

    public function sendSubscriptionExpiryReminder(): void
    {
        // Get subscriptions expiring in 3 days
        $expiringSubscriptions = Subscription::where('status', 'active')
            ->whereDate('expires_at', '=', now()->addDays(3)->format('Y-m-d'))
            ->get();

        foreach ($expiringSubscriptions as $subscription) {
            $barAdmins = $subscription->bar->users()->where('role', 'bar_admin')->get();

            foreach ($barAdmins as $admin) {
                Notification::create([
                    'bar_id' => $subscription->bar_id,
                    'user_id' => $admin->id,
                    'type' => 'subscription_expiring',
                    'title' => 'Subscription Expiring Soon',
                    'message' => "Your subscription will expire on {$subscription->expires_at->format('M d, Y')}. Please renew to continue service.",
                    'action_url' => route('subscription.renew', $subscription->bar->id),
                    'related_id' => $subscription->id,
                ]);
            }
        }
    }

    public function notifySubscriptionRenewed(Bar $bar): void
    {
        $barAdmins = $bar->users()->where('role', 'bar_admin')->get();

        foreach ($barAdmins as $admin) {
            Notification::create([
                'bar_id' => $bar->id,
                'user_id' => $admin->id,
                'type' => 'subscription_renewed',
                'title' => 'Subscription Renewed',
                'message' => 'Your subscription has been renewed successfully.',
                'action_url' => route('subscription.show', $bar->id),
            ]);
        }
    }

    public function manuallyExtendSubscription(Bar $bar, int $days, ?string $notes = null): Subscription
    {
        return DB::transaction(function () use ($bar, $days, $notes) {
            $activeSubscription = Subscription::where('bar_id', $bar->id)
                ->where('status', 'active')
                ->latest('expires_at')
                ->first();

            $baseDate = $activeSubscription?->expires_at && $activeSubscription->expires_at->isFuture()
                ? $activeSubscription->expires_at
                : now();

            if (!$activeSubscription) {
                $activeSubscription = Subscription::create([
                    'bar_id' => $bar->id,
                    'amount' => 0,
                    'status' => 'active',
                    'started_at' => now(),
                    'expires_at' => $baseDate,
                    'payment_method' => 'manual',
                    'notes' => $notes,
                    'created_by' => auth()->id(),
                ]);
            }

            $newExpiry = $baseDate->copy()->addDays($days);

            $activeSubscription->update([
                'expires_at' => $newExpiry,
                'status' => 'active',
                'payment_method' => 'manual',
                'notes' => $notes,
                'updated_by' => auth()->id(),
            ]);

            $bar->update([
                'subscription_status' => 'active',
                'subscription_expires_at' => $newExpiry,
                'is_locked' => false,
                'lock_reason' => null,
                'updated_by' => auth()->id(),
            ]);

            PaymentTransaction::create([
                'bar_id' => $bar->id,
                'subscription_id' => $activeSubscription->id,
                'amount' => 0,
                'type' => 'manual',
                'status' => 'success',
                'payment_gateway' => 'manual',
                'transaction_id' => 'MANUAL-EXT-' . now()->format('YmdHis') . '-' . random_int(1000, 9999),
                'reference_number' => 'MANUAL-EXTENSION',
                'payment_method' => 'manual',
                'processed_at' => now(),
                'created_by' => auth()->id(),
            ]);

            $this->notifySubscriptionRenewed($bar);

            return $activeSubscription->fresh();
        });
    }

    public function notifySubscriptionCancelled(Bar $bar): void
    {
        $barAdmins = $bar->users()->where('role', 'bar_admin')->get();

        foreach ($barAdmins as $admin) {
            Notification::create([
                'bar_id' => $bar->id,
                'user_id' => $admin->id,
                'type' => 'subscription_cancelled',
                'title' => 'Subscription Cancelled',
                'message' => 'Your subscription has been cancelled. Your bar access is now locked.',
                'action_url' => route('subscription.renew', $bar->id),
            ]);
        }
    }

    public function notifyPaymentFailed(Bar $bar): void
    {
        $barAdmins = $bar->users()->where('role', 'bar_admin')->get();

        foreach ($barAdmins as $admin) {
            Notification::create([
                'bar_id' => $bar->id,
                'user_id' => $admin->id,
                'type' => 'payment_failed',
                'title' => 'Payment Failed',
                'message' => 'Your subscription payment failed. Please try again.',
                'action_url' => route('subscription.renew', $bar->id),
            ]);
        }
    }
}
