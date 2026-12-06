<?php

namespace App\Models;

use Database\Factories\CheckFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['status_code', 'response_time_ms', 'error', 'checked_at'])]
class Check extends Model
{
    /** @use HasFactory<CheckFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status_code' => 'integer',
            'response_time_ms' => 'integer',
            'checked_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Monitor, $this>
     */
    public function monitor(): BelongsTo
    {
        return $this->belongsTo(Monitor::class);
    }

    /**
     * A failure is anything the user would reasonably want flagged as "site down":
     * no response at all (status_code null — covers timeouts and connection errors)
     * or a 4xx/5xx HTTP status.
     *
     * SSRF-rejected checks (status_code null, error set to the rejection reason)
     * intentionally count as failures too. A monitor whose URL we can no longer
     * safely request is operationally down; the Check.error column carries the
     * reason, which the future alert layer will surface so users can tell "site
     * down" from "URL now resolves to a reserved address". Do not exclude them.
     */
    public function isFailure(): bool
    {
        return $this->status_code === null || $this->status_code >= 400;
    }
}
