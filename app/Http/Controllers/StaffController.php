<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use App\Models\Order;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class StaffController extends Controller
{
    public function index()
    {
        $bar = auth()->user()->bar;

        $staff = User::where('bar_id', $bar->id)
            ->whereIn('role', ['waiter', 'cook'])
            ->latest()
            ->paginate(20);

        $waiterIds = $staff->getCollection()
            ->where('role', 'waiter')
            ->pluck('id')
            ->values();

        $takenToday = collect();
        $servedToday = collect();

        if ($waiterIds->isNotEmpty()) {
            $takenToday = Order::where('bar_id', $bar->id)
                ->whereIn('waiter_id', $waiterIds)
                ->whereDate('created_at', today())
                ->selectRaw('waiter_id, COUNT(*) as total')
                ->groupBy('waiter_id')
                ->pluck('total', 'waiter_id');

            $servedToday = Order::where('bar_id', $bar->id)
                ->whereIn('served_by', $waiterIds)
                ->whereDate('served_at', today())
                ->selectRaw('served_by, COUNT(*) as served_orders, COUNT(DISTINCT table_id) as served_tables, MAX(served_at) as last_served_at')
                ->groupBy('served_by')
                ->get()
                ->keyBy('served_by');
        }

        $staff->getCollection()->transform(function ($member) use ($takenToday, $servedToday) {
            $member->orders_taken_today = (int) ($takenToday[$member->id] ?? 0);

            $served = $servedToday->get($member->id);
            $member->orders_served_today = (int) ($served->served_orders ?? 0);
            $member->tables_served_today = (int) ($served->served_tables ?? 0);
            $member->last_served_at = $served?->last_served_at;

            return $member;
        });

        return view('admin.staff.index', compact('staff'));
    }

    public function store(Request $request)
    {
        $bar = auth()->user()->bar;

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email',
            'phone' => 'nullable|string|max:20',
            'role' => 'required|in:waiter,cook',
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);

        User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'phone' => $validated['phone'] ?? null,
            'bar_id' => $bar->id,
            'role' => $validated['role'],
            'is_active' => true,
            'created_by' => auth()->id(),
        ]);

        return back()->with('success', ucfirst($validated['role']) . ' added successfully!');
    }

    public function toggleStatus(User $user)
    {
        $bar = auth()->user()->bar;

        if ($user->bar_id !== $bar->id || !in_array($user->role, ['waiter', 'cook'])) {
            abort(403);
        }

        $user->update([
            'is_active' => !$user->is_active,
            'updated_by' => auth()->id(),
        ]);

        return back()->with('success', 'Staff status updated successfully!');
    }

    public function performance(Request $request)
    {
        $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
            'export' => ['nullable', 'in:csv'],
        ]);

        $bar = auth()->user()->bar;

        $fromInput = $request->input('from');
        $toInput = $request->input('to');

        $from = $fromInput ? Carbon::parse($fromInput)->startOfDay() : now()->startOfDay();
        $to = $toInput ? Carbon::parse($toInput)->endOfDay() : now()->endOfDay();

        if ($from->gt($to)) {
            [$from, $to] = [$to->copy()->startOfDay(), $from->copy()->endOfDay()];
        }

        $waiters = User::where('bar_id', $bar->id)
            ->where('role', 'waiter')
            ->orderBy('name')
            ->get(['id', 'name', 'email', 'phone']);

        $waiterIds = $waiters->pluck('id');

        $takenStats = collect();
        $servedStats = collect();

        if ($waiterIds->isNotEmpty()) {
            $takenStats = Order::where('bar_id', $bar->id)
                ->whereIn('waiter_id', $waiterIds)
                ->whereBetween('created_at', [$from, $to])
                ->selectRaw('waiter_id, COUNT(*) as orders_taken, MIN(created_at) as first_order_at, MAX(created_at) as last_order_at')
                ->groupBy('waiter_id')
                ->get()
                ->keyBy('waiter_id');

            $servedStats = Order::where('bar_id', $bar->id)
                ->whereIn('served_by', $waiterIds)
                ->whereBetween('served_at', [$from, $to])
                ->selectRaw('served_by, COUNT(*) as orders_served, COUNT(DISTINCT table_id) as tables_served, COALESCE(SUM(total_amount), 0) as served_revenue, MIN(served_at) as first_served_at, MAX(served_at) as last_served_at')
                ->groupBy('served_by')
                ->get()
                ->keyBy('served_by');
        }

        $rows = $waiters->map(function ($waiter) use ($takenStats, $servedStats) {
            $taken = $takenStats->get($waiter->id);
            $served = $servedStats->get($waiter->id);

            return [
                'waiter_id' => $waiter->id,
                'waiter_name' => $waiter->name,
                'email' => $waiter->email,
                'phone' => $waiter->phone,
                'orders_taken' => (int) ($taken->orders_taken ?? 0),
                'orders_served' => (int) ($served->orders_served ?? 0),
                'tables_served' => (int) ($served->tables_served ?? 0),
                'served_revenue' => (float) ($served->served_revenue ?? 0),
                'first_order_at' => $taken->first_order_at ?? null,
                'last_order_at' => $taken->last_order_at ?? null,
                'first_served_at' => $served->first_served_at ?? null,
                'last_served_at' => $served->last_served_at ?? null,
            ];
        })->values();

        if ($request->input('export') === 'csv') {
            $filename = 'waiter-performance-' . now()->format('Ymd-His') . '.csv';

            return response()->streamDownload(function () use ($rows) {
                $handle = fopen('php://output', 'w');
                fputcsv($handle, [
                    'Waiter Name',
                    'Email',
                    'Phone',
                    'Orders Taken',
                    'Orders Served',
                    'Tables Served',
                    'Served Revenue',
                    'First Order At',
                    'Last Order At',
                    'First Served At',
                    'Last Served At',
                ]);

                foreach ($rows as $row) {
                    fputcsv($handle, [
                        $row['waiter_name'],
                        $row['email'],
                        $row['phone'],
                        $row['orders_taken'],
                        $row['orders_served'],
                        $row['tables_served'],
                        number_format($row['served_revenue'], 2, '.', ''),
                        $row['first_order_at'],
                        $row['last_order_at'],
                        $row['first_served_at'],
                        $row['last_served_at'],
                    ]);
                }

                fclose($handle);
            }, $filename, ['Content-Type' => 'text/csv']);
        }

        $summary = [
            'orders_taken' => $rows->sum('orders_taken'),
            'orders_served' => $rows->sum('orders_served'),
            'tables_served' => $rows->sum('tables_served'),
            'served_revenue' => $rows->sum('served_revenue'),
        ];

        return view('admin.staff.performance', compact('rows', 'summary', 'from', 'to'));
    }
}
