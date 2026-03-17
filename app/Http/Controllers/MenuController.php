<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\MenuItem;
use Illuminate\Http\Request;

class MenuController extends Controller
{
    public function index()
    {
        $bar = auth()->user()->bar;

        $rawCategories = $bar->categories()
            ->with(['menuItems' => function ($query) {
                $query->orderBy('name');
            }])
            ->orderBy('name')
            ->get();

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

        return view('admin.menu.index', compact('categories'));
    }

    public function storeCategory(Request $request)
    {
        $bar = auth()->user()->bar;
        $request->merge([
            'name' => trim((string) $request->input('name')),
        ]);

        $validated = $request->validate([
            'name' => 'required|string|max:100|unique:categories,name,NULL,id,bar_id,' . $bar->id,
            'description' => 'nullable|string|max:500',
            'color' => 'nullable|string|max:10',
            'icon' => 'nullable|string|max:50',
        ]);

        Category::create([
            'bar_id' => $bar->id,
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
            'color' => $validated['color'] ?? null,
            'icon' => $validated['icon'] ?? null,
            'created_by' => auth()->id(),
        ]);

        return back()->with('success', 'Category created successfully!');
    }

    public function updateCategory(Request $request, Category $category)
    {
        $this->authorize('update', $category);
        $request->merge([
            'name' => trim((string) $request->input('name')),
        ]);

        $validated = $request->validate([
            'name' => 'required|string|max:100|unique:categories,name,' . $category->id . ',id,bar_id,' . $category->bar_id,
            'description' => 'nullable|string|max:500',
            'color' => 'nullable|string|max:10',
            'icon' => 'nullable|string|max:50',
            'status' => 'required|in:active,inactive',
        ]);

        $category->update([
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
            'color' => $validated['color'] ?? null,
            'icon' => $validated['icon'] ?? null,
            'status' => $validated['status'],
            'updated_by' => auth()->id(),
        ]);

        return back()->with('success', 'Category updated successfully!');
    }

    public function destroyCategory(Category $category)
    {
        $this->authorize('delete', $category);

        $category->delete();
        return back()->with('success', 'Category deleted successfully!');
    }

