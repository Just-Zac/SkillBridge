<?php

namespace App\Console\Commands;

use App\Services\SavedSearchService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('saved-searches:send-alerts')]
#[Description('Check active saved searches for newly published open projects and send alerts')]
/**
 * FEATURE: F5 | Saved searches and opportunity alerts | OWNER: Adiyat Shaik
 */
class SendSavedSearchAlerts extends Command
{
    public function handle(SavedSearchService $savedSearchService): int
    {
        $sent = $savedSearchService->sendAlerts();

        $this->info("Saved search alerts processed. Notifications sent: {$sent}");

        return self::SUCCESS;
    }
}
