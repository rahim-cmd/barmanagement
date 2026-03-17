<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Table;
use App\Services\OrderService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class OrderController extends Controller
{
    public function __construct(protected OrderService $orderService)
    {
    }

    public function index()
    {
        $this->authorize('viewAny', Order::class);

        $bar = auth()->user()->bar;
        $orders = $bar->orders()->with(['table', 'waiter', 'orderItems'])
            ->latest()
            ->paginate(20);

        $prefix = auth()->user()->isWaiter() ? 'client' : 'admin';
        return view("{$prefix}.orders.index", compact('orders'));

    }

    public function create()
    {
        $this->authorize('create', Order::class);

        $bar = auth()->user()->bar;
        $tables = $bar->tables()->available()->get();
        $rawCategories = $bar->categories()->active()->with('menuItems')->get();
        $categories = $rawCategories
            ->groupBy(function ($category) {
                return mb_strtolower(trim($category->name));
            })
            ->map(function ($group) {
                $primary = $group->sortBy('id')->first();
                $mergedItems = $group->flatMap(function ($category) {
                    return $category->menuItems;
                })->unique('id')->sortBy('name')->values();
                $primary->setRelation('menuItems', $mergedItems);
                return $primary;
            })
            ->values();

        $prefix = auth()->user()->isWaiter() ? 'client' : 'admin';
        return view("{$prefix}.orders.create", compact('tables', 'categories'));

    }

    public function storeTable(Request $request)
    {
        $this->authorize('create', Order::class);

        $bar = auth()->user()->bar;

        $validated = $request->validate([
            'table_number' => [
                'required',
                'string',
                'max:50',
                Rule::unique('tables', 'table_number')->where(function ($query) use ($bar) {
                    return $query->where('bar_id', $bar->id)->whereNull('deleted_at');
                }),
            ],
            'capacity' => 'required|integer|min:1|max:20',
            'status' => 'nullable|in:available,reserved,maintenance',
            'location_description' => 'nullable|string|max:255',
            'notes' => 'nullable|string|max:1000',
        ]);

        $table = Table::create([
            'bar_id' => $bar->id,
            'table_number' => trim($validated['table_number']),
            'capacity' => $validated['capacity'],
            'status' => $validated['status'] ?? 'available',
            'location_description' => $validated['location_description'] ?? null,
            'notes' => $validated['notes'] ?? null,
            'created_by' => auth()->id(),
        ]);

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Table added successfully.',
                'table' => [
                    'id' => $table->id,
                    'table_number' => $table->table_number,
                    'capacity' => $table->capacity,
                    'status' => $table->status,
                ],
            ]);
        }

        return back()->with('success', 'Table added successfully. You can now create an order on this table.');
    }

    public function store(Request $request)
    {
        $this->authorize('create', Order::class);

        $validated = $request->validate([
            'table_id' => 'required|exists:tables,id',
            'items' => 'required|array|min:1',
            'items.*.menu_item_id' => 'required|exists:menu_items,id',
            'items.*.quantity' => 'required|integer|min:1',
            'items.*.serving_type' => 'nullable|in:full,half,peg,bottle',
            'special_instructions' => 'nullable|string',
        ]);

        $bar = auth()->user()->bar;

        // Verify table belongs to this bar
        $table = Table::where('id', $validated['table_id'])
            ->where('bar_id', $bar->id)
            ->firstOrFail();

        $validated['bar_id'] = $bar->id;

        try {
            $order = $this->orderService->createOrder($validated);
            return redirect()->route('orders.show', $order)
                ->with('success', 'Order created successfully!');
        } catch (\Exception $e) {
            return back()->withError('Error creating order: ' . $e->getMessage());
        }
    }

    public function show(Order $order)
    {
        $this->authorize('view', $order);

        $order->load(['table', 'waiter', 'orderItems.menuItem', 'bill']);
        $rawCategories = auth()->user()->bar?->categories()->active()->with('menuItems')->get() ?? collect();
        $categories = $rawCategories
            ->groupBy(function ($category) {
                return mb_strtolower(trim($category->name));
            })
            ->map(function ($group) {
                $primary = $group->sortBy('id')->first();
                $mergedItems = $group->flatMap(function ($category) {
                    return $category->menuItems;
                })->unique('id')->sortBy('name')->values();
                $primary->setRelation('menuItems', $mergedItems);
                return $primary;
            })
            ->values();

        $prefix = auth()->user()->isWaiter() ? 'client' : 'admin';
        return view("{$prefix}.orders.show", compact('order', 'categories'));
    }

    public function markAsPrepairing(Order $order)
    {
        $this->authorize('markPreparing', $order);

        try {
            $this->orderService->markAsPrepairing($order);
            return back()->with('success', 'Order marked as preparing!');
        } catch (\Exception $e) {
            return back()->withError('Error updating order: ' . $e->getMessage());
        }
    }

    public function markAsPrepared(Order $order)
    {
        $this->authorize('markPrepared', $order);

        try {
            $this->orderService->markAsPrepared($order, auth()->user());
            return back()->with('success', 'Order marked as prepared!');
        } catch (\Exception $e) {
            return back()->withError('Error updating order: ' . $e->getMessage());
        }
    }

    public function markAsServed(Order $order)
    {
        $this->authorize('markServed', $order);

        try {
            $this->orderService->markAsServed($order);
            return back()->with('success', 'Order served successfully!');
        } catch (\Exception $e) {
            return back()->withError('Error updating order: ' . $e->getMessage());
        }
    }

    public function generateBill(Order $order)
    {
        $this->authorize('generateBill', $order);

        try {
            $bill = $this->orderService->generateBill($order);
            return redirect()->route('bills.show', $bill)
                ->with('success', 'Bill generated successfully!');
        } catch (\Exception $e) {
            return back()->withError('Error generating bill: ' . $e->getMessage());
        }
    }

    public function destroy(Order $order)
    {
        $this->authorize('delete', $order);

        // Can only delete orders that haven't been served
        if (auth()->user()->isWaiter() && !in_array($order->status, ['pending', 'preparing'])) {
            return back()->withError('Cannot delete this order.');
        }

        $order->table?->update(['status' => 'available']);
        $order->delete();
        return redirect()->route('orders.index')
            ->with('success', 'Order deleted successfully!');
    }

    public function addItems(Request $request, Order $order)
    {
        $this->authorize('addItems', $order);

        if ($order->hasPaidBill()) {
            return back()->withError('Cannot add items to a paid bill.');
        }

        $validated = $request->validate([
            'items' => 'required|array|min:1',
            'items.*.menu_item_id' => 'required|exists:menu_items,id',
            'items.*.quantity' => 'required|integer|min:1',
            'items.*.serving_type' => 'nullable|in:full,half,peg,bottle',
            'items.*.special_instructions' => 'nullable|string',
        ]);

        try {
            $this->orderService->addOrderItems($order, $validated['items']);

            if ($order->hasGeneratedBill()) {
                return redirect()->route('bills.show', $order->bill)
                    ->with('success', 'Items added and bill updated successfully!');
            }

            return back()->with('success', 'Items added successfully!');
        } catch (\Exception $e) {
            return back()->withError('Error adding items: ' . $e->getMessage());
        }
    }
}
