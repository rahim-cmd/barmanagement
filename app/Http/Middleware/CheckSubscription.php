<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use App\Models\Bar;
use App\Models\Notification;
use App\Models\User;

class CheckSubscription
{
    public function handle(Request $request, Closure $next)
    {
        $user = auth()->user();

        // Super admin can always access
        if ($user && $user->isSuperAdmin()) {
            return $next($request);
        }

        // Check if user has a bar
        if (!$user || !$user->bar_id) {
            return redirect()->route('dashboard')->with('error', 'No bar assigned');
        }

        $bar = $user->bar;

        // Check if bar is locked
        if ($bar->is_locked) {
            $this->notifyPaymentRequired($bar, 'Your bar access is locked. Please complete subscription payment to continue using the software.');
            return redirect()->route('subscription.locked', ['bar' => $bar->id])
                ->with('error', 'Your bar access has been suspended. Please contact support.');
        }

        // Check subscription status
        if ($bar->subscription_status === 'trial') {
            if ($bar->isTrialExpired()) {
                $bar->update([
                    'subscription_status' => 'expired',
                    'is_locked' => true,
                    'lock_reason' => 'Trial period expired'
                ]);
                $this->notifyPaymentRequired($bar, 'Your 7 days free trial has expired. Please make payment to continue using the software.');
                return redirect()->route('subscription.expired', ['bar' => $bar->id])
                    ->with('error', 'Your trial period has expired. Please subscribe to continue.');
            }
        } elseif ($bar->subscription_status === 'active') {
            if ($bar->isSubscriptionExpired()) {
                $bar->update([
                    'subscription_status' => 'expired',
                    'is_locked' => true,
                    'lock_reason' => 'Subscription expired'
                ]);
                $this->notifyPaymentRequired($bar, 'Your subscription has expired. Please make payment to unlock all functionalities.');
                return redirect()->route('subscription.expired', ['bar' => $bar->id])
                    ->with('error', 'Your subscription has expired. Please renew to continue.');
            }
        } elseif ($bar->subscription_status === 'expired' || $bar->subscription_status === 'cancelled') {
            $this->notifyPaymentRequired($bar, 'Your subscription is inactive. Please make payment to use the software.');
            return redirect()->route('subscription.expired', ['bar' => $bar->id])
                ->with('error', 'Your subscription is no longer active.');
        }

        return $next($request);
    }

    private function notifyPaymentRequired(Bar $bar, string $message): void
    {
        $barAdmins = User::where('bar_id', $bar->id)
            ->where('role', 'bar_admin')
            ->get();

        foreach ($barAdmins as $admin) {
            $alreadyExists = Notification::where('user_id', $admin->id)
                ->where('bar_id', $bar->id)
                ->where('type', 'subscription_payment_required')
                ->whereNull('read_at')
                ->exists();

            if ($alreadyExists) {
                continue;
            }

            Notification::create([
                'bar_id' => $bar->id,
                'user_id' => $admin->id,
                'type' => 'subscription_payment_required',
                'title' => 'Payment Required to Continue',
                'message' => $message,
                'action_url' => route('subscription.renew', ['bar' => $bar->id]),
                'related_id' => $bar->id,
            ]);
        }
    }
}
