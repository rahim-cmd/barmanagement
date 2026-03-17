<?php

namespace App\Http\Controllers;

use App\Models\Bill;
use App\Models\Notification;
use App\Models\Order;
use App\Models\SupportTicket;
use Illuminate\Http\JsonResponse;

class LiveUpdateController extends Controller
{
    public function snapshot(): JsonResponse
    {
        $user = auth()->user();

        $notifications = Notification::where('user_id', $user->id)
            ->latest()
            ->take(8)
            ->get(['id', 'title', 'message', 'action_url', 'created_at', 'read_at']);

        $payload = [
            'role' => $user->role,
            'unread_count' => Notification::where('user_id', $user->id)->whereNull('read_at')->count(),
            'notifications' => $notifications->map(function ($notification) {
                return [
                    'id' => $notification->id,
                    'title' => $notification->title,
                    'message' => $notification->message,
                    'action_url' => $notification->action_url,
                    'created_at' => $notification->created_at?->toDateTimeString(),
                    'is_read' => !is_null($notification->read_at),
                ];
            })->values(),
        ];

        if ($user->isBarAdmin()) {
            $bar = $user->bar;
            $payload['dashboard'] = [
                'pending_orders' => Order::where('bar_id', $bar->id)->whereIn('status', ['pending', 'preparing'])->count(),
                'open_tickets' => SupportTicket::where('bar_id', $bar->id)->whereIn('status', ['open', 'in_progress'])->count(),
                'todays_sales' => (float) Order::where('bar_id', $bar->id)->whereDate('created_at', today())->where('status', 'completed')->sum('total_amount'),
            ];
        } elseif ($user->isSuperAdmin()) {
            $payload['dashboard'] = [
                'open_tickets' => SupportTicket::whereIn('status', ['open', 'in_progress'])->count(),
                'latest_tickets' => SupportTicket::with('bar')
                    ->latest()
                    ->take(8)
                    ->get()
                    ->map(function ($ticket) {
                        return [
                            'id' => $ticket->id,
                            'subject' => $ticket->subject,
                            'priority' => $ticket->priority,
                            'status' => $ticket->status,
                            'bar_name' => $ticket->bar?->name,
                            'url' => route('admin.tickets.show', $ticket),
                        ];
                    })->values(),
            ];
        } elseif ($user->isWaiter()) {
            $bar = $user->bar;
            $payload['dashboard'] = [
                'active_orders' => Order::where('bar_id', $bar->id)
                    ->where('waiter_id', $user->id)
                    ->whereIn('status', ['pending', 'preparing', 'prepared'])
                    ->count(),
                'completed_today' => Order::where('bar_id', $bar->id)
                    ->where('waiter_id', $user->id)
                    ->whereDate('created_at', today())
                    ->where('status', 'completed')
                    ->count(),
                'generated_bills_today' => Bill::whereDate('created_at', today())
                    ->whereHas('order', function ($query) use ($user) {
                        $query->where('waiter_id', $user->id);
                    })
                    ->count(),
            ];
        } elseif ($user->isCook()) {
            $bar = $user->bar;
            $payload['dashboard'] = [
                'food_orders_pending' => Order::where('bar_id', $bar->id)
                    ->whereIn('status', ['pending', 'preparing'])
                    ->whereHas('orderItems.menuItem', function ($query) {
                        $query->where('item_type', 'food');
                    })
                    ->count(),
                'food_orders_prepared_today' => Order::where('bar_id', $bar->id)
                    ->whereDate('prepared_at', today())
                    ->whereHas('orderItems.menuItem', function ($query) {
                        $query->where('item_type', 'food');
                    })
                    ->count(),
            ];
        }

        return response()->json($payload);
    }
}
