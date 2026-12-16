<?php

namespace App\Actions\Monitors;

use App\Enums\MonitorState;
use App\Jobs\SendAlertJob;
use App\Models\AlertChannel;
use App\Models\Check;
use App\Models\Monitor;
use Illuminate\Support\Carbon;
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
            } elseif ($previousState === MonitorState::Down) {
                $this->resolveOpenIncident($locked, $justCreated);
            }

            $this->dispatchAlerts($locked, $previousState, $nextState);
        });
    }

    /**
     * Resolve the open incident for a monitor that just recovered (down → up). Only
     * called when the previous state was down, so finding none here is unexpected.
     */
    private function resolveOpenIncident(Monitor $locked, Check $justCreated): void
    {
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
    }

    /**
     * Fire a SendAlertJob per active alert channel for a genuine state transition.
     * unknown → up is excluded: a brand-new monitor's first success is expected
     * behavior, not news. ->afterCommit() so a job never fires for a transition
     * that gets rolled back by something later in this same request.
     */
    private function dispatchAlerts(Monitor $locked, MonitorState $previousState, MonitorState $nextState): void
    {
        if ($previousState === MonitorState::Unknown && $nextState === MonitorState::Up) {
            return;
        }

        $transitionedAt = Carbon::now();

        $locked->alertChannels()->where('is_active', true)->each(
            fn (AlertChannel $channel) => SendAlertJob::dispatch($channel, $locked, $previousState, $nextState, $transitionedAt)
                ->afterCommit()
        );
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
