<?php

namespace App\Http\Controllers;

use App\Models\Bar;
use App\Models\Order;
use App\Models\Bill;
use App\Models\Notification;
use App\Models\SupportTicket;

class DashboardController extends Controller
{
    public function index()
    {
        $user = auth()->user();

        if ($user->isSuperAdmin()) {
            return $this->superAdminDashboard();
        }

        if ($user->isBarAdmin()) {
            return $this->barAdminDashboard($user);
        }

        if ($user->isCook()) {
            return $this->cookDashboard($user);
        }

        // waiters see simplified client dashboard
        return $this->waiterDashboard($user);
    }

    private function superAdminDashboard()
    {
        $stats = [
            'total_bars' => Bar::count(),
            'active_subscriptions' => Bar::where('subscription_status', 'active')->count(),
            'trial_bars' => Bar::where('subscription_status', 'trial')->count(),
            'expired_bars' => Bar::where('subscription_status', 'expired')->count(),
            'locked_bars' => Bar::where('is_locked', true)->count(),
            'pending_approvals' => Bar::where('lock_reason', 'Awaiting superadmin approval')->count(),
            'total_revenue' => Bill::where('status', 'paid')->sum('total'),
            'monthly_revenue' => Bill::where('status', 'paid')
                ->whereMonth('created_at', now()->month)
                ->sum('total'),
            'open_tickets' => SupportTicket::whereIn('status', ['open', 'in_progress'])->count(),
        ];

        $recentBars = Bar::latest()->take(10)->get();
        $pendingBars = Bar::where('lock_reason', 'Awaiting superadmin approval')
            ->latest()
            ->take(5)
            ->get();
        $recentPayments = \App\Models\PaymentTransaction::latest()->take(10)->get();
        $recentTickets = SupportTicket::with('bar')->latest()->take(10)->get();

        return view('admin.dashboard.super-admin', compact('stats', 'recentBars', 'pendingBars', 'recentPayments', 'recentTickets'));
    }

    private function barAdminDashboard($user)
    {
        $bar = $user->bar;
        // dd($bar);

        if (!$bar->canAccess()) {
            return redirect()->route('subscription.locked', ['bar' => $bar->id]);
        }

        $todaysSales = Order::where('bar_id', $bar->id)
            ->whereDate('created_at', today())
            ->where('status', 'completed')
            ->sum('total_amount');

        $activeTables = \App\Models\Table::where('bar_id', $bar->id)
            ->where('status', 'occupied')
            ->count();

        $pendingOrders = Order::where('bar_id', $bar->id)
            ->whereIn('status', ['pending', 'preparing'])
            ->count();

        $monthlyRevenue = Order::where('bar_id', $bar->id)
            ->whereMonth('created_at', now()->month)
            ->where('status', 'completed')
            ->sum('total_amount');

        $stats = [
            'todays_sales' => $todaysSales,
            'active_tables' => $activeTables,
            'pending_orders' => $pendingOrders,
            'monthly_revenue' => $monthlyRevenue,
            'trial_days_remaining' => $bar->daysUntilTrialExpiry(),
            'open_tickets' => SupportTicket::where('bar_id', $bar->id)->whereIn('status', ['open', 'in_progress'])->count(),
            'staff_count' => $bar->users()->whereIn('role', ['waiter', 'cook'])->count(),
        ];

        $recentOrders = $bar->orders()->latest()->take(10)->get();
        $notifications = Notification::where('user_id', $user->id)->latest()->take(8)->get();

        return view('admin.dashboard.bar-admin', compact('bar', 'stats', 'recentOrders', 'notifications'));
    }

    private function waiterDashboard($user)
    {
        $bar = $user->bar;
        // show quick list of pending orders assigned to this waiter
        $orders = $bar->orders()->where('waiter_id', $user->id)
            ->whereIn('status', ['pending','preparing','prepared'])
            ->latest()
            ->limit(20)
            ->get();

        $stats = [
            'active_orders' => $orders->count(),
            'completed_today' => $bar->orders()->where('waiter_id', $user->id)->whereDate('created_at', today())->where('status', 'completed')->count(),
            'generated_bills_today' => $bar->bills()->whereDate('created_at', today())->whereHas('order', function ($query) use ($user) {
                $query->where('waiter_id', $user->id);
            })->count(),
        ];

        $notifications = Notification::where('user_id', $user->id)->latest()->take(10)->get();

        return view('client.dashboard-waiter', compact('orders', 'stats', 'notifications'));
    }

    private function cookDashboard($user)
    {
        $bar = $user->bar;

        $orders = $bar->orders()
            ->whereIn('status', ['pending', 'preparing', 'prepared'])
            ->whereHas('orderItems.menuItem', function ($query) {
                $query->where('item_type', 'food');
            })
            ->latest()
            ->limit(20)
            ->get();

        $stats = [
            'food_orders_pending' => $orders->whereIn('status', ['pending', 'preparing'])->count(),
            'food_orders_prepared_today' => $bar->orders()
                ->whereDate('prepared_at', today())
                ->whereHas('orderItems.menuItem', function ($query) {
                    $query->where('item_type', 'food');
                })
                ->count(),
        ];

        $notifications = Notification::where('user_id', $user->id)->latest()->take(10)->get();

        return view('client.dashboard-cook', compact('orders', 'stats', 'notifications'));
    }
}
