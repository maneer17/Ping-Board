<?php

namespace App\Http\Resources\Concerns;

use Carbon\CarbonInterface;

trait FormatsTimestamps
{
    private function formatTimestamp(?CarbonInterface $timestamp): ?string
    {
        return $timestamp?->copy()->utc()->format('Y-m-d\TH:i:s\Z');
    }
}
