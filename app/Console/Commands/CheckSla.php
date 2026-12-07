<?php

namespace App\Console\Commands;

use App\Support\SlaTracker;
use Illuminate\Console\Command;

/**
 * The scheduler's entry point: refresh SLA states, escalate breaches.
 *
 * Registered in routes/console.php to run every five minutes, and safe to run
 * by hand. Each ticket is escalated at most once, so repeated runs are cheap.
 */
class CheckSla extends Command
{
    protected $signature = 'helpdesk:check-sla';

    protected $description = 'Refresh ticket SLA states and escalate tickets that breached their deadline';

    public function handle(): int
    {
        $stats = SlaTracker::sweep();

        $this->info(__('SLA check finished: :checked tickets checked, :at_risk at risk, :breached breached.', [
            'checked' => $stats['checked'],
            'at_risk' => $stats['at_risk'],
            'breached' => $stats['breached'],
        ]));

        return self::SUCCESS;
    }
}
