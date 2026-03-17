<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement("ALTER TABLE users MODIFY COLUMN role ENUM('super_admin', 'bar_admin', 'waiter', 'cook') NOT NULL DEFAULT 'waiter'");
    }

    public function down(): void
    {
        DB::statement("UPDATE users SET role = 'waiter' WHERE role = 'cook'");
        DB::statement("ALTER TABLE users MODIFY COLUMN role ENUM('super_admin', 'bar_admin', 'waiter') NOT NULL DEFAULT 'waiter'");
    }
};
