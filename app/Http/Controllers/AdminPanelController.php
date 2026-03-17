<?php

namespace App\Http\Controllers;

use App\Models\Bar;
use App\Models\Bill;
use App\Models\Category;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\PaymentTransaction;
use App\Models\Subscription;
use App\Models\SupportTicket;
use App\Models\Table;
use App\Models\User;
use App\Services\BarService;
use App\Services\SubscriptionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

class AdminPanelController extends Controller
{
    public function __construct(
        protected BarService $barService,
        protected SubscriptionService $subscriptionService
    ) {}

    public function index()
    {
        $filter = request('filter', 'all');

        $barsQuery = Bar::withCount(['users', 'orders', 'menuItems'])
            ->with(['owner'])
            ->withSum(['bills as paid_revenue' => function ($query) {
                $query->where('status', 'paid');
            }], 'total');

        if ($filter === 'pending_approval') {
            $barsQuery->where('lock_reason', 'Awaiting superadmin approval');
        }

        $bars = $barsQuery
            ->latest()
            ->paginate(20)
            ->withQueryString();

        $stats = [
            'total_bars' => Bar::count(),
            'active_subscriptions' => Bar::where('subscription_status', 'active')->count(),
            'trial_bars' => Bar::where('subscription_status', 'trial')->count(),
            'expired_bars' => Bar::where('subscription_status', 'expired')->count(),
            'locked_bars' => Bar::where('is_locked', true)->count(),
            'pending_approvals' => Bar::where('lock_reason', 'Awaiting superadmin approval')->count(),
            'total_platform_revenue' => Bill::where('status', 'paid')->sum('total'),
        ];

        return view('admin.bars.index', compact('bars', 'stats', 'filter'));
    }

