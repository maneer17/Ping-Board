<?php

namespace App\Http\Resources;

use App\Models\Monitor;
use Carbon\CarbonInterface;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Monitor
 */
class MonitorResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'url' => $this->url,
            'interval_minutes' => $this->interval_minutes,
            'expected_status' => $this->expected_status,
            'is_public' => $this->is_public,
            'state' => $this->state->value,
            'consecutive_failures' => $this->consecutive_failures,
            'last_checked_at' => $this->formatTimestamp($this->last_checked_at),
            'next_check_at' => $this->formatTimestamp($this->next_check_at),
            'created_at' => $this->formatTimestamp($this->created_at),
            'updated_at' => $this->formatTimestamp($this->updated_at),
        ];
    }

    private function formatTimestamp(?CarbonInterface $timestamp): ?string
    {
        return $timestamp?->copy()->utc()->format('Y-m-d\TH:i:s\Z');
    }
}
