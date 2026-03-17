<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('notifications', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('bar_id');
            $table->unsignedBigInteger('user_id');
            $table->string('type'); // e.g., 'order_placed', 'order_ready', 'subscription_expiring'
            $table->text('title');
            $table->longText('message');
            $table->text('action_url')->nullable();
            $table->unsignedBigInteger('related_id')->nullable(); // e.g., order_id, bill_id
            $table->timestamp('read_at')->nullable();
            $table->boolean('is_sent')->default(false);
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();
            $table->foreign('bar_id')->references('id')->on('bars')->onDelete('cascade');
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
            $table->index(['user_id', 'read_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('notifications');
    }
};
