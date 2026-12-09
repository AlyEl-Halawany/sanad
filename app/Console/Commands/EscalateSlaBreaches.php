<?php

namespace App\Console\Commands;

use App\Services\Sla\SlaMonitor;
use Illuminate\Console\Command;

class EscalateSlaBreaches extends Command
{
    protected $signature = 'sla:escalate';

    protected $description = 'Record and broadcast SLA breaches for the support desk';

    public function handle(SlaMonitor $monitor): int
    {
        $created = $monitor->escalate();

        $this->info(sprintf('Escalated %d breach(es).', $created->count()));

        return self::SUCCESS;
    }
}
