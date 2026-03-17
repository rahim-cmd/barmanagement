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
        Schema::table('users', function (Blueprint $table) {
            $table->unsignedBigInteger('bar_id')->nullable()->after('id');
            $table->enum('role', ['super_admin', 'bar_admin', 'waiter'])->default('waiter')->after('email');
            $table->string('phone')->nullable();
            $table->text('address')->nullable();
            $table->string('avatar')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamp('last_login_at')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->foreign('bar_id')->references('id')->on('bars')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['bar_id']);
            $table->dropColumn([
                'bar_id',
                'role',
                'phone',
                'address',
                'avatar',
                'is_active',
                'last_login_at',
                'created_by',
                'updated_by'
            ]);
        });
    }
};
