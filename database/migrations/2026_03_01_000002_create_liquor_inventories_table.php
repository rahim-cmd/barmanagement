<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('liquor_inventories', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('bar_id');
            $table->unsignedBigInteger('menu_item_id');
            $table->decimal('opening_stock', 10, 2)->default(0);
            $table->decimal('current_stock', 10, 2)->default(0);
            $table->decimal('reorder_level', 10, 2)->default(0);
            $table->string('unit')->default('unit');
            $table->timestamp('last_restocked_at')->nullable();
            $table->timestamps();

            $table->foreign('bar_id')->references('id')->on('bars')->onDelete('cascade');
            $table->foreign('menu_item_id')->references('id')->on('menu_items')->onDelete('cascade');
            $table->unique(['bar_id', 'menu_item_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('liquor_inventories');
    }
};
