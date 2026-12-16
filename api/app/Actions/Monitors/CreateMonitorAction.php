<?php

namespace App\Actions\Monitors;

use App\Models\Monitor;
use App\Models\User;

class CreateMonitorAction
{
    /**
     * @param  array{name: string, url: string, interval_minutes: int, expected_status?: int, is_public?: bool}  $data
     */
    public function execute(User $user, array $data): Monitor
    {
        return $user->monitors()->create($data)->refresh();
    }
}
