<?php

namespace App\Http\Resources;

use App\Http\Resources\Concerns\FormatsTimestamps;
use App\Models\Incident;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Incident
 */
class IncidentResource extends JsonResource
{
    use FormatsTimestamps;

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'started_at' => $this->formatTimestamp($this->started_at),
            'resolved_at' => $this->formatTimestamp($this->resolved_at),
            'duration_seconds' => $this->resolved_at === null
                ? null
                : (int) $this->started_at->diffInSeconds($this->resolved_at),
        ];
    }
}
