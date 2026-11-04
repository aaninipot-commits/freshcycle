<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\SpoilageService;
use Illuminate\Console\Command;

class SendReports extends Command
{
    protected $signature = 'freshcycle:send-reports';

    protected $description = 'Check spoilage alerts and create daily / weekly summaries (they are also created automatically when users open the system)';

    public function handle(): int
    {
        foreach (User::vendors()->where('status', 'active')->get() as $u) {
            SpoilageService::sync($u);
            SpoilageService::summaries($u);
        }
        foreach (User::where('role', 'admin')->get() as $admin) {
            SpoilageService::adminSummary($admin);
        }
        $this->info('Alerts and summaries checked.');

        return self::SUCCESS;
    }
}
