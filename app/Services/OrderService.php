<?php

namespace App\Services;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\MenuItem;
use App\Models\Bill;
use App\Models\Table;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class OrderService
{
    private const PEGS_PER_BOTTLE = 30;

    public function createOrder(array $data): Order
    {
        return DB::transaction(function () use ($data) {
            $table = Table::where('id', $data['table_id'])
                ->where('bar_id', $data['bar_id'])
                ->lockForUpdate()
                ->firstOrFail();

            if ($table->status !== 'available') {
                throw new \Exception('Selected table is not available. Please choose another table.');
            }

            $order = Order::create([
                'bar_id' => $data['bar_id'],
                'table_id' => $data['table_id'],
                'waiter_id' => auth()->id(),
                'status' => 'pending',
                'special_instructions' => $data['special_instructions'] ?? null,
                'created_by' => auth()->id(),
            ]);

            if (isset($data['items'])) {
                foreach ($data['items'] as $item) {
                    $menuItem = MenuItem::where('id', $item['menu_item_id'])
                        ->where('bar_id', $order->bar_id)
                        ->firstOrFail();

                    $servingType = $this->normalizeServingType($menuItem, $item['serving_type'] ?? null);
                    $unitPrice = $menuItem->resolvePriceByServing($servingType);

                    OrderItem::create([
                        'order_id' => $order->id,
                        'menu_item_id' => $menuItem->id,
                        'bar_id' => $order->bar_id,
                        'quantity' => $item['quantity'],
                        'serving_type' => $servingType,
                        'price_snapshot' => $unitPrice,
                        'total' => $item['quantity'] * $unitPrice,
                        'special_instructions' => $item['special_instructions'] ?? null,
                    ]);
                }
            }

            $this->calculateOrderTotal($order);
            $table->update(['status' => 'occupied']);
            $this->notifyOrderPlaced($order);

            return $order;
        });
    }

    public function addOrderItems(Order $order, array $items): void
    {
        foreach ($items as $item) {
            $menuItem = MenuItem::where('id', $item['menu_item_id'])
                ->where('bar_id', $order->bar_id)
                ->firstOrFail();

            $servingType = $this->normalizeServingType($menuItem, $item['serving_type'] ?? null);
            $unitPrice = $menuItem->resolvePriceByServing($servingType);

            OrderItem::create([
                'order_id' => $order->id,
                'menu_item_id' => $menuItem->id,
                'bar_id' => $order->bar_id,
                'quantity' => $item['quantity'],
                'serving_type' => $servingType,
                'price_snapshot' => $unitPrice,
                'total' => $item['quantity'] * $unitPrice,
                'special_instructions' => $item['special_instructions'] ?? null,
            ]);
        }

        $this->calculateOrderTotal($order);

        if ($order->hasGeneratedBill()) {
            $this->recalculateBillForOrder($order);
            $this->settleLiquorInventoryForOrder($order);
        }
    }

    public function calculateOrderTotal(Order $order): void
    {
        $itemsTotal = $order->orderItems()->sum('total');
        $total = $itemsTotal - ($order->discount ?? 0) + ($order->tax ?? 0);

        $order->update([
            'total_amount' => $total,
        ]);
    }

    public function markAsPrepairing(Order $order): void
    {
        $order->update(['status' => 'preparing']);
        $order->orderItems()->update(['status' => 'preparing']);

        if ($order->hasFoodItems()) {
            $cooks = $order->bar->users()->where('role', 'cook')->get();
            foreach ($cooks as $cook) {
                Notification::create([
                    'bar_id' => $order->bar_id,
                    'user_id' => $cook->id,
                    'type' => 'order_approved_for_kitchen',
                    'title' => 'Order Approved for Kitchen',
                    'message' => "Order {$order->order_reference} is approved and needs preparation.",
                    'action_url' => route('orders.show', $order->id),
                    'related_id' => $order->id,
                ]);
            }
        }
    }

    public function markAsPrepared(Order $order, User $actor): void
    {
        $query = $order->orderItems();

        if ($actor->isCook()) {
            $query->whereHas('menuItem', function ($menuQuery) {
                $menuQuery->where('item_type', 'food');
            });
        }

        $query->whereIn('status', ['pending', 'preparing'])
            ->update(['status' => 'prepared', 'prepared_at' => now()]);

        $hasPending = $order->orderItems()->whereIn('status', ['pending', 'preparing'])->exists();
        if (!$hasPending) {
            $order->update(['status' => 'prepared', 'prepared_at' => now()]);
        }

        if ($actor->isCook()) {
            $this->notifyWaiter($order, 'order_prepared', 'Order Prepared', "Order {$order->order_reference} is prepared and ready to serve.");
            $this->notifyBarAdmins($order, 'order_prepared', 'Order Prepared', "Cook marked order {$order->order_reference} as prepared.");
        } elseif ($actor->isBarAdmin() && $order->hasOnlyLiquorItems()) {
            $this->notifyWaiter($order, 'order_prepared', 'Order Ready', "Liquor order {$order->order_reference} is ready to serve.");
        }
    }

    public function markAsServed(Order $order): void
    {
        $order->update([
            'status' => 'served',
            'served_at' => now(),
            'served_by' => auth()->id(),
        ]);
        $order->orderItems()->update(['status' => 'served']);

        $this->notifyBarAdmins($order, 'order_served', 'Order Served', "Waiter served order {$order->order_reference}.");
    }

    public function generateBill(Order $order): Bill
    {
        // Check if bill already exists
        $existingBill = $order->bill;
        if ($existingBill && $existingBill->status === 'generated') {
            $this->recalculateBillForOrder($order);
            $this->settleLiquorInventoryForOrder($order);
            return $existingBill;
        }

        // Calculate bill details
        $subtotal = $order->orderItems()->sum('total');
        $tax = $order->tax ?? ($subtotal * 0.05); // 5% tax by default
        $discount = $order->discount ?? 0;
        $total = $subtotal + $tax - $discount;

        $bill = Bill::create([
            'bar_id' => $order->bar_id,
            'order_id' => $order->id,
            'subtotal' => $subtotal,
            'tax' => $tax,
            'discount' => $discount,
            'total' => $total,
            'status' => 'generated',
            'created_by' => auth()->id(),
        ]);

        $order->update([
            'status' => 'completed',
            'total_amount' => $total,
            'tax' => $tax,
            'discount' => $discount,
        ]);

        $order->table?->update(['status' => 'available']);

        $this->settleLiquorInventoryForOrder($order);

        return $bill;
    }

    public function modifyBill(Bill $bill, array $data): void
    {
        if (!$bill->canBeModified()) {
            throw new \Exception('Bill cannot be modified once paid.');
        }

        $oldTotal = $bill->total;

        $bill->update([
            'discount' => $data['discount'] ?? $bill->discount,
            'tax' => $data['tax'] ?? $bill->tax,
        ]);

        $bill->total = $bill->subtotal + $bill->tax - $bill->discount;
        $bill->save();

        $this->calculateOrderTotal($bill->order);
    }

    public function recalculateBillForOrder(Order $order): void
    {
        $bill = $order->bill;
        if (!$bill || $bill->status !== 'generated') {
            return;
        }

        $subtotal = $order->orderItems()->sum('total');
        $tax = $order->tax ?? $bill->tax;
        $discount = $order->discount ?? $bill->discount;
        $total = $subtotal + $tax - $discount;

        $bill->update([
            'subtotal' => $subtotal,
            'tax' => $tax,
            'discount' => $discount,
            'total' => $total,
        ]);

        $order->update([
            'status' => 'completed',
            'total_amount' => $total,
        ]);
    }

    public function settleLiquorInventoryForOrder(Order $order): void
    {
        $pendingLiquorItems = $order->orderItems()
            ->whereNull('inventory_deducted_at')
            ->whereHas('menuItem', function ($query) {
                $query->where('item_type', 'liquor');
            })
            ->with('menuItem')
            ->get();

        if ($pendingLiquorItems->isEmpty()) {
            return;
        }

        DB::transaction(function () use ($order, $pendingLiquorItems) {
            foreach ($pendingLiquorItems as $item) {
                $inventory = \App\Models\LiquorInventory::firstOrCreate(
                    [
                        'bar_id' => $order->bar_id,
                        'menu_item_id' => $item->menu_item_id,
                    ],
                    [
                        'opening_stock' => 0,
                        'current_stock' => 0,
                    ]
                );

                if (($item->serving_type ?? '') === 'bottle') {
                    $inventory->decrement('current_stock', $item->quantity);
                } elseif (($item->serving_type ?? '') === 'peg') {
                    $inventory->decrement('current_stock', $item->quantity / self::PEGS_PER_BOTTLE);
                } else {
                    $inventory->decrement('current_stock', $item->quantity);
                }
                $item->update(['inventory_deducted_at' => now()]);
            }
        });
    }

    private function normalizeServingType(MenuItem $menuItem, ?string $servingType): string
    {
        $serving = strtolower((string) ($servingType ?? ''));

        if ($menuItem->item_type === 'liquor') {
            return in_array($serving, ['peg', 'bottle'], true) ? $serving : 'peg';
        }

        return in_array($serving, ['full', 'half'], true) ? $serving : 'full';
    }

    public function notifyOrderPlaced(Order $order): void
    {
        $this->notifyBarAdmins(
            $order,
            'order_placed',
            'New Order',
            "New order placed for Table {$order->table->table_number}."
        );
    }

    private function notifyWaiter(Order $order, string $type, string $title, string $message): void
    {
        $waiterId = (int) $order->waiter_id;
        if ($waiterId <= 0) {
            return;
        }

        Notification::create([
            'bar_id' => $order->bar_id,
            'user_id' => $waiterId,
            'type' => $type,
            'title' => $title,
            'message' => $message,
            'action_url' => route('orders.show', $order->id),
            'related_id' => $order->id,
        ]);
    }

    private function notifyBarAdmins(Order $order, string $type, string $title, string $message): void
    {
        $barAdmins = $order->bar->users()->where('role', 'bar_admin')->get()->unique('id');

        foreach ($barAdmins as $admin) {
            Notification::create([
                'bar_id' => $order->bar_id,
                'user_id' => $admin->id,
                'type' => $type,
                'title' => $title,
                'message' => $message,
                'action_url' => route('orders.show', $order->id),
                'related_id' => $order->id,
            ]);
        }
    }
}
