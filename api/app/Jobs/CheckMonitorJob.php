<?php

namespace App\Jobs;

use App\Actions\Monitors\PerformCheckAction;
use App\Models\Monitor;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class CheckMonitorJob implements ShouldQueue
{
    use Queueable;

    public int $timeout = 10;

    public int $tries = 1;

    public function __construct(public Monitor $monitor) {}

    public function handle(PerformCheckAction $action): void
    {
        $action->execute($this->monitor);
    }
}
