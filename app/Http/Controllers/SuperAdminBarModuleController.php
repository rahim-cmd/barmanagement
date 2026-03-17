<?php

namespace App\Http\Controllers;

use App\Models\Bar;
use App\Models\Category;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\Table;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class SuperAdminBarModuleController extends Controller
{
    public function storeStaff(Request $request, Bar $bar)
    {
        $this->authorizeBarScope($bar);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email',
            'phone' => 'nullable|string|max:25',
            'role' => 'required|in:bar_admin,waiter,cook',
            'password' => ['required', 'confirmed', Password::defaults()],
            'is_active' => 'nullable|boolean',
        ]);

        $staff = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
            'password' => Hash::make($validated['password']),
            'bar_id' => $bar->id,
            'role' => $validated['role'],
            'is_active' => $validated['is_active'] ?? true,
            'created_by' => auth()->id(),
        ]);

        if ($staff->role === 'bar_admin' && !$bar->owner_id) {
            $bar->update(['owner_id' => $staff->id]);
        }

        return back()->with('success', 'Staff member created successfully.');
    }

    public function updateStaff(Request $request, Bar $bar, User $user)
    {
        $this->authorizeBarScope($bar);

        if ((int) $user->bar_id !== (int) $bar->id) {
            abort(404);
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email,' . $user->id,
            'phone' => 'nullable|string|max:25',
            'role' => 'required|in:bar_admin,waiter,cook',
            'password' => ['nullable', 'confirmed', Password::defaults()],
            'is_active' => 'nullable|boolean',
        ]);

        $updates = [
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
            'role' => $validated['role'],
            'is_active' => $validated['is_active'] ?? false,
            'updated_by' => auth()->id(),
        ];

        if (!empty($validated['password'])) {
            $updates['password'] = Hash::make($validated['password']);
        }

        $user->update($updates);

        return back()->with('success', 'Staff member updated successfully.');
    }

    public function destroyStaff(Bar $bar, User $user)
    {
        $this->authorizeBarScope($bar);

        if ((int) $user->bar_id !== (int) $bar->id) {
            abort(404);
        }

        if ($bar->owner_id === $user->id) {
            $bar->update(['owner_id' => null]);
        }

        $user->delete();

        return back()->with('success', 'Staff member deleted successfully.');
    }

    public function storeCategory(Request $request, Bar $bar)
    {
        $this->authorizeBarScope($bar);

        $validated = $request->validate([
            'name' => 'required|string|max:100|unique:categories,name,NULL,id,bar_id,' . $bar->id,
            'description' => 'nullable|string|max:500',
            'status' => 'nullable|in:active,inactive',
            'color' => 'nullable|string|max:10',
            'icon' => 'nullable|string|max:50',
        ]);

        Category::create([
            'bar_id' => $bar->id,
            'name' => trim($validated['name']),
            'description' => $validated['description'] ?? null,
            'status' => $validated['status'] ?? 'active',
            'color' => $validated['color'] ?? null,
            'icon' => $validated['icon'] ?? null,
            'created_by' => auth()->id(),
        ]);

        return back()->with('success', 'Category created successfully.');
    }

    public function updateCategory(Request $request, Bar $bar, Category $category)
    {
        $this->authorizeBarScope($bar);

        if ((int) $category->bar_id !== (int) $bar->id) {
            abort(404);
        }

        $validated = $request->validate([
            'name' => 'required|string|max:100|unique:categories,name,' . $category->id . ',id,bar_id,' . $bar->id,
            'description' => 'nullable|string|max:500',
            'status' => 'required|in:active,inactive',
            'color' => 'nullable|string|max:10',
            'icon' => 'nullable|string|max:50',
        ]);

        $category->update([
            'name' => trim($validated['name']),
            'description' => $validated['description'] ?? null,
            'status' => $validated['status'],
            'color' => $validated['color'] ?? null,
            'icon' => $validated['icon'] ?? null,
            'updated_by' => auth()->id(),
        ]);

        return back()->with('success', 'Category updated successfully.');
    }

    public function destroyCategory(Bar $bar, Category $category)
    {
        $this->authorizeBarScope($bar);

        if ((int) $category->bar_id !== (int) $bar->id) {
            abort(404);
        }

        $category->delete();

        return back()->with('success', 'Category deleted successfully.');
    }

    public function storeMenuItem(Request $request, Bar $bar)
    {
        $this->authorizeBarScope($bar);

        $validated = $request->validate([
            'category_id' => 'required|exists:categories,id',
            'item_type' => 'nullable|in:food,liquor',
            'name' => 'required|string|max:200',
            'description' => 'nullable|string|max:1000',
            'price' => 'required|numeric|min:0',
            'cost' => 'nullable|numeric|min:0',
            'is_veg' => 'nullable|boolean',
            'preparation_time' => 'nullable|integer|min:1',
            'status' => 'required|in:available,unavailable',
        ]);

        $category = Category::where('id', $validated['category_id'])
            ->where('bar_id', $bar->id)
            ->firstOrFail();

        MenuItem::create([
            'bar_id' => $bar->id,
            'category_id' => $category->id,
            'item_type' => $validated['item_type'] ?? 'food',
            'name' => trim($validated['name']),
            'description' => $validated['description'] ?? null,
            'price' => $validated['price'],
            'cost' => $validated['cost'] ?? null,
            'is_veg' => $validated['is_veg'] ?? false,
            'preparation_time' => $validated['preparation_time'] ?? null,
            'status' => $validated['status'],
            'created_by' => auth()->id(),
        ]);

        return back()->with('success', 'Menu item created successfully.');
    }

    public function updateMenuItem(Request $request, Bar $bar, MenuItem $menuItem)
    {
        $this->authorizeBarScope($bar);

        if ((int) $menuItem->bar_id !== (int) $bar->id) {
            abort(404);
        }

        $validated = $request->validate([
            'category_id' => 'required|exists:categories,id',
            'item_type' => 'nullable|in:food,liquor',
            'name' => 'required|string|max:200',
            'description' => 'nullable|string|max:1000',
            'price' => 'required|numeric|min:0',
            'cost' => 'nullable|numeric|min:0',
            'is_veg' => 'nullable|boolean',
            'preparation_time' => 'nullable|integer|min:1',
            'status' => 'required|in:available,unavailable',
        ]);

        $category = Category::where('id', $validated['category_id'])
            ->where('bar_id', $bar->id)
            ->firstOrFail();

        $menuItem->update([
            'category_id' => $category->id,
            'item_type' => $validated['item_type'] ?? $menuItem->item_type,
            'name' => trim($validated['name']),
            'description' => $validated['description'] ?? null,
            'price' => $validated['price'],
            'cost' => $validated['cost'] ?? null,
            'is_veg' => $validated['is_veg'] ?? false,
            'preparation_time' => $validated['preparation_time'] ?? null,
            'status' => $validated['status'],
            'updated_by' => auth()->id(),
        ]);

        return back()->with('success', 'Menu item updated successfully.');
    }

    public function destroyMenuItem(Bar $bar, MenuItem $menuItem)
    {
        $this->authorizeBarScope($bar);

        if ((int) $menuItem->bar_id !== (int) $bar->id) {
            abort(404);
        }

        $menuItem->delete();

        return back()->with('success', 'Menu item deleted successfully.');
    }

    public function storeOrder(Request $request, Bar $bar)
    {
        $this->authorizeBarScope($bar);

        $validated = $request->validate([
            'table_id' => 'required|exists:tables,id',
            'waiter_id' => 'required|exists:users,id',
            'status' => 'required|in:pending,preparing,prepared,served,completed,cancelled',
            'total_amount' => 'nullable|numeric|min:0',
            'discount' => 'nullable|numeric|min:0',
            'tax' => 'nullable|numeric|min:0',
            'special_instructions' => 'nullable|string|max:1000',
        ]);

        $table = Table::where('id', $validated['table_id'])
            ->where('bar_id', $bar->id)
            ->firstOrFail();

        $waiter = User::where('id', $validated['waiter_id'])
            ->where('bar_id', $bar->id)
            ->whereIn('role', ['waiter', 'bar_admin'])
            ->firstOrFail();

        $order = Order::create([
            'bar_id' => $bar->id,
            'table_id' => $table->id,
            'waiter_id' => $waiter->id,
            'status' => $validated['status'],
            'total_amount' => $validated['total_amount'] ?? 0,
            'discount' => $validated['discount'] ?? 0,
            'tax' => $validated['tax'] ?? 0,
            'special_instructions' => $validated['special_instructions'] ?? null,
            'created_by' => auth()->id(),
        ]);

        if (in_array($order->status, ['pending', 'preparing', 'prepared', 'served'], true)) {
            $table->update(['status' => 'occupied', 'updated_by' => auth()->id()]);
        }

        return back()->with('success', 'Order created successfully.');
    }

    public function updateOrder(Request $request, Bar $bar, Order $order)
    {
        $this->authorizeBarScope($bar);

        if ((int) $order->bar_id !== (int) $bar->id) {
            abort(404);
        }

        $validated = $request->validate([
            'table_id' => 'required|exists:tables,id',
            'waiter_id' => 'required|exists:users,id',
            'status' => 'required|in:pending,preparing,prepared,served,completed,cancelled',
            'total_amount' => 'nullable|numeric|min:0',
            'discount' => 'nullable|numeric|min:0',
            'tax' => 'nullable|numeric|min:0',
            'special_instructions' => 'nullable|string|max:1000',
        ]);

        $table = Table::where('id', $validated['table_id'])
            ->where('bar_id', $bar->id)
            ->firstOrFail();

        $waiter = User::where('id', $validated['waiter_id'])
            ->where('bar_id', $bar->id)
            ->whereIn('role', ['waiter', 'bar_admin'])
            ->firstOrFail();

        $order->update([
            'table_id' => $table->id,
            'waiter_id' => $waiter->id,
            'status' => $validated['status'],
            'total_amount' => $validated['total_amount'] ?? $order->total_amount,
            'discount' => $validated['discount'] ?? $order->discount,
            'tax' => $validated['tax'] ?? $order->tax,
            'special_instructions' => $validated['special_instructions'] ?? null,
            'updated_by' => auth()->id(),
        ]);

        if (in_array($order->status, ['completed', 'cancelled'], true)) {
            $table->update(['status' => 'available', 'updated_by' => auth()->id()]);
        }

        return back()->with('success', 'Order updated successfully.');
    }

    public function destroyOrder(Bar $bar, Order $order)
    {
        $this->authorizeBarScope($bar);

        if ((int) $order->bar_id !== (int) $bar->id) {
            abort(404);
        }

        $order->table?->update(['status' => 'available', 'updated_by' => auth()->id()]);
        $order->delete();

        return back()->with('success', 'Order deleted successfully.');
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
