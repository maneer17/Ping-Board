<?php

namespace App\Console\Commands;

use App\Jobs\CheckMonitorJob;
use App\Models\Monitor;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

class DispatchDueChecks extends Command
{
    protected $signature = 'monitors:dispatch-due';

    protected $description = 'Dispatch a CheckMonitorJob for every monitor due for a check';

    public function handle(): int
    {
        $now = Carbon::now();
        $dispatched = 0;

        Monitor::due($now)->chunkById(500, function ($monitors) use (&$dispatched) {
            foreach ($monitors as $monitor) {
                CheckMonitorJob::dispatch($monitor);
                $dispatched++;
            }
        });

        $this->info("Dispatched {$dispatched} due check(s).");

        return self::SUCCESS;
    }
}
