<?php

namespace App\Http\Controllers;

use App\Models\Bar;
use App\Models\Subscription;
use App\Services\SubscriptionService;
use Illuminate\Http\Request;

class SubscriptionController extends Controller
{
    public function __construct(protected SubscriptionService $subscriptionService)
    {
    }

    public function show(Bar $bar)
    {
        $this->authorize('view', $bar);

        $subscription = $bar->subscriptions()->latest()->first();
        $paymentHistory = $bar->paymentTransactions()->latest()->paginate(10);

        return view('admin.subscription.show', compact('bar', 'subscription', 'paymentHistory'));
    }

    public function renew(Bar $bar)
    {
        $this->authorize('view', $bar);

        return view('admin.subscription.renew', compact('bar'));
    }

    public function processRenewal(Request $request, Bar $bar)
    {
        $this->authorize('update', $bar);

        $validated = $request->validate([
            'payment_method' => 'required|in:razorpay,stripe',
        ]);

        try {
            $transaction = $this->subscriptionService->processPayment($bar, $validated['payment_method']);

            // In a real scenario, redirect to payment gateway
            // For now, just create the subscription
            $this->subscriptionService->markPaymentAsSuccess($transaction);

            return redirect()->route('subscription.show', $bar)
                ->with('success', 'Subscription renewed successfully!');
        } catch (\Exception $e) {
            return back()->withError('Error processing renewal: ' . $e->getMessage());
        }
    }

    public function locked(Bar $bar)
    {
        if ($bar->canAccess()) {
            return redirect()->route('dashboard');
        }

        return view('admin.subscription.locked', compact('bar'));
    }

    public function expired(Bar $bar)
    {
        return view('admin.subscription.expired', compact('bar'));
    }
}
