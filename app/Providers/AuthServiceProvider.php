<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Contracts\Auth\Access\Gate as GateContract;
use App\Models\Order;
use App\Models\Bill;
use App\Models\MenuItem;
use App\Models\Category;
use App\Models\Bar;
use App\Policies\OrderPolicy;
use App\Policies\BillPolicy;
use App\Policies\MenuItemPolicy;
use App\Policies\CategoryPolicy;
use App\Policies\BarPolicy;

class AuthServiceProvider extends ServiceProvider
{
    /**
     * The policy mappings for the application.
     *
     * @var array
     */
    protected $policies = [
        Order::class => OrderPolicy::class,
        Bill::class => BillPolicy::class,
        MenuItem::class => MenuItemPolicy::class,
        Category::class => CategoryPolicy::class,
        Bar::class => BarPolicy::class,
    ];

    /**
     * Register any authentication / authorization services.
     */
    public function boot(): void
    {
        $this->registerPolicies();
    }
}