    public function storeItem(Request $request)
    {
        $bar = auth()->user()->bar;

        $validated = $request->validate([
            'category_id' => 'required|exists:categories,id',
            'item_type' => 'nullable|in:food,liquor',
            'name' => 'required|string|max:200|unique:menu_items,name,NULL,id,bar_id,' . $bar->id . ',category_id,' . $request->category_id,
            'description' => 'nullable|string|max:1000',
            'price' => 'nullable|numeric|min:0',
            'half_price' => 'nullable|numeric|min:0',
            'peg_price' => 'nullable|numeric|min:0',
            'bottle_price' => 'nullable|numeric|min:0',
            'cost' => 'nullable|numeric|min:0',
            'is_veg' => 'nullable|boolean',
            'preparation_time' => 'nullable|integer|min:1',
            'status' => 'required|in:available,unavailable',
            'image' => 'nullable|image|max:2048',
        ]);

        $itemType = $validated['item_type'] ?? 'food';
        $errors = [];

        if ($itemType === 'food' && !isset($validated['price'])) {
            $errors['price'] = 'For food, full price is required.';
        }

        if ($itemType === 'liquor' && !isset($validated['peg_price']) && !isset($validated['bottle_price'])) {
            $errors['peg_price'] = 'For liquor, please provide peg price or bottle price.';
        }

        if (!empty($errors)) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Validation failed.',
                    'errors' => $errors,
                ], 422);
            }

            return back()->withErrors($errors)->withInput();
        }

        $basePrice = (float) ($validated['price'] ?? 0);
        if ($itemType === 'liquor') {
            $basePrice = (float) ($validated['peg_price'] ?? $validated['bottle_price'] ?? $validated['price']);
        }

        $imagePath = null;
        if ($request->hasFile('image')) {
            $imagePath = $request->file('image')->store('menu-items', 'public');
        }

        $menuItem = MenuItem::create([
            'bar_id' => $bar->id,
            'category_id' => $validated['category_id'],
            'item_type' => $itemType,
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
            'price' => $basePrice,
            'half_price' => $itemType === 'food' ? ($validated['half_price'] ?? null) : null,
            'peg_price' => $itemType === 'liquor' ? ($validated['peg_price'] ?? null) : null,
            'bottle_price' => $itemType === 'liquor' ? ($validated['bottle_price'] ?? null) : null,
            'cost' => $validated['cost'] ?? null,
            'is_veg' => $validated['is_veg'] ?? false,
            'preparation_time' => $validated['preparation_time'] ?? null,
            'status' => $validated['status'],
            'image_path' => $imagePath,
            'created_by' => auth()->id(),
        ]);

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Menu item created successfully!',
                'id' => $menuItem->id,
            ]);
        }

        return back()->with('success', 'Menu item created successfully!');
    }

    public function updateItem(Request $request, MenuItem $item)
    {
        $this->authorize('update', $item);

        $validated = $request->validate([
            'category_id' => 'required|exists:categories,id',
            'item_type' => 'nullable|in:food,liquor',
            'name' => 'required|string|max:200|unique:menu_items,name,' . $item->id . ',id,bar_id,' . $item->bar_id . ',category_id,' . $request->category_id,
            'description' => 'nullable|string|max:1000',
            'price' => 'nullable|numeric|min:0',
            'half_price' => 'nullable|numeric|min:0',
            'peg_price' => 'nullable|numeric|min:0',
            'bottle_price' => 'nullable|numeric|min:0',
            'cost' => 'nullable|numeric|min:0',
            'is_veg' => 'nullable|boolean',
            'preparation_time' => 'nullable|integer|min:1',
            'status' => 'required|in:available,unavailable',
            'image' => 'nullable|image|max:2048',
        ]);

        $itemType = $validated['item_type'] ?? $item->item_type;
        $errors = [];

        if ($itemType === 'food' && !isset($validated['price'])) {
            $errors['price'] = 'For food, full price is required.';
        }

        if ($itemType === 'liquor' && !isset($validated['peg_price']) && !isset($validated['bottle_price'])) {
            $errors['peg_price'] = 'For liquor, please provide peg price or bottle price.';
        }

        if (!empty($errors)) {
            return back()->withErrors($errors)->withInput();
        }

        $basePrice = (float) ($validated['price'] ?? $item->price ?? 0);
        if ($itemType === 'liquor') {
            $basePrice = (float) ($validated['peg_price'] ?? $validated['bottle_price'] ?? $validated['price'] ?? $item->price);
        }

        if ($request->hasFile('image')) {
            if ($item->image_path) {
                \Storage::disk('public')->delete($item->image_path);
            }
            $validated['image_path'] = $request->file('image')->store('menu-items', 'public');
        }

        $item->update([
            'category_id' => $validated['category_id'],
            'item_type' => $itemType,
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
            'price' => $basePrice,
            'half_price' => $itemType === 'food' ? ($validated['half_price'] ?? null) : null,
            'peg_price' => $itemType === 'liquor' ? ($validated['peg_price'] ?? null) : null,
            'bottle_price' => $itemType === 'liquor' ? ($validated['bottle_price'] ?? null) : null,
            'cost' => $validated['cost'] ?? null,
            'is_veg' => $validated['is_veg'] ?? false,
            'preparation_time' => $validated['preparation_time'] ?? null,
            'status' => $validated['status'],
            'image_path' => $validated['image_path'] ?? $item->image_path,
            'updated_by' => auth()->id(),
        ]);

        return back()->with('success', 'Menu item updated successfully!');
    }

    public function destroyItem(MenuItem $item)
    {
        $this->authorize('delete', $item);

        if ($item->image_path) {
            \Storage::disk('public')->delete($item->image_path);
        }

        $item->delete();
        return back()->with('success', 'Menu item deleted successfully!');
    }
}
