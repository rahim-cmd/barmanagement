<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $duplicates = DB::table('menu_items')
            ->select('bar_id', 'category_id', 'name', DB::raw('COUNT(*) as cnt'))
            ->whereNull('deleted_at')
            ->groupBy('bar_id', 'category_id', 'name')
            ->having('cnt', '>', 1)
            ->get();

        foreach ($duplicates as $duplicate) {
            $items = DB::table('menu_items')
                ->where('bar_id', $duplicate->bar_id)
                ->where('category_id', $duplicate->category_id)
                ->where('name', $duplicate->name)
                ->whereNull('deleted_at')
                ->orderBy('id')
                ->get();

            foreach ($items->slice(1) as $item) {
                DB::table('menu_items')
                    ->where('id', $item->id)
                    ->update([
                        'name' => $item->name . ' (' . $item->id . ')',
                        'updated_at' => now(),
                    ]);
            }
        }

        Schema::table('menu_items', function ($table) {
            $table->unique(['bar_id', 'category_id', 'name'], 'menu_items_bar_category_name_unique');
        });
    }

    public function down(): void
    {
        Schema::table('menu_items', function ($table) {
            $table->dropUnique('menu_items_bar_category_name_unique');
        });
    }
};
