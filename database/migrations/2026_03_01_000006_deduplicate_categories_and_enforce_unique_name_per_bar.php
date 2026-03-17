<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $activeCategories = DB::table('categories')
            ->whereNull('deleted_at')
            ->orderBy('bar_id')
            ->orderBy('id')
            ->get();

        $grouped = $activeCategories->groupBy(function ($category) {
            return $category->bar_id . '|' . mb_strtolower(trim($category->name));
        });

        foreach ($grouped as $categories) {
            $primary = $categories->first();

            foreach ($categories->slice(1) as $duplicate) {
                $duplicateItems = DB::table('menu_items')
                    ->where('category_id', $duplicate->id)
                    ->whereNull('deleted_at')
                    ->orderBy('id')
                    ->get();

                foreach ($duplicateItems as $duplicateItem) {
                    $existingItem = DB::table('menu_items')
                        ->where('bar_id', $duplicateItem->bar_id)
                        ->where('category_id', $primary->id)
                        ->where('name', $duplicateItem->name)
                        ->whereNull('deleted_at')
                        ->first();

                    if ($existingItem) {
                        $duplicateInventory = DB::table('liquor_inventories')
                            ->where('menu_item_id', $duplicateItem->id)
                            ->first();

                        if ($duplicateInventory) {
                            $existingInventory = DB::table('liquor_inventories')
                                ->where('menu_item_id', $existingItem->id)
                                ->first();

                            if ($existingInventory) {
                                DB::table('liquor_inventories')
                                    ->where('id', $existingInventory->id)
                                    ->update([
                                        'opening_stock' => (float) $existingInventory->opening_stock + (float) $duplicateInventory->opening_stock,
                                        'current_stock' => (float) $existingInventory->current_stock + (float) $duplicateInventory->current_stock,
                                        'updated_at' => now(),
                                    ]);

                                DB::table('liquor_inventories')
                                    ->where('id', $duplicateInventory->id)
                                    ->delete();
                            } else {
                                DB::table('liquor_inventories')
                                    ->where('id', $duplicateInventory->id)
                                    ->update([
                                        'menu_item_id' => $existingItem->id,
                                        'updated_at' => now(),
                                    ]);
                            }
                        }

                        DB::table('menu_items')
                            ->where('id', $duplicateItem->id)
                            ->update([
                                'status' => 'unavailable',
                                'deleted_at' => now(),
                                'updated_at' => now(),
                            ]);
                    } else {
                        DB::table('menu_items')
                            ->where('id', $duplicateItem->id)
                            ->update([
                                'category_id' => $primary->id,
                                'updated_at' => now(),
                            ]);
                    }
                }

                DB::table('categories')
                    ->where('id', $duplicate->id)
                    ->update([
                        'name' => $duplicate->name . ' (archived-' . $duplicate->id . ')',
                        'status' => 'inactive',
                        'deleted_at' => now(),
                        'updated_at' => now(),
                    ]);
            }
        }

        $allCategories = DB::table('categories')
            ->orderBy('bar_id')
            ->orderBy('id')
            ->get();

        $nameGrouped = $allCategories->groupBy(function ($category) {
            return $category->bar_id . '|' . mb_strtolower(trim($category->name));
        });

        foreach ($nameGrouped as $group) {
            $primary = $group->first();

            foreach ($group->slice(1) as $duplicate) {
                DB::table('categories')
                    ->where('id', $duplicate->id)
                    ->update([
                        'name' => $duplicate->name . ' (dup-' . $duplicate->id . ')',
                        'updated_at' => now(),
                    ]);
            }
        }

        Schema::table('categories', function ($table) {
            $table->index('bar_id', 'categories_bar_id_index_tmp');
            $table->unique(['bar_id', 'name'], 'categories_bar_name_unique');
            $table->dropUnique(['bar_id', 'name', 'deleted_at']);
        });
    }

    public function down(): void
    {
        Schema::table('categories', function ($table) {
            $table->unique(['bar_id', 'name', 'deleted_at']);
            $table->dropUnique('categories_bar_name_unique');
            $table->dropIndex('categories_bar_id_index_tmp');
        });
    }
};
