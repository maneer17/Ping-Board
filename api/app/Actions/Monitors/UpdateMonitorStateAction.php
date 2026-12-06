<?php

namespace App\Actions\Monitors;

use App\Enums\MonitorState;
use App\Models\Check;
use App\Models\Monitor;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class UpdateMonitorStateAction
{
    /**
     * Apply the transition rules from docs/spec.md (2 consecutive failures → down,
     * 1 success → up, `unknown` transitions on 1 failure), and create or resolve
     * an Incident alongside the state change.
     *
     * lockForUpdate() wraps the entire read-decide-write sequence so two concurrent
     * checks on the same monitor can't both create an Incident: the second worker
     * blocks until the first commits, then sees the already-updated state and does
     * nothing. The reload inside the transaction is what makes this safe — using
     * the passed-in $monitor's cached state would reintroduce the race.
     */
    public function execute(Monitor $monitor, Check $justCreated): void
    {
        DB::transaction(function () use ($monitor, $justCreated): void {
            /** @var Monitor $locked */
            $locked = Monitor::query()->whereKey($monitor->id)->lockForUpdate()->firstOrFail();

            $justFailed = $justCreated->isFailure();

            $nextState = match ($locked->state) {
                MonitorState::Unknown => $justFailed ? MonitorState::Down : MonitorState::Up,
                MonitorState::Up => $justFailed && $this->previousCheckFailed($locked, $justCreated)
                    ? MonitorState::Down
                    : MonitorState::Up,
                MonitorState::Down => $justFailed ? MonitorState::Down : MonitorState::Up,
            };

            if ($nextState === $locked->state) {
                return;
            }

            $previousState = $locked->state;
            $locked->state = $nextState;
            $locked->save();

            if ($nextState === MonitorState::Down) {
                $locked->incidents()->create([
                    'started_at' => $justCreated->checked_at,
                    'resolved_at' => null,
                ]);

                return;
            }

            if ($previousState !== MonitorState::Down) {
                return;
            }

            $openIncident = $locked->incidents()
                ->whereNull('resolved_at')
                ->latest('started_at')
                ->latest('id')
                ->first();

            if ($openIncident === null) {
                Log::warning('Monitor recovered without an open incident to resolve', [
                    'monitor_id' => $locked->id,
                ]);

                return;
            }

            $openIncident->resolved_at = $justCreated->checked_at;
            $openIncident->save();
        });
    }

    /**
     * Look at the single immediately-preceding check for this monitor (not a sliding
     * window — exactly the one check before $justCreated), and return true if it
     * failed. If there is none, this is effectively the first check, and we don't
     * have 2 consecutive failures to act on.
     */
    private function previousCheckFailed(Monitor $monitor, Check $justCreated): bool
    {
        $previous = $monitor->checks()
            ->whereKeyNot($justCreated->id)
            ->latest('checked_at')
            ->latest('id')
            ->first();

        return $previous !== null && $previous->isFailure();
    }
}
