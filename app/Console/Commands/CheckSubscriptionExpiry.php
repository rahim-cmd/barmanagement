<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\BarService;
use App\Services\SubscriptionService;

class CheckSubscriptionExpiry extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:check-subscription-expiry';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Check and lock bars with expired subscriptions or trials';

    public function __construct(
        protected BarService $barService,
        protected SubscriptionService $subscriptionService
    ) {
        parent::__construct();
    }

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Checking for expired subscriptions...');

        $this->barService->lockExpiredBars();
        $this->subscriptionService->sendSubscriptionExpiryReminder();

        $this->info('Subscription expiry check completed!');
    }
}

