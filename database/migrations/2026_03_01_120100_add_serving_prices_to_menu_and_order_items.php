<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('menu_items', function (Blueprint $table) {
            $table->decimal('half_price', 10, 2)->nullable()->after('price');
            $table->decimal('peg_price', 10, 2)->nullable()->after('half_price');
            $table->decimal('bottle_price', 10, 2)->nullable()->after('peg_price');
        });

        Schema::table('order_items', function (Blueprint $table) {
            $table->string('serving_type', 20)->nullable()->after('quantity');
        });
    }

    public function down(): void
    {
        Schema::table('order_items', function (Blueprint $table) {
            $table->dropColumn('serving_type');
        });

        Schema::table('menu_items', function (Blueprint $table) {
            $table->dropColumn(['half_price', 'peg_price', 'bottle_price']);
        });
    }
};
