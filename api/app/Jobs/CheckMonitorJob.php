<?php

namespace App\Jobs;

use App\Actions\Monitors\PerformCheckAction;
use App\Models\Monitor;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class CheckMonitorJob implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $timeout = 10;

    public int $tries = 1;

    public int $uniqueFor = 30;

    public function __construct(public Monitor $monitor) {}

    public function handle(PerformCheckAction $action): void
    {
        $action->execute($this->monitor);
    }

    public function uniqueId(): string
    {
        return (string) $this->monitor->id;
    }
}
