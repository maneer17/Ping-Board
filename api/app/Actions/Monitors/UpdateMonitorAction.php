<?php

namespace App\Actions\Monitors;

use App\Models\Monitor;

class UpdateMonitorAction
{
    /**
     * @param  array{name?: string, url?: string, interval_minutes?: int, expected_status?: int, is_public?: bool}  $data
     */
    public function execute(Monitor $monitor, array $data): Monitor
    {
        $monitor->update($data);

        return $monitor;
    }
}
