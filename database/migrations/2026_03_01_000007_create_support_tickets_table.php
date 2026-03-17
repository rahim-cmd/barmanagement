<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('support_tickets', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('bar_id');
            $table->unsignedBigInteger('created_by');
            $table->string('subject');
            $table->longText('description');
            $table->enum('priority', ['low', 'medium', 'high'])->default('medium');
            $table->enum('status', ['open', 'in_progress', 'resolved', 'closed'])->default('open');
            $table->enum('closed_by', ['bar_admin', 'super_admin', 'auto'])->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->timestamp('last_bar_admin_response_at')->nullable();
            $table->timestamp('last_super_admin_response_at')->nullable();
            $table->timestamps();

            $table->foreign('bar_id')->references('id')->on('bars')->onDelete('cascade');
            $table->foreign('created_by')->references('id')->on('users')->onDelete('cascade');
            $table->index(['bar_id', 'status']);
            $table->index(['status', 'priority']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('support_tickets');
    }
};
