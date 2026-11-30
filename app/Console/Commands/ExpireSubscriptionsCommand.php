<?php

namespace App\Console\Commands;

use App\Services\ChildSubscriptionService;
use Illuminate\Console\Command;

class ExpireSubscriptionsCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'subscriptions:expire';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Check and mark past-due subscriptions as expired, and zero-balance packages as exhausted.';

    /**
     * Execute the console command.
     */
    public function handle(ChildSubscriptionService $subscriptionService): int
    {
        $this->info('Starting automated subscription expiration and balance audit...');

        $result = $subscriptionService->expireDueSubscriptions();

        $this->info("Successfully expired {$result['expired']} subscription(s).");
        $this->info("Successfully marked {$result['exhausted']} package(s) as exhausted.");

        return Command::SUCCESS;
    }
}
