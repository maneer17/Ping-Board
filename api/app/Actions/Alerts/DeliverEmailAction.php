<?php

namespace App\Actions\Alerts;

use App\Enums\MonitorState;
use App\Mail\MonitorStateChangedMail;
use App\Models\AlertChannel;
use App\Models\Monitor;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Mail;

class DeliverEmailAction
{
    public function execute(
        AlertChannel $channel,
        Monitor $monitor,
        MonitorState $previousState,
        MonitorState $nextState,
        CarbonInterface $transitionedAt,
    ): void {
        Mail::to($channel->target)->send(
            new MonitorStateChangedMail($monitor, $previousState, $nextState, $transitionedAt)
        );
    }
}
