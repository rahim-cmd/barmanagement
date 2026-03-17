<?php

namespace App\Http\Controllers;

use App\Models\LiquorInventory;
use App\Models\MenuItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class InventoryController extends Controller
{
    public function index()
    {
        $bar = auth()->user()->bar;

        $inventories = LiquorInventory::with('menuItem.category')
            ->where('bar_id', $bar->id)
            ->latest()
            ->paginate(20);

        $liquorItems = MenuItem::with('category')
            ->where('bar_id', $bar->id)
            ->where('item_type', 'liquor')
            ->orderBy('name')
            ->get();

        $categories = $bar->categories()
            ->active()
            ->orderBy('name')
            ->get()
            ->unique(function ($category) {
                return mb_strtolower(trim($category->name));
            })
            ->values();

        return view('admin.inventory.index', compact('inventories', 'liquorItems', 'categories'));
    }

    public function storeLiquorItem(Request $request)
    {
        $bar = auth()->user()->bar;

        $validated = $request->validate([
            'category_id' => 'required|exists:categories,id',
            'name' => 'required|string|max:200|unique:menu_items,name,NULL,id,bar_id,' . $bar->id . ',category_id,' . $request->category_id,
            'description' => 'nullable|string|max:1000',
            'price' => 'required|numeric|min:0',
            'cost' => 'nullable|numeric|min:0',
            'status' => 'required|in:available,unavailable',
            'opening_stock' => 'required|numeric|min:0',
            'reorder_level' => 'nullable|numeric|min:0',
            'unit' => 'nullable|string|max:20',
        ]);

        $category = $bar->categories()->where('id', $validated['category_id'])->firstOrFail();

        DB::transaction(function () use ($bar, $validated, $category) {
            $menuItem = MenuItem::create([
                'bar_id' => $bar->id,
                'category_id' => $category->id,
                'item_type' => 'liquor',
                'name' => $validated['name'],
                'description' => $validated['description'] ?? null,
                'price' => $validated['price'],
                'cost' => $validated['cost'] ?? null,
                'status' => $validated['status'],
                'created_by' => auth()->id(),
            ]);

            LiquorInventory::create([
                'bar_id' => $bar->id,
                'menu_item_id' => $menuItem->id,
                'opening_stock' => $validated['opening_stock'],
                'current_stock' => $validated['opening_stock'],
                'reorder_level' => $validated['reorder_level'] ?? 0,
                'unit' => $validated['unit'] ?? 'unit',
                'last_restocked_at' => now(),
            ]);
        });

        return back()->with('success', 'Liquor item and opening stock added successfully!');
    }

    public function adjust(Request $request)
    {
        $bar = auth()->user()->bar;

        $validated = $request->validate([
            'menu_item_id' => 'required|exists:menu_items,id',
            'action' => 'required|in:add,remove,set',
            'quantity' => 'required|numeric|min:0.01',
            'opening_stock' => 'nullable|numeric|min:0',
            'reorder_level' => 'nullable|numeric|min:0',
            'unit' => 'nullable|string|max:20',
        ]);

        $menuItem = MenuItem::where('id', $validated['menu_item_id'])
            ->where('bar_id', $bar->id)
            ->where('item_type', 'liquor')
            ->firstOrFail();

        $inventory = LiquorInventory::firstOrCreate(
            [
                'bar_id' => $bar->id,
                'menu_item_id' => $menuItem->id,
            ],
            [
                'opening_stock' => $validated['opening_stock'] ?? 0,
                'current_stock' => $validated['opening_stock'] ?? 0,
                'reorder_level' => $validated['reorder_level'] ?? 0,
                'unit' => $validated['unit'] ?? 'unit',
            ]
        );

        DB::transaction(function () use ($inventory, $validated) {
            if ($validated['action'] === 'add') {
                $inventory->increment('current_stock', $validated['quantity']);
                $inventory->update(['last_restocked_at' => now()]);
            } elseif ($validated['action'] === 'remove') {
                $inventory->decrement('current_stock', $validated['quantity']);
            } else {
                $inventory->update(['current_stock' => $validated['quantity']]);
            }

            if (array_key_exists('opening_stock', $validated)) {
                $inventory->opening_stock = $validated['opening_stock'];
            }
            if (array_key_exists('reorder_level', $validated)) {
                $inventory->reorder_level = $validated['reorder_level'];
            }
            if (!empty($validated['unit'])) {
                $inventory->unit = $validated['unit'];
            }

            $inventory->save();
        });

        return back()->with('success', 'Liquor inventory updated successfully!');
    }

    public function reports(Request $request)
    {
        $bar = auth()->user()->bar;

        $dailySale = 0;
        $weeklySale = 0;
        $monthlySale = 0;
        $itemSales = collect();

        $fromInput = $request->input('from');
        $toInput = $request->input('to');

        $from = now()->startOfMonth();
        $to = now();

        try {
            if (!empty($fromInput)) {
                $from = \Carbon\Carbon::parse($fromInput)->startOfDay();
            }
            if (!empty($toInput)) {
                $to = \Carbon\Carbon::parse($toInput)->endOfDay();
            }

            if ($from->gt($to)) {
                [$from, $to] = [$to->copy()->startOfDay(), $from->copy()->endOfDay()];
            }

            $today = now()->toDateString();
            $startOfWeek = now()->startOfWeek();
            $endOfWeek = now()->endOfWeek();

            $dailySale = (float) DB::table('order_items')
                ->join('orders', 'orders.id', '=', 'order_items.order_id')
                ->join('menu_items', 'menu_items.id', '=', 'order_items.menu_item_id')
                ->where('orders.bar_id', $bar->id)
                ->where('menu_items.item_type', 'liquor')
                ->whereDate('order_items.inventory_deducted_at', $today)
                ->sum('order_items.total');

            $weeklySale = (float) DB::table('order_items')
                ->join('orders', 'orders.id', '=', 'order_items.order_id')
                ->join('menu_items', 'menu_items.id', '=', 'order_items.menu_item_id')
                ->where('orders.bar_id', $bar->id)
                ->where('menu_items.item_type', 'liquor')
                ->whereBetween('order_items.inventory_deducted_at', [$startOfWeek, $endOfWeek])
                ->sum('order_items.total');

            $monthlySale = (float) DB::table('order_items')
                ->join('orders', 'orders.id', '=', 'order_items.order_id')
                ->join('menu_items', 'menu_items.id', '=', 'order_items.menu_item_id')
                ->where('orders.bar_id', $bar->id)
                ->where('menu_items.item_type', 'liquor')
                ->whereMonth('order_items.inventory_deducted_at', now()->month)
                ->whereYear('order_items.inventory_deducted_at', now()->year)
                ->sum('order_items.total');

            $itemSales = DB::table('order_items')
                ->join('orders', 'orders.id', '=', 'order_items.order_id')
                ->join('menu_items', 'menu_items.id', '=', 'order_items.menu_item_id')
                ->where('orders.bar_id', $bar->id)
                ->where('menu_items.item_type', 'liquor')
                ->whereBetween('order_items.inventory_deducted_at', [$from->copy()->startOfDay(), $to->copy()->endOfDay()])
                ->selectRaw('menu_items.name as item_name, SUM(order_items.quantity) as qty_sold, SUM(order_items.total) as sales_amount')
                ->groupBy('menu_items.name')
                ->orderByDesc('sales_amount')
                ->get();
        } catch (\Throwable $exception) {
            return view('admin.inventory.reports', compact(
                'dailySale',
                'weeklySale',
                'monthlySale',
                'itemSales',
                'from',
                'to'
            ))->with('error', 'No data is available right now. Add liquor items and record sales to view reports.');
        }

        return view('admin.inventory.reports', compact(
            'dailySale',
            'weeklySale',
            'monthlySale',
            'itemSales',
            'from',
            'to'
        ));
    }
}
