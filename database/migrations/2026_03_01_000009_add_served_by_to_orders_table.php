<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->unsignedBigInteger('served_by')->nullable()->after('waiter_id');
            $table->foreign('served_by')->references('id')->on('users')->onDelete('set null');
            $table->index(['served_by', 'served_at']);
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropForeign(['served_by']);
            $table->dropIndex(['served_by', 'served_at']);
            $table->dropColumn('served_by');
        });
    }
};
