<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Bar;
use App\Models\Category;
use App\Models\MenuItem;
use App\Models\Table;
use App\Models\Subscription;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // ensure spatie roles exist
        \Spatie\Permission\Models\Role::firstOrCreate(['name' => 'super_admin']);
        \Spatie\Permission\Models\Role::firstOrCreate(['name' => 'bar_admin']);
        \Spatie\Permission\Models\Role::firstOrCreate(['name' => 'waiter']);

        // Create or retrieve Super Admin
        $superAdmin = User::firstOrCreate(
            ['email' => 'admin@barmanagement.com'],
            [
                'name' => 'Platform Admin',
                'password' => bcrypt('password'),
                'role' => 'super_admin',
                'is_active' => true,
            ]
        );

        // Create 3 sample bars
        for ($i = 1; $i <= 3; $i++) {
            $bar = Bar::firstOrCreate([
                'email' => "bar{$i}@example.com",
            ], [
                'name' => "Demo Bar $i",
                'slug' => "demo-bar-$i",
                'phone' => '9876543210',
                'address' => "$i, Main Street",
                'city' => 'Bangalore',
                'state' => 'Karnataka',
                'country' => 'India',
                'postal_code' => '560001',
                'description' => "Demo bar for testing purposes $i",
                'status' => 'active',
                'subscription_status' => $i === 1 ? 'trial' : 'active',
                'trial_ends_at' => $i === 1 ? now()->addDays(7) : null,
                'subscription_expires_at' => $i === 1 ? null : now()->addMonth(),
                'created_by' => $superAdmin->id,
            ]);

            // Create or retrieve bar admin
            $barAdmin = User::firstOrCreate(
                ['email' => "admin{$i}@example.com"],
                [
                    'name' => "Bar Admin $i",
                    'password' => bcrypt('password'),
                    'bar_id' => $bar->id,
                    'role' => 'bar_admin',
                    'phone' => '9876543210',
                    'is_active' => true,
                    'created_by' => $superAdmin->id,
                ]
            );

            // Create subscription
            Subscription::create([
                'bar_id' => $bar->id,
                'amount' => 2000,
                'status' => $i === 1 ? 'active' : 'active',
                'started_at' => now()->subDays(3),
                'expires_at' => $i === 1 ? now()->addDays(10) : now()->addMonth(),
                'created_by' => $superAdmin->id,
            ]);

            // Create 3 waiters per bar
            for ($j = 1; $j <= 3; $j++) {
                User::firstOrCreate(
                    ['email' => "waiter{$i}{$j}@example.com"],
                    [
                        'name' => "Waiter {$i}-{$j}",
                        'password' => bcrypt('password'),
                        'bar_id' => $bar->id,
                        'role' => 'waiter',
                        'phone' => '98765432' . str_pad($j, 2, '0', STR_PAD_LEFT),
                        'is_active' => true,
                        'created_by' => $barAdmin->id,
                    ]
                );
            }

            // Create menu categories
            $categories = [
                ['name' => 'Appetizers', 'description' => 'Starters & appetizers'],
                ['name' => 'Mains', 'description' => 'Main course dishes'],
                ['name' => 'Drinks', 'description' => 'Drinks & beverages'],
                ['name' => 'Desserts', 'description' => 'Desserts & sweets'],
            ];

            foreach ($categories as $catData) {
                $category = Category::create([
                    'bar_id' => $bar->id,
                    'name' => $catData['name'],
                    'description' => $catData['description'],
                    'status' => 'active',
                    'created_by' => $barAdmin->id,
                ]);

                // Create menu items for each category
                $menuItems = [
                    'Appetizers' => [
                        ['name' => 'Paneer Tikka', 'price' => 250, 'is_veg' => true, 'preparation_time' => 20],
                        ['name' => 'Chicken Wings', 'price' => 300, 'is_veg' => false, 'preparation_time' => 15],
                    ],
                    'Mains' => [
                        ['name' => 'Butter Chicken', 'price' => 450, 'is_veg' => false, 'preparation_time' => 30],
                        ['name' => 'Dal Makhani', 'price' => 350, 'is_veg' => true, 'preparation_time' => 25],
                    ],
                    'Drinks' => [
                        ['name' => 'Chilled Beer', 'price' => 200, 'is_veg' => true, 'preparation_time' => 2],
                        ['name' => 'Soft Drink', 'price' => 100, 'is_veg' => true, 'preparation_time' => 1],
                    ],
                    'Desserts' => [
                        ['name' => 'Ice Cream', 'price' => 150, 'is_veg' => true, 'preparation_time' => 5],
                        ['name' => 'Gulab Jamun', 'price' => 120, 'is_veg' => true, 'preparation_time' => 8],
                    ],
                ];

                foreach ($menuItems[$category->name] ?? [] as $itemData) {
                    MenuItem::create([
                        'bar_id' => $bar->id,
                        'category_id' => $category->id,
                        'name' => $itemData['name'],
                        'price' => $itemData['price'],
                        'cost' => $itemData['price'] * 0.4,
                        'is_veg' => $itemData['is_veg'],
                        'preparation_time' => $itemData['preparation_time'],
                        'status' => 'available',
                        'created_by' => $barAdmin->id,
                    ]);
                }
            }

            // Create tables
            for ($t = 1; $t <= 8; $t++) {
                Table::create([
                    'bar_id' => $bar->id,
                    'table_number' => "T" . str_pad($t, 2, '0', STR_PAD_LEFT),
                    'capacity' => rand(2, 6),
                    'status' => 'available',
                    'created_by' => $barAdmin->id,
                ]);
            }
        }

        $this->command->info('Database seeded successfully!');
    }
}
