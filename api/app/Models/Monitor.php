<?php

namespace App\Models;

use App\Enums\MonitorState;
use Carbon\CarbonInterface;
use Database\Factories\MonitorFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

#[Fillable(['name', 'url', 'interval_minutes', 'expected_status', 'is_public'])]
class Monitor extends Model
{
    /** @use HasFactory<MonitorFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'interval_minutes' => 'integer',
            'expected_status' => 'integer',
            'is_public' => 'boolean',
            'state' => MonitorState::class,
            'last_checked_at' => 'datetime',
            'next_check_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return HasMany<Check, $this>
     */
    public function checks(): HasMany
    {
        return $this->hasMany(Check::class);
    }

    /**
     * @return HasMany<Incident, $this>
     */
    public function incidents(): HasMany
    {
        return $this->hasMany(Incident::class);
    }

    /**
     * @return HasMany<AlertChannel, $this>
     */
    public function alertChannels(): HasMany
    {
        return $this->hasMany(AlertChannel::class);
    }

    /**
     * Monitors due for a check as of $asOf: never checked, or whose latest
     * check happened at or before $asOf - interval_minutes.
     *
     * $asOf is passed in explicitly and this scope never calls Carbon::now()
     * or NOW() itself, so a single scheduler tick stays internally consistent
     * (even if it takes several seconds) and the scope is deterministic in
     * tests via Carbon::setTestNow().
     *
     * The interval arithmetic is done in Postgres (interval_minutes || ' minutes')
     * rather than a hardcoded list of allowed intervals, so this keeps working
     * if the set of allowed intervals ever changes — see MonitorDueScopeTest's
     * "arbitrary interval" case.
     *
     * Runs as one query (a single leftJoinSub), so it costs the same number
     * of queries regardless of how many monitors or checks exist.
     *
     * @param  Builder<Monitor>  $query
     * @return Builder<Monitor>
     */
    public function scopeDue(Builder $query, CarbonInterface $asOf): Builder
    {
        $latestChecks = DB::table('checks')
            ->selectRaw('monitor_id, MAX(checked_at) as last_checked_at')
            ->groupBy('monitor_id');

        return $query
            ->leftJoinSub($latestChecks, 'latest_checks', 'latest_checks.monitor_id', '=', 'monitors.id')
            ->where(function (Builder $query) use ($asOf) {
                $query->whereNull('latest_checks.last_checked_at')
                    ->orWhereRaw(
                        "latest_checks.last_checked_at <= ?::timestamp - (monitors.interval_minutes || ' minutes')::interval",
                        [$asOf]
                    );
            })
            ->select('monitors.*');
    }
}