    public function create()
    {
        return view('admin.bars.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', 'unique:bars,name'],
            'email' => ['required', 'email', 'max:255', 'unique:bars,email'],
            'phone' => ['nullable', 'string', 'max:25'],
            'address' => ['nullable', 'string', 'max:1000'],
            'city' => ['nullable', 'string', 'max:100'],
            'state' => ['nullable', 'string', 'max:100'],
            'country' => ['nullable', 'string', 'max:100'],
            'postal_code' => ['nullable', 'string', 'max:20'],
            'description' => ['nullable', 'string', 'max:2000'],
            'owner_name' => ['required', 'string', 'max:255'],
            'owner_email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'owner_phone' => ['nullable', 'string', 'max:25'],
            'owner_password' => ['required', 'confirmed', Password::defaults()],
        ]);

        DB::transaction(function () use ($validated) {
            $bar = $this->barService->createBar([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'phone' => $validated['phone'] ?? null,
                'address' => $validated['address'] ?? null,
                'city' => $validated['city'] ?? null,
                'state' => $validated['state'] ?? null,
                'country' => $validated['country'] ?? null,
                'postal_code' => $validated['postal_code'] ?? null,
                'description' => $validated['description'] ?? null,
            ]);

            $owner = User::create([
                'name' => $validated['owner_name'],
                'email' => $validated['owner_email'],
                'phone' => $validated['owner_phone'] ?? null,
                'password' => Hash::make($validated['owner_password']),
                'bar_id' => $bar->id,
                'role' => 'bar_admin',
                'is_active' => true,
                'created_by' => auth()->id(),
            ]);

            $bar->update([
                'owner_id' => $owner->id,
                'updated_by' => auth()->id(),
            ]);
        });

        return redirect()->route('admin.bars.index')->with('success', 'Bar and owner admin created successfully.');
    }

    public function show(Bar $bar)
    {
        $this->authorizeBarScope($bar);

        $bar->load([
            'owner',
            'subscriptions' => fn ($query) => $query->latest()->limit(15),
            'paymentTransactions' => fn ($query) => $query->latest()->limit(15),
        ]);

        $staff = User::where('bar_id', $bar->id)
            ->whereIn('role', ['bar_admin', 'waiter', 'cook'])
            ->orderBy('name')
            ->get();

        $categories = Category::where('bar_id', $bar->id)
            ->with('menuItems')
            ->orderBy('name')
            ->get();

        $menuItems = MenuItem::where('bar_id', $bar->id)
            ->with('category')
            ->latest()
            ->limit(50)
            ->get();

        $orders = Order::where('bar_id', $bar->id)
            ->with(['table', 'waiter'])
            ->latest()
            ->limit(50)
            ->get();

        $tables = Table::where('bar_id', $bar->id)
            ->orderBy('table_number')
            ->get();

        $barAdminsAndWaiters = User::where('bar_id', $bar->id)
            ->whereIn('role', ['bar_admin', 'waiter'])
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        $stats = [
            'orders_count' => Order::where('bar_id', $bar->id)->count(),
            'menu_items_count' => MenuItem::where('bar_id', $bar->id)->count(),
            'staff_count' => User::where('bar_id', $bar->id)->whereIn('role', ['bar_admin', 'waiter', 'cook'])->count(),
            'paid_revenue' => Bill::where('bar_id', $bar->id)->where('status', 'paid')->sum('total'),
        ];

        return view('admin.bars.show', compact(
            'bar',
            'staff',
            'categories',
            'menuItems',
            'orders',
            'tables',
            'barAdminsAndWaiters',
            'stats'
        ));
    }

    public function edit(Bar $bar)
    {
        $this->authorizeBarScope($bar);

        $owner = $bar->owner;

        return view('admin.bars.edit', compact('bar', 'owner'));
    }

    public function update(Request $request, Bar $bar)
    {
        $this->authorizeBarScope($bar);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', 'unique:bars,name,' . $bar->id],
            'email' => ['required', 'email', 'max:255', 'unique:bars,email,' . $bar->id],
            'phone' => ['nullable', 'string', 'max:25'],
            'address' => ['nullable', 'string', 'max:1000'],
            'city' => ['nullable', 'string', 'max:100'],
            'state' => ['nullable', 'string', 'max:100'],
            'country' => ['nullable', 'string', 'max:100'],
            'postal_code' => ['nullable', 'string', 'max:20'],
            'description' => ['nullable', 'string', 'max:2000'],
            'status' => ['required', 'in:active,inactive,suspended'],
            'owner_name' => ['nullable', 'string', 'max:255'],
            'owner_email' => ['nullable', 'email', 'max:255'],
            'owner_phone' => ['nullable', 'string', 'max:25'],
            'owner_password' => ['nullable', 'confirmed', Password::defaults()],
        ]);

        DB::transaction(function () use ($validated, $bar) {
            $bar->update([
                'name' => $validated['name'],
                'slug' => Str::slug($validated['name']) . '-' . $bar->id,
                'email' => $validated['email'],
                'phone' => $validated['phone'] ?? null,
                'address' => $validated['address'] ?? null,
                'city' => $validated['city'] ?? null,
                'state' => $validated['state'] ?? null,
                'country' => $validated['country'] ?? null,
                'postal_code' => $validated['postal_code'] ?? null,
                'description' => $validated['description'] ?? null,
                'status' => $validated['status'],
                'updated_by' => auth()->id(),
            ]);

            if ($bar->owner) {
                $ownerUpdate = [];

                if (!empty($validated['owner_name'])) {
                    $ownerUpdate['name'] = $validated['owner_name'];
                }

                if (!empty($validated['owner_email']) && $validated['owner_email'] !== $bar->owner->email) {
                    $emailTaken = User::where('email', $validated['owner_email'])
                        ->where('id', '!=', $bar->owner->id)
                        ->exists();

                    if (!$emailTaken) {
                        $ownerUpdate['email'] = $validated['owner_email'];
                    }
                }

                if (array_key_exists('owner_phone', $validated)) {
                    $ownerUpdate['phone'] = $validated['owner_phone'] ?? null;
                }

                if (!empty($validated['owner_password'])) {
                    $ownerUpdate['password'] = Hash::make($validated['owner_password']);
                }

                if (!empty($ownerUpdate)) {
                    $ownerUpdate['updated_by'] = auth()->id();
                    $bar->owner->update($ownerUpdate);
                }
            }
        });

        return redirect()->route('admin.bars.show', $bar)->with('success', 'Bar updated successfully.');
    }

    public function destroy(Bar $bar)
    {
        $this->authorizeBarScope($bar);

        $bar->delete();

        return redirect()->route('admin.bars.index')->with('success', 'Bar deleted successfully.');
    }

    public function activate(Bar $bar)
    {
        $this->authorizeBarScope($bar);

        $this->barService->activateBar($bar);

        return back()->with('success', 'Bar activated successfully!');
    }

    public function suspend(Request $request, Bar $bar)
    {
        $this->authorizeBarScope($bar);

        $validated = $request->validate([
            'reason' => 'nullable|string|max:500',
        ]);

        $this->barService->suspendBar($bar, $validated['reason'] ?? null);

        return back()->with('success', 'Bar suspended successfully!');
    }

    public function unlock(Bar $bar)
    {
        $this->authorizeBarScope($bar);

        $this->barService->unlockBar($bar);

        return back()->with('success', 'Bar unlocked successfully!');
    }

    public function extendTrial(Request $request, Bar $bar)
    {
        $this->authorizeBarScope($bar);

        $validated = $request->validate([
            'days' => 'required|integer|min:1|max:30',
        ]);

        $this->barService->extendTrial($bar, $validated['days']);

        return back()->with('success', 'Trial extended by ' . $validated['days'] . ' days!');
    }

    public function extendSubscription(Request $request, Bar $bar)
    {
        $this->authorizeBarScope($bar);

        $validated = $request->validate([
            'days' => 'required|integer|min:1|max:365',
            'notes' => 'nullable|string|max:500',
        ]);

        $this->subscriptionService->manuallyExtendSubscription($bar, $validated['days'], $validated['notes'] ?? null);

        return back()->with('success', 'Subscription extended manually by ' . $validated['days'] . ' days.');
    }

    public function renewWithGateway(Request $request, Bar $bar)
    {
        $this->authorizeBarScope($bar);

        $validated = $request->validate([
            'payment_gateway' => 'required|in:razorpay,stripe',
        ]);

        $transaction = $this->subscriptionService->renewSubscriptionViaGateway($bar, $validated['payment_gateway']);

        if ($transaction->status === 'success') {
            return back()->with('success', 'Subscription renewed successfully via ' . strtoupper($validated['payment_gateway']) . '.');
        }

        return back()->with('error', 'Payment failed: ' . ($transaction->error_message ?: 'Please try again.'));
    }

    public function reports()
    {
        $monthlyRevenue = Bill::where('status', 'paid')
            ->selectRaw("DATE_FORMAT(created_at, '%Y-%m') as month_key, SUM(total) as total")
            ->groupBy('month_key')
            ->orderBy('month_key')
            ->get();

        $topBars = Bar::withSum('bills', 'total')
            ->where('subscription_status', 'active')
            ->orderByDesc('bills_sum_total')
            ->take(10)
            ->get();

        $recentTransactions = PaymentTransaction::with('bar')
            ->latest()
            ->take(20)
            ->get();

        $moduleCounts = [
            'bars' => Bar::count(),
            'staff' => User::whereIn('role', ['bar_admin', 'waiter', 'cook'])->count(),
            'menu_items' => MenuItem::count(),
            'orders' => Order::count(),
            'bills' => Bill::count(),
            'subscriptions' => Subscription::count(),
            'transactions' => PaymentTransaction::count(),
            'tickets' => SupportTicket::count(),
        ];

        return view('admin.reports.index', compact('monthlyRevenue', 'topBars', 'recentTransactions', 'moduleCounts'));
    }

    public function exportReport(Request $request)
    {
        $validated = $request->validate([
            'module' => 'required|in:bars,staff,menu_items,orders,bills,subscriptions,payments,tickets',
        ]);

        return match ($validated['module']) {
            'bars' => $this->streamCsv('bars-report.csv', ['ID', 'Name', 'Email', 'Status', 'Subscription', 'Locked', 'Created At'], Bar::query(), function ($bar) {
                return [$bar->id, $bar->name, $bar->email, $bar->status, $bar->subscription_status, $bar->is_locked ? 'Yes' : 'No', $bar->created_at];
            }),
            'staff' => $this->streamCsv('staff-report.csv', ['ID', 'Name', 'Email', 'Role', 'Bar', 'Active', 'Created At'], User::whereIn('role', ['bar_admin', 'waiter', 'cook'])->with('bar'), function ($staff) {
                return [$staff->id, $staff->name, $staff->email, $staff->role, $staff->bar?->name, $staff->is_active ? 'Yes' : 'No', $staff->created_at];
            }),
            'menu_items' => $this->streamCsv('menu-items-report.csv', ['ID', 'Name', 'Type', 'Category', 'Bar', 'Price', 'Status', 'Created At'], MenuItem::with(['bar', 'category']), function ($item) {
                return [$item->id, $item->name, $item->item_type, $item->category?->name, $item->bar?->name, $item->price, $item->status, $item->created_at];
            }),
            'orders' => $this->streamCsv('orders-report.csv', ['ID', 'Reference', 'Bar', 'Table', 'Waiter', 'Status', 'Total', 'Created At'], Order::with(['bar', 'table', 'waiter']), function ($order) {
                return [$order->id, $order->order_reference, $order->bar?->name, $order->table?->table_number, $order->waiter?->name, $order->status, $order->total_amount, $order->created_at];
            }),
            'bills' => $this->streamCsv('bills-report.csv', ['ID', 'Bill Number', 'Bar', 'Status', 'Total', 'Paid At', 'Created At'], Bill::with('bar'), function ($bill) {
                return [$bill->id, $bill->bill_number, $bill->bar?->name, $bill->status, $bill->total, $bill->paid_at, $bill->created_at];
            }),
            'subscriptions' => $this->streamCsv('subscriptions-report.csv', ['ID', 'Bar', 'Amount', 'Status', 'Starts', 'Expires', 'Payment Method'], Subscription::with('bar'), function ($subscription) {
                return [$subscription->id, $subscription->bar?->name, $subscription->amount, $subscription->status, $subscription->started_at, $subscription->expires_at, $subscription->payment_method];
            }),
            'payments' => $this->streamCsv('payments-report.csv', ['ID', 'Bar', 'Amount', 'Type', 'Gateway', 'Status', 'Transaction ID', 'Processed At'], PaymentTransaction::with('bar'), function ($payment) {
                return [$payment->id, $payment->bar?->name, $payment->amount, $payment->type, $payment->payment_gateway, $payment->status, $payment->transaction_id, $payment->processed_at];
            }),
            'tickets' => $this->streamCsv('tickets-report.csv', ['ID', 'Bar', 'Subject', 'Priority', 'Status', 'Created At'], SupportTicket::with('bar'), function ($ticket) {
                return [$ticket->id, $ticket->bar?->name, $ticket->subject, $ticket->priority, $ticket->status, $ticket->created_at];
            }),
        };
    }

    private function streamCsv(string $filename, array $headers, $query, callable $map)
    {
        return response()->streamDownload(function () use ($headers, $query, $map) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, $headers);

            $query->chunk(300, function ($rows) use ($handle, $map) {
                foreach ($rows as $row) {
                    fputcsv($handle, $map($row));
                }
            });

            fclose($handle);
        }, $filename, ['Content-Type' => 'text/csv']);
    }

    private function authorizeBarScope(Bar $bar): void
    {
        $user = auth()->user();

        if (!$user) {
            abort(403);
        }

        if ($user->isSuperAdmin()) {
            return;
        }

        if ((int) $user->bar_id !== (int) $bar->id) {
            abort(403, 'Unauthorized access to this bar.');
        }
    }
}
