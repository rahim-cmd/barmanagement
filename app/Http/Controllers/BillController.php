<?php

namespace App\Http\Controllers;

use App\Models\Bill;
use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Http\Request;

class BillController extends Controller
{
    public function __construct(protected OrderService $orderService)
    {
    }

    public function index()
    {
        $bar = auth()->user()->bar;
        $bills = $bar->bills()
            ->with(['order', 'order.table'])
            ->latest()
            ->paginate(20);

        $prefix = auth()->user()->isWaiter() ? 'client' : 'admin';
        return view("{$prefix}.bills.index", compact('bills'));
    }

    public function show(Bill $bill)
    {
        $this->authorize('view', $bill);

        $prefix = auth()->user()->isWaiter() ? 'client' : 'admin';
        return view("{$prefix}.bills.show", compact('bill'));
    }

    public function edit(Bill $bill)
    {
        $this->authorize('update', $bill);

        if (!$bill->canBeModified()) {
            return back()->withError('This bill cannot be modified.');
        }

        return view('admin.bills.edit', compact('bill'));
    }

    public function update(Request $request, Bill $bill)
    {
        $this->authorize('update', $bill);

        if (!$bill->canBeModified()) {
            return back()->withError('This bill cannot be modified.');
        }

        $validated = $request->validate([
            'discount' => 'nullable|numeric|min:0',
            'tax' => 'nullable|numeric|min:0',
            'notes' => 'nullable|string|max:500',
        ]);

        try {
            $this->orderService->modifyBill($bill, $validated);

            if (isset($validated['notes'])) {
                $bill->update(['notes' => $validated['notes']]);
            }

            return redirect()->route('bills.show', $bill)
                ->with('success', 'Bill updated successfully!');
        } catch (\Exception $e) {
            return back()->withError('Error updating bill: ' . $e->getMessage());
        }
    }

    public function markAsPaid(Bill $bill, Request $request)
    {
        $this->authorize('update', $bill);

        $validated = $request->validate([
            'payment_method' => 'required|in:cash,card,upi,cheque',
        ]);

        try {
            $bill->markAsPaid($validated['payment_method']);

            return redirect()->route('bills.show', $bill)
                ->with('success', 'Bill marked as paid!');
        } catch (\Exception $e) {
            return back()->withError('Error updating bill: ' . $e->getMessage());
        }
    }

    public function pdf(Bill $bill)
    {
        $this->authorize('view', $bill);

        return redirect()->route('bills.print', $bill)
            ->with('success', 'Thermal printer format is enabled. Use print receipt.');
    }

    public function print(Bill $bill)
    {
        $this->authorize('view', $bill);

        $bill->update(['printed_at' => now()]);

        $prefix = auth()->user()->isWaiter() ? 'client' : 'admin';
        return view("{$prefix}.bills.print", compact('bill'));
    }
}
